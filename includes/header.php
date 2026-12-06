<?php require_once __DIR__ . '/functions.php';
$page = basename($_SERVER['SCRIPT_NAME'], '.php'); $u = current_user(); $f = flash(); ?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'FindIt Campus') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= time() ?>">
</head><body>
<nav class="nav">
  <a class="logo" href="<?= url('index.php') ?>"><?= logo_img('') ?></a>
  <a class="<?= $page === 'index' ? 'on' : '' ?>" href="<?= url('index.php') ?>">Beranda</a>
  <a class="<?= $page === 'cari' ? 'on' : '' ?>" href="<?= url('cari.php') ?>">Cari Barang</a>
  <a class="<?= $page === 'lapor' ? 'on' : '' ?>" href="<?= url('lapor.php') ?>">Lapor Barang</a>
  <?php if ($u && ($u['peran'] ?? '') === 'admin'): ?>
    <a class="btn sm admin-back" href="<?= url('admin/index.php') ?>"><?= icon('back', 18) ?> Kembali ke Admin</a>
  <?php endif; ?>
  <?php if ($u): ?>
    <div class="profile">
      <button class="avatar" id="btn-profile" type="button" aria-label="Menu profil">
        <?php if (!empty($u['foto'])): ?><img src="<?= url(e($u['foto'])) ?>" alt=""><?php else: ?><?= icon('user', 28) ?><?php endif; ?>
      </button>
      <div class="dropdown" id="dd" hidden>
        <?php if ($u && ($u['peran'] ?? '') === 'admin'): ?><a href="<?= url('admin/index.php') ?>"><?= icon('list') ?> Panel Admin</a><?php endif; ?>
        <a href="<?= url('edit_profil.php') ?>"><?= icon('edit') ?> Edit Profil</a>
        <a href="<?= url('status.php') ?>"><?= icon('list') ?> Status Saya</a>
        <a href="<?= url('chat.php') ?>"><?= icon('chat') ?> Chat</a>
        <hr>
        <button type="button" id="btn-logout"><?= icon('logout') ?> Logout</button>
      </div>
    </div>
  <?php else: ?>
    <a class="btn" href="<?= url('login.php') ?>">Login</a>
  <?php endif; ?>
</nav>
<?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
<main class="wrap">
