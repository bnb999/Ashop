<?php
/** Vérification de l'e-mail et du téléphone par code à usage unique (OTP). */

if (!function_exists('h')) {
    function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

function otp_config() { static $c; return $c ??= require __DIR__ . '/../config/otp.php'; }

/** Mode test : le code n'est montré à l'écran que sur la machine locale. */
function otp_dev_visible()
{
    return !empty(otp_config()['dev_mode']) && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function otp_hash($code, $channel, $target)
{
    return hash_hmac('sha256', $channel . '|' . $target . '|' . $code, otp_config()['secret']);
}

/** Indicatif + numéro national -> +E.164 (ex. +213555123456), ou null si invalide. */
function phone_e164($dial, $national)
{
    $dial = preg_replace('/\D/', '', (string)$dial);
    $codes = array_column(require __DIR__ . '/countries.php', 1);
    if (!in_array($dial, $codes, true)) return null;
    $digits = preg_replace('/\D/', '', (string)$national);
    $digits = preg_replace('/^0+/', '', $digits);
    $total = strlen($dial) + strlen($digits);
    if (strlen($digits) < 6 || $total > 15) return null;
    return '+' . $dial . $digits;
}

/** Champ téléphone : liste de tous les indicatifs + zone de saisie du numéro. */
function render_phone_field($selected = '213', $value = '')
{
    $sel = preg_replace('/\D/', '', (string)$selected);
    $html = '<div style="display:flex;gap:8px"><select name="dial" data-native aria-label="Indicatif" style="max-width:170px">';
    foreach (require __DIR__ . '/countries.php' as [$name, $code]) {
        $html .= '<option value="' . h($code) . '"' . ($code === $sel ? ' selected' : '') . '>+' . h($code) . ' ' . h($name) . '</option>';
    }
    $html .= '</select><input name="number" type="tel" inputmode="numeric" placeholder="Numéro sans l’indicatif" value="' . h($value) . '" required style="flex:1"></div>';
    return $html;
}

function otp_csrf()
{
    if (empty($_SESSION['otp_csrf'])) $_SESSION['otp_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['otp_csrf'];
}

/** Crée un code, l'envoie et renvoie ['ok' => bool, 'error' => string, 'dev' => ?string]. */
function otp_issue(PDO $db, $uid, $channel, $target)
{
    $cfg = otp_config();
    if (!in_array($channel, ['email', 'phone'], true)) return ['ok' => false, 'error' => 'Canal invalide.', 'dev' => null];

    $q = $db->prepare('SELECT UNIX_TIMESTAMP() - UNIX_TIMESTAMP(MAX(created_at)) FROM otp_codes WHERE user_id = ? AND channel = ?');
    $q->execute([$uid, $channel]);
    $since = $q->fetchColumn();
    if ($since !== null && $since !== false && $since < $cfg['resend_seconds']) {
        return ['ok' => false, 'error' => 'Attendez ' . ($cfg['resend_seconds'] - (int)$since) . ' secondes avant de renvoyer le code.', 'dev' => null];
    }
    $q = $db->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id = ? AND channel = ? AND created_at > NOW() - INTERVAL 1 HOUR');
    $q->execute([$uid, $channel]);
    if ((int)$q->fetchColumn() >= $cfg['max_sends_per_hour']) {
        return ['ok' => false, 'error' => 'Trop de codes envoyés. Réessayez dans une heure.', 'dev' => null];
    }

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $db->prepare('UPDATE otp_codes SET used_at = NOW() WHERE user_id = ? AND channel = ? AND used_at IS NULL')->execute([$uid, $channel]);
    $db->prepare('INSERT INTO otp_codes (user_id, channel, target, code_hash, expires_at) VALUES (?,?,?,?, NOW() + INTERVAL ' . (int)$cfg['code_ttl_minutes'] . ' MINUTE)')
       ->execute([$uid, $channel, $target, otp_hash($code, $channel, $target)]);

    $sent = $channel === 'email' ? otp_send_email($target, $code) : otp_send_sms($target, $code);
    $dev = otp_dev_visible() ? $code : null;
    if (!$sent && !$dev) {
        return ['ok' => false, 'error' => $channel === 'email' ? 'Le code n’a pas pu être envoyé par e-mail. Réessayez plus tard.' : 'Le SMS n’a pas pu être envoyé. Vérifiez le numéro ou réessayez plus tard.', 'dev' => null];
    }
    return ['ok' => true, 'error' => '', 'dev' => $dev];
}

/** Vérifie le code saisi. Retourne true et marque le canal comme vérifié si le code est bon. */
function otp_verify(PDO $db, $uid, $channel, $input)
{
    $cfg = otp_config();
    $q = $db->prepare('SELECT id, target, code_hash, attempts FROM otp_codes WHERE user_id = ? AND channel = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
    $q->execute([$uid, $channel]);
    $row = $q->fetch(PDO::FETCH_ASSOC);
    if (!$row || (int)$row['attempts'] >= $cfg['max_attempts']) return false;

    $input = preg_replace('/\D/', '', (string)$input);
    if ($input !== '' && hash_equals($row['code_hash'], otp_hash($input, $channel, $row['target']))) {
        $db->prepare('UPDATE otp_codes SET used_at = NOW() WHERE id = ?')->execute([$row['id']]);
        $col = $channel === 'email' ? 'email_verified' : 'phone_verified';
        $db->prepare("UPDATE users SET $col = 1 WHERE id = ?")->execute([$uid]);
        return true;
    }
    $db->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
    return false;
}

function otp_send_email($to, $code)
{
    $cfg = otp_config();
    $subject = 'Code de vérification ' . $cfg['app_name'];
    $body = "Votre code de vérification : $code\n\nIl est valable " . $cfg['code_ttl_minutes'] . " minutes. Ne le partagez avec personne.\n";

    // SMTP (Gmail...) si configuré dans config/smtp.local.php
    if (!empty($cfg['smtp']['host'])) {
        require_once __DIR__ . '/smtp.php';
        $ok = smtp_send_mail($cfg['smtp'], $cfg['mail_from'], $cfg['app_name'], $to, $subject, $body);
        if (!$ok) {
            error_log('OTP e-mail : ' . $GLOBALS['smtp_last_error']);
        }
        return $ok;
    }

    // Repli : mail() de PHP (sendmail du serveur)
    $encoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = "From: {$cfg['app_name']} <{$cfg['mail_from']}>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, $encoded, $body, $headers);
}

function otp_send_sms($e164, $code)
{
    $cfg = otp_config();
    if ($cfg['sms_url'] === '') return false;
    $ch = curl_init($cfg['sms_url']);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ['to' => $e164, 'message' => "{$cfg['app_name']} : votre code est $code. Valable {$cfg['code_ttl_minutes']} min."],
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $cfg['sms_token']],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return $body !== false && $status >= 200 && $status < 300;
}

/** Message affiché sur la page de vérification à partir du résultat de otp_issue(). */
function otp_flash(array $r, $okText = 'Code envoyé par e-mail.')
{
    return ['ok' => $r['ok'] ? $okText : '', 'error' => $r['ok'] ? '' : $r['error'], 'dev' => $r['dev']];
}
