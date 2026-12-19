-- Statistiques de visite (créées automatiquement aussi par includes/visits.php)
CREATE TABLE IF NOT EXISTS site_visits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    created_at DATETIME NOT NULL,
    path VARCHAR(255) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    country_code CHAR(2) NOT NULL,
    country_name VARCHAR(100) NOT NULL DEFAULT '',
    city VARCHAR(120) NOT NULL DEFAULT '',
    KEY idx_visits_date (created_at),
    KEY idx_visits_country (country_code)
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS geo_cache (
    ip_hash CHAR(64) PRIMARY KEY,
    country_code CHAR(2) NOT NULL,
    country_name VARCHAR(100) NOT NULL DEFAULT '',
    city VARCHAR(120) NOT NULL DEFAULT '',
    updated_at DATETIME NOT NULL
) DEFAULT CHARSET=utf8mb4;
