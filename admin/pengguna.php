<?php
require_once __DIR__ . '/../includes/admin.php';
admin_guard();
$me = current_user()['id'];
$PERAN = array_keys(PERAN_LABEL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($aksi === 'simpan' || $aksi === 'tambah') {
            $nama = input('nama'); $email = strtolower(input('email')); $npm = input('npm') ?: null; $hp = input('no_hp') ?: null;
            $peran = input('peran'); $status = input('status_akun'); $pass = $_POST['password'] ?? '';
            $err = [];
            if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama wajib diisi (maks 100 karakter).';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $err[] = 'Format email tidak valid.';
            if (!in_array($peran, $PERAN, true)) $err[] = 'Peran tidak valid.';
            if (!in_array($status, ['Aktif', 'Nonaktif'], true)) $err[] = 'Status tidak valid.';
            if ($aksi === 'tambah' && strlen($pass) < 8) $err[] = 'Kata sandi minimal 8 karakter.';
            if ($aksi === 'simpan' && $id === $me && ($peran !== 'admin' || $status !== 'Aktif')) $err[] = 'Anda tidak bisa menurunkan atau menonaktifkan akun Anda sendiri.';
            if (!$err) {
                $st = $db->prepare('SELECT 1 FROM users WHERE email = ? AND id_pengguna <> ?'); $st->bind_param('si', $email, $id); $st->execute();
                if ($st->get_result()->num_rows) $err[] = 'Email sudah dipakai pengguna lain.';
            }
            if ($err) { flash('error', implode(' ', $err)); redirect('admin/pengguna.php'); }

            if ($aksi === 'tambah') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $st = $db->prepare('INSERT INTO users (nama, email, npm, no_hp, password, peran, status_akun) VALUES (?,?,?,?,?,?,?)');
                $st->bind_param('sssssss', $nama, $email, $npm, $hp, $hash, $peran, $status); $st->execute();
                flash('success', 'Pengguna ditambahkan.');
            } else {
                $st = $db->prepare('UPDATE users SET nama=?, email=?, npm=?, no_hp=?, peran=?, status_akun=? WHERE id_pengguna=?');
                $st->bind_param('ssssssi', $nama, $email, $npm, $hp, $peran, $status, $id); $st->execute();
                if ($pass !== '') {
                    if (strlen($pass) < 8) { flash('error', 'Data disimpan, tetapi kata sandi baru minimal 8 karakter (tidak diubah).'); redirect('admin/pengguna.php'); }
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $st = $db->prepare('UPDATE users SET password=? WHERE id_pengguna=?'); $st->bind_param('si', $hash, $id); $st->execute();
                }
                if ($id === $me) { $_SESSION['user']['nama'] = $nama; $_SESSION['user']['email'] = $email; }
                flash('success', 'Perubahan disimpan.');
            }
        } elseif ($aksi === 'hapus') {
            if ($id === $me) { flash('error', 'Anda tidak bisa menghapus akun Anda sendiri.'); redirect('admin/pengguna.php'); }
            $st = $db->prepare('SELECT foto_profil FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $id); $st->execute();
            $u = $st->get_result()->fetch_assoc();
            if (!$u) { flash('error', 'Pengguna tidak ditemukan.'); redirect('admin/pengguna.php'); }
            try {
                $st = $db->prepare('DELETE FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $id); $st->execute();
                delete_file($u['foto_profil']);
                flash('success', 'Pengguna dihapus.');
            } catch (mysqli_sql_exception $ex) {
                flash('error', 'Pengguna tidak bisa dihapus karena sudah punya laporan/klaim. Ubah status akunnya menjadi Nonaktif.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        flash('error', APP_DEBUG ? 'Database: ' . $ex->getMessage() : 'Terjadi kesalahan saat menyimpan data.');
    }
    redirect('admin/pengguna.php');
}

$q = trim($_GET['q'] ?? ''); $per = $_GET['peran'] ?? ''; $sta = $_GET['status'] ?? '';
$where = ['1=1']; $types = ''; $vals = [];
if ($q !== '') { $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR u.npm LIKE ?)'; $types .= 'sss'; array_push($vals, "%$q%", "%$q%", "%$q%"); }
if (isset(PERAN_LABEL[$per])) { $where[] = 'u.peran = ?'; $types .= 's'; $vals[] = $per; }
if (in_array($sta, ['Aktif', 'Nonaktif'], true)) { $where[] = 'u.status_akun = ?'; $types .= 's'; $vals[] = $sta; }
$W = implode(' AND ', $where);

$st = $db->prepare("SELECT COUNT(*) FROM users u WHERE $W"); if ($vals) $st->bind_param($types, ...$vals); $st->execute();
$total = (int)$st->get_result()->fetch_row()[0];
[$off, $page, $pages] = paginate($total);
$st = $db->prepare("SELECT u.*, (SELECT COUNT(*) FROM reports r WHERE r.id_pengguna = u.id_pengguna) AS lap FROM users u WHERE $W ORDER BY u.tanggal_dibuat DESC LIMIT 15 OFFSET $off");
if ($vals) $st->bind_param($types, ...$vals); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$all = (int)$db->query('SELECT COUNT(*) FROM users')->fetch_row()[0];

/* Riwayat aktivitas terbaru per pengguna (laporan + klaim) */
$riw = [];
if ($rows) {
    $ids = implode(',', array_map(fn($u) => (int)$u['id_pengguna'], $rows));
    foreach ($db->query("SELECT id_pengguna, jenis_laporan, id_laporan, tanggal_dibuat t FROM reports WHERE id_pengguna IN ($ids) ORDER BY tanggal_dibuat DESC")->fetch_all(MYSQLI_ASSOC) as $x)
        $riw[$x['id_pengguna']][] = [$x['t'], 'Melaporkan Barang ' . ($x['jenis_laporan'] === 'Hilang' ? 'Hilang ' : 'Temuan ') . kode_laporan($x['jenis_laporan'], (int)$x['id_laporan'])];
    foreach ($db->query("SELECT id_pengguna, id_klaim, tanggal_klaim t FROM claims WHERE id_pengguna IN ($ids) ORDER BY tanggal_klaim DESC")->fetch_all(MYSQLI_ASSOC) as $x)
        $riw[$x['id_pengguna']][] = [$x['t'], 'Mengajukan Klaim ' . kode_klaim((int)$x['id_klaim'])];
}

function user_form_fields(?array $u): string {
    $g = fn($k) => e($u[$k] ?? '');
    $sel = fn($name, $opts, $cur) => '<select name="' . $name . '">' . implode('', array_map(fn($v, $l) => '<option value="' . e($v) . '"' . ($v === $cur ? ' selected' : '') . '>' . e($l) . '</option>', array_keys($opts), $opts)) . '</select>';
    return '<label>Nama Lengkap</label><input name="nama" maxlength="100" required value="' . $g('nama') . '">'
      . '<label>Email Kampus / Pribadi</label><input name="email" type="email" maxlength="100" required value="' . $g('email') . '">'
      . '<div class="two"><div><label>NPM/ID</label><input name="npm" maxlength="30" value="' . $g('npm') . '"></div><div><label>No. Handphone</label><input name="no_hp" maxlength="30" value="' . $g('no_hp') . '"></div>'
      . '<div><label>Peran Pengguna</label>' . $sel('peran', PERAN_LABEL, $u['peran'] ?? 'mahasiswa') . '</div>'
      . '<div><label>Status Akun</label>' . $sel('status_akun', ['Aktif' => 'Aktif', 'Nonaktif' => 'Nonaktif'], $u['status_akun'] ?? 'Aktif') . '</div></div>';
}
function ubadge(string $s): string { return '<span class="b ' . ($s === 'Aktif' ? 'green' : 'red') . '">' . e($s) . '</span>'; }

admin_header('pengguna', 'Cari nama, email, NPM...');
?>
<div class="card"><h3>Daftar Data Pengguna</h3>
  <form method="get" class="bar"><input name="q" placeholder="Cari Nama, email, atau NPM..." value="<?= e($q) ?>">
    <select name="peran" onchange="this.form.submit()"><option value="">Semua Peran</option><?php foreach (PERAN_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $per === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <select name="status" onchange="this.form.submit()"><option value="">Semua Status</option><?php foreach (['Aktif', 'Nonaktif'] as $s): ?><option <?= $sta === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
    <button class="chip">Cari</button><span class="sp"></span><button type="button" class="add" data-open="t-add">＋ Tambah Pengguna</button></form>
  <div class="tw"><table>
    <tr><th>ID User</th><th>Pengguna</th><th>NPM/ID</th><th>Peran</th><th>Total Laporan</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $u): $id = (int)$u['id_pengguna']; ?>
    <tr><td><?= e(kode_user($id)) ?></td><td><?= e($u['nama']) ?><small><?= e($u['email']) ?></small></td><td><?= e($u['npm'] ?? '-') ?></td>
      <td><?= e(PERAN_LABEL[$u['peran']] ?? $u['peran']) ?></td><td><?= (int)$u['lap'] ?> Laporan</td><td><?= ubadge($u['status_akun']) ?></td>
      <td><button type="button" class="act" data-open="t-e<?= $id ?>">Edit</button><button type="button" class="lnk" data-open="t-d<?= $id ?>">Detail</button></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="7">Tidak ada pengguna.</td></tr><?php endif; ?>
  </table></div>
  <p class="foot">Menampilkan <?= count($rows) ?> dari <?= $total ?> pengguna<?= $total !== $all ? " (total $all)" : '' ?></p>
  <?= pager($page, $pages) ?>
</div>

<?php foreach ($rows as $u): $id = (int)$u['id_pengguna'];
  $r = $riw[$id] ?? []; usort($r, fn($a, $b) => strcmp($b[0], $a[0])); $r = array_slice($r, 0, 6); ?>
<template id="t-d<?= $id ?>">
  <div class="mh"><h3>Detail Data Pengguna <?= ubadge($u['status_akun']) ?></h3><button type="button" class="x" data-x>✕</button></div>
  <div class="mrow"><div style="text-align:center;font-size:13px"><?= thumb($u['foto_profil'], '👤', 'ph pf') ?><div style="margin-top:6px">Foto Profil</div></div>
    <dl class="vl"><dt>Nama Lengkap:</dt><dd><b><?= e($u['nama']) ?></b></dd><dt>Email:</dt><dd><b><?= e($u['email']) ?></b></dd><dt>NPM/ID:</dt><dd><b><?= e($u['npm'] ?? '-') ?></b></dd>
    <dt>No. HP:</dt><dd><b><?= e($u['no_hp'] ?? '-') ?></b></dd><dt>Peran:</dt><dd><b><?= e(PERAN_LABEL[$u['peran']] ?? $u['peran']) ?></b></dd>
    <dt>Total Laporan:</dt><dd><b><?= (int)$u['lap'] ?> Laporan</b></dd><dt>Tanggal Bergabung:</dt><dd><b><?= e(tgl_panjang($u['tanggal_dibuat'])) ?></b></dd></dl></div>
  <div class="info" style="min-height:110px"><b>Riwayat Aktifitas Terbaru</b><ul style="margin:8px 0 0 18px">
    <?php foreach ($r as $x): ?><li><?= e($x[1]) ?> (<?= e(tgl_panjang($x[0])) ?>)</li><?php endforeach; if (!$r): ?><li>Belum ada aktivitas</li><?php endif; ?></ul></div>
  <div class="bt"><button type="button" class="btn-o" data-open="t-e<?= $id ?>">Edit Pengguna</button><button type="button" class="act" data-x>Tutup</button></div>
</template>
<template id="t-e<?= $id ?>">
  <form method="post" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="mh"><h3>Edit Data Pengguna</h3><button type="button" class="x" data-x>✕</button></div>
    <div class="mrow" style="align-items:center"><?= thumb($u['foto_profil'], '👤', 'ph pf s') ?><div style="font-size:13px"><b style="font-size:15px"><?= e($u['nama']) ?></b><br>ID Pengguna: <?= e(kode_user($id)) ?> &nbsp;|&nbsp; Bergabung: <?= e(tgl_panjang($u['tanggal_dibuat'])) ?></div></div>
    <?= user_form_fields($u) ?>
    <label>Kata Sandi Baru (kosongkan bila tidak diubah)</label><input type="password" name="password" minlength="8" autocomplete="new-password">
    <div class="bt"><?php if ($id !== $me): ?><button type="button" class="del" data-open="t-x<?= $id ?>">Hapus Pengguna</button><?php endif; ?><button type="button" class="btn-o" data-x>Batal</button><button class="act">Simpan Perubahan</button></div>
  </form>
</template>
<?php if ($id !== $me): ?><template id="t-x<?= $id ?>">
  <h3>Hapus <?= e(kode_user($id)) ?>?</h3><p style="font-size:14px">Pengguna "<?= e($u['nama']) ?>" akan dihapus permanen. Bila sudah punya laporan atau klaim, hapus akan ditolak; gunakan status Nonaktif.</p>
  <form method="post" class="bt"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $id ?>">
    <button type="button" class="btn-o" data-x>Batal</button><button class="act" style="background:#c0392b">Ya, hapus</button></form>
</template><?php endif; ?>
<?php endforeach; ?>

<template id="t-add">
  <form method="post" style="display:flex;flex-direction:column;gap:10px"><?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="mh"><h3>Tambah Pengguna</h3><button type="button" class="x" data-x>✕</button></div>
    <?= user_form_fields(null) ?>
    <label>Kata Sandi (min. 8 karakter)</label><input type="password" name="password" minlength="8" required autocomplete="new-password">
    <div class="bt"><button type="button" class="btn-o" data-x>Batal</button><button class="act">Tambah Pengguna</button></div>
  </form>
</template>
<?php admin_footer(); ?>
