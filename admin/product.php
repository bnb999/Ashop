<?php
include 'includes/session.php';
require_once 'includes/layout.php';
include 'includes/slugify.php';

$hasQty = has_column('products', 'quantity');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            flash('ok', 'Produit supprimé.');
        } else {
            $name = trim($_POST['name'] ?? '');
            $price = $_POST['price'] ?? '';
            if ($name === '' || !is_numeric($price) || $price < 0) throw new RuntimeException('Nom et prix valides requis.');
            $data = ['name' => $name, 'price' => $price, 'category_id' => (int)($_POST['category_id'] ?? 0), 'description' => $_POST['description'] ?? ''];
            if ($hasQty) $data['quantity'] = max(0, (int)($_POST['quantity'] ?? 0));
            if (!empty($_FILES['photo']['name'])) {
                require_once __DIR__ . '/../includes/images.php';
                $file = square_image($_FILES['photo'], __DIR__ . '/../images/items');
                if (!$file) throw new RuntimeException('Photo invalide (5 Mo maximum).');
                $data['photo'] = $file;
            }
            if ($id) {
                $set = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($data)));
                db()->prepare("UPDATE products SET $set WHERE id = :id")->execute($data + ['id' => $id]);
            } else {
                $data['slug'] = slugify($name) . '-' . random_int(1000, 9999);
                // Valeurs attendues par la boutique.
                foreach (['weight' => 'N/A', 'dimensions' => 'N/A', 'colors' => '', 'model' => '', 'owner_id' => (int)$admin['id'], 'date_view' => date('Y-m-d'), 'counter' => 0, 'sold_cmp' => 0, 'total_rating' => 0, 'publication_date' => date('Y-m-d H:i:s'), 'photo' => ''] as $k => $v) {
                    if (has_column('products', $k) && !isset($data[$k])) $data[$k] = $v;
                }
                db()->prepare('INSERT INTO products (' . implode(', ', array_keys($data)) . ') VALUES (:' . implode(', :', array_keys($data)) . ')')->execute($data);
            }
            flash('ok', 'Produit enregistré.');
        }
    } catch (RuntimeException $e) {
        if ($e instanceof PDOException) { error_log($e->getMessage()); flash('err', 'Erreur de base de données : action non effectuée.'); }
        else flash('err', $e->getMessage());
    }
    redirect('product.php');
}

$cats = rows('SELECT * FROM category ORDER BY name');
$catNames = array_column($cats, 'name', 'id');
$list = rows('SELECT p.*, (SELECT AVG(rating) FROM review r WHERE r.product_id = p.id) avg_rating,
    (SELECT COUNT(*) FROM review r WHERE r.product_id = p.id) reviews,
    (SELECT COALESCE(SUM(oi.quantity),0) FROM orders_items oi JOIN placed_orders po ON po.order_id = oi.order_id WHERE oi.product_id = p.id AND po.order_status = 4) sold
    FROM products p ORDER BY p.id DESC');
admin_header('Produits', 'products');
?>
<div class="card">
  <div class="bar"><input type="search" placeholder="Rechercher un produit" data-filter="#products"><button class="btn" data-open="edit" data-fill='{"id":"0","quantity":"1"}'>+ Nouveau produit</button></div>
  <div class="scroll"><table id="products"><thead><tr><th>Photo</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Vendus</th><th>Note</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $p): $fill = array_intersect_key($p, array_flip(['id','name','price','category_id','description','quantity'])); ?>
    <tr><td><img class="thumb" src="<?= h(!empty($p['photo']) ? '../images/items/' . rawurlencode($p['photo']) : '../images/Logo.png') ?>" alt=""></td>
      <td><?= h($p['name']) ?></td><td><?= h($catNames[$p['category_id']] ?? '—') ?></td><td><?= h(format_dzd($p['price'])) ?></td>
      <td><?= $hasQty ? (int)$p['quantity'] : '—' ?></td><td><?= (int)$p['sold'] ?></td>
      <td><?= stars($p['avg_rating']) ?> <small>(<?= (int)$p['reviews'] ?>)</small></td>
      <td><div class="acts"><button class="btn" data-open="edit" data-fill='<?= h(json_encode($fill)) ?>'>Modifier</button>
        <form method="post" data-confirm="Supprimer ce produit ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn red" name="action" value="delete">Supprimer</button></form></div></td></tr>
  <?php endforeach; ?></tbody></table></div>
</div>
<dialog id="edit"><form method="post" enctype="multipart/form-data"><h2>Produit</h2><?= csrf_field() ?><input type="hidden" name="id">
  <label>Nom<input name="name" required></label><label>Prix (DA)<input type="number" step="0.01" min="0" name="price" required></label>
  <label>Catégorie<select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
  <?php if ($hasQty): ?><label>Stock<input type="number" min="0" name="quantity"></label><?php endif; ?>
  <label>Description<textarea name="description" rows="4"></textarea></label>
  <label>Photo (facultatif)<input type="file" name="photo" accept="image/*"></label>
  <button class="btn">Enregistrer</button> <button type="button" class="btn dark" data-close>Annuler</button></form></dialog>
<?php admin_footer(); ?>
