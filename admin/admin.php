<?php
include 'includes/session.php';
require_once 'includes/layout.php';

$commission = get_marketplace_commission(db());
$snap = has_column('orders_items', 'commission_amount') && has_column('orders_items', 'unit_price');
$price = $snap ? 'COALESCE(oi.unit_price, p.price)' : 'p.price';
$fee = $snap ? 'oi.commission_amount' : '0';
$hasWilaya = has_column('placed_orders', 'billing_wilaya_code');
$done = "FROM placed_orders po JOIN orders_items oi ON oi.order_id = po.order_id JOIN products p ON p.id = oi.product_id WHERE po.order_status = 4";

$t = rows("SELECT COUNT(DISTINCT po.order_id) orders, COALESCE(SUM($price * oi.quantity),0) gross, COALESCE(SUM($fee),0) commission $done")[0];
$users = rows('SELECT COUNT(*) total, COALESCE(SUM(type IN (3,4)),0) buyers, COALESCE(SUM(type IN (2,4)),0) sellers FROM users')[0];
$products = (int)val('SELECT COUNT(*) FROM products');
$review = rows('SELECT COUNT(*) total, COALESCE(AVG(rating),0) avg FROM review')[0];
$pending = (int)val('SELECT COUNT(*) FROM placed_orders WHERE order_status = 1');
$monthly = rows("SELECT DATE_FORMAT(po.order_date,'%Y-%m') m, SUM($price * oi.quantity) gross, SUM($fee) commission $done AND po.order_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY m ORDER BY m");
$dist = array_fill(1, 5, 0);
foreach (rows('SELECT ROUND(rating) r, COUNT(*) n FROM review GROUP BY ROUND(rating)') as $r) if (isset($dist[(int)$r['r']])) $dist[(int)$r['r']] = (int)$r['n'];
$topSold = rows("SELECT p.name, SUM(oi.quantity) qty, SUM($price * oi.quantity) gross $done GROUP BY p.id, p.name ORDER BY qty DESC LIMIT 5");
$topRated = rows('SELECT p.name, AVG(r.rating) avg, COUNT(*) n FROM review r JOIN products p ON p.id = r.product_id GROUP BY p.id, p.name ORDER BY avg DESC, n DESC LIMIT 5');
$lowStock = has_column('products', 'quantity') ? rows('SELECT name, quantity FROM products WHERE quantity <= 3 ORDER BY quantity, name LIMIT 8') : [];

$names = algeria_wilayas();
$w = [];
foreach ($names as $code => $name) $w[$code] = ['name' => $name, 'users' => 0, 'orders' => 0, 'gross' => 0, 'commission' => 0];
if (has_column('users', 'wilaya_code')) {
    foreach (rows('SELECT wilaya_code c, COUNT(*) n FROM users WHERE wilaya_code IS NOT NULL GROUP BY wilaya_code') as $r) {
        $c = str_pad($r['c'], 2, '0', STR_PAD_LEFT);
        if (isset($w[$c])) $w[$c]['users'] = (int)$r['n'];
    }
}
if ($hasWilaya) {
    foreach (rows("SELECT po.billing_wilaya_code c, COUNT(DISTINCT po.order_id) orders, SUM($price * oi.quantity) gross, SUM($fee) commission $done AND po.billing_wilaya_code IS NOT NULL GROUP BY po.billing_wilaya_code") as $r) {
        $c = str_pad($r['c'], 2, '0', STR_PAD_LEFT);
        if (isset($w[$c])) $w[$c] = array_merge($w[$c], ['orders' => (int)$r['orders'], 'gross' => (float)$r['gross'], 'commission' => (float)$r['commission']]);
    }
}
$map = json_decode(file_get_contents(__DIR__ . '/includes/algeria_map.json'), true);
$max = max(1, max(array_column($w, 'orders')));
$color = function ($n) use ($max) {
    if (!$n) return '#34343a';
    $r = $n / $max;
    return $r > .66 ? '#ff5a1f' : ($r > .33 ? '#ff9f1c' : ($r > .12 ? '#ffc400' : '#ffe58a'));
};
$top = $w;
uasort($top, fn($a, $b) => [$b['orders'], $b['users']] <=> [$a['orders'], $a['users']]);

admin_header('Tableau de bord', 'admin');
if (!$snap || !$hasWilaya) echo '<div class="flash">Exécutez la migration <b>002</b> pour les commissions et les statistiques par wilaya.</div>';
?>
<section class="kpis">
  <div class="kpi"><span>Ventes terminées</span><strong><?= h(format_dzd($t['gross'])) ?></strong><small><?= (int)$t['orders'] ?> commandes</small></div>
  <div class="kpi"><span>Commission</span><strong><?= h(format_dzd($t['commission'])) ?></strong><small>Taux : <?= h($commission) ?> %</small></div>
  <div class="kpi"><span>Commandes en attente</span><strong><?= $pending ?></strong><small><a href="orders.php?status=1" style="color:#ffc400">Traiter</a></small></div>
  <div class="kpi"><span>Utilisateurs</span><strong><?= (int)$users['total'] ?></strong><small><?= (int)$users['buyers'] ?> acheteurs · <?= (int)$users['sellers'] ?> vendeurs</small></div>
  <div class="kpi"><span>Produits</span><strong><?= $products ?></strong><small><?= count($lowStock) ?> en stock faible</small></div>
  <div class="kpi"><span>Note moyenne</span><strong><?= number_format($review['avg'], 1) ?> / 5</strong><small><?= (int)$review['total'] ?> avis</small></div>
