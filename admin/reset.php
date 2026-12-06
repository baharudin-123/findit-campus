<?php
require_once __DIR__ . '/../includes/admin.php';
$u = current_user();
if ($u && $u['peran'] === 'admin') redirect('admin/index.php');

$token = $_POST['token'] ?? $_GET['token'] ?? '';
$hash = hash('sha256', $token);
$st = $db->prepare("SELECT pr.id_reset, pr.id_pengguna FROM password_resets pr JOIN users u ON u.id_pengguna = pr.id_pengguna
    WHERE pr.token_hash = ? AND pr.dipakai = 0 AND pr.kedaluwarsa > NOW() AND u.peran = 'admin' AND u.status_akun = 'Aktif'");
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
        $st = $db->prepare('UPDATE password_resets SET dipakai = 1 WHERE id_pengguna = ?'); $st->bind_param('i', $r['id_pengguna']); $st->execute();
        $db->commit();
        flash('success', 'Kata sandi admin berhasil diubah. Silakan login.');
        redirect('admin/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>FIND IT – Atur Ulang Kata Sandi Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>?v=4">
</head><body>
<div class="login">
  <div class="l"><div class="logo"><img class="logo-img" src="<?= e(url('assets/img/logo3.png')) ?>" alt="FIND IT Campus Lost &amp; Found"></div></div>
  <div class="r">
<?php if (!$r): ?>
  <form onsubmit="return false">
    <span class="pill">PORTAL ADMIN</span>
    <h1>Tautan Tidak Valid</h1>
    <p class="s">Tautan reset sudah kedaluwarsa atau sudah dipakai.</p>
    <a class="btn" href="<?= e(url('admin/lupa.php')) ?>" style="text-align:center;text-decoration:none">Minta Tautan Baru</a>
    <a class="btn-o" href="<?= e(url('admin/login.php')) ?>">Kembali ke Login Admin</a>
  </form>
<?php else: ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <span class="pill">PORTAL ADMIN</span>
    <h1>Atur Ulang Kata Sandi</h1>
    <p class="s">Buat kata sandi baru untuk akun admin Anda (minimal 8 karakter).</p>
    <label>Kata Sandi Baru</label>
    <div class="pwrap"><input type="password" name="password" minlength="8" placeholder="Kata Sandi Baru..." required autocomplete="new-password"><button type="button" class="eye" data-eye aria-label="Tampilkan kata sandi"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg></button></div>
    <label>Konfirmasi Kata Sandi</label>
    <div class="pwrap"><input type="password" name="password2" placeholder="Ulangi kata sandi..." required autocomplete="new-password"><button type="button" class="eye" data-eye aria-label="Tampilkan kata sandi"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg></button></div>
    <div class="err"><?= e($error) ?></div>
    <button class="btn">Simpan Kata Sandi</button>
    <a class="btn-o" href="<?= e(url('admin/login.php')) ?>">Batal</a>
  </form>
<?php endif; ?>
  </div>
</div>
<div class="ov" id="ov" hidden><div class="md w" id="md"></div></div>
<script src="<?= e(url('admin/assets/admin.js')) ?>?v=1"></script>
</body></html>
