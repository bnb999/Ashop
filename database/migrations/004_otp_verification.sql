-- Vérification par code (e-mail puis téléphone). Une seule fois, après sauvegarde.
-- Les comptes existants gardent DEFAULT 1 : ils restent actifs.
ALTER TABLE users
    ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN phone_verified TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS otp_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    channel VARCHAR(10) NOT NULL,
    target VARCHAR(190) NOT NULL DEFAULT '',
    code_hash CHAR(64) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_otp_user (user_id, channel, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
