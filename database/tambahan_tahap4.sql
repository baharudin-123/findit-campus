-- Jalankan SEKALI di phpMyAdmin: pilih db_findit_campus > tab SQL > tempel > Go.
USE db_findit_campus;

ALTER TABLE users ADD COLUMN foto_profil VARCHAR(255) NULL AFTER password;

CREATE TABLE IF NOT EXISTS messages (
    id_pesan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pengirim INT UNSIGNED NOT NULL,
    id_penerima INT UNSIGNED NOT NULL,
    isi TEXT NOT NULL,
    dibaca TINYINT(1) NOT NULL DEFAULT 0,
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pesan),
    KEY idx_messages_pasangan (id_pengirim, id_penerima, waktu),
    KEY idx_messages_penerima (id_penerima, dibaca),
    CONSTRAINT fk_messages_pengirim FOREIGN KEY (id_pengirim) REFERENCES users (id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_messages_penerima FOREIGN KEY (id_penerima) REFERENCES users (id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id_reset INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pengguna INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    kedaluwarsa DATETIME NOT NULL,
    dipakai TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_reset),
    UNIQUE KEY uq_reset_token (token_hash),
    CONSTRAINT fk_reset_users FOREIGN KEY (id_pengguna) REFERENCES users (id_pengguna) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
