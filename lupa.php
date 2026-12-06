<?php
$title = 'Lupa Kata Sandi - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('index.php');

$sent = false; $debugLink = null; $error = '';
$manual = !APP_DEBUG && !(defined('EMAIL_AKTIF') && EMAIL_AKTIF);   // hosting tanpa email: arahkan ke admin
if (!$manual && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(input('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Format email tidak valid.'; }
    else {
        $st = $db->prepare('SELECT id_pengguna FROM users WHERE email = ? AND peran <> \'admin\''); $st->bind_param('s', $email); $st->execute();
        if ($u = $st->get_result()->fetch_assoc()) {
            $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token);
            $st = $db->prepare('INSERT INTO password_resets (id_pengguna, token_hash, kedaluwarsa) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
            $st->bind_param('is', $u['id_pengguna'], $hash); $st->execute();
            $link = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('reset.php?token=' . $token);
            if (APP_DEBUG) $debugLink = $link;   // mode testing: XAMPP tidak punya SMTP
            else { require_once __DIR__ . '/includes/mailer.php'; kirim_email($email, 'Reset Kata Sandi FindIt Campus', "Klik tautan berikut untuk mengatur ulang kata sandi (berlaku 1 jam):\n$link\n\nJika Anda tidak merasa meminta ini, abaikan email ini."); }
        }
        $sent = true; // pesan sama baik email terdaftar maupun tidak
    }
}
$heading = $manual ? 'Lupa Kata Sandi' : ($sent ? 'Email Terkirim!' : 'Lupa Kata Sandi'); $back = 'login.php';
require __DIR__ . '/includes/auth_top.php'; ?>
<?php if ($manual): ?>
  <p class="auth-sub small">Pengiriman email reset kata sandi belum tersedia. Untuk mengatur ulang kata sandi, silakan hubungi admin FindIt Campus dengan menyebutkan nama, NPM, dan email akun Anda. Admin akan membantu mengatur ulang kata sandi Anda.</p>
  <?php if (defined('KONTAK_ADMIN') && KONTAK_ADMIN !== ''): ?><p class="flash success" style="word-break:break-word">Kontak admin: <?= e(KONTAK_ADMIN) ?></p><?php endif; ?>
  <a class="btn pill" href="<?= url('login.php') ?>">Kembali ke login</a>
<?php elseif ($sent): ?>
  <p class="auth-sub">Kami telah mengirimkan tautan untuk mengatur ulang kata sandi ke alamat email Anda. Silakan periksa kotak masuk atau folder spam</p>
  <?php if ($debugLink): ?><p class="flash success" style="word-break:break-all">Mode testing (APP_DEBUG): <a href="<?= e($debugLink) ?>"><?= e($debugLink) ?></a></p><?php endif; ?>
  <a class="btn pill" href="<?= url('login.php') ?>">Kembali ke login</a>
<?php else: ?>
  <p class="auth-sub small">Masukkan alamat email yang terikat dengan akun Anda, dan kami akan mengirimkan tautan untuk mereset kata sandi Anda.</p>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="auth-form"><?= csrf_field() ?>
    <?= auth_field('mail', 'email', 'email', 'Email') ?>
    <button class="btn pill">Kirim Tautan Reset</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
