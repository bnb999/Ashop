<?php
/** Commande directe d'un article (application). Mêmes règles que checkout.php. */
require_once __DIR__ . '/stock.php';
require_once __DIR__ . '/wallet.php';
require_once __DIR__ . '/marketplace.php';

class OrderError extends RuntimeException {}

/**
 * @param array  $buyer    ligne de la table users
 * @param string $payment  'cod' (à la livraison) ou 'wallet'
 * @param string $delivery 'yalidine_manual' ou 'pickup'
 * @return int numéro de la commande
 */
function order_create(PDO $db, array $buyer, $productId, $quantity, $payment, $delivery, $notes = '')
{
    if (!in_array($payment, ['cod', 'wallet'], true)) throw new OrderError('Moyen de paiement invalide.');
    if (!in_array($delivery, ['yalidine_manual', 'pickup'], true)) throw new OrderError('Mode de livraison invalide.');
    if (filter_var($quantity, FILTER_VALIDATE_INT) === false || (int) $quantity < 1) throw new OrderError('Quantité invalide.');
    // Sans adresse ni téléphone, personne ne peut livrer.
    foreach (['firstname', 'lastname', 'contact_info', 'address', 'city', 'wilaya_code'] as $k) {
        if (trim((string) ($buyer[$k] ?? '')) === '') throw new OrderError('Complétez votre profil (téléphone, adresse, commune, wilaya) avant de commander.');
    }
    $percent = get_marketplace_commission($db);
    stock_install($db);
    wallet_install($db);
    // Lectures à jour (solde du portefeuille) pendant la commande.
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        $q = $db->prepare('SELECT id, name, price, owner_id FROM products WHERE id = ? FOR UPDATE');
        $q->execute([(int) $productId]);
        $p = $q->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new OrderError('Annonce introuvable.');
        if ((int) $p['owner_id'] === (int) $buyer['id']) throw new OrderError('C’est votre propre annonce.');
        stock_take($db, $p['id'], $quantity, $p['name']);
        $total = (float) $p['price'] * (int) $quantity;
        $fee = round($total * $percent / 100, 2);
        $db->prepare('INSERT INTO placed_orders (order_name, order_email, order_status, coupon_used, order_notes, payment_method, buyer_id,
                billing_wilaya_code, delivery_method, subtotal_amount, commission_amount, currency, stock_reserved)
                VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
            ->execute([$buyer['username'], $buyer['email'], '-1', clean_body(mb_substr(trim((string) $notes), 0, 500)),
                $payment === 'wallet' ? 'wallet' : 'cash on delivery', (int) $buyer['id'], $buyer['wilaya_code'], $delivery, $total, $fee, 'DZD']);
        $orderId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO orders_items (order_id, product_id, quantity, usedcoupon_code, unit_price, commission_percent, commission_amount)
                VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$orderId, (int) $p['id'], (int) $quantity, '-1', $p['price'], $percent, $fee]);
        if ($payment === 'wallet') wallet_pay_order($db, $orderId, (int) $buyer['id']);
        $db->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
