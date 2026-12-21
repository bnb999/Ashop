<?php
/** Mise en page des nouvelles pages (annonce, portefeuille, messages). Connexion obligatoire. */
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/marketplace.php';

if (empty($_SESSION['id']) || empty($user)) { header('Location: login.php'); exit; }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$me = (int)$_SESSION['id'];

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_field() { return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token']) . '">'; }
function require_csrf()
{
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) { http_response_code(400); exit('Demande invalide. Rechargez la page.'); }
}
function shell_header($title)
{
    global $db;
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($title) . '</title>';
    echo '<link rel="icon" href="images/favicon.png"><link rel="stylesheet" href="css/app.css"></head><body><header><a href="index.php"><img src="images/Logo-header.png" alt="Logo"></a>';
    echo '<nav><a href="index.php">Boutique</a><a href="account.php">Mon compte</a><a href="vendre.php">Déposer une annonce</a><a href="chat.php">Messages</a><a href="wallet.php">Portefeuille</a></nav></header><main><h1>' . h($title) . '</h1>';
    if (schema_missing($db)) { echo '<p class="note err">Base de données à mettre à jour : un administrateur doit ouvrir admin/setup.php.</p></main></body></html>'; exit; }
}
function shell_footer() { echo '</main></body></html>'; }
