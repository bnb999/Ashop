<?php
include 'includes/session.php';
require_once 'includes/layout.php';

$note = (int)($_GET['note'] ?? 0);
$list = rows('SELECT r.id, r.rating, r.comment, r.date, p.name product_name, u.firstname, u.lastname, u.email
    FROM review r LEFT JOIN products p ON p.id = r.product_id LEFT JOIN users u ON u.id = r.user_id '
    . ($note >= 1 && $note <= 5 ? "WHERE ROUND(r.rating) = $note " : '') . 'ORDER BY r.date DESC');
$s = rows('SELECT COUNT(*) total, COALESCE(AVG(rating),0) avg, COALESCE(SUM(rating >= 4),0) good, COALESCE(SUM(rating <= 2),0) bad FROM review')[0];
admin_header('Avis', 'reviews');
?>
<section class="kpis"><div class="kpi"><span>Avis</span><strong><?= (int)$s['total'] ?></strong></div><div class="kpi"><span>Moyenne</span><strong><?= number_format($s['avg'], 1) ?> / 5</strong></div>
  <div class="kpi"><span>Positifs (4-5)</span><strong><?= (int)$s['good'] ?></strong></div><div class="kpi"><span>Négatifs (1-2)</span><strong><?= (int)$s['bad'] ?></strong></div></section>
<div class="card">
  <div class="bar"><input type="search" placeholder="Rechercher dans les commentaires" data-filter="#reviews">
    <a class="btn <?= $note ? 'dark' : '' ?>" href="reviews.php">Tous</a><?php for ($i = 5; $i >= 1; $i--): ?><a class="btn <?= $note === $i ? '' : 'dark' ?>" href="reviews.php?note=<?= $i ?>"><?= $i ?> ★</a><?php endfor; ?></div>
  <div class="scroll"><table id="reviews"><thead><tr><th>Produit</th><th>Auteur</th><th>Note</th><th>Commentaire</th><th>Date</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?><tr><td><?= h($r['product_name'] ?? 'Produit supprimé') ?></td><td><?= h(trim($r['firstname'] . ' ' . $r['lastname'])) ?><br><small><?= h($r['email']) ?></small></td><td><?= stars($r['rating']) ?></td><td class="msg"><?= h($r['comment']) ?></td><td><?= h($r['date']) ?></td>
    <td><form method="post" action="review_delete.php" data-confirm="Supprimer cet avis ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn red">Supprimer</button></form></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6">Aucun avis.</td></tr><?php endif; ?></tbody></table></div>
</div>
<?php admin_footer(); ?>
