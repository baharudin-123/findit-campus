<?php
$title = 'Chat - FindIt Campus';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/upload.php';
require_login();
$me = current_user()['id'];

/** Chat hanya boleh antara pengklaim dan penemu yang klaimnya sudah Disetujui. */
function can_chat(mysqli $db, int $me, int $o): bool {
    $st = $db->prepare("SELECT 1 FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan
        WHERE c.status_kepemilikan = 'Disetujui' AND ((c.id_pengguna = ? AND r.id_pengguna = ?) OR (c.id_pengguna = ? AND r.id_pengguna = ?)) LIMIT 1");
    $st->bind_param('iiii', $me, $o, $o, $me); $st->execute();
    return (bool)$st->get_result()->num_rows;
}
function fmt_time(string $dt): string {
    $t = strtotime($dt); return date('Y-m-d', $t) === date('Y-m-d') ? date('H:i', $t) : date('j M', $t);
}
$hasAttach = (bool)$db->query("SHOW COLUMNS FROM messages LIKE 'lampiran'")->num_rows;

$other = (int)($_GET['dengan'] ?? 0);

/* ---------- Daftar kontak (seperti WhatsApp) ---------- */
if (!$other) {
    $last = "FROM messages m WHERE (m.id_pengirim = u.id_pengguna AND m.id_penerima = ?) OR (m.id_pengirim = ? AND m.id_penerima = u.id_pengguna) ORDER BY m.waktu DESC, m.id_pesan DESC LIMIT 1";
    $st = $db->prepare("SELECT u.id_pengguna, u.nama, u.foto_profil,
        (SELECT m.isi $last) AS pesan_terakhir,
        (SELECT m.waktu $last) AS waktu_terakhir,
        (SELECT COUNT(*) FROM messages m WHERE m.id_pengirim = u.id_pengguna AND m.id_penerima = ? AND m.dibaca = 0) AS belum_dibaca
        FROM users u WHERE u.id_pengguna IN (
            SELECT IF(c.id_pengguna = ?, r.id_pengguna, c.id_pengguna) FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan
            WHERE c.status_kepemilikan = 'Disetujui' AND (c.id_pengguna = ? OR r.id_pengguna = ?))
        ORDER BY waktu_terakhir DESC, u.nama");
    $st->bind_param('iiiiiiii', $me, $me, $me, $me, $me, $me, $me, $me); $st->execute();
    $partners = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    require __DIR__ . '/includes/header.php'; ?>
    <?= back_button('index.php') ?>
    <h1>Chat</h1>
    <?php if (!$partners): ?><p>Belum ada percakapan. Chat tersedia setelah klaim barang disetujui admin.</p><?php endif; ?>
    <div class="chat-list">
    <?php foreach ($partners as $p): ?>
      <a class="chat-item" href="<?= url('chat.php?dengan=' . (int)$p['id_pengguna']) ?>">
        <?= avatar($p['foto_profil'], 56) ?>
        <div class="ci-main"><b><?= e($p['nama']) ?></b>
          <span><?= $p['pesan_terakhir'] === null ? 'Mulai percakapan' : ($p['pesan_terakhir'] === '' ? '📷 Foto' : e(mb_strimwidth($p['pesan_terakhir'], 0, 60, '…'))) ?></span></div>
        <div class="ci-side"><small><?= $p['waktu_terakhir'] ? e(fmt_time($p['waktu_terakhir'])) : '' ?></small>
          <?php if ((int)$p['belum_dibaca'] > 0): ?><em><?= (int)$p['belum_dibaca'] ?></em><?php endif; ?></div>
      </a>
    <?php endforeach; ?>
    </div>
    <?php require __DIR__ . '/includes/footer.php'; exit;
}

/* ---------- Ruang chat ---------- */
if ($other === $me || !can_chat($db, $me, $other)) { flash('error', 'Chat belum tersedia untuk pengguna ini.'); redirect('chat.php'); }
$st = $db->prepare('SELECT nama, foto_profil FROM users WHERE id_pengguna = ?'); $st->bind_param('i', $other); $st->execute();
$lawan = $st->get_result()->fetch_assoc();

$st = $db->prepare("SELECT 1 FROM claims c JOIN reports r ON r.id_laporan = c.id_laporan
    WHERE c.status_kepemilikan = 'Disetujui' AND c.id_pengguna = ? AND r.id_pengguna = ? LIMIT 1");
$st->bind_param('ii', $me, $other); $st->execute();
$peran = $st->get_result()->num_rows ? 'Penemu Barang' : 'Pengklaim';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $isi = input('isi'); $lamp = null;
    if (mb_strlen($isi) > 1000) { flash('error', 'Pesan maksimal 1000 karakter.'); redirect('chat.php?dengan=' . $other); }
    if ($hasAttach) {
        try { $lamp = save_image('lampiran', 'chat'); } catch (RuntimeException $ex) { flash('error', $ex->getMessage()); redirect('chat.php?dengan=' . $other); }
    }
    if ($isi !== '' || $lamp) {
        if ($hasAttach) {
            $st = $db->prepare('INSERT INTO messages (id_pengirim, id_penerima, isi, lampiran) VALUES (?,?,?,?)');
            $st->bind_param('iiss', $me, $other, $isi, $lamp);
        } else {
            $st = $db->prepare('INSERT INTO messages (id_pengirim, id_penerima, isi) VALUES (?,?,?)');
            $st->bind_param('iis', $me, $other, $isi);
        }
        $st->execute();
    }
    redirect('chat.php?dengan=' . $other);
}
$st = $db->prepare('UPDATE messages SET dibaca = 1 WHERE id_penerima = ? AND id_pengirim = ?');
$st->bind_param('ii', $me, $other); $st->execute();
$cols = $hasAttach ? 'id_pengirim, isi, lampiran, waktu' : 'id_pengirim, isi, waktu';
$st = $db->prepare("SELECT $cols FROM messages WHERE (id_pengirim = ? AND id_penerima = ?) OR (id_pengirim = ? AND id_penerima = ?) ORDER BY waktu, id_pesan");
$st->bind_param('iiii', $me, $other, $other, $me); $st->execute();
$msgs = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$f = flash();
?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chat dengan <?= e($lawan['nama']) ?> - FindIt Campus</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head><body class="room">
<header class="room-head">
  <a class="back" href="<?= url('chat.php') ?>" aria-label="Kembali"><?= icon('chev', 34) ?></a>
  <?= avatar($lawan['foto_profil'], 60) ?>
  <div><b><?= e($lawan['nama']) ?></b><br><b><?= e($peran) ?></b></div>
</header>
<div class="room-body" id="msgs">
  <?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
  <?php if (!$msgs): ?><p style="text-align:center;color:#777">Belum ada pesan. Mulai percakapan!</p><?php endif; ?>
  <?php foreach ($msgs as $m): $mine = (int)$m['id_pengirim'] === $me; ?>
    <div class="msg <?= $mine ? 'mine' : '' ?>">
      <?php if (!$mine) echo avatar($lawan['foto_profil'], 56); ?>
      <div class="bub">
        <?php if (!empty($m['lampiran'])): ?><img class="chat-img" src="<?= url(e($m['lampiran'])) ?>" alt="Lampiran"><?php endif; ?>
        <?php if ($m['isi'] !== ''): ?><?= nl2br(e($m['isi'])) ?><?php endif; ?>
        <small><?= e(date('H:i, j M', strtotime($m['waktu']))) ?></small>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<form method="post" enctype="multipart/form-data" class="room-foot"><?= csrf_field() ?>
  <?php if ($hasAttach): ?>
    <button type="button" class="clip" id="clip" aria-label="Lampirkan foto"><?= icon('clip', 34) ?></button>
    <input type="file" name="lampiran" id="lamp" accept="image/jpeg,image/png,image/webp" hidden>
  <?php endif; ?>
  <input type="text" name="isi" id="isi" placeholder="Ketik pesan..." maxlength="1000" autocomplete="off">
  <button class="send" aria-label="Kirim"><?= icon('send', 28) ?></button>
</form>
<script>
const box = document.getElementById('msgs'); box.scrollTop = box.scrollHeight;
const lamp = document.getElementById('lamp'), isi = document.getElementById('isi');
if (lamp) {
  document.getElementById('clip').addEventListener('click', () => lamp.click());
  lamp.addEventListener('change', () => { isi.placeholder = lamp.files[0] ? '📎 ' + lamp.files[0].name + ' (tambahkan pesan...)' : 'Ketik pesan...'; });
}
setInterval(() => fetch(location.href).then(r => r.text()).then(t => {
  const n = new DOMParser().parseFromString(t, 'text/html').getElementById('msgs');
  if (n && n.innerHTML !== box.innerHTML) {
    const bawah = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
    box.innerHTML = n.innerHTML; if (bawah) box.scrollTop = box.scrollHeight;
  }
}), 5000);
</script>
</body></html>
