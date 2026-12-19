<?php
/**
 * Statistiques de visite : pays et ville déduits de l'adresse IP.
 * L'IP n'est jamais stockée en clair (empreinte HMAC) ; seul le pays/la ville sont gardés.
 */
require_once __DIR__ . '/otp.php';

const VISIT_GEO_URL = 'https://ipapi.co/%s/json/';   // gratuit, sans clé (limite quotidienne)
const VISIT_GEO_OK_DAYS = 7;                          // cache d'un résultat réussi
const VISIT_GEO_FAIL_MINUTES = 60;                    // on réessaie plus vite après un échec
const VISIT_THROTTLE_SECONDS = 600;                   // une même page par visiteur toutes les 10 min

function visits_install(PDO $db)
{
    static $done = false;
    if ($done) return;
    $done = true;
    $db->exec("CREATE TABLE IF NOT EXISTS site_visits (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        created_at DATETIME NOT NULL,
        path VARCHAR(255) NOT NULL,
        ip_hash CHAR(64) NOT NULL,
        country_code CHAR(2) NOT NULL,
        country_name VARCHAR(100) NOT NULL DEFAULT '',
        city VARCHAR(120) NOT NULL DEFAULT '',
        KEY idx_visits_date (created_at),
        KEY idx_visits_country (country_code)
    ) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS geo_cache (
        ip_hash CHAR(64) PRIMARY KEY,
        country_code CHAR(2) NOT NULL,
        country_name VARCHAR(100) NOT NULL DEFAULT '',
        city VARCHAR(120) NOT NULL DEFAULT '',
        updated_at DATETIME NOT NULL
    ) DEFAULT CHARSET=utf8mb4");
}

/** Retourne [code_pays, nom_pays, ville]. 'LO' = local, 'XX' = inconnu. */
function visit_locate(PDO $db, $ip, $hash)
{
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return ['LO', 'Local', ''];
    }
    $q = $db->prepare('SELECT country_code, country_name, city, updated_at FROM geo_cache WHERE ip_hash = ?');
    $q->execute([$hash]);
    if ($row = $q->fetch(PDO::FETCH_ASSOC)) {
        $age = time() - strtotime($row['updated_at']);
        $ttl = $row['country_code'] === 'XX' ? VISIT_GEO_FAIL_MINUTES * 60 : VISIT_GEO_OK_DAYS * 86400;
        if ($age < $ttl) return [$row['country_code'], $row['country_name'], $row['city']];
    }

    $res = ['XX', 'Inconnu', ''];
    $ctx = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true, 'header' => "User-Agent: Ashop\r\n"]]);
    $json = @file_get_contents(sprintf(VISIT_GEO_URL, rawurlencode($ip)), false, $ctx);
    if ($json) {
        $d = json_decode($json, true);
        if (is_array($d) && empty($d['error']) && !empty($d['country_code'])) {
            $res = [strtoupper(substr($d['country_code'], 0, 2)), substr((string) ($d['country_name'] ?? ''), 0, 100), substr((string) ($d['city'] ?? ''), 0, 120)];
        }
    }
    $db->prepare('REPLACE INTO geo_cache (ip_hash, country_code, country_name, city, updated_at) VALUES (?,?,?,?,NOW())')
       ->execute([$hash, $res[0], $res[1], $res[2]]);
    return $res;
}

/** À appeler après session_start(). Ne doit jamais casser une page. */
function visit_track(PDO $db)
{
    try {
        if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') return;
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (preg_match('#/(admin|api)/#i', $path) || preg_match('#\.(css|js|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|map)$#i', $path)) return;
        if (stripos($_SERVER['QUERY_STRING'] ?? '', 'poll') !== false) return;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|curl|wget|python|headless/i', $ua)) return;

        $key = 'visit_' . md5($path);
        if (isset($_SESSION[$key]) && time() - $_SESSION[$key] < VISIT_THROTTLE_SECONDS) return;
        $_SESSION[$key] = time();

        visits_install($db);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $hash = hash_hmac('sha256', $ip, otp_config()['secret']);
        [$cc, $cn, $city] = visit_locate($db, $ip, $hash);
        $db->prepare('INSERT INTO site_visits (created_at, path, ip_hash, country_code, country_name, city) VALUES (NOW(),?,?,?,?,?)')
           ->execute([substr($path, 0, 255), $hash, $cc, $cn, $city]);
    } catch (Throwable $e) {
        error_log('visit_track : ' . $e->getMessage());
    }
}
