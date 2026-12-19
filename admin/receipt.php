<?php
include 'includes/session.php';
require_once 'includes/layout.php';

$file = basename((string)val('SELECT receipt FROM wallet_transactions WHERE id = ?', [(int)($_GET['id'] ?? 0)]));
$path = __DIR__ . '/../uploads/receipts/' . $file;
if ($file === '' || !is_file($path) || !($info = getimagesize($path))) { http_response_code(404); exit('Reçu introuvable.'); }
header('Content-Type: ' . $info['mime']);
header('X-Content-Type-Options: nosniff');
readfile($path);
