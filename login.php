<?php
$title = 'Login - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ratelimit.php';
if (current_user()) redirect('index.php');

$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(input('email')); $pass = $_POST['password'] ?? '';
    $st = $db->prepare('SELECT id_pengguna, nama, email, password, peran, status_akun, foto_profil FROM users WHERE email = ?');
    $st->bind_param('s', $email); $st->execute();
    $u = $st->get_result()->fetch_assoc();

    if (login_blocked($db, $email)) {
        $error = 'Terlalu banyak percobaan login. Coba lagi dalam ' . LOGIN_WINDOW . ' menit.';
    } elseif ($u && $u['peran'] === 'admin') {
        // Akun admin hanya boleh masuk lewat /admin/login.php. Pesannya sengaja sama dengan salah sandi.
        login_fail($db, $email);
        $error = 'Email atau kata sandi salah.';
    } elseif ($u && password_verify($pass, $u['password']) && $u['status_akun'] !== 'Aktif') {
        $error = 'Akun Anda dinonaktifkan. Hubungi admin kampus.';
    } elseif ($u && password_verify($pass, $u['password'])) {
        login_ok($db, $email);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id_pengguna'], 'nama' => $u['nama'], 'email' => $u['email'], 'peran' => $u['peran'], 'foto' => $u['foto_profil']];
        flash('success', 'Selamat datang, ' . $u['nama'] . '!');
        redirect('index.php');
    } else {
        login_fail($db, $email);
        $error = 'Email atau kata sandi salah.';
    }
}
$heading = 'Login';
require __DIR__ . '/includes/auth_top.php'; ?>
  <p class="auth-sub">Masuk untuk mengakses fitur lebih lengkap</p>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="auth-form"><?= csrf_field() ?>
    <?= auth_field('mail', 'email', 'email', 'Email', $email) ?>
    <?= auth_field('lock', 'password', 'password', 'Kata Sandi', '', true) ?>
    <a class="lupa" href="<?= url('lupa.php') ?>">Lupa kata sandi?</a>
    <button class="btn pill">Masuk</button>
  </form>
  <div class="divider"><span>atau</span></div>
  <a class="btn pill outline" href="<?= url('register.php') ?>">Daftar Akun</a>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
