<?php
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/ratelimit.php';
$u = current_user();
if ($u && $u['peran'] === 'admin') redirect('admin/index.php');

$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(input('email')); $pass = $_POST['password'] ?? '';
    if (login_blocked($db, $email)) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . LOGIN_WINDOW . ' menit.';
    } elseif ($email === '' || $pass === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $st = $db->prepare('SELECT id_pengguna, nama, email, password, peran, status_akun, foto_profil FROM users WHERE email = ?');
        $st->bind_param('s', $email); $st->execute();
        $row = $st->get_result()->fetch_assoc();
        if ($row && password_verify($pass, $row['password'])) {
            if ($row['peran'] !== 'admin') $error = 'Akun ini bukan akun admin.';
            elseif ($row['status_akun'] !== 'Aktif') $error = 'Akun admin tidak aktif.';
            else {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => (int)$row['id_pengguna'], 'nama' => $row['nama'], 'email' => $row['email'], 'peran' => 'admin', 'foto' => $row['foto_profil']];
                login_ok($db, $email);
                redirect('admin/index.php');
            }
        } else {
            $error = 'Email atau kata sandi salah.';
            login_fail($db, $email);
        }
    }
}
$f = flash();
?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>FIND IT – Login Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>?v=1">
</head><body>
<div class="login">
  <div class="l"><div class="logo">🔎 FIND IT<small>Campus Lost &amp; Found</small></div></div>
  <div class="r"><form method="post"><?= csrf_field() ?>
    <span class="pill">PORTAL ADMIN</span>
    <h1>Login Admin</h1>
    <p class="s">Masuk menggunakan akun pengurus yang terdaftar.</p>
    <label>Email</label><input type="email" name="email" value="<?= e($email) ?>" autocomplete="username">
    <label>Kata Sandi</label>
    <div class="pwrap"><input type="password" name="password" placeholder="Kata Sandi..." autocomplete="current-password"><button type="button" class="eye" data-eye aria-label="Tampilkan kata sandi">👁</button></div>
    <div class="row"><span></span><a href="<?= e(url('lupa.php')) ?>">Lupa Kata Sandi ?</a></div>
    <div class="err"><?= e($error ?: ($f['msg'] ?? '')) ?></div>
    <button class="btn">Masuk</button>
    <a class="btn-o" href="<?= e(url('index.php')) ?>">Kembali ke Website</a>
  </form></div>
</div>
<div class="ov" id="ov" hidden><div class="md w" id="md"></div></div>
<script src="<?= e(url('admin/assets/admin.js')) ?>?v=1"></script>
</body></html>
