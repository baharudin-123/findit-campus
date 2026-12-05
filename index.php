<?php
$title = 'FindIt Campus';
require __DIR__ . '/includes/header.php';

$rows = $db->query("SELECT id_laporan, nama_barang, lokasi, tanggal_kejadian, jenis_laporan, foto
                    FROM reports WHERE status <> 'Dibatalkan'
                    ORDER BY tanggal_dibuat DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);
?>
<section class="hero">
  <div>
    <h1>TEMUKAN KEMBALI BARANGMU BERSAMA <span>FINDIT CAMPUS</span>!</h1>
    <p style="font-size:20px;font-weight:500">FindIt Campus adalah platform informasi kehilangan dan penemuan barang khusus <b>mahasiswa Universitas Gunadarma</b>. Website ini hadir untuk memudahkan mahasiswa mencari, melaporkan, dan menemukan kembali barang yang hilang melalui satu platform terpusat.</p>
    <p><a class="btn big" href="<?= url('cari.php') ?>">Cari Barang</a> <a class="btn big" href="<?= url('lapor.php') ?>">Lapor Barang</a></p>
  </div>
  <img class="hero-img" src="<?= url('assets/img/hero.jpg') ?>" alt="Ilustrasi mahasiswa mencari barang hilang di kampus">
</section>
<h2>Barang Terbaru</h2>
<div class="grid">
<?php if (!$rows): ?><p>Belum ada laporan barang.</p><?php endif; ?>
<?php foreach ($rows as $r): $hilang = $r['jenis_laporan'] === 'Hilang'; ?>
  <div class="card">
    <?php if ($r['foto']): ?><img src="<?= url(e($r['foto'])) ?>" alt=""><?php else: ?><div class="ph">📦</div><?php endif; ?>
    <h3><?= e($r['nama_barang']) ?></h3>
    <div class="meta"><span>📍 <?= e($r['lokasi']) ?></span></div>
    <div class="meta"><span>📅 <?= e(date('j M Y', strtotime($r['tanggal_kejadian']))) ?></span>
      <span class="badge <?= $hilang ? 'b-d' : 'b-t' ?>"><?= $hilang ? 'Dicari' : 'Ditemukan' ?></span></div>
    <a class="btn sm" href="<?= url('detail.php?id=' . (int)$r['id_laporan']) ?>">Detail</a>
  </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
