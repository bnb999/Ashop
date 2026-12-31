<?php
/**
 * Socle de l'API Ashop (JSON). Utilisé par les applications Android / iOS / web.
 * Les applications n'ouvrent jamais de connexion MySQL : elles appellent api/index.php.
 */
declare(strict_types=1);

// Les anciennes fonctions de hachage (filter_var) émettent des avis de dépréciation : on les masque ici.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING);
ini_set('display_errors', '0');

const API_TOKEN_DAYS = 90;
const API_LOGIN_MAX_FAILS = 10;      // échecs autorisés
const API_LOGIN_WINDOW_MIN = 15;     // sur cette fenêtre (minutes)

function api_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $cfg = require __DIR__ . '/../config/db.php';
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $db;
}

/** Crée les tables propres à l'API si elles n'existent pas (sans toucher aux tables du site). */
function api_install(PDO $db): void
{
    static $done = false;
    if ($done) return;
    $db->exec("CREATE TABLE IF NOT EXISTS api_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        device_name VARCHAR(100) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_used_at DATETIME DEFAULT NULL,
        expires_at DATETIME NOT NULL,
        INDEX (user_id)
    ) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS api_login_attempts (
        ip_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX (ip_hash, created_at)
    ) DEFAULT CHARSET=utf8mb4");
    $done = true;
}

function api_send(int $status, $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function api_ok($data = [], int $status = 200): void
{
    api_send($status, ['ok' => true, 'data' => $data]);
}

function api_fail(int $status, string $code, string $message): void
{
    api_send($status, ['ok' => false, 'error' => ['code' => $code, 'message' => $message]]);
}

/** Corps de la requête : JSON ou formulaire. */
function api_input(): array
{
    static $input = null;
    if ($input !== null) return $input;
    $raw = file_get_contents('php://input');
    $json = $raw !== '' && $raw !== false ? json_decode($raw, true) : null;
    $input = is_array($json) ? $json : $_POST;
    return $input;
}

function api_str(array $in, string $key, int $max = 1000): string
{
    return mb_substr(trim((string) ($in[$key] ?? '')), 0, $max, 'UTF-8');
}

function api_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // api/index.php -> dossier racine du site
    $root = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'))), '/');
    return $scheme . '://' . $host . $root . '/';
}

function api_photo_url(?string $photo): ?string
{
    return $photo ? api_base_url() . 'images/items/' . rawurlencode($photo) : null;
}

function api_bearer(): ?string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $h, $m) ? strtolower($m[1]) : null;
}

/** Retourne l'utilisateur connecté, ou arrête la requête avec 401. */
function api_auth(PDO $db): array
{
    static $user = null;
    if ($user) return $user;
    $token = api_bearer();
    if (!$token) api_fail(401, 'unauthorized', 'Connexion requise.');
    $stmt = $db->prepare("SELECT u.* FROM api_tokens t JOIN users u ON u.id = t.user_id
        WHERE t.token_hash = ? AND t.expires_at > NOW() AND u.is_suspended = 0 LIMIT 1");
    $stmt->execute([hash('sha256', $token)]);
    $user = $stmt->fetch() ?: null;
    if (!$user) api_fail(401, 'unauthorized', 'Session expirée, reconnectez-vous.');
    $db->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE token_hash = ?")->execute([hash('sha256', $token)]);
    return $user;
}

/** Hash identique à celui du site (compatibilité avec les comptes existants). */
function api_password_hash(string $password): string
{
    return sha1(@filter_var($password . '^%r8yuyg', FILTER_SANITIZE_STRING));
}

function api_user_public(array $u): array
{
    $type = (int) $u['type'];
    return [
        'id' => (int) $u['id'],
        'username' => $u['username'],
        'firstname' => $u['firstname'],
        'lastname' => $u['lastname'],
        'email' => $u['email'],
        // Un seul compte pour tout : chaque membre peut acheter et vendre.
        'role' => ['buyer' => $type !== 1, 'seller' => $type !== 1],
        'phone' => $u['contact_info'] ?? '',
        'address' => $u['address'] ?? '',
        'address2' => $u['address2'] ?? '',
        'city' => $u['city'] ?? '',
        'postal' => $u['postal'] ?? '',
        'wilaya' => $u['wilaya_code'] ?? null,
        'type' => $type,
        'photo_url' => $u['photo'] ? api_base_url() . 'uploads/avatars/' . rawurlencode($u['photo']) : null,
        'email_verified' => (bool) $u['email_verified'],
        'phone_verified' => (bool) $u['phone_verified'],
    ];
}

/** Texte brut : le site stocke certaines descriptions échappées en HTML. */
function api_text(?string $s): string
{
    return trim(html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/**
 * Valide une date envoyée par l'application (AAAA-MM-JJ HH:MM:SS), sans conversion de fuseau :
 * toutes les dates de l'API viennent de MySQL (NOW()), donc on compare dans le même fuseau.
 */
function api_datetime(?string $s): ?string
{
    if (!$s || !preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}:\d{2})$/', trim($s), $m)) return null;
    return $m[1] . ' ' . $m[2];
}
