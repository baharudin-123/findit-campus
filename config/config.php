<?php
// Nilai default untuk XAMPP lokal.
// Di HOSTING jangan edit file ini: buat config/config.local.php (contoh: config.local.example.php).
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

defined('DB_HOST')  || define('DB_HOST', 'localhost');
defined('DB_USER')  || define('DB_USER', 'root');
defined('DB_PASS')  || define('DB_PASS', '');
defined('DB_NAME')  || define('DB_NAME', 'db_findit_campus');
defined('BASE_URL') || define('BASE_URL', '/findit-campus-finall'); // hosting di root domain: ''
defined('APP_DEBUG') || define('APP_DEBUG', true);           // production: false

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
