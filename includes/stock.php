<?php
/**
 * Stock : la quantité de la base fait foi (panier, commande, changement de statut).
 * placed_orders.stock_reserved : 0 = ancienne commande (non suivie), 1 = stock retiré, 2 = stock rendu.
 */
class StockError extends RuntimeException {}

/** À appeler hors transaction (ALTER TABLE valide la transaction en cours). */
function stock_install(PDO $db)
{
    if (!$db->query("SHOW COLUMNS FROM placed_orders LIKE 'stock_reserved'")->fetch()) {
        $db->exec('ALTER TABLE placed_orders ADD COLUMN stock_reserved TINYINT(1) NOT NULL DEFAULT 0');
    }
}

/** Quantité disponible, ou null si l'annonce n'existe pas. */
function stock_available(PDO $db, $productId)
{
    $q = $db->prepare('SELECT quantity FROM products WHERE id = ?');
    $q->execute([(int) $productId]);
    $v = $q->fetchColumn();
    return $v === false ? null : max(0, (int) $v);
}

/** Message d'erreur si la quantité demandée n'est pas acceptable, sinon null. */
function stock_check(PDO $db, $productId, $quantity)
{
    if (filter_var($quantity, FILTER_VALIDATE_INT) === false || (int) $quantity < 1) return 'Quantité invalide.';
    $left = stock_available($db, $productId);
    if ($left === null) return 'Annonce introuvable.';
    if ($left < 1) return 'Produit épuisé.';
    if ((int) $quantity > $left) return 'Quantité disponible : ' . $left . '.';
    return null;
}

/** Retire $quantity du stock. La condition dans le UPDATE empêche de passer sous zéro. */
function stock_take(PDO $db, $productId, $quantity, $name = '')
{
    $u = $db->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?');
    $u->execute([(int) $quantity, (int) $productId, (int) $quantity]);
    if ($u->rowCount() !== 1) {
        throw new StockError('Stock insuffisant pour « ' . $name . ' » (disponible : ' . (int) stock_available($db, $productId) . ').');
    }
}

/** Dans une transaction : verrouille le panier, vérifie et retire le stock, retourne les lignes. */
function stock_reserve_cart(PDO $db, $userId)
{
    $q = $db->prepare('SELECT c.product_id, c.quantity, p.price, p.name FROM cart c
        JOIN products p ON p.id = c.product_id WHERE c.user_id = ? ORDER BY c.product_id FOR UPDATE');
    $q->execute([(int) $userId]);
    $lines = $q->fetchAll(PDO::FETCH_ASSOC);
    if (!$lines) throw new StockError('Votre panier est vide.');
    foreach ($lines as $l) {
        if ((int) $l['quantity'] < 1) throw new StockError('Quantité invalide pour « ' . $l['name'] . ' ».');
        stock_take($db, $l['product_id'], $l['quantity'], $l['name']);
    }
    return $lines;
}

/**
 * Change le statut d'une commande et ajuste le stock :
 * échouée (2) / remboursée (3) rend le stock, retour à 1 ou 4 le retire de nouveau.
 */
function stock_set_status(PDO $db, $orderId, $status)
{
    require_once __DIR__ . '/wallet.php';
    stock_install($db);
    wallet_install($db);
    $db->beginTransaction();
    try {
        $q = $db->prepare('SELECT stock_reserved FROM placed_orders WHERE order_id = ? FOR UPDATE');
        $q->execute([(int) $orderId]);
        $state = (int) $q->fetchColumn();
        $cancel = in_array((int) $status, [2, 3], true);
        if (($cancel && $state === 1) || (!$cancel && $state === 2)) {
            $items = $db->prepare('SELECT oi.product_id, oi.quantity, p.name FROM orders_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
            $items->execute([(int) $orderId]);
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $l) {
                if ($cancel) {
                    $db->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?')->execute([(int) $l['quantity'], (int) $l['product_id']]);
                } else {
                    stock_take($db, $l['product_id'], $l['quantity'], $l['name']);
                }
            }
            $state = $cancel ? 2 : 1;
        }
        wallet_settle_order($db, $orderId, $status);
        $db->prepare('UPDATE placed_orders SET order_status = ?, stock_reserved = ? WHERE order_id = ?')
           ->execute([(int) $status, $state, (int) $orderId]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
