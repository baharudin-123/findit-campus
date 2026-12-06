<?php
require_once __DIR__ . '/../includes/admin_reports.php';
admin_guard();

$count = fn(string $sql) => (int)$db->query($sql)->fetch_row()[0];
$stats = [
    ['barang-hilang.jpg', 'Total Barang Hilang', $count("SELECT COUNT(*) FROM reports WHERE jenis_laporan='Hilang'")],
    ['barang-temuan.jpg', 'Total Barang Temuan', $count("SELECT COUNT(*) FROM reports WHERE jenis_laporan='Temuan'")],
    ['menunggu-verif.jpg', 'Klaim Menunggu Verifikasi', $count("SELECT COUNT(*) FROM claims WHERE status_kepemilikan='Menunggu'")],
<<<<<<< HEAD
    ['selesai.jpg', 'Barang Selesai Diklaim / Dikembalikan', $count("SELECT COUNT(DISTINCT r.id_laporan) FROM reports r JOIN claims c ON c.id_laporan = r.id_laporan WHERE r.status='Selesai' AND c.status_kepemilikan='Disetujui'")],
=======
    ['selesai.jpg', 'Barang Selesai Diklaim / Dikembalikan', $count("SELECT COUNT(*) FROM reports WHERE status='Selesai'")],
>>>>>>> a0b9b1a13ea356cc60d6b15f5a519d553ee82fda
];

$q = trim($_GET['q'] ?? '');
$sql = "SELECT r.*, c.nama_kategori, u.nama AS pelapor, u.email AS email_pelapor,
        (SELECT COUNT(*) FROM claims k WHERE k.id_laporan = r.id_laporan) AS jml_klaim
        FROM reports r JOIN categories c ON c.id_kategori = r.id_kategori JOIN users u ON u.id_pengguna = r.id_pengguna";
if ($q !== '') { $st = $db->prepare("$sql WHERE r.nama_barang LIKE ? OR u.nama LIKE ? ORDER BY r.tanggal_dibuat DESC LIMIT 15"); $like = "%$q%"; $st->bind_param('ss', $like, $like); }
else $st = $db->prepare("$sql ORDER BY r.tanggal_dibuat DESC LIMIT 15");
$st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

admin_header('dashboard', 'Cari barang, laporan...');
?>
<div class="stats"><?php foreach ($stats as $s): ?><div class="stat"><img class="stat-ico" src="<?= e(url('assets/img/' . $s[0])) ?>" alt=""><div style="font-size:14px;margin-top:8px"><?= e($s[1]) ?></div><b><?= $s[2] ?></b></div><?php endforeach; ?></div>
<div class="card"><h3>Aktivitas Laporan &amp; Temuan Terbaru</h3>
  <div class="tw"><table>
    <tr><th>ID</th><th>Barang</th><th>Jenis Laporan</th><th>Lokasi</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): $id = (int)$r['id_laporan']; $j = $r['jenis_laporan']; ?>
    <tr><td><?= e(kode_laporan($j, $id)) ?></td><td><?= thumb($r['foto']) ?><?= e($r['nama_barang']) ?></td><td><?= $j === 'Hilang' ? 'Barang Hilang' : 'Barang Temuan' ?></td>
      <td><?= e($r['lokasi']) ?></td><td><?= e(tgl_pendek($r['tanggal_kejadian'])) ?></td><td><?= sbadge($j, $r['status']) ?></td>
      <td><button type="button" class="act" data-open="t-d<?= $id ?>">Detail</button></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7">Belum ada laporan.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php foreach ($rows as $r): $id = (int)$r['id_laporan']; ?>
<template id="t-d<?= $id ?>"><?= report_detail_html($r, $r['jenis_laporan']) ?>
  <div class="bt"><a class="btn-o" href="<?= e(url(report_url($r['jenis_laporan']))) ?>">Kelola di Daftar</a><button type="button" class="act" data-x>Tutup</button></div></template>
<?php endforeach; admin_footer(); ?>
