<?php
/** Le vendeur modifie son annonce ; l'équipe valide avant mise en ligne. */
require __DIR__ . '/includes/shell.php';
require __DIR__ . '/includes/product_edit.php';

$id = (int) ($_GET['id'] ?? 0);
$product = product_owned($db, $id, $me);
if (!$product) { http_response_code(404); shell_header('Modifier l’annonce'); echo '<p class="note err">Annonce introuvable.</p>'; shell_footer(); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $done = product_remove($db, $id, $me);
        header('Location: account.php?tab=annonces&ok=' . $done);
        exit;
    }
    $r = product_edit_submit($db, $id, $me, $_POST, $_FILES);
    if ($r['error'] === '') {
        header('Location: account.php?tab=annonces&ok=' . ($r['pending'] ? 'pending' : 'saved'));
        exit;
    }
    $error = $r['error'];
}

$state = product_edit_states($db, $me)[$id] ?? null;
// Le formulaire montre la demande en attente (ou refusée), sinon l'annonce en ligne.
$view = $state ?: $product;
$cats = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$val = fn($k) => h($_POST[$k] ?? $view[$k]);
$description = $_POST['description'] ?? html_entity_decode((string) $view['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
$category = (int) ($_POST['category_id'] ?? $view['category_id']);

shell_header('Modifier l’annonce');
if ($error) echo '<p class="note err">' . h($error) . '</p>';
if ($state && $state['status'] === 'pending') echo '<p class="note">Modifications en attente de validation par l’équipe. L’annonce en ligne n’a pas encore changé.</p>';
if ($state && $state['status'] === 'rejected') echo '<p class="note err">Modifications refusées' . ($state['reason'] !== '' ? ' : ' . h($state['reason']) : '') . '. Corrigez puis renvoyez.</p>';
?>
<form class="card" method="post" enctype="multipart/form-data" action="modifier.php?id=<?= $id ?>"><?= csrf_field() ?>
  <label>Titre<input name="name" maxlength="150" required value="<?= $val('name') ?>"></label>
  <div class="two"><label>Prix (DA)<input type="number" name="price" min="1" step="0.01" required value="<?= $val('price') ?>"></label>
  <label>Quantité (appliquée tout de suite)<input type="number" name="quantity" min="0" max="999" required value="<?= h($_POST['quantity'] ?? $product['quantity']) ?>"></label></div>
  <input type="hidden" name="quantity_before" value="<?= (int) $product['quantity'] ?>">
  <label>Catégorie<select name="category_id" required><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $category ? ' selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select></label>
  <label>Description<textarea name="description" rows="5" required><?= h($description) ?></textarea></label>
  <?php foreach (['photo' => 'Photo principale', 'photo1' => 'Photo 2', 'photo2' => 'Photo 3'] as $slot => $label): ?>
    <label><?= $label ?>
      <?php if (!empty($view[$slot])): ?><img src="images/items/<?= h(rawurlencode($view[$slot])) ?>" alt="" style="display:block;width:110px;height:110px;object-fit:cover;border-radius:10px;margin-top:6px"><?php endif; ?>
      <input type="file" name="<?= $slot ?>" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <?php if ($slot !== 'photo' && !empty($view[$slot])): ?><label style="font-weight:400"><input type="checkbox" name="remove_<?= $slot ?>" value="1" style="display:inline;width:auto"> Retirer cette photo</label><?php endif; ?>
  <?php endforeach; ?>
  <button>Envoyer les modifications</button>
</form>
<form class="card" method="post" action="modifier.php?id=<?= $id ?>" onsubmit="return confirm('Supprimer cette annonce ?')"><?= csrf_field() ?>
  <input type="hidden" name="action" value="delete"><button style="background:#c8372d;color:#fff">Supprimer l’annonce</button>
</form>
<?php shell_footer(); ?>
