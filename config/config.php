<?php
<<<<<<< HEAD
// Nilai default untuk XAMPP lokal.
// Di HOSTING jangan edit file ini: buat config/config.local.php (contoh: config.local.example.php).
=======


>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

defined('DB_HOST')  || define('DB_HOST', 'localhost');
defined('DB_USER')  || define('DB_USER', 'root');
defined('DB_PASS')  || define('DB_PASS', '');
defined('DB_NAME')  || define('DB_NAME', 'db_findit_campus');
defined('BASE_URL') || define('BASE_URL', '/findit-campus-finall'); // hosting di root domain: ''
<<<<<<< HEAD
defined('SMTP_HOST') || define('SMTP_HOST', 'smtp.gmail.com');
defined('SMTP_PORT') || define('SMTP_PORT', 587);
defined('SMTP_USER') || define('SMTP_USER', '');                // alamat Gmail pengirim
defined('SMTP_PASS') || define('SMTP_PASS', '');                // App Password Gmail (16 karakter), BUKAN password Gmail biasa
defined('SMTP_NAMA') || define('SMTP_NAMA', 'FIND IT Campus');
defined('EMAIL_AKTIF') || define('EMAIL_AKTIF', SMTP_USER !== '' && SMTP_PASS !== '');   // otomatis aktif bila SMTP diisi
defined('KONTAK_ADMIN') || define('KONTAK_ADMIN', '');          // mis. 'Pos Satpam Gedung A / admin@kampus.ac.id / WA 08xx'
=======
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
defined('APP_DEBUG') || define('APP_DEBUG', true);           // production: false

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
