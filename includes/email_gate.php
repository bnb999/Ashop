<?php
/**
 * Fenêtre bloquante sur l'accueil tant que l'e-mail n'est pas vérifié.
 * email_gate_handle() traite le code / le renvoi AVANT l'affichage ;
 * email_gate_render() affiche la fenêtre dans le <body>.
 */
require_once __DIR__ . '/otp.php';

function email_gate_pending(PDO $db, $uid)
{
    $q = $db->prepare('SELECT email, email_verified FROM users WHERE id = ?');
    $q->execute([(int) $uid]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if (!$row || (int) $row['email_verified'] === 1) return null;
    return $row['email'];
}

function email_gate_handle(PDO $db)
{
    $uid = (int) ($_SESSION['id'] ?? 0);
    if (!$uid || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['email_gate'])) return;
    if (!hash_equals(otp_csrf(), (string) ($_POST['csrf'] ?? ''))) return;
    $email = email_gate_pending($db, $uid);
    if ($email === null) return;

    if ($_POST['email_gate'] === 'code') {
        if (otp_verify($db, $uid, 'email', $_POST['code'] ?? '')) {
            $_SESSION['gate_flash'] = ['ok' => 'E-mail vérifié. Merci !'];
        } else {
            $_SESSION['gate_error'] = 'Code incorrect ou expiré. Vous pouvez demander un nouveau code.';
        }
    } elseif ($_POST['email_gate'] === 'send') {
        $r = otp_issue($db, $uid, 'email', $email);
        if ($r['ok']) $_SESSION['gate_flash'] = ['ok' => 'Nouveau code envoyé.', 'dev' => $r['dev']];
        else $_SESSION['gate_error'] = $r['error'];
    }
    header("Location: " . $_SERVER["REQUEST_URI"]);
    exit;
}

function email_gate_render(PDO $db)
{
    $uid = (int) ($_SESSION['id'] ?? 0);
    if (!$uid) return;
    $email = email_gate_pending($db, $uid);
    if ($email === null) return;

    $flash = $_SESSION['gate_flash'] ?? null;
    $error = $_SESSION['gate_error'] ?? '';
    unset($_SESSION['gate_flash'], $_SESSION['gate_error']);

    // Première fois : le code part tout seul s'il n'y en a pas encore.
    if (!$flash && $error === '') {
        $c = $db->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id = ? AND channel = ?');
        $c->execute([$uid, 'email']);
        if (!(int) $c->fetchColumn()) {
            $r = otp_issue($db, $uid, 'email', $email);
            $flash = ['dev' => $r['dev']];
            if (!$r['ok']) $error = $r['error'];
        }
    }
    $csrf = otp_csrf();
    ?>
<div id="email-gate" role="dialog" aria-modal="true" style="position:fixed;inset:0;background:rgba(0,0,0,.78);z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px">
  <div style="background:#fff;color:#0d0d0f;max-width:420px;width:100%;border-radius:12px;padding:24px;border-top:6px solid #ffc400;box-sizing:border-box">
    <h2 style="margin:0 0 8px">Vérifiez votre e-mail</h2>
    <p style="margin:0 0 12px">Un code à 6 chiffres a été envoyé à <b><?= h($email) ?></b>. Saisissez-le pour continuer.</p>
    <?php if (!empty($flash['ok'])): ?><p style="color:#0a7a2f"><?= h($flash['ok']) ?></p><?php endif; ?>
    <?php if ($error): ?><p style="color:#b00020"><?= h($error) ?></p><?php endif; ?>
    <?php if (!empty($flash['dev'])): ?><p>Mode test (localhost) : votre code est <b style="font-size:22px;letter-spacing:4px"><?= h($flash['dev']) ?></b></p><?php endif; ?>
    <form method="post" action="" style="margin-bottom:12px">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="email_gate" value="code">
      <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" style="width:100%;font-size:22px;letter-spacing:6px;text-align:center;padding:8px;box-sizing:border-box;margin-bottom:8px">
      <button type="submit" style="width:100%;background:#ffc400;color:#0d0d0f;border:0;border-radius:8px;padding:12px;font-weight:bold;cursor:pointer">Valider</button>
    </form>
    <form method="post" action="">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="email_gate" value="send">
      <button type="submit" style="width:100%;background:#0d0d0f;color:#ffc400;border:0;border-radius:8px;padding:10px;cursor:pointer">Renvoyer le code</button>
    </form>
  </div>
</div>
<?php
}
