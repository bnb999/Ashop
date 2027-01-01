<?php
/**
 * Mots de passe : password_hash() (bcrypt) pour tout nouveau mot de passe.
 * Les anciens comptes (SHA-1 + sel fixe) restent valables et sont convertis à la connexion suivante.
 */

/** Ancien format, uniquement pour vérifier les comptes pas encore convertis. */
function pw_legacy($plain)
{
    return sha1(@filter_var($plain . '^%r8yuyg', FILTER_SANITIZE_STRING));
}

/** La colonne doit contenir au moins 60 caractères, sinon le hachage serait tronqué (compte bloqué). */
function pw_column_ready(PDO $db)
{
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $col = $db->query("SHOW COLUMNS FROM users LIKE 'password'")->fetch(PDO::FETCH_ASSOC);
        if ($col && preg_match('/^(?:var)?char\((\d+)\)/i', $col['Type'], $m) && (int) $m[1] < 60) {
            $db->exec('ALTER TABLE users MODIFY password VARCHAR(255)');
        }
        $ready = (bool) $col;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $ready = false;
    }
    return $ready;
}

/** À appeler hors transaction (un élargissement de colonne la validerait). */
function pw_hash(PDO $db, $plain)
{
    return pw_column_ready($db) ? password_hash((string) $plain, PASSWORD_DEFAULT) : pw_legacy($plain);
}

function pw_verify($plain, $stored)
{
    $stored = (string) $stored;
    if ($stored === '') return false;
    if ($stored[0] === '$') return password_verify((string) $plain, $stored);
    return hash_equals($stored, pw_legacy($plain));
}

/** Après une connexion réussie : remplace l'ancien hachage. Un échec ne bloque jamais la connexion. */
function pw_upgrade(PDO $db, $userId, $plain, $stored)
{
    $stored = (string) $stored;
    if (($stored[0] ?? '') === '$' && !password_needs_rehash($stored, PASSWORD_DEFAULT)) return;
    try {
        if (!pw_column_ready($db)) return;
        $db->prepare('UPDATE users SET password = ? WHERE id = ? AND password = ?')
            ->execute([password_hash((string) $plain, PASSWORD_DEFAULT), (int) $userId, $stored]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}
