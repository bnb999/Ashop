<?php
include 'includes/session.php';
require_once 'includes/layout.php';

$labels = [1 => 'En attente', 2 => 'Paiement échoué', 3 => 'Remboursée', 4 => 'Terminée'];
$snap = has_column('orders_items', 'unit_price');
$price = $snap ? 'COALESCE(oi.unit_price, p.price)' : 'p.price';
$fee = has_column('orders_items', 'commission_amount') ? 'oi.commission_amount' : '0';
$track = has_column('placed_orders', 'yalidine_tracking_code');
$status = (int)($_GET['status'] ?? 0);
$where = isset($labels[$status]) ? 'WHERE po.order_status = ' . $status : '';
$list = rows("SELECT po.*, COALESCE(SUM($price * oi.quantity),0) total, COALESCE(SUM($fee),0) fee,
    GROUP_CONCAT(CONCAT(oi.quantity, ' × ', COALESCE(p.name,'?')) SEPARATOR ', ') items
    FROM placed_orders po LEFT JOIN orders_items oi ON oi.order_id = po.order_id LEFT JOIN products p ON p.id = oi.product_id
    $where GROUP BY po.order_id ORDER BY po.order_date DESC LIMIT 500");
admin_header('Commandes', 'orders');
?>
<div class="card">
  <div class="bar"><input type="search" placeholder="Rechercher" data-filter="#orders">
    <a class="btn <?= $status ? 'dark' : '' ?>" href="orders.php">Toutes</a><?php foreach ($labels as $k => $v): ?><a class="btn <?= $status === $k ? '' : 'dark' ?>" href="orders.php?status=<?= $k ?>"><?= h($v) ?></a><?php endforeach; ?></div>
  <div class="scroll"><table id="orders"><thead><tr><th>N°</th><th>Date</th><th>Client</th><th>Articles</th><th>Montant</th><th>Commission</th><th>Statut et suivi</th></tr></thead><tbody>
  <?php foreach ($list as $o): ?><tr><td>#<?= (int)$o['order_id'] ?></td><td><?= h($o['order_date']) ?></td><td><?= h($o['order_name']) ?><br><small><?= h($o['order_email']) ?></small></td><td><?= h($o['items']) ?></td><td><?= h(format_dzd($o['total'])) ?><?php if (($o['payment_method'] ?? '') === 'wallet'): ?><br><b>Payée (portefeuille) : ne rien encaisser</b><?php endif; ?></td><td><?= h(format_dzd($o['fee'])) ?></td>
    <td><?php if ($track): ?><form method="post" action="order_update.php" class="acts"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
      <select name="order_status" style="width:150px"><?php foreach ($labels as $k => $v): ?><option value="<?= $k ?>" <?= (int)$o['order_status'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      <input name="yalidine_tracking_code" maxlength="100" placeholder="N° Yalidine" style="width:140px" value="<?= h($o['yalidine_tracking_code']) ?>"><button class="btn">OK</button></form>
    <?php else: ?><span class="tag"><?= h($labels[(int)$o['order_status']] ?? '?') ?></span><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="7">Aucune commande.</td></tr><?php endif; ?></tbody></table></div>
</div>
<?php admin_footer(); ?>
