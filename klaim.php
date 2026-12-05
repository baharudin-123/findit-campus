<?php
$title = 'Ajukan Klaim - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';
require_login();

if (isset($_GET['berhasil'])) {
    $s = ['title' => 'Pengajuan Klaim Berhasil!', 'text' => 'Pengajuan klaim barang kamu telah dikirim dan sedang menunggu pemeriksaan dari Admin',
          'b1' => ['Lihat Status Klaim', 'status.php?tab=klaim'], 'b2' => ['Kembali ke Beranda', 'index.php']];
    require __DIR__ . '/includes/success.php'; exit;
}

$uid = current_user()['id'];
$r = get_report($db, (int)($_GET['id'] ?? 0));
$stop = function (string $m) { flash('error', $m); redirect('cari.php'); };
if (!$r) $stop('Laporan tidak ditemukan.');
if ($r['jenis_laporan'] !== 'Temuan') $stop('Klaim hanya bisa diajukan untuk barang temuan.');
if (in_array($r['status'], ['Selesai', 'Dibatalkan'], true)) $stop('Laporan ini sudah tidak menerima klaim.');
if ((int)$r['id_pengguna'] === $uid) $stop('Anda tidak bisa mengklaim laporan milik sendiri.');

$st = $db->prepare("SELECT 1 FROM claims WHERE id_laporan = ? AND id_pengguna = ? AND status_kepemilikan IN ('Menunggu','Disetujui')");
$st->bind_param('ii', $r['id_laporan'], $uid); $st->execute();
if ($st->get_result()->num_rows) { flash('error', 'Anda sudah mengajukan klaim untuk barang ini.'); redirect('status.php?tab=klaim'); }

$errors = []; $alasan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $alasan = input('alasan_klaim'); $bukti = null;
    if (mb_strlen($alasan) < 10) $errors[] = 'Alasan klaim minimal 10 karakter.';
    if (!$errors) { try { $bukti = save_image('bukti', 'claims'); } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); } }
    if (!$errors) {
        $st = $db->prepare('INSERT INTO claims (id_pengguna, id_laporan, alasan_klaim, bukti_kepemilikan) VALUES (?,?,?,?)');
        $st->bind_param('iiss', $uid, $r['id_laporan'], $alasan, $bukti); $st->execute();
        redirect('klaim.php?berhasil=1');
    }
}
require __DIR__ . '/includes/header.php'; ?>
<?= back_button('detail.php?id=' . (int)$r['id_laporan']) ?>
<h1>Ajukan Klaim</h1>
<div class="panel detail">
  <div><?php if ($r['foto']): ?><img class="big-img" src="<?= url(e($r['foto'])) ?>" alt=""><?php else: ?><div class="ph" style="height:180px">📦</div><?php endif; ?>
    <h2 style="text-align:center"><?= e($r['nama_barang']) ?></h2></div>
  <div><p><b>Tanggal Temuan:</b> <?= e(date('j F Y', strtotime($r['tanggal_kejadian']))) ?></p><p><b>Lokasi:</b> <?= e($r['lokasi']) ?></p></div>
</div>
<?php foreach ($errors as $m): ?><p class="err"><?= e($m) ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="panel-form"><?= csrf_field() ?>
  <div><label>Alasan Klaim:</label><textarea name="alasan_klaim" rows="4" required minlength="10"><?= e($alasan) ?></textarea></div>
  <div><label>Lampirkan Bukti (Opsional, foto maks 2 MB):</label><input type="file" name="bukti" accept="image/jpeg,image/png,image/webp"></div>
  <div class="two"><a class="btn ghost big" href="<?= url('detail.php?id=' . (int)$r['id_laporan']) ?>">Batal</a><button class="btn big">Kirim Klaim</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
