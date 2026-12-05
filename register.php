<?php
$title = 'Daftar Akun - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('index.php');
if (isset($_GET['berhasil'])) {
    if (empty($_SESSION['reg_ok'])) redirect('register.php');
    unset($_SESSION['reg_ok']);
    require __DIR__ . '/includes/register_ok.php'; exit;
}

$errors = []; $old = ['nama' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = input('nama'); $email = strtolower(input('email'));
    $pass = $_POST['password'] ?? ''; $pass2 = $_POST['password2'] ?? '';
    $old = ['nama' => $nama, 'email' => $email];

    if ($nama === '' || mb_strlen($nama) > 100) $errors[] = 'Nama lengkap wajib diisi (maks 100 karakter).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $errors[] = 'Format email tidak valid.';
    if (strlen($pass) < 8) $errors[] = 'Kata sandi minimal 8 karakter.';
    if ($pass !== $pass2) $errors[] = 'Konfirmasi kata sandi tidak cocok.';

    if (!$errors) {
        $st = $db->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->bind_param('s', $email); $st->execute();
        if ($st->get_result()->num_rows) $errors[] = 'Email sudah terdaftar.';
    }
    if (!$errors) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $st = $db->prepare("INSERT INTO users (nama, email, password, peran) VALUES (?, ?, ?, 'mahasiswa')");
        $st->bind_param('sss', $nama, $email, $hash); $st->execute();
        $_SESSION['reg_ok'] = true;
        redirect('register.php?berhasil=1');
    }
}
$heading = 'Daftar Akun'; $back = 'login.php';
require __DIR__ . '/includes/auth_top.php'; ?>
  <p class="auth-sub">Daftar akun untuk melaporkan atau mencari barang</p>
  <?php foreach ($errors as $m): ?><p class="err"><?= e($m) ?></p><?php endforeach; ?>
  <form method="post" class="auth-form" novalidate><?= csrf_field() ?>
    <?= auth_field('user', 'nama', 'text', 'Nama Lengkap', $old['nama'], false, 'required maxlength="100"') ?>
    <?= auth_field('mail', 'email', 'email', 'Email', $old['email']) ?>
    <?= auth_field('lock', 'password', 'password', 'Kata Sandi', '', true, 'required minlength="8"') ?>
    <?= auth_field('lock', 'password2', 'password', 'Konfirmasi Kata Sandi', '', true) ?>
    <button class="btn pill">Daftar Akun</button>
  </form>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
