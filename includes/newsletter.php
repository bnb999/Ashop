<?php
/** Newsletter : inscription confirmée par e-mail, puis résumé des nouvelles annonces (table signups). */
require_once __DIR__ . '/smtp.php';

function newsletter_install(PDO $db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS signups (id INT AUTO_INCREMENT PRIMARY KEY,
        signup_email_address VARCHAR(190) NOT NULL, signup_date DATETIME DEFAULT CURRENT_TIMESTAMP) DEFAULT CHARSET=utf8mb4');
    $have = $db->query('SHOW COLUMNS FROM signups')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['token' => 'CHAR(32) DEFAULT NULL', 'confirmed' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'last_product_id' => 'INT NOT NULL DEFAULT 0', 'last_sent_at' => 'DATETIME DEFAULT NULL'] as $col => $type) {
        if (!in_array($col, $have, true)) $db->exec("ALTER TABLE signups ADD COLUMN `$col` $type");
    }
}

/** Adresse publique du site : jamais prise de la requête, pour que les liens ne soient pas détournables. */
function newsletter_url($path)
{
    $cfg = require __DIR__ . '/../config/otp.php';
    return rtrim($cfg['site_url'], '/') . '/' . $path;
}

function newsletter_mail($to, $subject, $text)
{
    $cfg = require __DIR__ . '/../config/otp.php';
    if ($cfg['smtp']['host'] === '') return false;
    return smtp_send_mail($cfg['smtp'], $cfg['mail_from'], $cfg['app_name'], $to, $subject, $text);
}

/** Envoie à chaque inscrit confirmé les annonces parues depuis son dernier message. */
function newsletter_send_new(PDO $db, $dailyLimit = 400)
{
    newsletter_install($db);
    // Gmail personnel limite les envois par jour : on garde une marge pour les codes de vérification.
    $used = (int) $db->query('SELECT COUNT(*) FROM signups WHERE last_sent_at > NOW() - INTERVAL 1 DAY')->fetchColumn();
    $max = max(0, (int) $dailyLimit - $used);
    $subs = $db->query("SELECT id, signup_email_address email, token, last_product_id FROM signups
        WHERE confirmed = 1 ORDER BY last_sent_at, id")->fetchAll(PDO::FETCH_ASSOC);
    $q = $db->prepare('SELECT id, name, price, slug FROM products WHERE id > ? AND quantity > 0 ORDER BY id DESC LIMIT 10');
    $sent = 0;
    foreach ($subs as $s) {
        if ($sent >= $max) break;
        $q->execute([(int) $s['last_product_id']]);
        $new = $q->fetchAll(PDO::FETCH_ASSOC);
        if (!$new) continue;
        $text = "Nouveautés sur Ashop :\n\n";
        foreach ($new as $p) {
            $text .= '- ' . $p['name'] . ' : ' . number_format((float) $p['price'], 0, ',', ' ') . " DA\n  "
                . newsletter_url('product.php?product=' . rawurlencode($p['slug'])) . "\n";
        }
        $text .= "\nSe désabonner : " . newsletter_url('subscribe.php?stop=' . $s['token']) . "\n";
        if (!newsletter_mail($s['email'], 'Nouveautés sur Ashop', $text)) continue;
        $db->prepare('UPDATE signups SET last_product_id = ?, last_sent_at = NOW() WHERE id = ?')->execute([(int) $new[0]['id'], (int) $s['id']]);
        $sent++;
    }
    return $sent;
}
