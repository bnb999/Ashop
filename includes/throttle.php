<?php
/** Limite les essais de connexion : 10 échecs en 15 minutes par adresse (même table que l'API). */
function login_ip_key() { return hash('sha256', 'web|' . ($_SERVER['REMOTE_ADDR'] ?? '')); }

function login_blocked(PDO $db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS api_login_attempts (ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX (ip_hash, created_at)) DEFAULT CHARSET=utf8mb4');
    $q = $db->prepare('SELECT COUNT(*) FROM api_login_attempts WHERE ip_hash = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)');
    $q->execute([login_ip_key()]);
    return (int) $q->fetchColumn() >= 10;
}

function login_failed(PDO $db)
{
    $db->prepare('INSERT INTO api_login_attempts (ip_hash) VALUES (?)')->execute([login_ip_key()]);
}
