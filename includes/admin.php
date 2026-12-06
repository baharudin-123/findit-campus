<?php
/** Fungsi bantu khusus panel admin. Dipakai oleh semua file di /admin. */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/reports.php';

/** Wajib admin; kalau belum, arahkan ke login admin. */
function admin_guard(): void {
    $u = current_user();
    if (!$u || $u['peran'] !== 'admin') redirect('admin/login.php');
    global $db;
    $st = $db->prepare("SELECT status_akun FROM users WHERE id_pengguna = ? AND peran = 'admin'");
    $st->bind_param('i', $u['id']); $st->execute();
    $r = $st->get_result()->fetch_assoc();
    if (!$r || $r['status_akun'] !== 'Aktif') { $_SESSION = []; flash('error', 'Akun admin tidak aktif.'); redirect('admin/login.php'); }
}

function setting(mysqli $db, string $k, string $default = ''): string {
    $st = $db->prepare('SELECT nilai FROM settings WHERE kunci = ?'); $st->bind_param('s', $k); $st->execute();
    $r = $st->get_result()->fetch_assoc();
    return $r ? (string)$r['nilai'] : $default;
}
function set_setting(mysqli $db, string $k, string $v): void {
    $st = $db->prepare('INSERT INTO settings (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
    $st->bind_param('ss', $k, $v); $st->execute();
}

function kode_laporan(string $jenis, int $id): string { return ($jenis === 'Hilang' ? 'HL-' : 'TM-') . (200 + $id); }
function kode_klaim(int $id): string { return 'KL-' . (300 + $id); }
function kode_user(int $id): string { return 'USR-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT); }
function tgl_pendek(string $d): string { return date('d-m-Y', strtotime($d)); }
function tgl_panjang(string $d): string {
    $b = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($d); return (int)date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/** Label status laporan sesuai istilah di panel admin. */
function status_label(string $jenis, string $s): array {
    if ($s === 'Belum Ditemukan') return $jenis === 'Hilang' ? ['Dicari', 'red'] : ['Ditemukan', 'green'];
    if ($s === 'Menunggu Pengembalian') return ['Menunggu Pengembalian', 'yel'];
    if ($s === 'Selesai') return $jenis === 'Hilang' ? ['Ditemukan', 'green'] : ['Diklaim', 'green'];
    return ['Dibatalkan', 'gray'];
}
function sbadge(string $jenis, string $s): string { [$l, $c] = status_label($jenis, $s); return '<span class="b ' . $c . '">' . e($l) . '</span>'; }
function klaim_sbadge(string $s): string {
    $c = ['Menunggu' => 'yel', 'Disetujui' => 'green', 'Ditolak' => 'red'][$s] ?? 'yel';
    $l = $s === 'Menunggu' ? 'Menunggu Verifikasi' : $s;
    return '<span class="b ' . $c . '">' . e($l) . '</span>';
}
/** Status klaim yang mengikuti status barang (Disetujui + Menunggu Pengembalian / Selesai). */
function klaim_progress_sbadge(string $klaim, string $laporan): string {
    if ($laporan === 'Dibatalkan' && $klaim !== 'Ditolak') return '<span class="b gray">Dibatalkan</span>';
    if ($klaim === 'Disetujui' && $laporan === 'Selesai') return '<span class="b green">Selesai (Dikembalikan)</span>';
    if ($klaim === 'Disetujui' && $laporan === 'Menunggu Pengembalian') return '<span class="b yel">Disetujui · Menunggu Pengembalian</span>';
    return klaim_sbadge($klaim);
}
function thumb(?string $foto, string $emoji = '📦', string $cls = 'th'): string {
    return '<span class="' . $cls . '">' . ($foto ? '<img src="' . e(url($foto)) . '" alt="">' : $emoji) . '</span>';
}

const REPORT_STATUS = ['Belum Ditemukan', 'Menunggu Pengembalian', 'Selesai', 'Dibatalkan'];
const PERAN_LABEL = ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'staf' => 'Staf', 'admin' => 'Admin'];

function log_status(mysqli $db, int $idLaporan, int $idAdmin, string $lama, string $baru, string $ket = ''): void {
    if ($lama === $baru) return;
    $st = $db->prepare('INSERT INTO riwayat_status (id_laporan, id_admin, status_lama, status_baru, keterangan) VALUES (?,?,?,?,?)');
    $st->bind_param('iisss', $idLaporan, $idAdmin, $lama, $baru, $ket); $st->execute();
}

/** Paginasi sederhana. Return [offset, halaman, totalHalaman]. */
function paginate(int $total, int $per = 15): array {
    $pages = max(1, (int)ceil($total / $per));
    $p = min(max(1, (int)($_GET['p'] ?? 1)), $pages);
    return [($p - 1) * $per, $p, $pages];
}
function pager(int $p, int $pages): string {
    if ($pages <= 1) return '';
    $q = $_GET; $o = '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) { $q['p'] = $i; $o .= '<a class="chip ' . ($i === $p ? 'on' : '') . '" href="?' . e(http_build_query($q)) . '">' . $i . '</a>'; }
    return $o . '</div>';
}

/** Sidebar + topbar. $route: dashboard|hilang|temuan|klaim|pengguna|pengaturan */
function admin_header(string $route, string $placeholder = 'Cari...', bool $search = true): void {
    $u = current_user(); $f = flash();
    $nav = [['dashboard', '🏠', 'Dashboard', 'index.php'], ['hilang', '🎒', 'Barang Hilang', 'hilang.php'], ['temuan', '🔍', 'Barang Temuan', 'temuan.php'],
            ['klaim', '📋', 'Pengajuan Klaim', 'klaim.php'], ['pengguna', '👥', 'Data Pengguna', 'pengguna.php']];
    $title = ['dashboard' => 'Dashboard Admin', 'hilang' => 'Barang Hilang', 'temuan' => 'Barang Temuan', 'klaim' => 'Pengajuan Klaim', 'pengguna' => 'Data Pengguna', 'pengaturan' => 'Pengaturan'][$route] ?? 'Admin';
    ?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – FIND IT Portal Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('admin/assets/admin.css')) ?>?v=4">
</head><body>
<aside class="side"><div class="logo"><img class="logo-img" src="<?= e(url('assets/img/logo3.png')) ?>" alt="FIND IT Campus Lost &amp; Found"></div>
<?php foreach ($nav as $n): ?><a class="<?= $n[0] === $route ? 'on' : '' ?>" href="<?= e(url('admin/' . $n[3])) ?>"><?= $n[1] ?> <?= $n[2] ?></a><?php endforeach; ?>
<hr><a class="<?= $route === 'pengaturan' ? 'on' : '' ?>" href="<?= e(url('admin/pengaturan.php')) ?>">⚙️ Pengaturan</a>
<a href="<?= e(url('index.php')) ?>">🌐 Lihat Website</a></aside>
<div class="main"><div class="top"><h2><?= e($title) ?></h2>
<?php if ($search): ?><form method="get" class="gs"><input name="q" placeholder="<?= e($placeholder) ?>" value="<?= e($_GET['q'] ?? '') ?>"></form><?php endif; ?>
<div class="av" id="av"><i>👤</i><?= e($u['nama']) ?>
  <div class="menu" id="menu" hidden><a href="<?= e(url('admin/pengaturan.php')) ?>">Profil</a>
  <form method="post" action="<?= e(url('admin/logout.php')) ?>"><?= csrf_field() ?><button>Logout</button></form></div></div></div>
<?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
<?php }

function admin_footer(): void { ?>
</div>
<div class="ov" id="ov" hidden><div class="md w" id="md"></div></div>
<script src="<?= e(url('admin/assets/admin.js')) ?>?v=1"></script>
</body></html>
<?php }