</section>

<section class="grid">
  <div class="card"><h2>Ventes par mois (DA)</h2>
    <?php if (!$monthly): ?><p>Aucune commande terminée.</p><?php else: $mm = max(array_column($monthly, 'gross')) ?: 1; ?>
    <div class="chart"><?php foreach ($monthly as $m): ?><div title="Commission : <?= h(format_dzd($m['commission'])) ?>"><span><?= number_format($m['gross'], 0, ',', ' ') ?></span><i style="height:<?= max(2, $m['gross'] / $mm * 140) ?>px"></i><span><?= h($m['m']) ?></span></div><?php endforeach; ?></div>
    <?php endif; ?></div>
  <div class="card"><h2>Commentaires et notes</h2>
    <p><?= stars($review['avg']) ?> <b><?= number_format($review['avg'], 1) ?></b> sur <?= (int)$review['total'] ?> avis</p>
    <?php for ($i = 5; $i >= 1; $i--): ?><div class="meter"><span><?= $i ?> ★</span><b><i style="width:<?= $review['total'] ? $dist[$i] / $review['total'] * 100 : 0 ?>%"></i></b><span><?= $dist[$i] ?></span></div><?php endfor; ?></div>
  <div class="card"><h2>Produits les plus vendus</h2><table><tr><th>Produit</th><th>Qté</th><th>Montant</th></tr>
    <?php foreach ($topSold as $r): ?><tr><td><?= h($r['name']) ?></td><td><?= (int)$r['qty'] ?></td><td><?= h(format_dzd($r['gross'])) ?></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h2>Produits les mieux notés</h2><table><tr><th>Produit</th><th>Note</th><th>Avis</th></tr>
    <?php foreach ($topRated as $r): ?><tr><td><?= h($r['name']) ?></td><td><?= stars($r['avg']) ?></td><td><?= (int)$r['n'] ?></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h2>Stock faible (3 ou moins)</h2><table><tr><th>Produit</th><th>Stock</th></tr>
    <?php foreach ($lowStock as $r): ?><tr><td><?= h($r['name']) ?></td><td><span class="tag <?= $r['quantity'] <= 0 ? 'no' : 'warn' ?>"><?= (int)$r['quantity'] ?></span></td></tr><?php endforeach; ?></table></div>
  <div class="card"><h2>Commission de la plateforme</h2>
    <form method="post" action="settings_save.php" class="bar"><?= csrf_field() ?><input type="number" name="commission_percent" min="0" max="30" step="0.25" value="<?= h($commission) ?>" required><button class="btn">Enregistrer</button></form>
    <p>Appliquée aux nouvelles commandes uniquement.</p></div>
</section>

<section class="mapbox">
  <div><h2 style="margin-top:0">Commandes par wilaya</h2>
    <svg viewBox="<?= h($map['viewBox']) ?>" role="img" aria-label="Carte d'Algérie">
    <?php foreach ($map['paths'] as $code => $d): $x = $w[$code] ?? null; if (!$x) continue; ?>
      <path tabindex="0" d="<?= h($d) ?>" fill="<?= $color($x['orders']) ?>" data-name="<?= h($code . ' · ' . $x['name']) ?>" data-orders="<?= $x['orders'] ?>" data-users="<?= $x['users'] ?>" data-gross="<?= h(format_dzd($x['gross'])) ?>" data-fee="<?= h(format_dzd($x['commission'])) ?>"><title><?= h($x['name'] . ' : ' . $x['orders'] . ' commandes') ?></title></path>
    <?php endforeach; ?></svg>
    <div class="legend"><span><i style="background:#34343a"></i>0</span><span><i style="background:#ffe58a"></i>Faible</span><span><i style="background:#ffc400"></i>Moyen</span><span><i style="background:#ff9f1c"></i>Fort</span><span><i style="background:#ff5a1f"></i>Très fort</span><span>Contours © OpenStreetMap (ODbL)</span></div>
  </div>
  <div><div class="info" id="info">Touchez ou survolez une wilaya.</div>
    <h3>Top 10</h3><ol><?php foreach (array_slice($top, 0, 10, true) as $c => $x): ?><li><span><?= h($c . ' ' . $x['name']) ?></span><span><?= $x['orders'] ?> cmd · <?= $x['users'] ?> util.</span></li><?php endforeach; ?></ol></div>
</section>
<script>
document.querySelectorAll('.mapbox path').forEach(function (p) {
  ['mouseenter', 'focus', 'click'].forEach(function (ev) {
    p.addEventListener(ev, function () {
      var box = document.getElementById('info'), d = p.dataset;
      box.textContent = '';
      var t = document.createElement('strong'); t.textContent = d.name; box.appendChild(t);
      [d.orders + ' commandes · ' + d.users + ' utilisateurs', 'Ventes : ' + d.gross, 'Commission : ' + d.fee].forEach(function (s) {
        var l = document.createElement('div'); l.textContent = s; box.appendChild(l);
      });
    });
  });
});
</script>
<?php require_once __DIR__ . '/includes/visits_panel.php'; visits_panel(); ?>
<?php admin_footer(); ?>
