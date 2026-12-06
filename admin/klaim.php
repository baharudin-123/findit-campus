<?php
require_once __DIR__ . '/../includes/admin.php';
admin_guard();
$me = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0); $catatan = input('catatan_admin');
    $st = $db->prepare('SELECT c.*, r.status AS status_laporan, r.id_laporan AS rid FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan WHERE c.id_klaim = ?');
    $st->bind_param('i', $id); $st->execute(); $c = $st->get_result()->fetch_assoc();
    if (!$c) { flash('error', 'Klaim tidak ditemukan.'); redirect('admin/klaim.php'); }
    $rid = (int)$c['rid'];

    try {
        if ($aksi === 'setuju' || $aksi === 'tolak') {
            if ($c['status_kepemilikan'] !== 'Menunggu') { flash('error', 'Klaim ini sudah diputuskan.'); redirect('admin/klaim.php'); }
            if ($aksi === 'tolak' && mb_strlen($catatan) < 3) { flash('error', 'Isi catatan admin sebagai alasan penolakan.'); redirect('admin/klaim.php'); }
            if ($aksi === 'setuju') {
                $st = $db->prepare("SELECT COUNT(*) FROM claims WHERE id_laporan = ? AND status_kepemilikan = 'Disetujui'");
                $st->bind_param('i', $rid); $st->execute();
                if ((int)$st->get_result()->fetch_row()[0] > 0) { flash('error', 'Sudah ada klaim lain yang disetujui untuk barang ini.'); redirect('admin/klaim.php'); }
                if (in_array($c['status_laporan'], ['Selesai', 'Dibatalkan'], true)) { flash('error', 'Laporan barang ini sudah ' . $c['status_laporan'] . '.'); redirect('admin/klaim.php'); }
            }
            $baru = $aksi === 'setuju' ? 'Disetujui' : 'Ditolak';
            $db->begin_transaction();
            $st = $db->prepare("UPDATE claims SET status_kepemilikan = ?, id_admin = ?, catatan_admin = ? WHERE id_klaim = ? AND status_kepemilikan = 'Menunggu'");
            $cat = $catatan !== '' ? $catatan : null;
            $st->bind_param('sisi', $baru, $me, $cat, $id); $st->execute();
            if ($st->affected_rows === 1 && $aksi === 'setuju') {
                $st = $db->prepare("UPDATE reports SET status = 'Menunggu Pengembalian' WHERE id_laporan = ?"); $st->bind_param('i', $rid); $st->execute();
                log_status($db, $rid, $me, $c['status_laporan'], 'Menunggu Pengembalian', 'Klaim ' . kode_klaim($id) . ' disetujui');
            }
            $db->commit();
            flash('success', $aksi === 'setuju' ? 'Klaim disetujui.' : 'Klaim ditolak.');
        } elseif ($aksi === 'ubah') {
            $t = $_POST['status_baru'] ?? '';
            if (!in_array($t, ['menunggu', 'pengembalian', 'selesai', 'dibatalkan', 'ditolak'], true)) { flash('error', 'Status tidak valid.'); redirect('admin/klaim.php'); }
            if ($t === 'ditolak' && mb_strlen($catatan) < 3) { flash('error', 'Isi catatan admin sebagai alasan penolakan.'); redirect('admin/klaim.php'); }
            if (in_array($t, ['pengembalian', 'selesai'], true)) {
                $st = $db->prepare("SELECT COUNT(*) FROM claims WHERE id_laporan = ? AND status_kepemilikan = 'Disetujui' AND id_klaim <> ?");
                $st->bind_param('ii', $rid, $id); $st->execute();
                if ((int)$st->get_result()->fetch_row()[0] > 0) { flash('error', 'Sudah ada klaim lain yang disetujui untuk barang ini.'); redirect('admin/klaim.php'); }
            }
            $lamaR = $c['status_laporan']; $newR = $lamaR; $newC = $c['status_kepemilikan']; $cat = $catatan !== '' ? $catatan : null;
            $aktif = in_array($lamaR, ['Menunggu Pengembalian', 'Selesai'], true);
            if ($t === 'menunggu')     { $newC = 'Menunggu'; $cat = null; if ($aktif) $newR = 'Belum Ditemukan'; }
            elseif ($t === 'pengembalian') { $newC = 'Disetujui'; $newR = 'Menunggu Pengembalian'; }
            elseif ($t === 'selesai')  { $newC = 'Disetujui'; $newR = 'Selesai'; }
            elseif ($t === 'dibatalkan') { $newR = 'Dibatalkan'; $cat = $c['catatan_admin']; }
            elseif ($t === 'ditolak')  { $newC = 'Ditolak'; if ($c['status_kepemilikan'] === 'Disetujui' && $aktif) $newR = 'Belum Ditemukan'; }
            $db->begin_transaction();
            $st = $db->prepare('UPDATE claims SET status_kepemilikan = ?, id_admin = ?, catatan_admin = ? WHERE id_klaim = ?');
            $st->bind_param('sisi', $newC, $me, $cat, $id); $st->execute();
            if ($newR !== $lamaR) {
                $st = $db->prepare('UPDATE reports SET status = ? WHERE id_laporan = ?'); $st->bind_param('si', $newR, $rid); $st->execute();
                log_status($db, $rid, $me, $lamaR, $newR, 'Diubah dari Pengajuan Klaim ' . kode_klaim($id));
            }
            $db->commit();
            flash('success', 'Status klaim diperbarui.');
        } elseif ($aksi === 'buka') {
            if ($c['status_kepemilikan'] !== 'Ditolak') { flash('error', 'Hanya klaim yang ditolak yang bisa dibuka kembali.'); redirect('admin/klaim.php'); }
            $st = $db->prepare("UPDATE claims SET status_kepemilikan = 'Menunggu', catatan_admin = NULL WHERE id_klaim = ? AND status_kepemilikan = 'Ditolak'");
            $st->bind_param('i', $id); $st->execute();
            flash('success', 'Klaim dibuka kembali dan menunggu verifikasi. Kalau status barang masih Dibatalkan/Selesai, ubah dulu di menu Barang Temuan sebelum menyetujui.');
        } elseif ($aksi === 'selesai') {
            if ($c['status_kepemilikan'] !== 'Disetujui') { flash('error', 'Hanya klaim yang disetujui yang bisa diselesaikan.'); redirect('admin/klaim.php'); }
            $st = $db->prepare("UPDATE reports SET status = 'Selesai' WHERE id_laporan = ?"); $st->bind_param('i', $rid); $st->execute();
            log_status($db, $rid, $me, $c['status_laporan'], 'Selesai', 'Barang dikembalikan ke pemilik (klaim ' . kode_klaim($id) . ')');
            flash('success', 'Barang ditandai sudah dikembalikan.');
        }
    } catch (mysqli_sql_exception $ex) {
        try { $db->rollback(); } catch (Throwable $t) {}
        flash('error', APP_DEBUG ? 'Database: ' . $ex->getMessage() : 'Terjadi kesalahan saat menyimpan keputusan.');
    }
    redirect('admin/klaim.php' . (!empty($_POST['tab']) ? '?tab=' . urlencode($_POST['tab']) : ''));
}

