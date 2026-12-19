<?php
include 'includes/session.php';
require_once __DIR__ . '/includes/otp.php';

$uid = (int)($_SESSION['verify_uid'] ?? 0);
if (!$uid) { header('Location: login.php'); exit; }
$q = $db->prepare('SELECT id, email, contact_info, email_verified, phone_verified FROM users WHERE id = ?');
$q->execute([$uid]);
$u = $q->fetch(PDO::FETCH_ASSOC);
if (!$u) { unset($_SESSION['verify_uid']); header('Location: login.php'); exit; }

if ((int)$u['email_verified'] === 1 && (!otp_config()['phone_required'] || (int)$u['phone_verified'] === 1)) {
    unset($_SESSION['verify_uid']);
    header('Location: login.php?verified=1');
    exit;
}
$channel = (int)$u['email_verified'] === 1 ? 'phone' : 'email';
$target = $channel === 'email' ? $u['email'] : $u['contact_info'];
$cfg = otp_config();
$flash = $_SESSION['otp_flash'] ?? null;
unset($_SESSION['otp_flash']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(otp_csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Demande invalide. Rechargez la page.'); }
    $action = $_POST['action'] ?? '';

    if ($action === 'phone' && $channel === 'phone') {
        // Correction du numéro avant la vérification SMS (ne doit pas appartenir à un autre compte vérifié).
        $new = phone_e164($_POST['dial'] ?? '', $_POST['number'] ?? '');
        $taken = $new && (function () use ($db, $new, $uid) {
            $c = $db->prepare('SELECT COUNT(*) FROM users WHERE contact_info = ? AND phone_verified = 1 AND id <> ?');
            $c->execute([$new, $uid]); return (int)$c->fetchColumn() > 0;
        })();
        if (!$new) $error = 'Numéro invalide.';
        elseif ($taken) $error = 'Ce numéro est déjà utilisé par un autre compte.';
        else {
            $db->prepare('UPDATE users SET contact_info = ? WHERE id = ?')->execute([$new, $uid]);
            $u['contact_info'] = $new; $target = $new;
            $r = otp_issue($db, $uid, 'phone', $new);
            if ($r['ok']) { $_SESSION['otp_flash'] = ['ok' => 'Code envoyé par SMS.', 'dev' => $r['dev']]; header('Location: verify.php'); exit; }
            $error = $r['error'];
        }
    } elseif ($action === 'send') {
        $r = otp_issue($db, $uid, $channel, $target);
        if ($r['ok']) { $_SESSION['otp_flash'] = ['ok' => 'Nouveau code envoyé.', 'dev' => $r['dev']]; header('Location: verify.php'); exit; }
        $error = $r['error'];
    } elseif ($action === 'code') {
        if (otp_verify($db, $uid, $channel, $_POST['code'] ?? '')) {
            if ($channel === 'email' && !otp_config()['phone_required']) {
                unset($_SESSION['verify_uid']);
                header('Location: login.php?verified=1'); exit;
            }
            if ($channel === 'email') {
                // E-mail validé : le SMS part tout de suite.
                $r = otp_issue($db, $uid, 'phone', $u['contact_info']);
                $_SESSION['otp_flash'] = ['ok' => 'E-mail vérifié. Code envoyé par SMS.', 'dev' => $r['dev'], 'error' => $r['ok'] ? '' : $r['error']];
            } else {
                $_SESSION['otp_flash'] = ['ok' => 'Téléphone vérifié. Votre compte est activé.'];
            }
            header('Location: verify.php'); exit;
        }
        $error = 'Code incorrect ou expiré. Vous pouvez demander un nouveau code.';
    }
}
if (!$flash && $error === '') {
    // Première visite : le premier code part automatiquement s'il n'y en a pas encore.
    $c = $db->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id = ? AND channel = ?');
    $c->execute([$uid, $channel]);
    if (!(int)$c->fetchColumn()) {
        $r = otp_issue($db, $uid, $channel, $target);
        if (!$r['ok']) $error = $r['error'];
        $flash = ['dev' => $r['dev'] ?? null];
    }
}
$title = $channel === 'email' ? 'Vérifiez votre e-mail' : 'Vérifiez votre téléphone';
$csrf = otp_csrf();
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= h($title) ?></title>
<link rel="icon" href="images/favicon.png"><link rel="stylesheet" href="css/app.css"></head>
<body>
<header><a href="index.php"><img src="images/Logo-header.png" alt="Logo"></a></header>
<main>
  <h1><?= h($title) ?></h1>
  <p class="note">Étape <?= $channel === 'email' ? '1 sur 2' : '2 sur 2' ?> — code envoyé à <b><?= h($channel === 'email' ? $u['email'] : $u['contact_info']) ?></b></p>
  <?php if (!empty($flash['ok'])): ?><p class="note ok"><?= h($flash['ok']) ?></p><?php endif; ?>
  <?php if (!empty($flash['error'])): ?><p class="note err"><?= h($flash['error']) ?></p><?php endif; ?>
  <?php if (!empty($flash['dev'])): ?><p class="note"><b>Mode test (localhost) :</b> votre code est <b style="font-size:22px;letter-spacing:4px"><?= h($flash['dev']) ?></b></p><?php endif; ?>
  <?php if ($error): ?><p class="note err"><?= h($error) ?></p><?php endif; ?>

  <form class="card" method="post" action="verify.php" autocomplete="one-time-code">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="code">
    <label>Code à 6 chiffres
      <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus style="font-size:22px;letter-spacing:6px;text-align:center"></label>
    <button>Valider</button>
  </form>

  <form class="card" method="post" action="verify.php">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="send">
    <p>Vous n’avez rien reçu ? Attendez 1 minute, puis demandez un nouveau code.</p>
    <button type="submit" style="background:#0d0d0f;color:#ffc400">Renvoyer le code</button>
  </form>

  <?php if ($channel === 'phone'): ?>
  <form class="card" method="post" action="verify.php">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="phone">
    <h2 style="font-size:17px">Mauvais numéro ?</h2>
    <label>Téléphone<?= render_phone_field('213', '') ?></label>
    <button>Corriger et envoyer le code</button>
  </form>
  <?php endif; ?>
  <p><a href="logout.php">Se déconnecter</a></p>
</main>
</body>
</html>
