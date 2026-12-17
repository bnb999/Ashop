<?php
include 'includes/session.php';
require_once 'includes/layout.php';
include 'includes/slugify.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            if (val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id])) flash('err', 'Cette catégorie contient des produits.');
            else { db()->prepare('DELETE FROM category WHERE id = ?')->execute([$id]); flash('ok', 'Catégorie supprimée.'); }
        } elseif ($name !== '') {
            if ($id) db()->prepare('UPDATE category SET name = ? WHERE id = ?')->execute([$name, $id]);
            elseif (has_column('category', 'cat_slug')) db()->prepare('INSERT INTO category (name, cat_slug) VALUES (?, ?)')->execute([$name, slugify($name)]);
            else db()->prepare('INSERT INTO category (name) VALUES (?)')->execute([$name]);
            flash('ok', 'Catégorie enregistrée.');
        }
    } catch (PDOException $e) { error_log($e->getMessage()); flash('err', 'Erreur de base de données.'); }
    redirect('category.php');
}
$list = rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) n FROM category c ORDER BY c.name');
admin_header('Catégories', 'categories');
?>
<div class="card">
  <div class="bar"><button class="btn" data-open="edit" data-fill='{"id":"0"}'>+ Nouvelle catégorie</button></div>
  <div class="scroll"><table><tr><th>Nom</th><th>Produits</th><th>Actions</th></tr>
  <?php foreach ($list as $c): ?><tr><td><?= h($c['name']) ?></td><td><?= (int)$c['n'] ?></td><td><div class="acts">
    <button class="btn" data-open="edit" data-fill='<?= h(json_encode(['id' => $c['id'], 'name' => $c['name']])) ?>'>Modifier</button>
    <form method="post" data-confirm="Supprimer cette catégorie ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn red" name="action" value="delete">Supprimer</button></form></div></td></tr><?php endforeach; ?></table></div>
</div>
<dialog id="edit"><form method="post"><h2>Catégorie</h2><?= csrf_field() ?><input type="hidden" name="id"><label>Nom<input name="name" required></label>
  <button class="btn">Enregistrer</button> <button type="button" class="btn dark" data-close>Annuler</button></form></dialog>
<?php admin_footer(); ?>
