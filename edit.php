<?php
$title = 'Edit Laporan - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';
require_login();

$r = get_report($db, (int)($_GET['id'] ?? 0));
if (!$r || $r['id_pengguna'] != current_user()['id']) { http_response_code(403); flash('error', 'Anda tidak berhak mengubah laporan ini.'); redirect('index.php'); }

$errors = []; $d = $r;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$d, $errors] = validate_report($db, true);
    if (!$errors && $d['jenis_laporan'] !== $r['jenis_laporan']) {
        $st = $db->prepare('SELECT 1 FROM claims WHERE id_laporan = ? LIMIT 1');
        $st->bind_param('i', $r['id_laporan']); $st->execute();
        if ($st->get_result()->num_rows) $errors[] = 'Jenis laporan tidak bisa diubah karena sudah ada klaim untuk barang ini.';
    }
    $foto = $r['foto']; $baru = null;
    if (!$errors) { try { $baru = save_image('foto', 'reports'); } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); } }
    if (!$errors) {
        if ($baru) $foto = $baru;
        $db->begin_transaction();
        $msg = sync_claims_on_status($db, $r, $d['status']);
        if ($msg) { $db->rollback(); if ($baru) delete_file($baru); $errors[] = $msg; }
    }
    if (!$errors) {
        $st = $db->prepare('UPDATE reports SET id_kategori=?, jenis_laporan=?, nama_barang=?, deskripsi=?, lokasi=?, tanggal_kejadian=?, foto=?, status=? WHERE id_laporan=? AND id_pengguna=?');
        $st->bind_param('isssssssii', $d['id_kategori'], $d['jenis_laporan'], $d['nama_barang'], $d['deskripsi'], $d['lokasi'], $d['tanggal_kejadian'], $foto, $d['status'], $r['id_laporan'], $r['id_pengguna']);
        $st->execute();
        $db->commit();
        if ($baru) delete_file($r['foto']);
        flash('success', 'Laporan berhasil diperbarui.');
        redirect('detail.php?id=' . $r['id_laporan']);
    }
}
require __DIR__ . '/includes/header.php'; ?>
<?= back_button('detail.php?id=' . (int)$r['id_laporan']) ?>
<h1 style="text-align:center">Edit Laporan</h1>
<?php report_form($d, get_categories($db), $errors, true); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
