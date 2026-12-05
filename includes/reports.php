<?php
require_once __DIR__ . '/upload.php';

function get_categories(mysqli $db): array {
    return $db->query('SELECT id_kategori, nama_kategori FROM categories ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);
}

/** Validasi input form laporan. Return [data, errors]. */
function validate_report(mysqli $db, bool $edit = false): array {
    $d = [
        'jenis_laporan' => input('jenis_laporan'), 'nama_barang' => input('nama_barang'),
        'id_kategori' => (int)($_POST['id_kategori'] ?? 0), 'deskripsi' => input('deskripsi'),
        'lokasi' => input('lokasi'), 'tanggal_kejadian' => input('tanggal_kejadian'), 'status' => input('status'),
    ];
    $err = [];
    if (!in_array($d['jenis_laporan'], ['Hilang', 'Temuan'], true)) $err[] = 'Pilih jenis laporan.';
    if ($d['nama_barang'] === '' || mb_strlen($d['nama_barang']) > 100) $err[] = 'Nama barang wajib diisi (maks 100 karakter).';
    if ($d['deskripsi'] === '') $err[] = 'Deskripsi wajib diisi.';
    if ($d['lokasi'] === '' || mb_strlen($d['lokasi']) > 255) $err[] = 'Lokasi wajib diisi (maks 255 karakter).';
    $dt = DateTime::createFromFormat('Y-m-d', $d['tanggal_kejadian']);
    if (!$dt || $dt->format('Y-m-d') !== $d['tanggal_kejadian']) $err[] = 'Tanggal kejadian tidak valid.';
    elseif ($d['tanggal_kejadian'] > date('Y-m-d')) $err[] = 'Tanggal kejadian tidak boleh di masa depan.';
    $st = $db->prepare('SELECT 1 FROM categories WHERE id_kategori = ?');
    $st->bind_param('i', $d['id_kategori']); $st->execute();
    if (!$st->get_result()->num_rows) $err[] = 'Pilih kategori.';
    if ($edit && !in_array($d['status'], ['Belum Ditemukan', 'Menunggu Pengembalian', 'Selesai', 'Dibatalkan'], true)) $err[] = 'Status tidak valid.';
    return [$d, $err];
}

function get_report(mysqli $db, int $id): ?array {
    $st = $db->prepare('SELECT r.*, c.nama_kategori, u.nama AS pelapor FROM reports r
        JOIN categories c ON c.id_kategori = r.id_kategori JOIN users u ON u.id_pengguna = r.id_pengguna WHERE r.id_laporan = ?');
    $st->bind_param('i', $id); $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

function badge(string $jenis): string {
    return $jenis === 'Hilang' ? '<span class="badge b-d">Dicari</span>' : '<span class="badge b-t">Ditemukan</span>';
}

function report_form(array $d, array $cats, array $errors, bool $edit = false): void { ?>
  <?php foreach ($errors as $m): ?><p class="err"><?= e($m) ?></p><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="panel-form"><?= csrf_field() ?>
    <div class="tabs">
      <?php foreach (['Hilang' => 'Barang Hilang', 'Temuan' => 'Barang Temuan'] as $v => $l): ?>
        <label class="tab"><input type="radio" name="jenis_laporan" value="<?= $v ?>" <?= ($d['jenis_laporan'] ?? 'Hilang') === $v ? 'checked' : '' ?>> <?= $l ?></label>
      <?php endforeach; ?>
    </div>
    <div class="two">
      <div><label>Nama Barang</label><input name="nama_barang" maxlength="100" required value="<?= e($d['nama_barang'] ?? '') ?>"></div>
      <div><label>Lokasi Kejadian</label><input name="lokasi" maxlength="255" required value="<?= e($d['lokasi'] ?? '') ?>"></div>
      <div><label>Kategori</label><select name="id_kategori" required><option value="">-- Pilih --</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id_kategori'] ?>" <?= (int)($d['id_kategori'] ?? 0) === (int)$c['id_kategori'] ? 'selected' : '' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select></div>
      <div><label>Tanggal Kejadian</label><input type="date" name="tanggal_kejadian" max="<?= date('Y-m-d') ?>" required value="<?= e($d['tanggal_kejadian'] ?? '') ?>"></div>
      <div><label>Deskripsi / Ciri-ciri Barang</label><textarea name="deskripsi" rows="4" required><?= e($d['deskripsi'] ?? '') ?></textarea></div>
      <div><label>Foto (opsional, maks 2 MB)</label><input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
        <?php if ($edit): ?><label style="margin-top:12px">Status</label><select name="status">
          <?php foreach (['Belum Ditemukan', 'Menunggu Pengembalian', 'Selesai', 'Dibatalkan'] as $s): ?><option <?= ($d['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select><?php endif; ?></div>
    </div>
    <div class="two"><a class="btn ghost big" href="<?= url('index.php') ?>">Batal</a><button class="btn big">Kirim</button></div>
  </form>
<?php }

function claim_badge(string $s): string {
    $cls = ['Menunggu' => 'b-w', 'Disetujui' => 'b-t', 'Ditolak' => 'b-d'][$s] ?? 'b-w';
    return '<span class="badge ' . $cls . '">' . e($s) . '</span>';
}
