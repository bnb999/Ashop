<?php
include 'includes/session.php';
require_once 'includes/layout.php';
require_once __DIR__ . '/../includes/schema.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $errors = schema_repair(db());
    if (!$errors && !schema_missing(db())) { flash('ok', 'Base de données à jour.'); redirect('admin.php'); }
}
$missing = schema_missing(db());
admin_header('Mise à jour de la base', 'admin');
foreach ($errors as $e) echo '<div class="flash err">' . h($e) . '</div>';
?>
<div class="card"><h2>Éléments manquants</h2>
<?php if (!$missing): ?><p>Tout est à jour.</p><a class="btn" href="admin.php">Ouvrir le tableau de bord</a><?php else: ?>
  <p>Votre base n'a pas toutes les tables ou colonnes attendues. Le bouton les <b>ajoute</b> sans supprimer de données.</p>
  <div class="scroll"><table><tr><th>Table</th><th>À ajouter</th><th>Colonnes actuelles</th></tr>
  <?php foreach ($missing as $t => $m): ?><tr><td><?= h($t) ?><?= $m['new'] ? ' <span class="tag warn">nouvelle</span>' : '' ?></td><td><?= h(implode(', ', $m['columns'])) ?></td><td><small><?= h(implode(', ', schema_columns(db(), $t))) ?></small></td></tr><?php endforeach; ?></table></div>
  <p>Exportez d'abord la base dans phpMyAdmin si elle contient des données importantes.</p>
  <form method="post"><?= csrf_field() ?><button class="btn">Mettre à jour la base</button></form>
<?php endif; ?></div>
<?php admin_footer(); ?>
