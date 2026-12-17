<?php
include 'includes/session.php';
require_once '../includes/marketplace.php';

$commissionPercent = 5.0;
$stats = ['buyers' => 0, 'sellers' => 0, 'products' => 0, 'orders' => 0, 'gross' => 0.0, 'commission' => 0.0, 'suspended' => 0];
$wilayas = algeria_wilayas();
$wilayaStats = [];
foreach ($wilayas as $code => $name) {
    $wilayaStats[$code] = ['name' => $name, 'buyers' => 0, 'orders' => 0, 'gross' => 0.0, 'commission' => 0.0];
}
$monthlyStats = [];
$recentOrders = [];
$migrationReady = false;

$conn = $pdo->open();
try {
    $commissionPercent = get_marketplace_commission($conn);
    $stats['products'] = (int)$conn->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $roles = $conn->query('SELECT SUM(type IN (3,4)) AS buyers, SUM(type IN (2,4)) AS sellers FROM users')->fetch(PDO::FETCH_ASSOC);
    $stats['buyers'] = (int)($roles['buyers'] ?? 0);
    $stats['sellers'] = (int)($roles['sellers'] ?? 0);
    $userColumns = $conn->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
    $orderColumns = $conn->query('SHOW COLUMNS FROM placed_orders')->fetchAll(PDO::FETCH_COLUMN);
    $itemColumns = $conn->query('SHOW COLUMNS FROM orders_items')->fetchAll(PDO::FETCH_COLUMN);
    $migrationReady = in_array('is_suspended', $userColumns, true)
        && in_array('buyer_id', $orderColumns, true)
        && in_array('billing_wilaya_code', $orderColumns, true)
        && in_array('commission_amount', $itemColumns, true)
        && in_array('unit_price', $itemColumns, true);

    if ($migrationReady) {
        $stats['suspended'] = (int)$conn->query('SELECT COUNT(*) FROM users WHERE is_suspended = 1')->fetchColumn();
        $totals = $conn->query("SELECT COUNT(DISTINCT po.order_id) AS orders,
            COALESCE(SUM(COALESCE(oi.unit_price,p.price) * oi.quantity),0) AS gross,
            COALESCE(SUM(oi.commission_amount),0) AS commission
            FROM placed_orders po JOIN orders_items oi ON oi.order_id=po.order_id
            JOIN products p ON p.id=oi.product_id WHERE po.order_status=4")->fetch(PDO::FETCH_ASSOC);
        $stats['orders'] = (int)$totals['orders'];
        $stats['gross'] = (float)$totals['gross'];
        $stats['commission'] = (float)$totals['commission'];

        $rows = $conn->query("SELECT po.billing_wilaya_code AS code,
            COUNT(DISTINCT po.buyer_id) AS buyers, COUNT(DISTINCT po.order_id) AS orders,
            COALESCE(SUM(COALESCE(oi.unit_price,p.price)*oi.quantity),0) AS gross,
            COALESCE(SUM(oi.commission_amount),0) AS commission
            FROM placed_orders po JOIN orders_items oi ON oi.order_id=po.order_id
            JOIN products p ON p.id=oi.product_id WHERE po.order_status=4 AND po.billing_wilaya_code IS NOT NULL
            GROUP BY po.billing_wilaya_code")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $code = str_pad((string)$row['code'], 2, '0', STR_PAD_LEFT);
            if (isset($wilayaStats[$code])) {
                $wilayaStats[$code] = array_merge($wilayaStats[$code], [
                    'buyers' => (int)$row['buyers'], 'orders' => (int)$row['orders'],
                    'gross' => (float)$row['gross'], 'commission' => (float)$row['commission'],
                ]);
            }
        }
        $monthlyStats = $conn->query("SELECT DATE_FORMAT(po.order_date,'%Y-%m') AS month_key,
            COALESCE(SUM(COALESCE(oi.unit_price,p.price)*oi.quantity),0) AS gross,
            COALESCE(SUM(oi.commission_amount),0) AS commission
            FROM placed_orders po JOIN orders_items oi ON oi.order_id=po.order_id
            JOIN products p ON p.id=oi.product_id WHERE po.order_status=4
            AND po.order_date>=DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
            GROUP BY month_key ORDER BY month_key")->fetchAll(PDO::FETCH_ASSOC);
        $recentOrders = $conn->query("SELECT po.order_id,po.order_date,po.order_name,po.order_status,po.yalidine_tracking_code,
            COALESCE(SUM(COALESCE(oi.unit_price,p.price)*oi.quantity),0) AS gross,
            COALESCE(SUM(oi.commission_amount),0) AS commission
            FROM placed_orders po LEFT JOIN orders_items oi ON oi.order_id=po.order_id
            LEFT JOIN products p ON p.id=oi.product_id GROUP BY po.order_id ORDER BY po.order_date DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $_SESSION['dashboard_migration_notice'] = true;
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION['dashboard_migration_notice'] = true;
}
$pdo->close();
$sortedWilayas = array_values($wilayaStats);
usort($sortedWilayas, static function ($a, $b) { return $b['orders'] <=> $a['orders']; });
include 'includes/header-admin.php';
?>
<style>
.market-dashboard{max-width:1500px;margin:0 auto;padding:24px;color:#172033}.market-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}.market-heading h1{margin:0}.market-actions{display:flex;gap:10px;flex-wrap:wrap}.market-actions a,.market-btn{background:#172033;color:#fff;padding:10px 14px;border:0;border-radius:9px;text-decoration:none;cursor:pointer}.market-notice{margin:12px 0;padding:14px 18px;border-radius:10px;background:#fff2cf;color:#654b00}.market-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px}.market-kpi,.market-panel{background:#fff;border:1px solid #e8edf3;border-radius:15px;padding:18px;box-shadow:0 6px 20px #1720330b}.market-kpi span,.market-kpi small{display:block;color:#64748b}.market-kpi strong{display:block;font-size:clamp(20px,2vw,29px);margin:7px 0;color:#14213d}.market-kpi small{font-size:12px}.market-note{color:#64748b;font-size:12px;line-height:1.55}.market-panels{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(320px,.7fr);gap:16px;margin-top:18px}.market-panel h2{font-size:19px;margin:0 0 15px}.wilaya-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:7px}.wilaya-tile{min-height:64px;border:1px solid #dfe6ef;border-radius:8px;padding:7px;background:#edf2f7;font-size:11px;color:#172033}.wilaya-tile strong,.wilaya-tile span{display:block}.wilaya-tile span{margin-top:3px;color:#46556a}.wilaya-list{max-height:430px;overflow:auto}.wilaya-row{padding:9px 0;border-bottom:1px solid #edf1f5}.wilaya-row div{display:flex;justify-content:space-between;gap:8px}.wilaya-row span,.wilaya-row small{color:#64748b;font-size:12px}.wilaya-progress{height:5px;margin:6px 0;background:#e6edf5;border-radius:5px;overflow:hidden}.wilaya-progress span{display:block;height:100%;background:#e2aa00}.market-table-wrap{overflow:auto}.market-table{border-collapse:collapse;width:100%;min-width:790px}.market-table th,.market-table td{padding:10px;border-bottom:1px solid #edf1f5;text-align:left;white-space:nowrap}.market-table th{color:#64748b;font-size:12px}.market-form{display:grid;grid-template-columns:1fr auto;gap:9px;align-items:center}.market-form input,.market-form select{min-width:0;padding:8px;border:1px solid #cbd5e1;border-radius:7px}.market-form button{grid-column:1/-1;background:#172033;color:#fff;border:0;border-radius:7px;padding:8px;cursor:pointer}.market-lower{display:grid;grid-template-columns:.75fr 1.25fr;gap:16px;margin-top:16px}.market-map-note{font-size:12px;color:#64748b}@media(max-width:1050px){.market-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.market-panels,.market-lower{grid-template-columns:1fr}.wilaya-grid{grid-template-columns:repeat(5,minmax(0,1fr))}}@media(max-width:640px){.market-dashboard{padding:14px}.market-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.market-kpi,.market-panel{padding:13px}.wilaya-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.market-heading{align-items:flex-start;flex-direction:column}}
</style>
<div class="market-dashboard">
    <header class="market-heading"><div><h1>Dashboard ShopMeex</h1><p>Marketplace algérienne · chiffres en DZD</p></div><nav class="market-actions"><a href="user.php">Utilisateurs</a><a href="product.php">Produits</a><a href="reviews.php">Avis</a></nav></header>
    <?php if (!$migrationReady): ?><div class="market-notice">Les compteurs de wilaya, suspensions, commissions enregistrées et suivi Yalidine sont prêts après l’exécution de <strong>database/migrations/002_algeria_marketplace.sql</strong>. Les autres indicateurs restent disponibles.</div><?php endif; ?>
    <section class="market-kpis">
        <article class="market-kpi"><span>Volume commandes terminées</span><strong><?php echo format_dzd($stats['gross']); ?></strong><small><?php echo $stats['orders']; ?> commandes · ancien statut 4</small></article>
        <article class="market-kpi"><span>Commission plateforme</span><strong><?php echo format_dzd($stats['commission']); ?></strong><small>Taux actuel : <?php echo number_format($commissionPercent,2,',',' '); ?> %</small></article>
        <article class="market-kpi"><span>Acheteurs</span><strong><?php echo $stats['buyers']; ?></strong><small>Types acheteur et compte mixte</small></article>
        <article class="market-kpi"><span>Vendeurs / annonces</span><strong><?php echo $stats['sellers']; ?> / <?php echo $stats['products']; ?></strong><small>Comptes vendeur ou mixtes</small></article>
        <article class="market-kpi"><span>Comptes suspendus</span><strong><?php echo $stats['suspended']; ?></strong><small>Modération administrateur</small></article>
    </section>
    <p class="market-note">Le montant est un volume de ventes, pas un bénéfice net. Le bénéfice net exige aussi le coût vendeur, les remboursements et les frais de livraison. Les commandes historiques sans instantané de prix sont approximées au prix actuel.</p>
    <section class="market-panels">
        <article class="market-panel"><h2>Carte thermique des 58 wilayas</h2><p class="market-map-note">Couleur plus soutenue = davantage de commandes terminées. Survolez une wilaya pour voir ses chiffres. Les tuiles représentent la distribution par wilaya, pas les frontières géographiques.</p>
            <div class="wilaya-grid">
                <?php $maximumOrders = max(1, ...array_column($sortedWilayas, 'orders')); foreach ($sortedWilayas as $wilaya): $intensity = $wilaya['orders'] ? min(.78, $wilaya['orders'] / $maximumOrders * .78) : 0; $shade = (int)(248 - 100 * $intensity); ?>
                <div class="wilaya-tile" title="<?php echo htmlspecialchars($wilaya['name'] . ': ' . $wilaya['buyers'] . ' acheteurs, ' . $wilaya['orders'] . ' commandes, commission ' . format_dzd($wilaya['commission']), ENT_QUOTES, 'UTF-8'); ?>" style="background:rgb(255,<?php echo $shade; ?>,<?php echo max(80,$shade-80); ?>)"><strong><?php echo htmlspecialchars($wilaya['name'], ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo $wilaya['orders']; ?> cmd · <?php echo $wilaya['buyers']; ?> clients</span></div>
                <?php endforeach; ?>
            </div>
        </article>
        <aside class="market-panel"><h2>Commission / livraison</h2><p>Le taux est enregistré pour les nouvelles commandes. Les anciennes commandes conservent leur instantané.</p>
            <form method="post" action="settings_save.php" class="market-form"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><label for="commission">Commission (%)</label><input id="commission" type="number" name="commission_percent" min="0" max="30" step="0.25" value="<?php echo htmlspecialchars((string)$commissionPercent, ENT_QUOTES, 'UTF-8'); ?>" required><button>Enregistrer le taux</button></form>
            <p class="market-note">Edahabia et l’API Yalidine nécessitent des accès marchands. En attendant : paiement à la livraison, suivi Yalidine manuel.</p>
        </aside>
    </section>
    <section class="market-lower">
        <article class="market-panel"><h2>Activité mensuelle</h2><div class="market-table-wrap"><table class="market-table"><thead><tr><th>Mois</th><th>Volume</th><th>Commission</th></tr></thead><tbody><?php foreach ($monthlyStats as $month): ?><tr><td><?php echo htmlspecialchars($month['month_key'],ENT_QUOTES,'UTF-8'); ?></td><td><?php echo format_dzd($month['gross']); ?></td><td><?php echo format_dzd($month['commission']); ?></td></tr><?php endforeach; ?><?php if (!$monthlyStats): ?><tr><td colspan="3">Aucune donnée; migration et commandes terminées requises.</td></tr><?php endif; ?></tbody></table></div></article>
        <article class="market-panel"><h2>Commandes récentes</h2><div class="market-table-wrap"><table class="market-table"><thead><tr><th>N°</th><th>Date</th><th>Client</th><th>Statut</th><th>Montant</th><th>Commission</th><th>Suivi / action</th></tr></thead><tbody>
            <?php foreach ($recentOrders as $order): ?><tr><td>#<?php echo (int)$order['order_id']; ?></td><td><?php echo htmlspecialchars($order['order_date'],ENT_QUOTES,'UTF-8'); ?></td><td><?php echo htmlspecialchars($order['order_name'],ENT_QUOTES,'UTF-8'); ?></td><td><?php echo [1=>'En attente',2=>'Paiement échoué',3=>'Remboursée',4=>'Terminée'][(int)$order['order_status']] ?? 'Inconnue'; ?></td><td><?php echo format_dzd($order['gross']); ?></td><td><?php echo format_dzd($order['commission']); ?></td><td><form method="post" action="order_update.php" class="market-form"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '',ENT_QUOTES,'UTF-8'); ?>"><input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>"><select name="order_status"><?php foreach ([1=>'En attente',2=>'Paiement échoué',3=>'Remboursée',4=>'Terminée'] as $status=>$label): ?><option value="<?php echo $status; ?>" <?php echo (int)$order['order_status']===$status?'selected':''; ?>><?php echo $label; ?></option><?php endforeach; ?></select><input name="yalidine_tracking_code" maxlength="100" placeholder="N° suivi" value="<?php echo htmlspecialchars($order['yalidine_tracking_code']??'',ENT_QUOTES,'UTF-8'); ?>"><button>Mettre à jour</button></form></td></tr><?php endforeach; ?>
            <?php if (!$recentOrders): ?><tr><td colspan="7">Aucune commande à afficher.</td></tr><?php endif; ?>
        </tbody></table></div></article>
    </section>
</div>
</body>
</html>
