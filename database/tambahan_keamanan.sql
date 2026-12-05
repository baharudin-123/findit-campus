-- Jalankan SEKALI di phpMyAdmin (pilih database > tab SQL > tempel > Go).
-- Untuk pembatas percobaan login (anti tebak-tebak password).
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_la_email (email, waktu),
    KEY idx_la_ip (ip, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
