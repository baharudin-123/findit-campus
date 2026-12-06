<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    // Sesi admin dan sesi user dipisah (nama cookie beda) supaya login admin di satu tab
    // tidak menimpa login user di tab lain pada browser yang sama.
    if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false) session_name('FINDIT_ADMIN');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }

function flash(?string $type = null, ?string $msg = null): ?array {
    if ($type !== null) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Sesi tidak valid. Muat ulang halaman.');
    }
}

function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { $u = current_user(); return $u && $u['peran'] === 'admin'; }
function require_login(): void {
    $u = current_user();
    if (!$u) { flash('error', 'Silakan login terlebih dahulu.'); redirect('login.php'); }
    global $db;
    $st = $db->prepare('SELECT status_akun FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $u['id']); $st->execute();
    $r = $st->get_result()->fetch_assoc();
    if (!$r || $r['status_akun'] !== 'Aktif') { $_SESSION = []; flash('error', 'Akun Anda tidak aktif. Hubungi admin kampus.'); redirect('login.php'); }
}
function require_admin(): void {
    require_login();
    if (!is_admin()) { http_response_code(403); exit('Akses ditolak.'); }
}
function input(string $k): string { return trim($_POST[$k] ?? ''); }
require_once __DIR__ . '/icons.php';
