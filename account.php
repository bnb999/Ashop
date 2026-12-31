<?php
/**
 * Compte unique : acheteur, vendeur, ou les deux. Achats, annonces, ventes, portefeuille et profil.
 */
require __DIR__ . '/includes/shell.php';
require __DIR__ . '/includes/wallet.php';
require __DIR__ . '/includes/images.php';
require_once __DIR__ . '/includes/email_gate.php';
require __DIR__ . '/includes/profile.php';
require __DIR__ . '/includes/product_edit.php';
email_gate_handle($db);

$me = (int) $_SESSION['id'];
$q = $db->prepare('SELECT type, username, firstname, lastname, email, photo FROM users WHERE id = ?');
$q->execute([$me]);
$acc = $q->fetch(PDO::FETCH_ASSOC) ?: [];
$type = (int) ($acc['type'] ?? 0);
if ($type === 1) { header('Location: admin/admin.php'); exit; }
if (!in_array($type, [2, 3, 4], true)) { header('Location: index.php'); exit; }

$tabs = [
    'apercu' => 'Aperçu',
    'achats' => 'Mes achats',
    'annonces' => 'Mes annonces',
    'ventes' => 'Mes ventes',
    'portefeuille' => 'Portefeuille',
    'profil' => 'Profil',
];
// Un seul compte pour tout : chaque membre peut acheter et vendre.
$allowed = array_keys($tabs);
$tab = in_array($_GET['tab'] ?? '', $allowed, true) ? $_GET['tab'] : 'apercu';
$error = '';
$ok = (string) ($_GET['ok'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $tab = 'profil';
    if (($_POST['action'] ?? '') === 'info') {
        $in = $_POST;
        if (trim($_POST['number'] ?? '') !== '') $in['phone'] = phone_e164($_POST['dial'] ?? '', $_POST['number']) ?? 'invalide';
        $r = profile_update($db, $me, $in);
        if ($r['error'] === '') {
            if ($r['email_changed']) $_SESSION['email'] = strtolower(trim($_POST['email']));
            header('Location: account.php?tab=profil&ok=info');
            exit;
        }
        $error = $r['error'];
    } else {
        $photo = square_image($_FILES['photo'] ?? [], __DIR__ . '/uploads/avatars', 400);
        if ($photo) {
            $db->prepare('UPDATE users SET photo = ? WHERE id = ?')->execute([$photo, $me]);
            header('Location: account.php?tab=profil&ok=1');
            exit;
        }
        $error = 'Photo invalide : JPG, PNG, WEBP ou GIF, 5 Mo maximum.';
    }
}

$statusLabel = [1 => 'En attente', 2 => 'Échouée', 3 => 'Remboursée', 4 => 'Terminée'];
$money = fn($v) => number_format((float) $v, 0, ',', ' ') . ' DA';
$balance = wallet_balance($db, $me);
$pending = wallet_pending_balance($db, $me);

$counts = [
    'ads' => (int) $db->query("SELECT COUNT(*) FROM products WHERE owner_id = $me")->fetchColumn(),
    'purchases' => (int) $db->query("SELECT COUNT(*) FROM placed_orders WHERE buyer_id = $me")->fetchColumn(),
    'sales' => (int) $db->query("SELECT COUNT(DISTINCT oi.order_id) FROM orders_items oi JOIN products p ON p.id = oi.product_id WHERE p.owner_id = $me")->fetchColumn(),
];

$purchases = $db->query("SELECT order_id, order_date, order_status, subtotal_amount, currency FROM placed_orders WHERE buyer_id = $me ORDER BY order_id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$edits = product_edit_states($db, $me);
$ads = $db->query("SELECT id, name, slug, price, quantity, photo FROM products WHERE owner_id = $me ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$sales = $db->query("SELECT po.order_id, po.order_date, po.order_status, po.payment_method, p.name, oi.quantity, COALESCE(oi.unit_price, p.price) price FROM orders_items oi JOIN products p ON p.id = oi.product_id JOIN placed_orders po ON po.order_id = oi.order_id WHERE p.owner_id = $me ORDER BY po.order_id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$transactions = $db->query("SELECT kind, amount, method, status, created_at FROM wallet_transactions WHERE user_id = $me ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

$role = 'Acheteur et vendeur';
$name = trim(($acc['firstname'] ?? '') . ' ' . ($acc['lastname'] ?? '')) ?: ($acc['username'] ?? '');
$avatar = !empty($acc['photo']) ? 'uploads/avatars/' . rawurlencode($acc['photo']) : '';

shell_header('Mon compte');
// Pas de fenêtre bloquante sur le profil : on doit pouvoir corriger un e-mail mal saisi.
if ($tab !== 'profil') email_gate_render($db);
?>
<style>
.acc-head { display:flex; align-items:center; gap:16px; margin-bottom:16px; flex-wrap:wrap; }
.avatar { width:72px; height:72px; border-radius:50%; background:#ffc400; display:flex; align-items:center; justify-content:center; overflow:hidden; font-weight:700; font-size:26px; color:#0e0e10; flex:none; }
.avatar img { width:100%; height:100%; object-fit:cover; }
.role { color:#6b6b75; font-size:14px; }
.acc-tabs { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 20px; }
.acc-tabs a { padding:8px 14px; border-radius:20px; background:#1f1f24; color:#fff; text-decoration:none; font-size:14px; }
.acc-tabs a.on { background:#ffc400; color:#0e0e10; font-weight:700; }
.kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:16px; }
.kpi { background:#fff; border:1px solid #e7e4dc; border-radius:10px; padding:16px; }
.kpi b { display:block; font-size:24px; }
.kpi span { color:#6b6b75; font-size:13px; }
.acc-table { width:100%; border-collapse:collapse; background:#fff; }
.acc-table th, .acc-table td { text-align:left; padding:10px; border-bottom:1px solid #e7e4dc; font-size:14px; vertical-align:middle; }
.acc-table img { width:56px; height:56px; object-fit:cover; border-radius:8px; }
.table-wrap { overflow-x:auto; }
.btn { display:inline-block; background:#ffc400; color:#0e0e10; padding:10px 16px; border-radius:8px; font-weight:700; text-decoration:none; border:0; cursor:pointer; }
.btn.dark { background:#0e0e10; color:#ffc400; }
.note { padding:10px 14px; border-radius:8px; margin:0 0 14px; }
.note.ok { background:#e8f7ee; color:#1e8e4e; }
.note.err { background:#fde9e7; color:#c8372d; }
.empty { color:#6b6b75; padding:16px 0; }
</style>

<div class="acc-head">
  <div class="avatar"><?php if ($avatar): ?><img src="<?= h($avatar) ?>" alt=""><?php else: ?><?= h(mb_strtoupper(mb_substr($name ?: 'A', 0, 1))) ?><?php endif; ?></div>
  <div>
    <div><b><?= h($name) ?></b></div>
    <div class="role"><?= h($role) ?> · <?= h($acc['email'] ?? '') ?></div>
  </div>
</div>

<nav class="acc-tabs">
  <?php foreach ($allowed as $t): ?>
    <a href="account.php?tab=<?= h($t) ?>" class="<?= $t === $tab ? 'on' : '' ?>"><?= h($tabs[$t]) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'apercu'): ?>
  <div class="kpis">
    <div class="kpi"><b><?= $money($balance) ?></b><span>Solde du portefeuille</span></div>
    <div class="kpi"><b><?= $counts['ads'] ?></b><span>Annonces</span></div>
    <div class="kpi"><b><?= $counts['sales'] ?></b><span>Commandes reçues</span></div>
    <div class="kpi"><b><?= $counts['purchases'] ?></b><span>Achats</span></div>
  </div>
  <p>
    <a class="btn" href="vendre.php">Vendre un article</a> <a class="btn" href="index.php">Acheter</a>
    <a class="btn dark" href="wallet.php">Déposer ou retirer</a>
  </p>

<?php elseif ($tab === 'achats'): ?>
  <div class="table-wrap"><table class="acc-table">
    <thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Montant</th></tr></thead>
    <tbody>
    <?php foreach ($purchases as $o): ?>
      <tr><td>#<?= (int) $o['order_id'] ?></td><td><?= h(substr($o['order_date'], 0, 16)) ?></td>
          <td><?= h($statusLabel[(int) $o['order_status']] ?? '-') ?></td><td><?= $money($o['subtotal_amount']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$purchases): ?><tr><td colspan="4" class="empty">Vous n'avez pas encore fait d'achat.</td></tr><?php endif; ?>
    </tbody>
  </table></div>

<?php elseif ($tab === 'annonces'): ?>
  <?php $messages = ['pending' => 'Modifications envoyées : en attente de validation par l’équipe.', 'saved' => 'Annonce enregistrée.', 'deleted' => 'Annonce supprimée.', 'withdrawn' => 'Annonce déjà commandée : elle est retirée de la vente (stock 0).']; ?>
  <?php if (isset($messages[$ok])): ?><p class="note ok"><?= h($messages[$ok]) ?></p><?php endif; ?>
  <p><a class="btn" href="vendre.php">Nouvelle annonce</a></p>
  <div class="table-wrap"><table class="acc-table">
    <thead><tr><th>Photo</th><th>Annonce</th><th>Prix</th><th>Quantité</th><th>État</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($ads as $a): ?>
      <tr>
        <td><?php if (!empty($a['photo'])): ?><img src="images/items/<?= h(rawurlencode($a['photo'])) ?>" alt=""><?php endif; ?></td>
        <td><?= h($a['name']) ?></td><td><?= $money($a['price']) ?></td><td><?= (int) $a['quantity'] ?></td>
        <td><?= ['pending' => 'Modification en attente', 'rejected' => 'Modification refusée'][$edits[$a['id']]['status'] ?? ''] ?? 'En ligne' ?></td>
        <td><a href="modifier.php?id=<?= (int) $a['id'] ?>">Modifier</a> · <a href="product.php?product=<?= h(rawurlencode($a['slug'])) ?>">Voir</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$ads): ?><tr><td colspan="6" class="empty">Aucune annonce pour l'instant.</td></tr><?php endif; ?>
    </tbody>
  </table></div>

<?php elseif ($tab === 'ventes'): ?>
  <p><a class="btn" href="edit.php?post_type=order">Gérer les commandes</a> <a class="btn" href="edit.php?post_type=review">Avis reçus</a></p>
  <div class="table-wrap"><table class="acc-table">
    <thead><tr><th>Commande</th><th>Date</th><th>Article</th><th>Qté</th><th>Montant</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($sales as $s): ?>
      <tr><td>#<?= (int) $s['order_id'] ?></td><td><?= h(substr($s['order_date'], 0, 16)) ?></td><td><?= h($s['name']) ?></td>
          <td><?= (int) $s['quantity'] ?></td><td><?= $money((float) $s['price'] * (int) $s['quantity']) ?></td>
          <td><?= h($statusLabel[(int) $s['order_status']] ?? '-') ?><?= $s['payment_method'] === 'wallet' ? ' · payée par portefeuille' : '' ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$sales): ?><tr><td colspan="6" class="empty">Aucune vente pour l'instant.</td></tr><?php endif; ?>
    </tbody>
  </table></div>

<?php elseif ($tab === 'portefeuille'): ?>
  <div class="kpis"><div class="kpi"><b><?= $money($balance) ?></b><span>Solde disponible</span></div>
    <div class="kpi"><b><?= $money($pending) ?></b><span>En attente de livraison</span></div></div>
  <p><a class="btn" href="wallet.php">Déposer ou retirer</a></p>
  <div class="table-wrap"><table class="acc-table">
    <thead><tr><th>Opération</th><th>Montant</th><th>Moyen</th><th>Statut</th><th>Date</th></tr></thead>
    <tbody>
    <?php foreach ($transactions as $t): ?>
      <tr><td><?= h(['deposit' => 'Dépôt', 'withdraw' => 'Retrait', 'purchase' => 'Achat', 'sale' => 'Vente'][$t['kind']] ?? $t['kind']) ?></td><td><?= $money($t['amount']) ?></td><td><?= h($t['method']) ?></td>
          <td><?= h($t['status']) ?></td><td><?= h(substr($t['created_at'], 0, 16)) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$transactions): ?><tr><td colspan="5" class="empty">Aucune opération pour l'instant.</td></tr><?php endif; ?>
    </tbody>
  </table></div>

<?php else: ?>
  <?php if ($ok !== ''): ?><p class="note ok"><?= $ok === 'info' ? 'Informations enregistrées.' : 'Photo mise à jour.' ?></p><?php endif; ?>
  <?php if ($error): ?><p class="note err"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="account.php?tab=profil" enctype="multipart/form-data" class="acc-head">
    <?= csrf_field() ?>
    <div class="avatar"><?php if ($avatar): ?><img src="<?= h($avatar) ?>" alt=""><?php else: ?><?= h(mb_strtoupper(mb_substr($name ?: 'A', 0, 1))) ?><?php endif; ?></div>
    <div>
      <p><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" required></p>
      <button class="btn" type="submit">Changer la photo</button>
    </div>
  </form>
  <?php
    $q = $db->prepare('SELECT firstname, lastname, email, email_verified, contact_info, address, address2, city, postal, wilaya_code FROM users WHERE id = ?');
    $q->execute([$me]);
    $info = $q->fetch(PDO::FETCH_ASSOC);
    // Après une erreur, on garde ce que la personne a saisi.
    $val = fn($k) => h($_POST[$k] ?? $info[$k] ?? '');
    [$dial, $number] = profile_split_phone($info['contact_info']);
    $wilaya = str_pad((string) ($_POST['wilaya'] ?? $info['wilaya_code']), 2, '0', STR_PAD_LEFT);
  ?>
  <p>Identifiant : <b><?= h($acc['username'] ?? '') ?></b>
    <?php if (!(int) $info['email_verified']): ?> · <a href="account.php">E-mail à vérifier</a><?php endif; ?></p>
  <form class="card" method="post" action="account.php?tab=profil"><?= csrf_field() ?><input type="hidden" name="action" value="info">
    <div class="two"><label>Prénom<input name="firstname" maxlength="80" required value="<?= $val('firstname') ?>"></label>
    <label>Nom<input name="lastname" maxlength="80" required value="<?= $val('lastname') ?>"></label></div>
    <label>Adresse e-mail<input type="email" name="email" maxlength="190" required value="<?= $val('email') ?>"></label>
    <label>Téléphone</label><?= str_replace(' required', '', render_phone_field($_POST['dial'] ?? $dial, $_POST['number'] ?? $number)) ?>
    <label style="margin-top:12px">Adresse<input name="address" maxlength="200" value="<?= $val('address') ?>"></label>
    <label>Complément d’adresse<input name="address2" maxlength="200" value="<?= $val('address2') ?>"></label>
    <div class="two"><label>Commune / ville<input name="city" maxlength="100" value="<?= $val('city') ?>"></label>
    <label>Code postal<input name="postal" maxlength="20" inputmode="numeric" value="<?= $val('postal') ?>"></label></div>
    <label>Wilaya<select name="wilaya"><option value="">—</option>
      <?php foreach (require __DIR__ . '/includes/algeria_wilayas.php' as $code => $label): $code = str_pad((string) $code, 2, '0', STR_PAD_LEFT); ?>
        <option value="<?= h($code) ?>"<?= $code === $wilaya ? ' selected' : '' ?>><?= h($code . ' - ' . $label) ?></option>
      <?php endforeach; ?></select></label>
    <label>Mot de passe actuel (seulement pour changer l’e-mail ou le téléphone)<input type="password" name="current_password" autocomplete="current-password"></label>
    <button class="btn" type="submit">Enregistrer</button>
  </form>
<?php endif; ?>

<?php shell_footer(); ?>
