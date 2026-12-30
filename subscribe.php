<?php
/** Inscription (POST email), confirmation (?confirm=...) et désabonnement (?stop=...). */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/newsletter.php';
newsletter_install($db);

$message = 'Demande invalide.';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $ip = hash('sha256', 'news|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $db->exec('CREATE TABLE IF NOT EXISTS api_login_attempts (ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (ip_hash, created_at)) DEFAULT CHARSET=utf8mb4');
    $q = $db->prepare('SELECT COUNT(*) FROM api_login_attempts WHERE ip_hash = ? AND created_at > NOW() - INTERVAL 1 HOUR');
    $q->execute([$ip]);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $message = 'Adresse e-mail invalide.';
    } elseif ((int) $q->fetchColumn() >= 5) {
        $message = 'Trop de demandes. Réessayez plus tard.';
    } else {
        $db->prepare('INSERT INTO api_login_attempts (ip_hash) VALUES (?)')->execute([$ip]);
        $q = $db->prepare('SELECT id, token, confirmed FROM signups WHERE signup_email_address = ? LIMIT 1');
        $q->execute([$email]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        $token = !empty($row['token']) ? $row['token'] : bin2hex(random_bytes(16));
        if (!$row) {
            $db->prepare('INSERT INTO signups (signup_email_address, signup_date, token) VALUES (?, NOW(), ?)')->execute([$email, $token]);
        } else {
            $db->prepare('UPDATE signups SET token = ? WHERE id = ?')->execute([$token, $row['id']]);
        }
        $message = 'Vérifiez votre boîte e-mail pour confirmer l’inscription.';
        if (empty($row['confirmed']) && !newsletter_mail($email, 'Confirmez votre inscription à Ashop',
            "Cliquez pour recevoir les nouveautés :\n" . newsletter_url('subscribe.php?confirm=' . $token)
            . "\n\nSi vous n'avez rien demandé, ignorez ce message.\n")) {
            $message = 'L’e-mail n’a pas pu être envoyé. Réessayez plus tard.';
        }
    }
} elseif (!empty($_GET['confirm'])) {
    $q = $db->prepare('SELECT id, confirmed FROM signups WHERE token = ?');
    $q->execute([(string) $_GET['confirm']]);
    if ($row = $q->fetch(PDO::FETCH_ASSOC)) {
        // Seules les annonces publiées après la confirmation seront envoyées.
        if (!$row['confirmed']) {
            $db->prepare('UPDATE signups SET confirmed = 1, last_product_id = (SELECT COALESCE(MAX(id), 0) FROM products) WHERE id = ?')->execute([$row['id']]);
        }
        $message = 'Inscription confirmée.';
    }
} elseif (!empty($_GET['stop'])) {
    $db->prepare('UPDATE signups SET confirmed = 0 WHERE token = ?')->execute([(string) $_GET['stop']]);
    $message = 'Vous êtes désabonné.';
}
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Newsletter</title><link rel="stylesheet" href="css/app.css"></head>
<body><main><h1>Newsletter</h1><p class="note"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><p><a href="index.php">Retour à la boutique</a></p></main></body></html>
