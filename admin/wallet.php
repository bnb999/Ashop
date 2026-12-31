<?php
include 'includes/session.php';
require_once 'includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $new = ($_POST['action'] ?? '') === 'approve' ? 'approved' : 'rejected';
    // Seules les demandes encore en attente changent : pas de double validation.
    db()->prepare("UPDATE wallet_transactions SET status = ?, processed_at = NOW() WHERE id = ? AND status = 'pending' AND kind IN ('deposit','withdraw')")->execute([$new, (int)($_POST['id'] ?? 0)]);
    flash('ok', 'Demande traitée.');
    redirect('wallet.php');
}
$list = rows("SELECT t.*, u.firstname, u.lastname, u.email FROM wallet_transactions t LEFT JOIN users u ON u.id = t.user_id WHERE t.kind IN ('deposit','withdraw') ORDER BY t.status = 'pending' DESC, t.id DESC LIMIT 500");
$status = ['pending' => ['En attente', 'warn'], 'approved' => ['Validé', 'ok'], 'rejected' => ['Refusé', 'no']];
admin_header('Portefeuilles', 'wallet');
?>
<div class="card"><p>Vérifiez le virement sur votre compte <b>avant</b> de valider un dépôt. Effectuez le virement <b>avant</b> de valider un retrait.</p>
<div class="bar"><input type="search" placeholder="Rechercher" data-filter="#wallet"></div>
<div class="scroll"><table id="wallet"><thead><tr><th>Date</th><th>Utilisateur</th><th>Type</th><th>Montant</th><th>Moyen et référence</th><th>Reçu</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $t): ?><tr><td><?= h($t['created_at']) ?></td><td><?= h(trim($t['firstname'] . ' ' . $t['lastname'])) ?><br><small><?= h($t['email']) ?></small></td><td><?= $t['kind'] === 'deposit' ? 'Dépôt' : 'Retrait' ?></td><td><?= h(format_dzd($t['amount'])) ?></td><td><?= h($t['method'] . ' · ' . $t['reference']) ?></td>
<td><?php if ($t['receipt']): ?><a class="btn dark" target="_blank" href="receipt.php?id=<?= (int)$t['id'] ?>">Voir</a><?php endif; ?></td><td><span class="tag <?= $status[$t['status']][1] ?? '' ?>"><?= h($status[$t['status']][0] ?? $t['status']) ?></span></td>
<td><?php if ($t['status'] === 'pending'): ?><form method="post" class="acts" data-confirm="Confirmer ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn" name="action" value="approve">Valider</button><button class="btn red" name="action" value="reject">Refuser</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8">Aucune demande.</td></tr><?php endif; ?></tbody></table></div></div>
<?php admin_footer(); ?>
