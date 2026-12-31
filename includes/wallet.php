<?php
/**
 * Portefeuille.
 *   deposit  : dépôt validé par l'équipe (+)
 *   withdraw : retrait demandé ou validé (-)
 *   purchase : commande payée avec le solde (-), annulée si la commande est annulée
 *   sale     : gain du vendeur (+), « en attente » jusqu'à ce que la commande soit terminée
 * Seules les commandes payées par portefeuille créditent le vendeur : avec le paiement à la
 * livraison, l'argent ne passe pas par la plateforme.
 */
class WalletError extends RuntimeException {}

/** À appeler hors transaction (ALTER TABLE valide la transaction en cours). */
function wallet_install(PDO $db)
{
    static $done = false;
    if ($done) return;
    // Base pas encore mise à jour (admin/setup.php) : rien à faire ici.
    if (!$db->query("SHOW TABLES LIKE 'wallet_transactions'")->fetch()) return;
    if (!$db->query("SHOW COLUMNS FROM wallet_transactions LIKE 'order_id'")->fetch()) {
        $db->exec('ALTER TABLE wallet_transactions ADD COLUMN order_id INT DEFAULT NULL, ADD INDEX (order_id)');
    }
    $done = true;
}

/** Solde disponible. */
function wallet_balance(PDO $db, $userId)
{
    $q = $db->prepare("SELECT COALESCE(SUM(CASE
            WHEN kind IN ('deposit','sale') AND status = 'approved' THEN amount
            WHEN kind IN ('withdraw','purchase') AND status IN ('pending','approved') THEN -amount
            ELSE 0 END), 0) FROM wallet_transactions WHERE user_id = ?");
    $q->execute([(int) $userId]);
    return (float) $q->fetchColumn();
}

/** Gains de ventes pas encore disponibles (commandes non terminées). */
function wallet_pending_balance(PDO $db, $userId)
{
    $q = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM wallet_transactions WHERE user_id = ? AND kind = 'sale' AND status = 'pending'");
    $q->execute([(int) $userId]);
    return (float) $q->fetchColumn();
}

/**
 * Paie une commande avec le solde. À appeler dans la transaction de la commande, en
 * isolation READ COMMITTED, après l'écriture des lignes (orders_items).
 */
function wallet_pay_order(PDO $db, $orderId, $buyerId)
{
    // Verrou sur le compte : deux paiements ou retraits simultanés ne dépassent pas le solde.
    $db->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([(int) $buyerId]);
    $q = $db->prepare('SELECT oi.quantity, oi.unit_price, oi.commission_amount, p.owner_id, u.type
        FROM orders_items oi JOIN products p ON p.id = oi.product_id LEFT JOIN users u ON u.id = p.owner_id WHERE oi.order_id = ?');
    $q->execute([(int) $orderId]);
    $total = 0;
    $earnings = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $l) {
        $line = (float) $l['unit_price'] * (int) $l['quantity'];
        $total += $line;
        $owner = (int) $l['owner_id'];
        // Les articles de la boutique elle-même (administrateur) ne créditent personne.
        if ($owner && (int) $l['type'] !== 1) $earnings[$owner] = ($earnings[$owner] ?? 0) + $line - (float) $l['commission_amount'];
    }
    $total = round($total, 2);
    $balance = wallet_balance($db, $buyerId);
    if ($total <= 0 || $total > round($balance, 2)) {
        throw new WalletError('Solde du portefeuille insuffisant (disponible : ' . number_format($balance, 2, ',', ' ') . ' DA).');
    }
    $add = $db->prepare('INSERT INTO wallet_transactions (user_id, kind, amount, method, reference, status, order_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $ref = 'Commande #' . (int) $orderId;
    $add->execute([(int) $buyerId, 'purchase', $total, 'Portefeuille', $ref, 'approved', (int) $orderId]);
    foreach ($earnings as $seller => $amount) {
        $add->execute([$seller, 'sale', round($amount, 2), 'Portefeuille', $ref, 'pending', (int) $orderId]);
    }
}

/**
 * Suit le statut d'une commande payée par portefeuille (dans la transaction du changement) :
 * terminée (4) libère le gain du vendeur ; échouée (2) / remboursée (3) annule paiement et gain.
 */
function wallet_settle_order(PDO $db, $orderId, $status)
{
    $q = $db->prepare("SELECT status FROM wallet_transactions WHERE order_id = ? AND kind = 'purchase' FOR UPDATE");
    $q->execute([(int) $orderId]);
    $purchase = $q->fetchColumn();
    if ($purchase === false) return;
    $cancel = in_array((int) $status, [2, 3], true);
    if (!$cancel && $purchase === 'rejected') {
        throw new WalletError('Commande déjà remboursée sur le portefeuille : l’acheteur doit commander à nouveau.');
    }
    if ($cancel) {
        $db->prepare("UPDATE wallet_transactions SET status = 'rejected', processed_at = NOW() WHERE order_id = ?")->execute([(int) $orderId]);
        return;
    }
    $db->prepare("UPDATE wallet_transactions SET status = ?, processed_at = NOW() WHERE order_id = ? AND kind = 'sale'")
        ->execute([(int) $status === 4 ? 'approved' : 'pending', (int) $orderId]);
}
