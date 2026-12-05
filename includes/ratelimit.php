<?php
/** Pembatas percobaan login berbasis database. Kalau tabel belum ada, dilewati (tidak merusak login). */
const LOGIN_MAX_EMAIL = 5;    // gagal per email dalam jendela waktu
const LOGIN_MAX_IP    = 20;   // gagal per IP (lebih longgar: wifi kampus dipakai bersama)
const LOGIN_WINDOW    = 15;   // menit

function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

function login_blocked(mysqli $db, string $email): bool {
    try {
        $ip = client_ip();
        $st = $db->prepare('SELECT SUM(email = ?) AS e, SUM(ip = ?) AS i FROM login_attempts WHERE waktu > DATE_SUB(NOW(), INTERVAL ' . LOGIN_WINDOW . ' MINUTE) AND (email = ? OR ip = ?)');
        $st->bind_param('ssss', $email, $ip, $email, $ip); $st->execute();
        $r = $st->get_result()->fetch_assoc();
        return (int)$r['e'] >= LOGIN_MAX_EMAIL || (int)$r['i'] >= LOGIN_MAX_IP;
    } catch (mysqli_sql_exception $e) { return false; }
}

function login_fail(mysqli $db, string $email): void {
    try {
        $ip = client_ip(); $em = substr($email, 0, 100);
        $st = $db->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)'); $st->bind_param('ss', $em, $ip); $st->execute();
        if (random_int(1, 20) === 1) $db->query('DELETE FROM login_attempts WHERE waktu < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    } catch (mysqli_sql_exception $e) {}
}

function login_ok(mysqli $db, string $email): void {
    try { $st = $db->prepare('DELETE FROM login_attempts WHERE email = ?'); $st->bind_param('s', $email); $st->execute(); }
    catch (mysqli_sql_exception $e) {}
}
