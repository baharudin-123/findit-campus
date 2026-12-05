# Panduan Deployment FindIt Campus

## 1. Kebutuhan hosting & domain
- **Hosting**: shared hosting dengan **PHP 8.1+**, **MySQL/MariaDB**, phpMyAdmin, dan akses File Manager/FTP.
  Ekstensi PHP yang dipakai: `mysqli`, `fileinfo` (hampir semua hosting sudah aktif).
- **Domain**: opsional. Tanpa domain berbayar kamu tetap bisa memakai subdomain gratis dari penyedia hosting.
- **HTTPS**: aktifkan SSL gratis (AutoSSL / Let's Encrypt) di panel hosting. Wajib karena ada login.
- Sebelum membeli, pastikan paketnya menyebut "PHP & MySQL". Hosting statis (GitHub Pages, Netlify) TIDAK bisa.

## 2. Buat database di hosting (cPanel)
1. cPanel > **MySQL Databases** > buat database baru, mis. `findit_campus`.
2. Buat user database + password kuat.
3. **Add User To Database** > pilih semua privilege > simpan.
4. Catat 3 hal: nama database, user, password (nama biasanya berawalan username cPanel).

## 3. Isi database
**Opsi A, mulai dari kosong (disarankan):** phpMyAdmin hosting > klik database kamu > tab **Import** >
pilih `database/install_hosting.sql` > Go.

**Opsi B, memindahkan data dari lokal:**
1. phpMyAdmin lokal > klik `db_findit_campus` > tab **Export** > metode **Custom** > format SQL > Go.
2. Buka file hasil export, **hapus** baris `CREATE DATABASE ...` dan `USE ...` (di hosting nama databasenya berbeda).
3. Import file itu di phpMyAdmin hosting seperti Opsi A.
Foto yang sudah di-upload juga harus disalin: folder `uploads/` lokal ke `uploads/` hosting.

## 4. Upload file website
1. Zip folder `findit-campus`, upload lewat **File Manager** ke `public_html`, lalu Extract.
   (Isi folder langsung di `public_html` = alamat `https://domainanda.com/`.)
2. Di `config/`, salin `config.local.example.php` menjadi **`config.local.php`** lalu isi data database dari langkah 2.
   - `BASE_URL` = `''` bila di root domain, atau `'/nama-folder'` bila di subfolder.
   - `APP_DEBUG` = `false`.
3. Pastikan folder `uploads/reports`, `uploads/claims`, `uploads/profil` bisa ditulis (permission **755**; bila upload gagal coba 775).

## 4b. Panel Admin & keamanan login
Panel admin: `https://domainanda.com/admin/login.php`. Import SEKALI (phpMyAdmin > tab Import), berurutan:
1. `database/tambahan_admin.sql` (kolom pengguna + pengaturan)
2. `database/tambahan_keamanan.sql` (pembatas percobaan login: 5 gagal per email / 15 menit)

## 5. Buat akun admin
Daftar lewat halaman Register, lalu di phpMyAdmin hosting jalankan:
`UPDATE users SET peran='admin' WHERE email='emailanda@gmail.com';`

## 6. Lupa kata sandi di hosting
Dengan `APP_DEBUG=false`, tautan reset dikirim lewat fungsi `mail()`. Di sebagian hosting email ini masuk spam atau
diblokir. Jika begitu, gunakan SMTP (PHPMailer) dengan akun email dari hosting, bisa ditambahkan nanti.

## 7. Uji setelah online
Register, login, lapor barang + foto, cari, klaim, edit profil, logout, lupa sandi.
Cek `https://domainanda.com/config/config.php` dan `/database/install_hosting.sql`: harus **403/Forbidden**.

## Masalah umum
| Gejala | Penyebab |
|---|---|
| "Koneksi database gagal" | Isi `config.local.php` salah (nama DB/user/password) |
| CSS tidak muncul / link salah | `BASE_URL` tidak sesuai lokasi folder |
| Halaman putih / error 500 | Versi PHP terlalu lama; set PHP 8.1+ di cPanel, lihat `error_log` |
| Upload foto gagal | Permission `uploads/` atau batas `upload_max_filesize` hosting |
