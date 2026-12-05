-- Import SETELAH findit_campus.sql. Aman dijalankan ulang.
USE db_findit_campus;
INSERT IGNORE INTO categories (nama_kategori, deskripsi) VALUES
('Tas dan Dompet', 'Tas, ransel, dompet, dan sejenisnya'),
('Perlengkapan', 'Payung, perlengkapan kuliah, dan barang sehari-hari'),
('Tempat Minum', 'Botol minum, tumbler, dan sejenisnya');
