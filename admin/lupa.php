<?php
require_once __DIR__ . '/../includes/admin.php';
$u = current_user();
if ($u && $u['peran'] === 'admin') redirect('admin/index.php');

$sent = false; $debugLink = null; $error = ''; $email = '';
<<<<<<< HEAD
$manual = !APP_DEBUG && !(defined('EMAIL_AKTIF') && EMAIL_AKTIF);   // hosting tanpa email
if (!$manual && $_SERVER['REQUEST_METHOD'] === 'POST') {
=======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
    csrf_check();
    $email = strtolower(input('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        // Hanya akun ber-peran admin dan aktif yang bisa direset dari halaman ini.
        $st = $db->prepare("SELECT id_pengguna FROM users WHERE email = ? AND peran = 'admin' AND status_akun = 'Aktif'");
        $st->bind_param('s', $email); $st->execute();
        if ($row = $st->get_result()->fetch_assoc()) {
            $st = $db->prepare('SELECT COUNT(*) FROM password_resets WHERE id_pengguna = ? AND dipakai = 0 AND kedaluwarsa > NOW()');
            $st->bind_param('i', $row['id_pengguna']); $st->execute();
            if ((int)$st->get_result()->fetch_row()[0] < 3) {   // batasi permintaan berulang
                $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token);
                $st = $db->prepare('INSERT INTO password_resets (id_pengguna, token_hash, kedaluwarsa) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
                $st->bind_param('is', $row['id_pengguna'], $hash); $st->execute();
                $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $link = $skema . '://' . $_SERVER['HTTP_HOST'] . url('admin/reset.php?token=' . $token);
                if (APP_DEBUG) $debugLink = $link;   // mode testing: tanpa SMTP
<<<<<<< HEAD
                else { require_once __DIR__ . '/../includes/mailer.php'; kirim_email($email, 'Reset Kata Sandi Admin FindIt Campus', "Klik tautan berikut untuk mengatur ulang kata sandi (berlaku 1 jam):\n$link\n\nJika Anda tidak merasa meminta ini, abaikan email ini."); }
=======
                else @mail($email, 'Reset Kata Sandi Admin FindIt Campus', "Klik tautan berikut (berlaku 1 jam):\n$link", 'From: noreply@' . $_SERVER['HTTP_HOST']);
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
            }
        }
        $sent = true; // pesan sama untuk email terdaftar maupun tidak
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>FIND IT – Lupa Kata Sandi Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>?v=4">
</head><body>
<div class="login">
<<<<<<< HEAD
  <div class="l"><div class="logo"><img class="logo-img" src="<?= e(url('assets/img/logo3.png')) ?>" alt="FIND IT Campus Lost &amp; Found"></div></div>
  <div class="r">
<?php if ($manual): ?>
  <form onsubmit="return false">
    <span class="pill">PORTAL ADMIN</span>
    <h1>Lupa Kata Sandi</h1>
    <p class="s">Pengiriman email reset belum tersedia. Minta admin lain untuk mengatur ulang kata sandi Anda lewat menu Data Pengguna, atau hubungi pengelola sistem.</p>
    <?php if (defined('KONTAK_ADMIN') && KONTAK_ADMIN !== ''): ?><div class="note">Kontak: <?= e(KONTAK_ADMIN) ?></div><?php endif; ?>
    <a class="btn" href="<?= e(url('admin/login.php')) ?>" style="text-align:center;text-decoration:none">Kembali ke Login Admin</a>
  </form>
<?php elseif ($sent): ?>
=======
  <div class="l"><div class="logo"><img class="logo-img" src="<?= e(url('assets/img/logo2.png')) ?>" alt="FIND IT Campus Lost &amp; Found"></div></div>
  <div class="r">
<?php if ($sent): ?>
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
  <form onsubmit="return false">
    <span class="pill">PORTAL ADMIN</span>
    <h1>Email Terkirim!</h1>
    <p class="s">Jika email tersebut terdaftar sebagai akun admin, tautan untuk mengatur ulang kata sandi sudah dikirim. Periksa kotak masuk atau folder spam.</p>
    <?php if ($debugLink): ?><div class="dbg">Mode testing (APP_DEBUG):<br><a href="<?= e($debugLink) ?>"><?= e($debugLink) ?></a></div><?php endif; ?>
    <div class="note">Tautan berlaku 1 jam dan hanya bisa dipakai sekali.</div>
    <a class="btn" href="<?= e(url('admin/login.php')) ?>" style="text-align:center;text-decoration:none">Kembali ke Login Admin</a>
  </form>
<?php else: ?>
  <form method="post"><?= csrf_field() ?>
    <span class="pill">PORTAL ADMIN</span>
    <h1>Lupa Kata Sandi</h1>
    <p class="s">Masukkan email akun admin. Kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>
    <label>Email Admin</label><input type="email" name="email" value="<?= e($email) ?>" placeholder="emailadmin@kampus.ac.id" autocomplete="username" required>
    <div class="err"><?= e($error) ?></div>
    <button class="btn">Kirim Tautan Reset</button>
    <a class="btn-o" href="<?= e(url('admin/login.php')) ?>">Kembali ke Login Admin</a>
    <div class="note">Halaman ini khusus akun admin. Mahasiswa memakai halaman lupa kata sandi di website utama.</div>
  </form>
<?php endif; ?>
  </div>
</div>
<div class="ov" id="ov" hidden><div class="md w" id="md"></div></div>
<script src="<?= e(url('admin/assets/admin.js')) ?>?v=1"></script>
</body></html>
