<?php require_once __DIR__ . '/functions.php'; $f = flash(); ?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'FindIt Campus') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head><body class="auth">
<?php if (!empty($back)): ?><a class="btn back-btn" href="<?= url($back) ?>"><?= icon('back') ?> Kembali</a><?php endif; ?>
<div class="auth-card">
  <a href="<?= url('index.php') ?>"><?= logo_img('auth-logo') ?></a>
  <h1><?= e($heading ?? '') ?></h1>
  <?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
