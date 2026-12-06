<?php
/** Halaman daftar Barang Hilang / Barang Temuan di panel admin (satu kode untuk keduanya). */
require_once __DIR__ . '/admin.php';

function report_url(string $jenis): string { return 'admin/' . ($jenis === 'Hilang' ? 'hilang.php' : 'temuan.php'); }

function handle_report_post(mysqli $db, int $adminId, string $jenis): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    csrf_check();
    $aksi = $_POST['aksi'] ?? ''; $back = report_url($jenis);

    try {
        if ($aksi === 'edit') {
            $id = (int)($_POST['id'] ?? 0); $r = get_report($db, $id);
            if (!$r || $r['jenis_laporan'] !== $jenis) { flash('error', 'Laporan tidak ditemukan.'); redirect($back); }
            $_POST['jenis_laporan'] = $jenis;
            [$d, $err] = validate_report($db, true);
            $baru = null;
            if (!$err) { try { $baru = save_image('foto', 'reports'); } catch (RuntimeException $ex) { $err[] = $ex->getMessage(); } }
            if ($err) { flash('error', implode(' ', $err)); redirect($back); }
            $foto = $baru ?: $r['foto'];
            $db->begin_transaction();
            $msg = sync_claims_on_status($db, $r, $d['status']);
            if ($msg) { $db->rollback(); if ($baru) delete_file($baru); flash('error', $msg); redirect($back); }
            $st = $db->prepare('UPDATE reports SET id_kategori=?, nama_barang=?, deskripsi=?, lokasi=?, tanggal_kejadian=?, foto=?, status=? WHERE id_laporan=?');
            $st->bind_param('issssssi', $d['id_kategori'], $d['nama_barang'], $d['deskripsi'], $d['lokasi'], $d['tanggal_kejadian'], $foto, $d['status'], $id);
            $st->execute();
            log_status($db, $id, $adminId, $r['status'], $d['status'], 'Diubah oleh admin');
            $db->commit();
            if ($baru) delete_file($r['foto']);
            flash('success', 'Perubahan disimpan.'); redirect($back);
        }

        if ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0); $r = get_report($db, $id);
            if (!$r || $r['jenis_laporan'] !== $jenis) { flash('error', 'Laporan tidak ditemukan.'); redirect($back); }
            $st = $db->prepare('SELECT COUNT(*) AS c FROM claims WHERE id_laporan = ?'); $st->bind_param('i', $id); $st->execute();
            if ((int)$st->get_result()->fetch_assoc()['c'] > 0) {
                flash('error', 'Laporan tidak bisa dihapus karena sudah memiliki klaim. Ubah statusnya menjadi Dibatalkan.'); redirect($back);
            }
            $db->begin_transaction();
            $st = $db->prepare('DELETE FROM riwayat_status WHERE id_laporan = ?'); $st->bind_param('i', $id); $st->execute();
            $st = $db->prepare('DELETE FROM reports WHERE id_laporan = ?'); $st->bind_param('i', $id); $st->execute();
            $db->commit();
            delete_file($r['foto']);
            flash('success', 'Laporan dihapus.'); redirect($back);
        }

        if ($aksi === 'tambah') {
            $_POST['jenis_laporan'] = $jenis;
            [$d, $err] = validate_report($db, false);
            $pid = (int)($_POST['id_pengguna'] ?? 0);
            $st = $db->prepare('SELECT 1 FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $pid); $st->execute();
            if (!$st->get_result()->num_rows) $err[] = 'Pilih pelapor.';
            $foto = null;
            if (!$err) { try { $foto = save_image('foto', 'reports'); } catch (RuntimeException $ex) { $err[] = $ex->getMessage(); } }
            if ($err) { flash('error', implode(' ', $err)); redirect($back); }
            $st = $db->prepare('INSERT INTO reports (id_pengguna, id_kategori, jenis_laporan, nama_barang, deskripsi, lokasi, tanggal_kejadian, foto) VALUES (?,?,?,?,?,?,?,?)');
            $st->bind_param('iissssss', $pid, $d['id_kategori'], $jenis, $d['nama_barang'], $d['deskripsi'], $d['lokasi'], $d['tanggal_kejadian'], $foto);
            $st->execute();
            flash('success', 'Data ditambahkan.'); redirect($back);
        }
    } catch (mysqli_sql_exception $ex) {
        if ($db->errno) { try { $db->rollback(); } catch (Throwable $t) {} }
        flash('error', APP_DEBUG ? 'Database: ' . $ex->getMessage() : 'Terjadi kesalahan saat menyimpan data.'); redirect($back);
    }
}

