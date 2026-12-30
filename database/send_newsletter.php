<?php
/** À lancer une fois par jour (Planificateur de tâches ou cron) : php database/send_newsletter.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/newsletter.php';
$cfg = require __DIR__ . '/../config/db.php';
$db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
echo newsletter_send_new($db) . " e-mail(s) envoyé(s).\n";
