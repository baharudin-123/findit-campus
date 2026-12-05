<?php
$title = 'Status Saya - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';
require_once __DIR__ . '/includes/status_label.php';
require_login();

$uid = current_user()['id'];
$tab = ($_GET['tab'] ?? '') === 'klaim' ? 'klaim' : 'laporan';

if ($tab === 'laporan') {
    $st = $db->prepare('SELECT r.id_laporan, r.nama_barang, r.foto, r.tanggal_kejadian, r.jenis_laporan, r.status,
        (SELECT COUNT(*) FROM claims c WHERE c.id_laporan = r.id_laporan) AS jumlah_klaim
        FROM reports r WHERE r.id_pengguna = ? ORDER BY r.tanggal_dibuat DESC');
} else {
    $st = $db->prepare('SELECT c.id_klaim, c.status_kepemilikan, c.tanggal_klaim, r.nama_barang, r.foto, r.status AS status_laporan
        FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan WHERE c.id_pengguna = ? ORDER BY c.tanggal_klaim DESC');
}
$st->bind_param('i', $uid); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
require __DIR__ . '/includes/header.php'; ?>
<?= back_button('lapor.php', 'Lapor Barang') ?>
<div class="tabs" style="margin-top:16px">
  <a class="tab <?= $tab === 'laporan' ? 'on' : '' ?>" href="<?= url('status.php') ?>">Laporan Saya</a>
  <a class="tab <?= $tab === 'klaim' ? 'on' : '' ?>" href="<?= url('status.php?tab=klaim') ?>">Pengajuan Klaim</a>
  <a class="btn" style="margin-left:auto" href="<?= url('lapor.php') ?>">Lapor Barang</a>
</div>
<div class="table-wrap"><table>
<?php if ($tab === 'laporan'): ?>
  <tr><th>No</th><th>Foto</th><th>Nama Barang</th><th>Tanggal</th><th>Status Laporan</th><th>Status Klaim</th><th>Aksi</th></tr>
  <?php foreach ($rows as $i => $r): ?>
  <tr><td><?= $i + 1 ?></td><td><?php if ($r['foto']): ?><img class="thumb" src="<?= url(e($r['foto'])) ?>" alt=""><?php endif; ?></td>
    <td><?= e($r['nama_barang']) ?></td><td><?= e(date('j M Y', strtotime($r['tanggal_kejadian']))) ?></td>
    <td><?= badge($r['jenis_laporan']) ?></td>
    <td><?= report_progress_cell($r) ?></td>
    <td><a class="btn sm" href="<?= url('detail.php?id=' . (int)$r['id_laporan']) ?>">Lihat</a></td></tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr><th>No</th><th>Foto</th><th>Nama Barang</th><th>Tanggal Pengajuan</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($rows as $i => $r): ?>
  <tr><td><?= $i + 1 ?></td><td><?php if ($r['foto']): ?><img class="thumb" src="<?= url(e($r['foto'])) ?>" alt=""><?php endif; ?></td>
    <td><?= e($r['nama_barang']) ?></td><td><?= e(date('j M Y', strtotime($r['tanggal_klaim']))) ?></td>
    <td><?= claim_progress_badge($r['status_kepemilikan'], $r['status_laporan']) ?></td>
    <td><a class="btn sm" href="<?= url('klaim_detail.php?id=' . (int)$r['id_klaim']) ?>">Lihat</a></td></tr>
  <?php endforeach; ?>
<?php endif; ?>
</table>
<?php if (!$rows): ?><p style="text-align:center">Belum ada data.</p><?php endif; ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
