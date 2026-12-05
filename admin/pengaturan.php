<?php
require_once __DIR__ . '/../includes/admin.php';
admin_guard();
$me = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'profil') {
            $nama = input('nama'); $email = strtolower(input('email')); $hp = input('no_hp') ?: null;
            if ($nama === '' || mb_strlen($nama) > 100) { flash('error', 'Nama wajib diisi (maks 100 karakter).'); redirect('admin/pengaturan.php'); }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) { flash('error', 'Format email tidak valid.'); redirect('admin/pengaturan.php'); }
            $st = $db->prepare('SELECT 1 FROM users WHERE email = ? AND id_pengguna <> ?'); $st->bind_param('si', $email, $me); $st->execute();
            if ($st->get_result()->num_rows) { flash('error', 'Email sudah dipakai pengguna lain.'); redirect('admin/pengaturan.php'); }
            $st = $db->prepare('UPDATE users SET nama=?, email=?, no_hp=? WHERE id_pengguna=?'); $st->bind_param('sssi', $nama, $email, $hp, $me); $st->execute();
            set_setting($db, 'lokasi_pengambilan', input('lokasi_pengambilan'));
            $_SESSION['user']['nama'] = $nama; $_SESSION['user']['email'] = $email;
            flash('success', 'Perubahan disimpan.');
        } elseif ($aksi === 'sistem') {
            set_setting($db, 'wajib_bukti_klaim', isset($_POST['wajib_bukti_klaim']) ? '1' : '0');
            set_setting($db, 'notif_email_klaim', isset($_POST['notif_email_klaim']) ? '1' : '0');
            flash('success', 'Pengaturan sistem disimpan.');
        } elseif ($aksi === 'kategori_tambah') {
            $n = input('nama_kategori');
            if ($n === '' || mb_strlen($n) > 100) flash('error', 'Nama kategori wajib diisi (maks 100 karakter).');
            else { $st = $db->prepare('INSERT IGNORE INTO categories (nama_kategori) VALUES (?)'); $st->bind_param('s', $n); $st->execute();
                   flash($st->affected_rows ? 'success' : 'error', $st->affected_rows ? 'Kategori ditambahkan.' : 'Kategori sudah ada.'); }
        } elseif ($aksi === 'kategori_hapus') {
            $id = (int)($_POST['id'] ?? 0);
            try { $st = $db->prepare('DELETE FROM categories WHERE id_kategori = ?'); $st->bind_param('i', $id); $st->execute(); flash('success', 'Kategori dihapus.'); }
            catch (mysqli_sql_exception $ex) { flash('error', 'Kategori tidak bisa dihapus karena masih dipakai oleh laporan.'); }
        } elseif ($aksi === 'sandi') {
            $lama = $_POST['lama'] ?? ''; $baru = $_POST['baru'] ?? '';
            $st = $db->prepare('SELECT password FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $me); $st->execute();
            $h = $st->get_result()->fetch_assoc()['password'] ?? '';
            if (!password_verify($lama, $h)) flash('error', 'Kata sandi lama salah.');
            elseif (strlen($baru) < 8) flash('error', 'Kata sandi baru minimal 8 karakter.');
            else { $nh = password_hash($baru, PASSWORD_DEFAULT); $st = $db->prepare('UPDATE users SET password = ? WHERE id_pengguna = ?'); $st->bind_param('si', $nh, $me); $st->execute(); flash('success', 'Kata sandi diubah.'); }
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', APP_DEBUG ? 'Database: ' . $ex->getMessage() : 'Terjadi kesalahan saat menyimpan data.');
    }
    redirect('admin/pengaturan.php');
}

$st = $db->prepare('SELECT nama, email, no_hp FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $me); $st->execute();
$p = $st->get_result()->fetch_assoc();
$cats = get_categories($db);
admin_header('pengaturan', '', false);
?>
<div class="g2">
  <div class="card"><h3>Profil Administrator &amp; Akun</h3>
    <form method="post" class="fm"><?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
      <label>Nama Lengkap Admin</label><input name="nama" maxlength="100" required value="<?= e($p['nama']) ?>">
      <label>Email Kampus</label><input type="email" name="email" maxlength="100" required value="<?= e($p['email']) ?>">
      <label>Nomor Handphone</label><input type="tel" name="no_hp" maxlength="30" value="<?= e($p['no_hp'] ?? '') ?>">
      <label>Lokasi Pengambilan Barang</label><textarea name="lokasi_pengambilan" rows="4" placeholder="Mis. Pos Keamanan Kampus D, jam 08.00–16.00"><?= e(setting($db, 'lokasi_pengambilan')) ?></textarea>
      <div class="bt2"><a class="btn-o" href="" style="padding:8px 18px;border-radius:99px">Reset</a><button class="act" style="padding:9px 18px">Simpan Perubahan</button></div>
    </form></div>
  <div style="display:grid;gap:20px;align-content:start">
    <div class="card" style="margin:0"><h3>Pengaturan Sistem &amp; Kategori</h3>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="sistem">
        <div class="trow">Wajib Upload Foto Bukti Klaim<label class="tg"><input type="checkbox" name="wajib_bukti_klaim" <?= setting($db, 'wajib_bukti_klaim') === '1' ? 'checked' : '' ?>><span></span></label></div>
        <div class="trow">Notifikasi Email Pengajuan Klaim Baru<label class="tg"><input type="checkbox" name="notif_email_klaim" <?= setting($db, 'notif_email_klaim') === '1' ? 'checked' : '' ?>><span></span></label></div>
        <button class="act" style="padding:8px 16px;margin-bottom:14px">Simpan Pengaturan</button></form>
      <p style="font-size:14px;font-weight:600;margin:4px 0 8px">Kategori Barang Aktif</p>
      <div><?php foreach ($cats as $c): ?><span class="tagc"><?= e($c['nama_kategori']) ?>
        <form method="post" data-confirm="Hapus kategori <?= e($c['nama_kategori']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="kategori_hapus"><input type="hidden" name="id" value="<?= (int)$c['id_kategori'] ?>"><button aria-label="Hapus">×</button></form></span><?php endforeach; ?>
        <button type="button" class="tagc" style="border:0" data-open="t-kat">＋ Tambah</button></div>
    </div>
    <div class="card" style="margin:0"><h3>Keamanan Kata Sandi</h3>
      <form method="post" class="fm"><?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
        <label>Kata Sandi Lama</label><input type="password" name="lama" required autocomplete="current-password">
        <label>Kata Sandi Baru (min. 8 karakter)</label><input type="password" name="baru" minlength="8" required autocomplete="new-password">
        <button class="btn-o" style="margin-top:6px;border-radius:6px">Ubah Kata Sandi</button></form></div>
  </div>
</div>
<template id="t-kat">
  <form method="post" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?><input type="hidden" name="aksi" value="kategori_tambah">
    <div class="mh"><h3>Tambah Kategori</h3><button type="button" class="x" data-x>✕</button></div>
    <input name="nama_kategori" placeholder="Nama kategori" maxlength="100" required>
    <div class="bt"><button type="button" class="btn-o" data-x>Batal</button><button class="act">Tambah</button></div></form>
</template>
<?php admin_footer(); ?>
