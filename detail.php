<?php
$title = 'Detail Barang - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';
require_login();

$r = get_report($db, (int)($_GET['id'] ?? 0));
if (!$r) { http_response_code(404); flash('error', 'Laporan tidak ditemukan.'); redirect('cari.php'); }
$owner = $r['id_pengguna'] == current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $owner && ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_check();
    try {
        $st = $db->prepare('DELETE FROM reports WHERE id_laporan = ? AND id_pengguna = ?');
        $st->bind_param('ii', $r['id_laporan'], $r['id_pengguna']); $st->execute();
        delete_file($r['foto']);
        flash('success', 'Laporan berhasil dihapus.'); redirect('index.php');
    } catch (mysqli_sql_exception $ex) {
        flash('error', 'Laporan tidak bisa dihapus karena sudah memiliki klaim. Ubah statusnya menjadi Dibatalkan.');
        redirect('detail.php?id=' . $r['id_laporan']);
    }
}
require __DIR__ . '/includes/header.php'; ?>
<?= back_button('cari.php') ?>
<div class="panel detail">
  <div><h1 style="text-align:center"><?= e($r['nama_barang']) ?></h1>
    <?php if ($r['foto']): ?><img class="big-img" src="<?= url(e($r['foto'])) ?>" alt=""><?php else: ?><div class="ph" style="height:220px">📦</div><?php endif; ?></div>
  <div>
    <p><b>Kategori :</b> <?= e($r['nama_kategori']) ?></p>
    <p><b>Lokasi :</b> <?= e($r['lokasi']) ?></p>
    <p><b>Tanggal :</b> <?= e(date('j F Y', strtotime($r['tanggal_kejadian']))) ?></p>
    <p><b>Deskripsi :</b> <?= nl2br(e($r['deskripsi'])) ?></p>
    <p><b>Status :</b> <?= badge($r['jenis_laporan']) ?></p>
    <p><b>Pelapor :</b> <?= e($r['pelapor']) ?></p>
    <?php if ($owner): ?>
      <div class="two"><a class="btn big" href="<?= url('edit.php?id=' . (int)$r['id_laporan']) ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Hapus laporan ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><button class="btn big danger" style="width:100%">Hapus</button></form></div>
    <?php elseif ($r['jenis_laporan'] === 'Temuan' && $r['status'] !== 'Selesai'): ?>
      <a class="btn big" style="display:block;text-align:center" href="<?= url('klaim.php?id=' . (int)$r['id_laporan']) ?>">Ajukan Klaim Barang</a>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
