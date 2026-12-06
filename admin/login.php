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
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>?v=4">
</head><body>
<div class="login">
<<<<<<< HEAD
  <div class="l"><div class="logo"><img class="logo-img" src="<?= e(url('assets/img/logo3.png')) ?>" alt="FIND IT Campus Lost &amp; Found"></div></div>
=======
  <div class="l"><div class="logo"><img class="logo-img" src="<?= e(url('assets/img/logo2.png')) ?>" alt="FIND IT Campus Lost &amp; Found"></div></div>
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
  <div class="r"><form method="post"><?= csrf_field() ?>
    <span class="pill">PORTAL ADMIN</span>
    <h1>Login Admin</h1>
    <p class="s">Masuk menggunakan akun pengurus yang terdaftar.</p>
    <label>Email</label><input type="email" name="email" value="<?= e($email) ?>" autocomplete="username">
    <label>Kata Sandi</label>
    <div class="pwrap"><input type="password" name="password" placeholder="Kata Sandi..." autocomplete="current-password"><button type="button" class="eye" data-eye aria-label="Tampilkan kata sandi"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg></button></div>
    <div class="row"><span></span><a href="<?= e(url('admin/lupa.php')) ?>">Lupa Kata Sandi ?</a></div>
    <div class="<?= !$error && ($f['type'] ?? '') === 'success' ? 'ok' : 'err' ?>"><?= e($error ?: ($f['msg'] ?? '')) ?></div>
    <button class="btn">Masuk</button>
    <a class="btn-o" href="<?= e(url('index.php')) ?>">Kembali ke Website</a>
  </form></div>
</div>
<div class="ov" id="ov" hidden><div class="md w" id="md"></div></div>
<script src="<?= e(url('admin/assets/admin.js')) ?>?v=1"></script>
</body></html>
