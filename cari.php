<?php
$title = 'Cari Barang - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/reports.php';

$q = trim($_GET['q'] ?? ''); $jenis = $_GET['jenis'] ?? ''; $kat = (int)($_GET['kategori'] ?? 0);
$where = ["r.status <> 'Dibatalkan'"]; $types = ''; $vals = [];
if ($q !== '') { $where[] = '(r.nama_barang LIKE ? OR r.deskripsi LIKE ?)'; $types .= 'ss'; $vals[] = $vals[] = "%$q%"; }
if (in_array($jenis, ['Hilang', 'Temuan'], true)) { $where[] = 'r.jenis_laporan = ?'; $types .= 's'; $vals[] = $jenis; }
if ($kat > 0) { $where[] = 'r.id_kategori = ?'; $types .= 'i'; $vals[] = $kat; }

$sql = 'SELECT r.id_laporan, r.nama_barang, r.lokasi, r.tanggal_kejadian, r.jenis_laporan, r.foto FROM reports r WHERE '
     . implode(' AND ', $where) . ' ORDER BY r.tanggal_dibuat DESC LIMIT 60';
$st = $db->prepare($sql);
if ($vals) $st->bind_param($types, ...$vals);
$st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$cats = get_categories($db);
$link = fn($j) => '?' . http_build_query(array_filter(['q' => $q, 'jenis' => $j, 'kategori' => $kat ?: null]));

require __DIR__ . '/includes/header.php'; ?>
<h1>Cari Barang</h1>
<form method="get" class="bar">
  <input name="q" placeholder="Cari barang..." value="<?= e($q) ?>">
  <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
  <select name="kategori" onchange="this.form.submit()"><option value="0">Semua Kategori</option>
    <?php foreach ($cats as $c): ?><option value="<?= $c['id_kategori'] ?>" <?= $kat === (int)$c['id_kategori'] ? 'selected' : '' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select>
  <button class="btn">Cari</button>
</form>
<div class="tabs">
  <?php foreach (['' => 'Semua', 'Hilang' => 'Barang Hilang', 'Temuan' => 'Barang Temuan'] as $v => $l): ?>
    <a class="tab <?= $jenis === $v ? 'on' : '' ?>" href="<?= e($link($v)) ?>"><?= $l ?></a><?php endforeach; ?>
</div>
<div class="grid">
<?php if (!$rows): ?><p>Barang tidak ditemukan.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <div class="card">
    <?php if ($r['foto']): ?><img src="<?= url(e($r['foto'])) ?>" alt=""><?php else: ?><div class="ph">📦</div><?php endif; ?>
    <h3><?= e($r['nama_barang']) ?></h3>
    <div class="meta"><span>📍 <?= e($r['lokasi']) ?></span></div>
    <div class="meta"><span>📅 <?= e(date('j M Y', strtotime($r['tanggal_kejadian']))) ?></span><?= badge($r['jenis_laporan']) ?></div>
    <a class="btn sm" href="<?= url('detail.php?id=' . (int)$r['id_laporan']) ?>">Detail</a>
  </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