$tabs = ['' => 'Semua', 'Menunggu' => 'Menunggu Verifikasi', 'Disetujui' => 'Disetujui', 'Ditolak' => 'Ditolak'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? ($_GET['tab'] ?? '') : '';
$cnt = ['' => 0, 'Menunggu' => 0, 'Disetujui' => 0, 'Ditolak' => 0];
foreach ($db->query('SELECT status_kepemilikan s, COUNT(*) n FROM claims GROUP BY status_kepemilikan')->fetch_all(MYSQLI_ASSOC) as $x) { $cnt[$x['s']] = (int)$x['n']; $cnt[''] += (int)$x['n']; }

$q = trim($_GET['q'] ?? ''); $where = ['1=1']; $types = ''; $vals = [];
if ($tab !== '') { $where[] = 'c.status_kepemilikan = ?'; $types .= 's'; $vals[] = $tab; }
if ($q !== '') { $where[] = '(r.nama_barang LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)'; $types .= 'sss'; array_push($vals, "%$q%", "%$q%", "%$q%"); }
$W = implode(' AND ', $where);
$from = "FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan JOIN users u ON u.id_pengguna = c.id_pengguna LEFT JOIN users a ON a.id_pengguna = c.id_admin WHERE $W";

$st = $db->prepare("SELECT COUNT(*) $from"); if ($vals) $st->bind_param($types, ...$vals); $st->execute();
[$off, $page, $pages] = paginate((int)$st->get_result()->fetch_row()[0]);
$st = $db->prepare("SELECT c.*, r.nama_barang, r.foto, r.lokasi, r.status AS status_laporan, u.nama AS pemohon, u.email AS email_pemohon, a.nama AS pemeriksa
    $from ORDER BY (c.status_kepemilikan = 'Menunggu') DESC, c.tanggal_klaim DESC LIMIT 15 OFFSET $off");
if ($vals) $st->bind_param($types, ...$vals); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

admin_header('klaim', 'Cari barang atau pemohon...');
?>
<div class="card"><h3>Daftar Pengajuan Klaim</h3>
  <div class="bar"><?php foreach ($tabs as $k => $l): ?><a class="chip <?= $k === $tab ? 'on' : '' ?>" href="?<?= e(http_build_query(array_filter(['tab' => $k, 'q' => $q]))) ?>"><?= e($l) ?> (<?= $cnt[$k] ?>)</a><?php endforeach; ?></div>
  <div class="tw"><table>
    <tr><th>ID Klaim</th><th>Barang</th><th>Pemohon</th><th>Bukti &amp; Alasan</th><th>Tanggal Ajuan</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $k): $id = (int)$k['id_klaim']; ?>
    <tr><td><?= e(kode_klaim($id)) ?></td><td><?= thumb($k['foto']) ?><?= e($k['nama_barang']) ?></td>
      <td><?= e($k['pemohon']) ?><small><?= e($k['email_pemohon']) ?></small></td>
      <td><?= $k['bukti_kepemilikan'] ? thumb($k['bukti_kepemilikan']) : '' ?><?= e(mb_strimwidth($k['alasan_klaim'], 0, 40, '…')) ?></td>
      <td><?= e(tgl_pendek($k['tanggal_klaim'])) ?></td><td><?= klaim_progress_sbadge($k['status_kepemilikan'], $k['status_laporan']) ?></td>
      <td><?php if ($k['status_kepemilikan'] === 'Menunggu'): ?><button type="button" class="act" data-open="t-v<?= $id ?>">Verifikasi</button><?php endif; ?><button type="button" class="lnk" data-open="t-d<?= $id ?>">Detail</button></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7">Tidak ada pengajuan.</td></tr><?php endif; ?>
  </table></div>
  <?= pager($page, $pages) ?>
</div>

<?php foreach ($rows as $k): $id = (int)$k['id_klaim']; $kode = kode_klaim($id);
  $info = '<div class="mrow">' . thumb($k['foto'], '📦', 'ph') . '<dl>'
    . '<dt>Barang:</dt><dd><b>' . e($k['nama_barang']) . '</b></dd><dt>Lokasi:</dt><dd><b>' . e($k['lokasi']) . '</b></dd>'
    . '<dt>Pemohon:</dt><dd><b>' . e($k['pemohon']) . '</b><br>' . e($k['email_pemohon']) . '</dd>'
    . '<dt>Tanggal Ajuan:</dt><dd><b>' . e(tgl_panjang($k['tanggal_klaim'])) . '</b></dd></dl></div>'
    . '<div class="info"><b>Alasan Klaim</b><div class="sub">' . nl2br(e($k['alasan_klaim'])) . '</div>'
    . ($k['bukti_kepemilikan'] ? '<div class="sub"><b>Foto Bukti</b><br><a href="' . e(url($k['bukti_kepemilikan'])) . '" target="_blank" rel="noopener"><img src="' . e(url($k['bukti_kepemilikan'])) . '" alt="Bukti" style="max-width:100%;max-height:220px;border-radius:6px;margin-top:6px"></a></div>' : '<div class="sub"><i>Tidak ada foto bukti.</i></div>')
    . '</div>'; ?>
<template id="t-d<?= $id ?>">
  <div class="mh"><h3>Detail Klaim <?= e($kode) ?> <?= klaim_progress_sbadge($k['status_kepemilikan'], $k['status_laporan']) ?></h3><button type="button" class="x" data-x>✕</button></div>
  <?= $info ?>
  <?php if ($k['status_kepemilikan'] !== 'Menunggu'): ?><div class="info"><b>Keputusan Admin</b><div class="sub">Oleh: <?= e($k['pemeriksa'] ?? '-') ?><br>Catatan: <?= $k['catatan_admin'] ? nl2br(e($k['catatan_admin'])) : '-' ?></div></div><?php endif; ?>
<?php $cur = $k['status_kepemilikan'] === 'Menunggu' ? 'menunggu' : ($k['status_kepemilikan'] === 'Ditolak' ? 'ditolak'
      : ($k['status_laporan'] === 'Selesai' ? 'selesai' : ($k['status_laporan'] === 'Dibatalkan' ? 'dibatalkan' : 'pengembalian')));
  $opsi = ['menunggu' => 'Menunggu Verifikasi', 'pengembalian' => 'Disetujui – Menunggu Pengembalian', 'selesai' => 'Selesai (Barang Dikembalikan)', 'dibatalkan' => 'Dibatalkan', 'ditolak' => 'Ditolak']; ?>
  <div class="info"><b>Status Barang Temuan</b><div class="sub"><?= sbadge('Temuan', $k['status_laporan']) ?></div></div>
  <form method="post" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
    <label>Ubah Status</label>
    <select name="status_baru"><?php foreach ($opsi as $v => $l): ?><option value="<?= $v ?>" <?= $v === $cur ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <label>Catatan Admin (wajib bila memilih Ditolak)</label><textarea name="catatan_admin" rows="2"></textarea>
    <div class="bt"><button type="button" class="btn-o" data-x>Tutup</button><button class="act">Simpan Status</button></div></form>
</template>
<?php if ($k['status_kepemilikan'] === 'Menunggu'): ?>
<template id="t-v<?= $id ?>">
  <div class="mh"><h3>Verifikasi <?= e($kode) ?></h3><button type="button" class="x" data-x>✕</button></div>
  <p style="font-size:14px"><?= e($k['pemohon']) ?> mengajukan klaim atas <b><?= e($k['nama_barang']) ?></b>. Periksa bukti lalu putuskan.</p>
  <?= $info ?>
  <form method="post" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
    <label>Catatan Admin (wajib bila menolak)</label><textarea name="catatan_admin" rows="2" placeholder="Mis. bukti belum sesuai / silakan ambil di pos keamanan..."></textarea>
    <div class="bt"><button type="button" class="btn-o" data-x>Batal</button>
      <button class="act" style="background:#c0392b" name="aksi" value="tolak">Tolak</button>
      <button class="act" name="aksi" value="setuju">Setujui</button></div></form>
</template>
<?php endif; endforeach; admin_footer(); ?>
