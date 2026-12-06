<?php
$title = 'Reset Kata Sandi - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
$token = $_POST['token'] ?? $_GET['token'] ?? '';
$hash = hash('sha256', $token);

<<<<<<< HEAD
$st = $db->prepare('SELECT pr.id_reset, pr.id_pengguna FROM password_resets pr JOIN users u ON u.id_pengguna = pr.id_pengguna WHERE pr.token_hash = ? AND pr.dipakai = 0 AND pr.kedaluwarsa > NOW() AND u.peran <> \'admin\'');
=======
$st = $db->prepare('SELECT pr.id_reset, pr.id_pengguna FROM password_resets pr JOIN users u ON u.id_pengguna = pr.id_pengguna WHERE pr.token_hash = ? AND pr.dipakai = 0 AND pr.kedaluwarsa > NOW() AND u.peran <> 'admin'');
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
$st->bind_param('s', $hash); $st->execute();
$r = $st->get_result()->fetch_assoc();

$error = '';
if ($r && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p = $_POST['password'] ?? ''; $p2 = $_POST['password2'] ?? '';
    if (strlen($p) < 8) $error = 'Kata sandi minimal 8 karakter.';
    elseif ($p !== $p2) $error = 'Konfirmasi kata sandi tidak cocok.';
    else {
        $new = password_hash($p, PASSWORD_DEFAULT);
        $db->begin_transaction();
        $st = $db->prepare('UPDATE users SET password = ? WHERE id_pengguna = ?'); $st->bind_param('si', $new, $r['id_pengguna']); $st->execute();
        $st = $db->prepare('UPDATE password_resets SET dipakai = 1 WHERE id_reset = ?'); $st->bind_param('i', $r['id_reset']); $st->execute();
        $db->commit();
        flash('success', 'Kata sandi berhasil diubah. Silakan login.');
        redirect('login.php');
    }
}
$heading = $r ? 'Kata Sandi Baru' : 'Tautan Tidak Valid';
require __DIR__ . '/includes/auth_top.php'; ?>
<?php if (!$r): ?>
  <p class="auth-sub">Tautan reset sudah kedaluwarsa atau sudah dipakai.</p><a class="btn pill" href="<?= url('lupa.php') ?>">Minta tautan baru</a>
<?php else: ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="auth-form"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <?= auth_field('lock', 'password', 'password', 'Kata Sandi Baru', '', true, 'required minlength="8"') ?>
    <?= auth_field('lock', 'password2', 'password', 'Konfirmasi Kata Sandi', '', true) ?>
    <button class="btn pill">Simpan</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
