-- Jalankan SEKALI di phpMyAdmin: pilih database > tab SQL > tempel > Go.
-- (Di hosting, hapus baris "USE ..." bila nama database berbeda.)
-- Import SETELAH install_hosting.sql / findit_campus.sql + tambahan.sql + tambahan_tahap4.sql.

-- Kolom tambahan untuk Data Pengguna di panel admin
ALTER TABLE users
  MODIFY peran ENUM('mahasiswa','dosen','staf','admin') NOT NULL DEFAULT 'mahasiswa',
  ADD COLUMN npm VARCHAR(30) NULL AFTER email,
  ADD COLUMN no_hp VARCHAR(30) NULL AFTER npm,
  ADD COLUMN status_akun ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER peran;

-- Pengaturan sistem (toggle, lokasi pengambilan, dsb.)
CREATE TABLE IF NOT EXISTS settings (
    kunci VARCHAR(60) NOT NULL,
    nilai TEXT NULL,
    PRIMARY KEY (kunci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (kunci, nilai) VALUES
('wajib_bukti_klaim', '0'),
('notif_email_klaim', '0'),
('lokasi_pengambilan', '');

-- Menjadikan sebuah akun sebagai admin (ganti emailnya):
-- UPDATE users SET peran='admin' WHERE email='emailanda@gmail.com';
