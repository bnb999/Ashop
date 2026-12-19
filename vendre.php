<?php
require __DIR__ . '/includes/shell.php';
require __DIR__ . '/includes/images.php';

$cats = $db->query('SELECT * FROM category ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$error = ''; $done = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['name'] ?? '');
    $price = str_replace(',', '.', $_POST['price'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $cat = (int)($_POST['category_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));
    $photos = [];
    $files = $_FILES['photos'] ?? ['name' => []];
    if ($name === '' || mb_strlen($name) > 150 || !is_numeric($price) || $price <= 0 || $desc === '' || !in_array($cat, array_map('intval', array_column($cats, 'id')), true)) {
        $error = 'Remplissez le titre, le prix, la catégorie et la description.';
    } else {
        for ($i = 0; $i < min(3, count($files['name'])); $i++) {
            $one = [];
            foreach (['tmp_name', 'error', 'size'] as $k) $one[$k] = $files[$k][$i] ?? null;
            if ($saved = square_image($one, __DIR__ . '/images/items')) $photos[] = $saved;
        }
        if (!$photos) $error = 'Ajoutez au moins une photo (JPG, PNG ou WEBP, 5 Mo maximum).';
    }
    if ($error === '') {
        $slug = trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($name)), '-') . '-' . bin2hex(random_bytes(3));
        $data = ['category_id' => $cat, 'name' => $name, 'description' => h($desc), 'price' => $price, 'slug' => $slug, 'owner_id' => $me, 'quantity' => $qty, 'photo' => $photos[0]];
        if (isset($photos[1])) $data['photo1'] = $photos[1];
        if (isset($photos[2])) $data['photo2'] = $photos[2];
        $have = schema_columns($db, 'products');
        foreach (['weight' => 'N/A', 'dimensions' => 'N/A', 'colors' => '', 'model' => '', 'date_view' => date('Y-m-d'), 'counter' => 0, 'sold_cmp' => 0, 'total_rating' => 0, 'publication_date' => date('Y-m-d H:i:s')] as $k => $v) {
            if (in_array($k, $have, true)) $data[$k] = $v;
        }
        $db->prepare('INSERT INTO products (' . implode(',', array_keys($data)) . ') VALUES (:' . implode(',:', array_keys($data)) . ')')->execute($data);
        // Un acheteur qui publie devient acheteur + vendeur.
        $db->prepare('UPDATE users SET type = 4 WHERE id = ? AND type = 3')->execute([$me]);
        if (($_SESSION['type'] ?? 0) == 3) $_SESSION['type'] = 4;
        $done = $slug;
    }
}
shell_header('Déposer une annonce');
if ($done) echo '<p class="note ok">Votre annonce est publiée. <a href="product.php?product=' . h(rawurlencode($done)) . '">Voir l’annonce</a></p>';
if ($error) echo '<p class="note err">' . h($error) . '</p>';
?>
<form class="card" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <label>Photos (1 à 3)<input type="file" name="photos[]" accept="image/*" multiple required></label>
  <label>Titre<input name="name" maxlength="150" required value="<?= $done ? '' : h($_POST['name'] ?? '') ?>"></label>
  <div class="two"><label>Prix (DA)<input type="number" name="price" min="1" step="0.01" required value="<?= $done ? '' : h($_POST['price'] ?? '') ?>"></label>
  <label>Quantité<input type="number" name="quantity" min="1" value="1" required></label></div>
  <label>Catégorie<select name="category_id" required><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
  <label>Description<textarea name="description" rows="5" required><?= $done ? '' : h($_POST['description'] ?? '') ?></textarea></label>
  <button>Publier l’annonce</button>
</form>
<?php shell_footer(); ?>
