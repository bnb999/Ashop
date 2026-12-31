<?php
require __DIR__ . '/includes/shell.php';
require __DIR__ . '/includes/wallet.php';
require __DIR__ . '/includes/images.php';
wallet_install($db);

$methods = ['CCP', 'BaridiMob', 'Virement bancaire'];
$error = ''; $ok = isset($_GET['ok']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $kind = $_POST['kind'] ?? '';
    $amount = round((float)str_replace(',', '.', $_POST['amount'] ?? '0'), 2);
    $method = $_POST['method'] ?? '';
    $ref = mb_substr(trim($_POST['reference'] ?? ''), 0, 100);
    if (!in_array($kind, ['deposit', 'withdraw'], true) || !in_array($method, $methods, true) || $amount < 500 || $amount > 500000 || $ref === '') {
        $error = 'Montant entre 500 et 500 000 DA, avec un moyen et une référence.';
    } else {
        $receipt = null;
        if ($kind === 'deposit') {
            $receipt = square_image($_FILES['receipt'] ?? [], __DIR__ . '/uploads/receipts', 1200);
            if (!$receipt) $error = 'Ajoutez la photo du reçu.';
        }
        if ($error === '') {
            $db->beginTransaction();
            // Verrou sur le compte : deux retraits simultanés ne peuvent pas dépasser le solde.
            $lock = $db->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $lock->execute([$me]);
            if ($kind === 'withdraw' && $amount > wallet_balance($db, $me)) {
                $db->rollBack();
                $error = 'Solde insuffisant.';
            } else {
                $db->prepare('INSERT INTO wallet_transactions (user_id, kind, amount, method, reference, receipt) VALUES (?,?,?,?,?,?)')
                   ->execute([$me, $kind, $amount, $method, $ref, $receipt]);
                $db->commit();
                header('Location: wallet.php?ok=1');
                exit;
            }
        }
    }
}
shell_header('Portefeuille');
if ($ok) echo '<p class="note ok">Demande envoyée. Elle sera vérifiée par l’équipe.</p>';
if ($error) echo '<p class="note err">' . h($error) . '</p>';
$list = $db->prepare('SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$list->execute([$me]);
$status = ['pending' => 'En attente', 'approved' => 'Validé', 'rejected' => 'Refusé'];
$options = ''; foreach ($methods as $m) $options .= '<option value="' . h($m) . '">' . h($m) . '</option>';
?>
<div class="card balance"><span>Solde disponible</span><strong><?= h(format_dzd(wallet_balance($db, $me))) ?></strong>
  <?php if ($pending = wallet_pending_balance($db, $me)): ?><span>En attente de livraison : <?= h(format_dzd($pending)) ?></span><?php endif; ?></div>
<div class="two">
  <form class="card" method="post" enctype="multipart/form-data"><h2>Ajouter de l’argent</h2><?= csrf_field() ?><input type="hidden" name="kind" value="deposit">
    <label>Montant (DA)<input type="number" name="amount" min="500" max="500000" required></label>
    <label>Moyen<select name="method"><?= $options ?></select></label>
    <label>Numéro du reçu<input name="reference" maxlength="100" required></label>
    <label>Photo du reçu<input type="file" name="receipt" accept="image/*" required></label><button>Envoyer la demande</button></form>
  <form class="card" method="post"><h2>Retirer de l’argent</h2><?= csrf_field() ?><input type="hidden" name="kind" value="withdraw">
    <label>Montant (DA)<input type="number" name="amount" min="500" max="500000" required></label>
    <label>Moyen<select name="method"><?= $options ?></select></label>
    <label>Votre RIP ou numéro CCP<input name="reference" maxlength="100" required></label><button>Demander le retrait</button></form>
</div>
<div class="card"><h2>Historique</h2><div class="scroll"><table><tr><th>Date</th><th>Type</th><th>Montant</th><th>Statut</th></tr>
<?php foreach ($list as $t): ?><tr><td><?= h($t['created_at']) ?></td><td><?= h(['deposit' => 'Dépôt', 'withdraw' => 'Retrait', 'purchase' => 'Achat', 'sale' => 'Vente'][$t['kind']] ?? $t['kind']) ?></td><td><?= h(format_dzd($t['amount'])) ?></td><td><?= h($status[$t['status']] ?? $t['status']) ?></td></tr><?php endforeach; ?>
</table></div></div>
<?php shell_footer(); ?>
