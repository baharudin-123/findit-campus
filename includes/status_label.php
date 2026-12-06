<?php
/** Label status sederhana untuk halaman user, supaya sinkron dengan keputusan admin. */
require_once __DIR__ . '/reports.php';

/** Klaim yang sudah disetujui + barang sudah dikembalikan admin => "Selesai". */
function claim_progress_badge(string $klaim, string $laporan): string {
    if ($laporan === 'Dibatalkan' && $klaim !== 'Ditolak') return '<span class="badge b-d">Dibatalkan</span>';
    if ($klaim === 'Disetujui' && $laporan === 'Selesai') return '<span class="badge b-t">Selesai</span>';
    if ($klaim === 'Disetujui' && $laporan === 'Menunggu Pengembalian') return '<span class="badge b-w">Disetujui · Menunggu Pengembalian</span>';
    return claim_badge($klaim);
}

/** Kolom "Status Klaim" di tab Laporan Saya. */
function report_progress_cell(array $r): string {
    if ($r['status'] === 'Selesai') return '<span class="badge b-t">Selesai</span>';
    if ($r['status'] === 'Menunggu Pengembalian') return '<span class="badge b-w">Menunggu Pengembalian</span>';
    if ($r['status'] === 'Dibatalkan') return '<span class="badge b-d">Dibatalkan</span>';
    return $r['jumlah_klaim'] ? (int)$r['jumlah_klaim'] . ' klaim' : '-';
}