function render_laporan_page(mysqli $db, string $jenis): void {
    $H = $jenis === 'Hilang'; $me = current_user()['id']; $route = $H ? 'hilang' : 'temuan';
    handle_report_post($db, $me, $jenis);

    $q = trim($_GET['q'] ?? ''); $kat = (int)($_GET['kategori'] ?? 0); $stt = $_GET['status'] ?? '';
    $where = ['r.jenis_laporan = ?']; $types = 's'; $vals = [$jenis];
    if ($q !== '') { $where[] = '(r.nama_barang LIKE ? OR u.nama LIKE ?)'; $types .= 'ss'; $vals[] = "%$q%"; $vals[] = "%$q%"; }
    if ($kat > 0) { $where[] = 'r.id_kategori = ?'; $types .= 'i'; $vals[] = $kat; }
    if (in_array($stt, REPORT_STATUS, true)) { $where[] = 'r.status = ?'; $types .= 's'; $vals[] = $stt; }
    $W = implode(' AND ', $where);

    $st = $db->prepare("SELECT COUNT(*) AS c FROM reports r JOIN users u ON u.id_pengguna = r.id_pengguna WHERE $W");
    $st->bind_param($types, ...$vals); $st->execute();
    $total = (int)$st->get_result()->fetch_assoc()['c'];
    [$off, $page, $pages] = paginate($total);

    $st = $db->prepare("SELECT r.*, c.nama_kategori, u.nama AS pelapor, u.email AS email_pelapor,
        (SELECT COUNT(*) FROM claims k WHERE k.id_laporan = r.id_laporan) AS jml_klaim
        FROM reports r JOIN categories c ON c.id_kategori = r.id_kategori JOIN users u ON u.id_pengguna = r.id_pengguna
        WHERE $W ORDER BY r.tanggal_dibuat DESC LIMIT 15 OFFSET $off");
    $st->bind_param($types, ...$vals); $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

    $riwayat = [];
    if ($rows) {
        $ids = implode(',', array_map(fn($r) => (int)$r['id_laporan'], $rows));
        $rs = $db->query("SELECT h.*, a.nama AS admin FROM riwayat_status h JOIN users a ON a.id_pengguna = h.id_admin
                          WHERE h.id_laporan IN ($ids) ORDER BY h.waktu_perubahan DESC");
        foreach ($rs->fetch_all(MYSQLI_ASSOC) as $h) $riwayat[$h['id_laporan']][] = $h;
    }
    $cats = get_categories($db);
    $users = $db->query("SELECT id_pengguna, nama, email FROM users ORDER BY nama")->fetch_all(MYSQLI_ASSOC);

    admin_header($route, 'Cari nama barang atau pelapor...', true);
    ?>
<div class="card">
  <div class="bar"><h3 style="margin:0;flex:1"><?= $H ? 'Daftar Barang Hilang' : 'Daftar Barang Temuan' ?></h3>
    <button type="button" class="add" data-open="t-add">＋ <?= $H ? 'Tambah Laporan Manual' : 'Input Barang Temuan' ?></button></div>
  <form method="get" class="bar">
    <input name="q" placeholder="Cari Nama Barang..." value="<?= e($q) ?>">
    <select name="kategori" onchange="this.form.submit()"><option value="0">Semua Kategori</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id_kategori'] ?>" <?= $kat === (int)$c['id_kategori'] ? 'selected' : '' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select>
    <select name="status" onchange="this.form.submit()"><option value="">Semua Status</option>
      <?php foreach (REPORT_STATUS as $s): ?><option value="<?= e($s) ?>" <?= $stt === $s ? 'selected' : '' ?>><?= e(status_label($jenis, $s)[0]) ?></option><?php endforeach; ?></select>
    <button class="chip">Cari</button>
  </form>
  <div class="tw"><table>
    <tr><th><?= $H ? 'ID Laporan' : 'ID' ?></th><th>Barang</th><th>Kategori</th><th><?= $H ? 'Lokasi Hilang' : 'Lokasi Temuan' ?></th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): $id = (int)$r['id_laporan']; ?>
    <tr><td><?= e(kode_laporan($jenis, $id)) ?></td><td><?= thumb($r['foto']) ?><?= e($r['nama_barang']) ?></td><td><?= e($r['nama_kategori']) ?></td>
      <td><?= e($r['lokasi']) ?></td><td><?= e(tgl_pendek($r['tanggal_kejadian'])) ?></td><td><?= sbadge($jenis, $r['status']) ?></td>
      <td><button type="button" class="act" data-open="t-e<?= $id ?>">Edit</button><button type="button" class="lnk" data-open="t-d<?= $id ?>">Detail</button></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7">Tidak ada data.</td></tr><?php endif; ?>
  </table></div>
  <p class="foot">Menampilkan <?= count($rows) ?> dari <?= $total ?> laporan</p>
  <?= pager($page, $pages) ?>
</div>

<?php foreach ($rows as $r): $id = (int)$r['id_laporan']; $kode = kode_laporan($jenis, $id); ?>
<template id="t-d<?= $id ?>">
  <?= report_detail_html($r, $jenis, $riwayat[$id] ?? []) ?>
  <div class="bt"><button type="button" class="btn-o" data-open="t-e<?= $id ?>">Edit Data</button><button type="button" class="act" data-x>Tutup</button></div>
</template>
<template id="t-e<?= $id ?>">
  <form method="post" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?>
    <input type="hidden" name="aksi" value="edit"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="mh"><h3>Edit <?= $H ? 'Laporan Barang Hilang' : 'Barang Temuan' ?> (<?= e($kode) ?>)</h3><button type="button" class="x" data-x>✕</button></div>
    <div class="mrow"><?= thumb($r['foto'], '📦', 'ph s') ?><div style="font-size:14px"><b>Pelapor:</b><br><?= e($r['pelapor']) ?> (<?= e($r['email_pelapor']) ?>)<br><small>Klaim masuk: <?= (int)$r['jml_klaim'] ?></small></div></div>
    <label>Nama Barang</label><input name="nama_barang" maxlength="100" required value="<?= e($r['nama_barang']) ?>">
    <div class="two"><div><label>Kategori</label><select name="id_kategori"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id_kategori'] ?>" <?= (int)$c['id_kategori'] === (int)$r['id_kategori'] ? 'selected' : '' ?>><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select></div>
      <div><label><?= $H ? 'Lokasi Terakhir' : 'Lokasi Ditemukan' ?></label><input name="lokasi" maxlength="255" required value="<?= e($r['lokasi']) ?>"></div></div>
    <div class="two"><div><label>Status Laporan</label><select name="status"><?php foreach (REPORT_STATUS as $s): ?><option value="<?= e($s) ?>" <?= $s === $r['status'] ? 'selected' : '' ?>><?= e(status_label($jenis, $s)[0]) ?></option><?php endforeach; ?></select></div>
      <div><label><?= $H ? 'Tanggal Hilang' : 'Tanggal Ditemukan' ?></label><input type="date" name="tanggal_kejadian" max="<?= date('Y-m-d') ?>" required value="<?= e($r['tanggal_kejadian']) ?>"></div></div>
    <label><?= $H ? 'Kronologi & Ciri-ciri Barang' : 'Catatan & Ciri Khusus Barang' ?></label><textarea name="deskripsi" rows="3" required><?= e($r['deskripsi']) ?></textarea>
    <label class="drop"><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" hidden data-drop><span>Klik untuk ganti foto (opsional, maks 2 MB)</span></label>
    <div class="bt"><button type="button" class="del" data-open="t-x<?= $id ?>">Hapus Laporan</button><button type="button" class="btn-o" data-x>Batal</button><button class="act">Simpan Perubahan</button></div>
  </form>
</template>
<template id="t-x<?= $id ?>">
  <h3>Hapus <?= e($kode) ?>?</h3><p style="font-size:14px">Data "<?= e($r['nama_barang']) ?>" akan dihapus permanen<?= (int)$r['jml_klaim'] ? '. <b>Laporan ini punya ' . (int)$r['jml_klaim'] . ' klaim, jadi tidak bisa dihapus</b> (ubah status menjadi Dibatalkan).' : '.' ?></p>
  <form method="post" class="bt"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $id ?>">
    <button type="button" class="btn-o" data-x>Batal</button><button class="act" style="background:#c0392b">Ya, hapus</button></form>
</template>
<?php endforeach; ?>

<template id="t-add">
  <form method="post" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <div class="mh"><h3><?= $H ? 'Tambah Laporan Barang Hilang' : 'Input Barang Temuan Baru' ?></h3><button type="button" class="x" data-x>✕</button></div>
    <label><?= $H ? 'Pelapor' : 'Penemu / Pelapor' ?></label>
    <select name="id_pengguna"><?php foreach ($users as $u): ?><option value="<?= (int)$u['id_pengguna'] ?>" <?= (int)$u['id_pengguna'] === $me ? 'selected' : '' ?>><?= e($u['nama'] . ' (' . $u['email'] . ')') ?></option><?php endforeach; ?></select>
    <label>Nama Barang</label><input name="nama_barang" maxlength="100" required>
    <div class="two"><div><label>Kategori</label><select name="id_kategori" required><option value="">-- Pilih --</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id_kategori'] ?>"><?= e($c['nama_kategori']) ?></option><?php endforeach; ?></select></div>
      <div><label><?= $H ? 'Tanggal Hilang' : 'Tanggal Ditemukan' ?></label><input type="date" name="tanggal_kejadian" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div></div>
    <label><?= $H ? 'Lokasi Terakhir' : 'Lokasi Ditemukan' ?></label><input name="lokasi" maxlength="255" required>
    <label><?= $H ? 'Kronologi & Ciri-ciri Barang' : 'Catatan & Ciri Khusus Barang' ?></label><textarea name="deskripsi" rows="3" required></textarea>
    <label class="drop"><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" hidden data-drop><span>Klik untuk unggah foto (opsional, maks 2 MB)</span></label>
    <div class="bt"><button type="button" class="btn-o" data-x>Batal</button><button class="act"><?= $H ? 'Tambah Laporan' : 'Simpan Barang Temuan' ?></button></div>
  </form>
</template>
<?php admin_footer();
}

/** Isi modal detail laporan (dipakai juga oleh dashboard). */
function report_detail_html(array $r, string $jenis, array $riwayat = []): string {
    $H = $jenis === 'Hilang'; $id = (int)$r['id_laporan'];
    $rows = [['Nama Barang:', $r['nama_barang']], ['Kategori:', $r['nama_kategori']], [$H ? 'Tanggal Hilang:' : 'Tanggal Ditemukan:', tgl_panjang($r['tanggal_kejadian'])],
             [$H ? 'Lokasi Terakhir:' : 'Lokasi Ditemukan:', $r['lokasi']], ['Pelapor:', $r['pelapor'] . ' (' . ($r['email_pelapor'] ?? '') . ')']];
    if (isset($r['jml_klaim'])) $rows[] = ['Jumlah Klaim:', (string)(int)$r['jml_klaim']];
    ob_start(); ?>
  <div class="mh"><h3>Detail <?= $H ? 'Laporan Barang Hilang' : 'Laporan Barang Temuan' ?> (<?= e(kode_laporan($jenis, $id)) ?>) <?= sbadge($jenis, $r['status']) ?></h3><button type="button" class="x" data-x>✕</button></div>
  <div class="mrow"><?= thumb($r['foto'], '📦', 'ph') ?><dl><?php foreach ($rows as $a): ?><dt><?= e($a[0]) ?></dt><dd><b><?= e($a[1]) ?></b></dd><?php endforeach; ?></dl></div>
  <div class="info"><b><?= $H ? 'Kronologi &amp; Ciri-ciri Barang' : 'Catatan &amp; Ciri Khusus Barang' ?></b><div class="sub"><?= nl2br(e($r['deskripsi'])) ?></div>
  <?php if ($riwayat): ?><div class="sub"><b>Riwayat Status</b><ul style="margin:4px 0 0 18px"><?php foreach ($riwayat as $h): ?>
    <li><?= e(date('d-m-Y H:i', strtotime($h['waktu_perubahan']))) ?> — <?= e($h['status_lama']) ?> → <?= e($h['status_baru']) ?> (<?= e($h['admin']) ?>)</li><?php endforeach; ?></ul></div><?php endif; ?></div>
<?php return ob_get_clean(); }
