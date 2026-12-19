<?php
require __DIR__ . '/includes/shell.php';

$product = (int)($_REQUEST['product'] ?? 0);
$with = (int)($_REQUEST['with'] ?? 0);
$p = null;
if ($product) {
    $q = $db->prepare('SELECT id, name, owner_id FROM products WHERE id = ?');
    $q->execute([$product]);
    $p = $q->fetch(PDO::FETCH_ASSOC);
    if ($p && !$with) $with = (int)$p['owner_id'];
}
// On n'écrit qu'au vendeur de l'article, ou le vendeur répond à quelqu'un qui lui a écrit.
$allowed = false;
if ($p && $with && $with !== $me) {
    if ($with === (int)$p['owner_id']) $allowed = true;
    elseif ((int)$p['owner_id'] === $me) {
        $q = $db->prepare('SELECT COUNT(*) FROM chat_messages WHERE product_id = ? AND sender_id = ? AND receiver_id = ?');
        $q->execute([$product, $with, $me]);
        $allowed = $q->fetchColumn() > 0;
    }
}
if ($allowed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $body = mb_substr(trim($_POST['body'] ?? ''), 0, 1000);
    if ($body !== '') $db->prepare('INSERT INTO chat_messages (product_id, sender_id, receiver_id, body) VALUES (?,?,?,?)')->execute([$product, $me, $with, $body]);
    header("Location: chat.php?product=$product&with=$with");
    exit;
}
function bubbles(PDO $db, $product, $me, $with)
{
    $db->prepare('UPDATE chat_messages SET read_at = NOW() WHERE product_id = ? AND sender_id = ? AND receiver_id = ? AND read_at IS NULL')->execute([$product, $with, $me]);
    $q = $db->prepare('SELECT sender_id, body FROM chat_messages WHERE product_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) ORDER BY id LIMIT 500');
    $q->execute([$product, $me, $with, $with, $me]);
    $out = '';
    // data-raw : le texte des utilisateurs n'est jamais traduit.
    foreach ($q as $m) $out .= '<p data-raw' . ((int)$m['sender_id'] === $me ? ' class="mine"' : '') . '>' . h($m['body']) . '</p>';
    return $out;
}
if ($allowed && isset($_GET['poll'])) { echo bubbles($db, $product, $me, $with); exit; }

shell_header('Messages');
$q = $db->prepare('SELECT m.product_id, IF(m.sender_id = :a, m.receiver_id, m.sender_id) other, p.name, u.firstname, u.lastname,
        SUM(m.receiver_id = :b AND m.read_at IS NULL) unread, MAX(m.id) last
    FROM chat_messages m LEFT JOIN products p ON p.id = m.product_id LEFT JOIN users u ON u.id = IF(m.sender_id = :c, m.receiver_id, m.sender_id)
    WHERE m.sender_id = :d OR m.receiver_id = :e GROUP BY m.product_id, other, p.name, u.firstname, u.lastname ORDER BY last DESC');
$q->execute(['a' => $me, 'b' => $me, 'c' => $me, 'd' => $me, 'e' => $me]);
$threads = $q->fetchAll(PDO::FETCH_ASSOC);
if ($allowed): ?>
<div class="card"><h2><?= h($p['name']) ?></h2><div class="bubbles" id="bubbles"><?= bubbles($db, $product, $me, $with) ?></div>
<form class="send" method="post" action="chat.php?product=<?= $product ?>&amp;with=<?= $with ?>"><?= csrf_field() ?><input name="body" maxlength="1000" placeholder="Votre message" autocomplete="off" required><button>Envoyer</button></form></div>
<script>
var box = document.getElementById('bubbles'); box.scrollTop = box.scrollHeight;
setInterval(function () {
  fetch('chat.php?product=<?= $product ?>&with=<?= $with ?>&poll=1').then(function (r) { return r.text(); }).then(function (html) {
    if (html !== box.innerHTML) { box.innerHTML = html; box.scrollTop = box.scrollHeight; }
  });
}, 5000);
</script>
<?php endif; ?>
<div class="card threads"><h2>Conversations</h2>
<?php foreach ($threads as $t): ?><a class="<?= $t['product_id'] == $product && $t['other'] == $with ? 'on' : '' ?>" href="chat.php?product=<?= (int)$t['product_id'] ?>&amp;with=<?= (int)$t['other'] ?>"><b data-raw><?= h(trim($t['firstname'] . ' ' . $t['lastname'])) ?></b> · <span data-raw><?= h($t['name']) ?></span><?php if ($t['unread']): ?> (<?= (int)$t['unread'] ?>)<?php endif; ?></a><?php endforeach; ?>
<?php if (!$threads): ?><p>Aucune conversation. Ouvrez une annonce puis cliquez sur « Contacter le vendeur ».</p><?php endif; ?></div>
<?php shell_footer(); ?>
