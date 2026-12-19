<?php
/**
 * Réglages de la vérification par code (e-mail et SMS).
 * En ligne : définissez OTP_SECRET, SMS_URL et SMS_TOKEN comme variables d'environnement,
 * et mettez 'dev_mode' => false.
 */
return [
    'app_name' => 'Ashop',
    'mail_from' => getenv('MAIL_FROM') ?: 'no-reply@ashop.local',
    // Mode test : affiche le code à l'écran, UNIQUEMENT quand le site est ouvert sur localhost.
    'dev_mode' => true,
    // Clé secrète qui protège les codes enregistrés en base.
    'secret' => getenv('OTP_SECRET') ?: 'changez-cette-cle-en-ligne',
    // Passerelle SMS : envoie un POST (to, message) avec Authorization: Bearer <token>.
    'sms_url' => getenv('SMS_URL') ?: '',
    'sms_token' => getenv('SMS_TOKEN') ?: '',
    'code_ttl_minutes' => 10,
    'max_attempts' => 5,
    'resend_seconds' => 60,
    'max_sends_per_hour' => 5,
];
