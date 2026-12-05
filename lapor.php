<?php
$title = 'Lapor Barang - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';
require_login();

if (isset($_GET['berhasil'])) {
    $s = ['title' => 'Laporan Berhasil Dikirim', 'text' => 'Yey, laporan barang kamu udah berhasil diposting dan bisa dilihat sama pengguna lain',
          'b1' => ['Lihat Laporan Saya', 'status.php'], 'b2' => ['Kembali ke Beranda', 'index.php']];
    require __DIR__ . '/includes/success.php'; exit;
}

$errors = []; $d = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$d, $errors] = validate_report($db);
    $foto = null;
    if (!$errors) { try { $foto = save_image('foto', 'reports'); } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); } }
    if (!$errors) {
        $uid = current_user()['id'];
        $st = $db->prepare('INSERT INTO reports (id_pengguna, id_kategori, jenis_laporan, nama_barang, deskripsi, lokasi, tanggal_kejadian, foto) VALUES (?,?,?,?,?,?,?,?)');
        $st->bind_param('iissssss', $uid, $d['id_kategori'], $d['jenis_laporan'], $d['nama_barang'], $d['deskripsi'], $d['lokasi'], $d['tanggal_kejadian'], $foto);
        $st->execute();
        redirect('lapor.php?berhasil=1');
    }
}
require __DIR__ . '/includes/header.php'; ?>
<?= back_button('index.php') ?>
<div class="topbar"><h1 style="margin:0">Lapor Barang</h1><a class="btn" href="<?= url('status.php') ?>">Status Saya</a></div>
<?php report_form($d, get_categories($db), $errors); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
