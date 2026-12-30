<?php
/**
 * Réglages de la vérification par code (e-mail et SMS).
 * - E-mail : copiez config/smtp.example.php en config/smtp.local.php (non versionné) et renseignez-le.
 * - Secret : généré automatiquement dans config/otp.secret.php (non versionné) si OTP_SECRET n'est pas défini.
 * - En ligne : définissez SMS_URL, SMS_TOKEN et mettez 'dev_mode' => false.
 */

$smtp = [
    'host' => getenv('SMTP_HOST') ?: '',
    'port' => (int) (getenv('SMTP_PORT') ?: 587),
    'secure' => getenv('SMTP_SECURE') ?: 'tls',
    'user' => getenv('SMTP_USER') ?: '',
    'pass' => getenv('SMTP_PASS') ?: '',
];
$local = __DIR__ . '/smtp.local.php';
if (is_file($local)) {
    $smtp = array_merge($smtp, require $local);
}

$secret = getenv('OTP_SECRET') ?: '';
if ($secret === '') {
    $secretFile = __DIR__ . '/otp.secret.php';
    if (!is_file($secretFile)) {
        @file_put_contents($secretFile, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n");
    }
    $secret = is_file($secretFile) ? (require $secretFile) : 'secret-de-secours-a-changer';
}

return [
    'app_name' => 'Ashop',
    // Adresse publique du site, utilisée dans les liens envoyés par e-mail.
    'site_url' => getenv('SITE_URL') ?: 'http://localhost/ashop',
    // Avec Gmail, l'expéditeur doit être l'adresse du compte.
    'mail_from' => getenv('MAIL_FROM') ?: ($smtp['user'] ?: 'no-reply@ashop.local'),
    'smtp' => $smtp,
    // Mode test : affiche le code à l'écran, UNIQUEMENT quand le site est ouvert sur localhost.
    // false = seule la vérification e-mail est exigée (téléphone facultatif)
    'phone_required' => false,
    'dev_mode' => true,
    // Clé secrète qui protège les codes enregistrés en base.
    'secret' => $secret,
    // Passerelle SMS : envoie un POST (to, message) avec Authorization: Bearer <token>.
    'sms_url' => getenv('SMS_URL') ?: '',
    'sms_token' => getenv('SMS_TOKEN') ?: '',
    'code_ttl_minutes' => 10,
    'max_attempts' => 5,
    'resend_seconds' => 60,
    'max_sends_per_hour' => 5,
];
