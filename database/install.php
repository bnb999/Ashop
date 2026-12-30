<?php
/** Crée ou complète la base depuis le terminal : php database/install.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/schema.php';
$cfg = require __DIR__ . '/../config/db.php';
$db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$errors = schema_repair($db);
echo $errors ? implode("\n", $errors) . "\n" : "Base à jour.\n";
exit($errors ? 1 : 0);
