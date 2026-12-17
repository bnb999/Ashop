<?php
include 'includes/session.php';
require_once 'includes/layout.php';

$ready = has_column('contact', 'id') && has_column('contact', 'is_read');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') db()->prepare('DELETE FROM contact WHERE id = ?')->execute([$id]);
    else db()->prepare('UPDATE contact SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    redirect('messages.php');
}
$list = columns('contact') ? rows('SELECT * FROM contact' . ($ready ? ' ORDER BY is_read, created_at DESC' : '')) : [];
admin_header('Messages', 'messages');
if (!$ready) echo '<div class="flash">Exécutez la migration <b>003</b> pour marquer les messages comme lus ou les supprimer.</div>';
?>
<div class="card">
  <div class="bar"><input type="search" placeholder="Rechercher" data-filter="#messages"></div>
  <div class="scroll"><table id="messages"><thead><tr><th>De</th><th>Sujet</th><th>Message</th><th>Date</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $m): ?><tr class="<?= $ready && !$m['is_read'] ? 'unread' : '' ?>"><td><?= h($m['name']) ?><br><small><?= h($m['email']) ?> · <?= h($m['phone']) ?></small></td><td><?= h($m['subject']) ?></td><td class="msg"><?= h($m['message']) ?></td><td><?= h($m['created_at'] ?? '') ?></td>
    <td><div class="acts"><a class="btn" href="mailto:<?= h($m['email']) ?>?subject=<?= h(rawurlencode('Re: ' . $m['subject'])) ?>">Répondre</a>
    <?php if ($ready): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn dark" name="action" value="read"><?= $m['is_read'] ? 'Non lu' : 'Lu' ?></button></form>
    <form method="post" data-confirm="Supprimer ce message ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn red" name="action" value="delete">Supprimer</button></form><?php endif; ?></div></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="5">Aucun message. Ils arrivent depuis la page Contact du site.</td></tr><?php endif; ?></tbody></table></div>
</div>
<?php admin_footer(); ?>
