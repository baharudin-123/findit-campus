<?php
// Salin file ini menjadi config.local.php di HOSTING, lalu isi sesuai data dari cPanel.
define('DB_HOST', 'localhost');
define('DB_USER', 'cpanelanda_findit');      // user database dari cPanel
define('DB_PASS', 'PASSWORD_DATABASE_ANDA');
define('DB_NAME', 'cpanelanda_findit_campus'); // nama database dari cPanel (biasanya berawalan username)
define('BASE_URL', '');                      // website di root domain. Jika di subfolder: '/nama-folder'
define('APP_DEBUG', false);

// Email untuk fitur lupa kata sandi (Gmail SMTP, port 587). Kosongkan bila tidak dipakai.
// Buat App Password: Akun Google > Keamanan > Verifikasi 2 Langkah (aktifkan) > Sandi aplikasi.
// define('SMTP_USER', 'emailanda@gmail.com');
// define('SMTP_PASS', 'xxxxxxxxxxxxxxxx');   // 16 karakter tanpa spasi
// define('SMTP_NAMA', 'FIND IT Campus');
