<?php
include 'includes/session.php';
require_once 'includes/layout.php';
require_once __DIR__ . '/../includes/product_edit.php';
product_edit_install(db());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $approve = ($_POST['action'] ?? '') === 'approve';
    if (product_edit_decide(db(), (int) ($_POST['id'] ?? 0), $approve, $_POST['reason'] ?? '')) flash('ok', $approve ? 'Modifications publiées.' : 'Modifications refusées.');
    else flash('err', 'Cette demande a été modifiée ou déjà traitée. Vérifiez la liste.');
    redirect('product_edits.php');
}

$list = rows("SELECT e.*, p.name old_name, p.description old_description, p.price old_price, p.category_id old_category_id,
    p.photo old_photo, p.photo1 old_photo1, p.photo2 old_photo2, u.firstname, u.lastname, u.email
    FROM product_edits e JOIN products p ON p.id = e.product_id LEFT JOIN users u ON u.id = e.user_id
    WHERE e.status = 'pending' ORDER BY e.created_at");
$cats = array_column(rows('SELECT id, name FROM category'), 'name', 'id');
$text = fn($s) => nl2br(h(html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$photos = function ($row, $prefix) {
    $out = '';
    foreach (['photo', 'photo1', 'photo2'] as $k) {
        if (!empty($row[$prefix . $k])) $out .= '<a href="../images/items/' . h(rawurlencode($row[$prefix . $k])) . '" target="_blank"><img class="thumb" src="../images/items/' . h(rawurlencode($row[$prefix . $k])) . '" alt=""></a> ';
    }
    return $out ?: '—';
};

admin_header('Modifications à valider', 'edits');
if (!$list) echo '<div class="card"><p>Aucune modification en attente.</p></div>';
foreach ($list as $e):
    $lines = [
        'Titre' => [h($e['old_name']), h($e['name']), $e['old_name'] !== $e['name']],
        'Prix' => [h(format_dzd($e['old_price'])), h(format_dzd($e['price'])), (float) $e['old_price'] !== (float) $e['price']],
        'Catégorie' => [h($cats[$e['old_category_id']] ?? '—'), h($cats[$e['category_id']] ?? '—'), (int) $e['old_category_id'] !== (int) $e['category_id']],
        'Description' => [$text($e['old_description']), $text($e['description']), $e['old_description'] !== $e['description']],
        'Photos' => [$photos($e, 'old_'), $photos($e, ''), [$e['old_photo'], $e['old_photo1'], $e['old_photo2']] != [$e['photo'], $e['photo1'], $e['photo2']]],
    ]; ?>
<div class="card">
  <p><b><?= h($e['old_name']) ?></b> — <?= h(trim($e['firstname'] . ' ' . $e['lastname'])) ?> (<?= h($e['email']) ?>) · <?= h($e['created_at']) ?></p>
  <div class="scroll"><table><thead><tr><th>Champ</th><th>En ligne</th><th>Demandé</th></tr></thead><tbody>
  <?php foreach ($lines as $label => [$old, $new, $changed]): if (!$changed) continue; ?>
    <tr><td><?= $label ?></td><td><?= $old ?></td><td><?= $new ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <form method="post" class="acts"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
    <input name="reason" maxlength="300" placeholder="Motif du refus (facultatif)">
    <button class="btn" name="action" value="approve">Publier</button><button class="btn red" name="action" value="reject">Refuser</button>
  </form>
</div>
<?php endforeach; admin_footer(); ?>
