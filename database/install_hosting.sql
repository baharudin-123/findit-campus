-- INSTALASI LENGKAP untuk HOSTING (database kosong baru).
-- Import lewat phpMyAdmin hosting setelah memilih database kamu di sidebar kiri.

-- ============================================================
-- FINDIT CAMPUS
-- Database: db_findit_campus
-- DBMS: MySQL / MariaDB (XAMPP)
-- Charset: utf8mb4
--
-- Cara pakai:
-- 1. Buka phpMyAdmin.
-- 2. Pilih tab Import.
-- 3. Pilih file findit_campus.sql ini, lalu klik Import/Go.
--
-- Catatan:
-- - Password pengguna harus disimpan sebagai hash dari PHP
--   menggunakan password_hash(), bukan teks biasa.
-- - File foto/bukti disimpan di folder uploads; database hanya
--   menyimpan path relatifnya.
-- - Sesuaikan ENUM status dengan keputusan final kelompok/SRS.
-- ============================================================

-- ------------------------------------------------------------
-- 1. USERS
-- Menyimpan akun mahasiswa dan administrator.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id_pengguna INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL COMMENT 'Simpan hash password, bukan password asli',
    peran ENUM('mahasiswa', 'admin') NOT NULL DEFAULT 'mahasiswa',
    tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pengguna),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_peran (peran)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. CATEGORIES
-- Daftar kategori barang yang dapat dipakai banyak laporan.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id_kategori INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL,
    PRIMARY KEY (id_kategori),
    UNIQUE KEY uq_categories_nama (nama_kategori)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. REPORTS
-- Laporan barang hilang dan barang temuan.
-- foto berisi path relatif, contoh: uploads/reports/foto.jpg
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reports (
    id_laporan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pengguna INT UNSIGNED NOT NULL,
    id_kategori INT UNSIGNED NOT NULL,
    jenis_laporan ENUM('Hilang', 'Temuan') NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    deskripsi TEXT NOT NULL,
    lokasi VARCHAR(255) NOT NULL,
    tanggal_kejadian DATE NOT NULL,
    foto VARCHAR(255) NULL,
    status ENUM(
        'Belum Ditemukan',
        'Menunggu Pengembalian',
        'Selesai',
        'Dibatalkan'
    ) NOT NULL DEFAULT 'Belum Ditemukan',
    tanggal_dibuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_diperbarui DATETIME NULL
        DEFAULT NULL
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_laporan),
    KEY idx_reports_pengguna (id_pengguna),
    KEY idx_reports_kategori (id_kategori),
    KEY idx_reports_jenis_status (jenis_laporan, status),
    KEY idx_reports_tanggal_kejadian (tanggal_kejadian),
    KEY idx_reports_nama_barang (nama_barang),
    CONSTRAINT fk_reports_users
        FOREIGN KEY (id_pengguna)
        REFERENCES users (id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_reports_categories
        FOREIGN KEY (id_kategori)
        REFERENCES categories (id_kategori)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. CLAIMS
-- Pengajuan klaim atas suatu laporan barang temuan.
-- bukti_kepemilikan berisi path relatif file bukti.
-- id_admin dan catatan_admin mencatat pemeriksa/pemberi keputusan.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS claims (
    id_klaim INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pengguna INT UNSIGNED NOT NULL,
    id_laporan INT UNSIGNED NOT NULL,
    alasan_klaim TEXT NOT NULL,
    bukti_kepemilikan VARCHAR(255) NULL,
    status_kepemilikan ENUM('Menunggu', 'Disetujui', 'Ditolak')
        NOT NULL DEFAULT 'Menunggu',
    id_admin INT UNSIGNED NULL,
    catatan_admin TEXT NULL,
    tanggal_klaim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_diperbarui DATETIME NULL
        DEFAULT NULL
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_klaim),
    KEY idx_claims_pengguna (id_pengguna),
    KEY idx_claims_laporan (id_laporan),
    KEY idx_claims_status (status_kepemilikan),
    KEY idx_claims_admin (id_admin),
    CONSTRAINT fk_claims_users
        FOREIGN KEY (id_pengguna)
        REFERENCES users (id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_claims_reports
        FOREIGN KEY (id_laporan)
        REFERENCES reports (id_laporan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_claims_admin
        FOREIGN KEY (id_admin)
        REFERENCES users (id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. RIWAYAT_STATUS
-- Audit trail perubahan status laporan oleh administrator.
-- Satu laporan dapat memiliki banyak catatan riwayat.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS riwayat_status (
    id_riwayat INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_laporan INT UNSIGNED NOT NULL,
    id_admin INT UNSIGNED NOT NULL,
    status_lama VARCHAR(50) NOT NULL,
    status_baru VARCHAR(50) NOT NULL,
    keterangan TEXT NULL,
    waktu_perubahan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_riwayat),
    KEY idx_riwayat_laporan (id_laporan),
    KEY idx_riwayat_admin (id_admin),
    KEY idx_riwayat_waktu (waktu_perubahan),
    CONSTRAINT fk_riwayat_reports
        FOREIGN KEY (id_laporan)
        REFERENCES reports (id_laporan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_riwayat_admin
        FOREIGN KEY (id_admin)
        REFERENCES users (id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- DATA AWAL KATEGORI
-- Aman dijalankan ulang karena nama_kategori bersifat UNIQUE.
-- ------------------------------------------------------------
INSERT IGNORE INTO categories (nama_kategori, deskripsi) VALUES
('Elektronik', 'Laptop, telepon genggam, charger, dan perangkat elektronik lainnya'),
('Aksesori', 'Jam tangan, kacamata, tas kecil, dan aksesori pribadi lainnya'),
('Dokumen', 'KTM, kartu identitas, surat, dan dokumen lainnya'),
('Pakaian', 'Jaket, baju, topi, dan barang sejenis'),
('Alat Tulis', 'Buku, pulpen, tempat pensil, dan perlengkapan belajar'),
('Lainnya', 'Barang yang tidak termasuk kategori lainnya');

-- ------------------------------------------------------------
-- CONTOH QUERY PEMERIKSAAN
-- Jalankan secara terpisah setelah import jika diperlukan:
--
-- SELECT * FROM users;
-- SELECT * FROM categories;
-- SELECT * FROM reports;
-- SELECT * FROM claims;
-- SELECT * FROM riwayat_status;
--
-- Catatan desain:
-- - Tidak ada akun admin default. Buat akun melalui aplikasi,
--   lalu berikan peran admin melalui proses yang dikendalikan.
-- - Validasi bahwa klaim hanya diajukan pada laporan berjenis
--   'Temuan' harus dilakukan di backend PHP.
-- - Pemeriksaan hak akses pemilik laporan dan admin juga wajib
--   dilakukan di backend pada setiap operasi.
-- ============================================================


-- Import SETELAH findit_campus.sql. Aman dijalankan ulang.
INSERT IGNORE INTO categories (nama_kategori, deskripsi) VALUES
('Tas dan Dompet', 'Tas, ransel, dompet, dan sejenisnya'),
('Perlengkapan', 'Payung, perlengkapan kuliah, dan barang sehari-hari'),
('Tempat Minum', 'Botol minum, tumbler, dan sejenisnya');


-- Jalankan SEKALI di phpMyAdmin: pilih db_findit_campus > tab SQL > tempel > Go.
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

ALTER TABLE messages ADD COLUMN lampiran VARCHAR(255) NULL AFTER isi;
