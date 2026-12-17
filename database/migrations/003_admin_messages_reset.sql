-- À exécuter une fois dans phpMyAdmin (faites une sauvegarde avant).
-- Messages du formulaire de contact : date et état "lu".
ALTER TABLE contact
    ADD COLUMN IF NOT EXISTS id INT AUTO_INCREMENT PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS is_read TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Liens de réinitialisation de mot de passe (usage unique, 1 heure).
CREATE TABLE IF NOT EXISTS password_resets (
    token_hash CHAR(64) NOT NULL PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    KEY idx_reset_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
