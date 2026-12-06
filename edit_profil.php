<?php
$title = 'Edit Profil - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/upload.php';
require_login();

$uid = current_user()['id'];
$st = $db->prepare('SELECT nama, email, no_hp, password, foto_profil, tanggal_dibuat FROM users WHERE id_pengguna = ?');
$st->bind_param('i', $uid); $st->execute(); $me = $st->get_result()->fetch_assoc();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = input('nama'); $hp = input('no_hp'); $cur = $_POST['sandi_lama'] ?? ''; $new = $_POST['sandi_baru'] ?? ''; $conf = $_POST['sandi_konfirmasi'] ?? '';
    $ubahSandi = ($cur . $new . $conf) !== '';
    if ($nama === '' || mb_strlen($nama) > 100) $errors[] = 'Nama lengkap wajib diisi (maks 100 karakter).';
    if ($ubahSandi) {
        if (!password_verify($cur, $me['password'])) $errors[] = 'Kata sandi saat ini salah.';
        if (strlen($new) < 8) $errors[] = 'Kata sandi baru minimal 8 karakter.';
        if ($new !== $conf) $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
    }
    if ($hp !== '' && !preg_match('/^\+?[0-9 \-]{9,20}$/', $hp)) $errors[] = 'Nomor HP tidak valid (contoh: 08123456789).';
    $foto = null;
    if (!$errors) { try { $foto = save_image('foto', 'profil'); } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); } }
    if (!$errors) {
        $path = $foto ?: $me['foto_profil'];
        $hpDb = $hp !== '' ? $hp : null;
        $st = $db->prepare('UPDATE users SET nama = ?, no_hp = ?, foto_profil = ? WHERE id_pengguna = ?');
        $st->bind_param('sssi', $nama, $hpDb, $path, $uid); $st->execute();
        if ($foto) delete_file($me['foto_profil']);
        if ($ubahSandi) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $st = $db->prepare('UPDATE users SET password = ? WHERE id_pengguna = ?');
            $st->bind_param('si', $hash, $uid); $st->execute();
        }
        $_SESSION['user']['nama'] = $nama; $_SESSION['user']['foto'] = $path;
        flash('success', 'Profil berhasil diperbarui.');
        redirect('edit_profil.php');
    }
    $me['nama'] = $nama; $me['no_hp'] = $hp;
}
$f = flash();
function pw_field(string $name, string $ph): string {
    return '<div class="pill-field"><input type="password" name="' . $name . '" placeholder="' . $ph . '" autocomplete="off"><button type="button" class="eye" data-eye aria-label="Tampilkan/sembunyikan">' . icon('eye') . '</button></div>';
}
?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head><body class="profile-page">
<form method="post" enctype="multipart/form-data" class="profile-card"><?= csrf_field() ?>
  <div class="pc-head"><h1>Edit Profil</h1><a class="x" href="<?= url('index.php') ?>" aria-label="Tutup"><?= icon('x', 18) ?></a></div>
  <hr class="purple">
  <?php if ($f): ?><div class="flash <?= e($f['type']) ?>" style="margin:0 0 14px"><?= e($f['msg']) ?></div><?php endif; ?>
  <?php foreach ($errors as $m): ?><p class="err"><?= e($m) ?></p><?php endforeach; ?>
  <div class="pc-body">
    <div class="pc-left">
      <div class="av-wrap" id="avw"><?= avatar($me['foto_profil'], 200) ?>
        <button type="button" class="cam" id="cam" aria-label="Ubah foto"><?= icon('camera', 26) ?></button></div>
      <button type="button" class="btn-outline" id="ubah">Ubah Foto</button>
      <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" hidden>
    </div>
    <div class="pc-right">
      <label>Nama Lengkap:</label>
      <div class="pill-field alt"><input name="nama" maxlength="100" required value="<?= e($me['nama']) ?>"></div>
      <label>Email:</label>
      <div class="pill-field"><input value="<?= e($me['email']) ?>" disabled></div>
      <label>No. WhatsApp (opsional, dipakai penemu/pengklaim untuk janjian):</label>
      <div class="pill-field alt"><input type="tel" name="no_hp" maxlength="20" placeholder="08123456789" value="<?= e($me['no_hp'] ?? '') ?>"></div>
      <label>Tanggal Daftar:</label>
      <div class="pill-field alt"><?= icon('calendar') ?><input value="<?= e(date('j F Y', strtotime($me['tanggal_dibuat']))) ?>" disabled></div>
      <hr>
      <h3><?= icon('lock', 24) ?> Ubah Kata Sandi</h3>
      <?= pw_field('sandi_lama', 'Kata sandi saat ini') ?>
      <?= pw_field('sandi_baru', 'Kata sandi baru') ?>
      <?= pw_field('sandi_konfirmasi', 'Konfirmasi kata sandi baru') ?>
    </div>
  </div>
  <div class="pc-foot"><a class="btn-outline" href="<?= url('index.php') ?>">Batal</a><button class="btn pill">Simpan Perubahan</button></div>
</form>
<script>
document.querySelectorAll('[data-eye]').forEach(b => b.addEventListener('click', () => {
  const i = b.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password';
}));
const foto = document.getElementById('foto');
['ubah', 'cam'].forEach(id => document.getElementById(id).addEventListener('click', () => foto.click()));
foto.addEventListener('change', () => {
  const file = foto.files[0]; if (!file) return;
  document.querySelector('#avw .av').innerHTML = '<img alt="" src="' + URL.createObjectURL(file) + '">';
});
</script>
</body></html>
