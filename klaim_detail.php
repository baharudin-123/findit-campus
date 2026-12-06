<?php
$title = 'Detail Klaim - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';
require_once __DIR__ . '/includes/status_label.php';
require_login();

$st = $db->prepare('SELECT c.*, r.nama_barang, r.foto, r.lokasi, r.status AS status_laporan, r.id_pengguna AS id_penemu, f.nama AS penemu, f.email AS email_penemu, f.no_hp AS hp_penemu
    FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan JOIN users f ON f.id_pengguna = r.id_pengguna
    WHERE c.id_klaim = ? AND c.id_pengguna = ?');
$id = (int)($_GET['id'] ?? 0); $uid = current_user()['id'];
$st->bind_param('ii', $id, $uid); $st->execute();
$c = $st->get_result()->fetch_assoc();
if (!$c) { flash('error', 'Klaim tidak ditemukan.'); redirect('status.php?tab=klaim'); }

require __DIR__ . '/includes/header.php'; ?>
<?= back_button('status.php?tab=klaim') ?>
<?php if ($c['status_kepemilikan'] === 'Disetujui' && $c['status_laporan'] === 'Dibatalkan'): ?>
  <div class="flash error" style="margin:16px 0">Laporan barang ini dibatalkan oleh admin. Hubungi admin kalau ada pertanyaan.</div>
<?php elseif ($c['status_kepemilikan'] === 'Disetujui'): ?>
  <div class="flash success" style="margin:16px 0"><?= $c['status_laporan'] === 'Selesai' ? 'Barang sudah dikembalikan kepada kamu. Proses klaim selesai.' : 'Selamat! Pengajuan barang klaim kamu telah disetujui oleh administrator FindIt Campus' ?></div>
<?php endif; ?>
<div class="panel detail">
  <div><h1 style="text-align:center"><?= e($c['nama_barang']) ?></h1>
    <?php if ($c['foto']): ?><img class="big-img" src="<?= url(e($c['foto'])) ?>" alt=""><?php else: ?><div class="ph" style="height:180px">📦</div><?php endif; ?></div>
  <div>
    <p><b>Barang :</b> <?= e($c['nama_barang']) ?></p>
    <p><b>Pelapor :</b> <?= e($c['penemu']) ?></p>
    <p><b>Tanggal :</b> <?= e(date('j F Y', strtotime($c['tanggal_klaim']))) ?></p>
    <p><b>Status :</b> <?= claim_progress_badge($c['status_kepemilikan'], $c['status_laporan']) ?></p>
    <p><b>Alasan klaim :</b> <?= nl2br(e($c['alasan_klaim'])) ?></p>
    <?php if ($c['bukti_kepemilikan']): ?><p><b>Bukti :</b><br><img class="thumb" style="width:160px;height:auto" src="<?= url(e($c['bukti_kepemilikan'])) ?>" alt=""></p><?php endif; ?>
    <?php if ($c['catatan_admin']): ?><p><b>Catatan admin :</b> <?= nl2br(e($c['catatan_admin'])) ?></p><?php endif; ?>
  </div>
</div>
<?php if ($c['status_kepemilikan'] === 'Disetujui' && !in_array($c['status_laporan'], ['Selesai', 'Dibatalkan'], true)):
  $wa = wa_link($c['hp_penemu'], 'Halo ' . $c['penemu'] . ', saya pengklaim barang "' . $c['nama_barang'] . '" di FindIt Campus. Klaim saya sudah disetujui admin, kapan kita bisa ketemu?'); ?>
  <div class="panel" style="max-width:520px;margin:20px auto;text-align:center">
    <h2>Informasi Kontak Penemu</h2>
    <p><b><?= e($c['penemu']) ?></b><br><?= e($c['email_penemu']) ?><?php if ($c['hp_penemu']): ?><br><?= e($c['hp_penemu']) ?><?php endif; ?></p>
    <p>Hubungi penemu untuk janjian pengambilan barang.</p>
    <?php if ($wa): ?><a class="btn big" href="<?= e($wa) ?>" target="_blank" rel="noopener">Hubungi via WhatsApp</a>
    <?php else: ?><a class="btn big" href="mailto:<?= e($c['email_penemu']) ?>?subject=<?= rawurlencode('Pengambilan barang: ' . $c['nama_barang']) ?>">Hubungi via Email</a><?php endif; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
