<?php
/**
 * Modification des informations du compte (nom, e-mail, téléphone, adresse).
 * Utilisé par le site (account.php) et par l'API (POST me).
 */
require_once __DIR__ . '/sanitize.php';
require_once __DIR__ . '/otp.php';
require_once __DIR__ . '/throttle.php';

/** Même hachage que le reste du site, pour vérifier le mot de passe actuel. */
function profile_password_hash($password)
{
    return sha1(@filter_var($password . '^%r8yuyg', FILTER_SANITIZE_STRING));
}

/** "+213550000000" ou "0550000000" -> +E.164, ou null si invalide. */
function profile_phone($phone)
{
    $phone = preg_replace('/[\s.\-()]/', '', (string) $phone);
    if (preg_match('/^0[1-9]\d{7,8}$/', $phone)) return '+213' . substr($phone, 1);
    return preg_match('/^\+[1-9]\d{7,14}$/', $phone) ? $phone : null;
}

/** Sépare un numéro enregistré en [indicatif, numéro national] pour préremplir le formulaire. */
function profile_split_phone($stored)
{
    $stored = preg_replace('/[^\d+]/', '', (string) $stored);
    if (($stored[0] ?? '') !== '+') return ['213', ltrim($stored, '0')];
    $codes = array_column(require __DIR__ . '/countries.php', 1);
    usort($codes, fn($a, $b) => strlen($b) - strlen($a));
    foreach ($codes as $code) {
        if (strpos($stored, '+' . $code) === 0) return [(string) $code, substr($stored, strlen($code) + 1)];
    }
    return ['213', substr($stored, 1)];
}

/**
 * Enregistre les champs présents dans $in (les absents ne changent pas).
 * Changer d'e-mail ou de numéro exige le mot de passe actuel et annule la vérification.
 * Retourne ['error' => texte ou '', 'email_changed' => bool].
 */
function profile_update(PDO $db, $uid, array $in)
{
    $fail = fn($msg) => ['error' => $msg, 'email_changed' => false];
    $s = $db->prepare('SELECT email, contact_info, password FROM users WHERE id = ?');
    $s->execute([(int) $uid]);
    $cur = $s->fetch(PDO::FETCH_ASSOC);
    if (!$cur) return $fail('Compte introuvable.');

    $set = [];
    $text = ['firstname' => 80, 'lastname' => 80, 'address' => 200, 'address2' => 200, 'city' => 100, 'postal' => 20];
    foreach ($text as $key => $max) {
        if (isset($in[$key])) $set[$key] = clean_label(mb_substr(trim((string) $in[$key]), 0, $max, 'UTF-8'));
    }
    if ((isset($set['firstname']) && $set['firstname'] === '') || (isset($set['lastname']) && $set['lastname'] === '')) {
        return $fail('Prénom et nom sont obligatoires.');
    }
    if (isset($in['wilaya']) && $in['wilaya'] !== '') {
        $wilayas = require __DIR__ . '/algeria_wilayas.php';
        $code = str_pad((string) $in['wilaya'], 2, '0', STR_PAD_LEFT);
        if (!isset($wilayas[$code])) return $fail('Wilaya invalide.');
        $set['wilaya_code'] = $set['state'] = $code;
    }

    $emailChanged = $phoneChanged = false;
    $email = strtolower(trim((string) ($in['email'] ?? '')));
    if ($email !== '' && strcasecmp($email, trim((string) $cur['email'])) !== 0) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return $fail('Adresse e-mail invalide.');
        $c = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $c->execute([$email, (int) $uid]);
        if ($c->fetchColumn()) return $fail('Cette adresse e-mail est déjà utilisée.');
        $set['email'] = $email;
        $set['email_verified'] = 0;
        $emailChanged = true;
    }
    $rawPhone = trim((string) ($in['phone'] ?? ''));
    if ($rawPhone !== '') {
        $phone = profile_phone($rawPhone);
        if ($phone === null) return $fail('Numéro de téléphone invalide.');
        if ($phone !== (profile_phone($cur['contact_info']) ?? $cur['contact_info'])) {
            $c = $db->prepare('SELECT COUNT(*) FROM users WHERE contact_info = ? AND phone_verified = 1 AND id <> ?');
            $c->execute([$phone, (int) $uid]);
            if ($c->fetchColumn()) return $fail('Ce numéro est déjà utilisé par un autre compte.');
            $set['contact_info'] = $phone;
            $set['phone_verified'] = 0;
            $phoneChanged = true;
        }
    }

    // Quelqu'un qui trouve une session ouverte ne doit pas pouvoir prendre le compte.
    if ($emailChanged || $phoneChanged) {
        if (login_blocked($db)) return $fail('Trop de tentatives. Réessayez dans 15 minutes.');
        if (!hash_equals((string) $cur['password'], profile_password_hash((string) ($in['current_password'] ?? '')))) {
            login_failed($db);
            return $fail('Pour changer l’e-mail ou le téléphone, saisissez votre mot de passe actuel.');
        }
    }
    if (!$set) return ['error' => '', 'email_changed' => false];

    $sql = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($set)));
    $db->prepare("UPDATE users SET $sql WHERE id = ?")->execute([...array_values($set), (int) $uid]);
    if ($emailChanged) {
        // Un code envoyé à l'ancienne adresse ne doit pas valider la nouvelle.
        $db->prepare("UPDATE otp_codes SET used_at = NOW() WHERE user_id = ? AND channel = 'email' AND used_at IS NULL")->execute([(int) $uid]);
        otp_issue($db, (int) $uid, 'email', $email);
    }
    return ['error' => '', 'email_changed' => $emailChanged];
}
