<?php require_once __DIR__ . '/functions.php'; ?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($s['title']) ?> - FindIt Campus</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head><body class="success">
<main>
  <p class="brand">FindIt Campus</p>
  <h1><?= e($s['title']) ?></h1>
  <svg class="art" viewBox="0 0 200 130" width="200" height="130" aria-hidden="true">
    <g fill="#f2e600" stroke="#d9cc00" stroke-width="1.5" stroke-linejoin="round">
      <path transform="translate(22 28) rotate(-12 30 30) scale(2.3)" d="M12 2l2.9 6.9 7.5.6-5.7 4.9 1.8 7.3L12 17.8 5.5 21.7l1.8-7.3L1.6 9.5l7.5-.6z"/>
      <path transform="translate(70 4) scale(2.6)" d="M12 2l2.9 6.9 7.5.6-5.7 4.9 1.8 7.3L12 17.8 5.5 21.7l1.8-7.3L1.6 9.5l7.5-.6z"/>
      <path transform="translate(120 24) rotate(10 30 30) scale(2.3)" d="M12 2l2.9 6.9 7.5.6-5.7 4.9 1.8 7.3L12 17.8 5.5 21.7l1.8-7.3L1.6 9.5l7.5-.6z"/>
    </g>
    <rect x="45" y="92" width="110" height="30" rx="15" fill="#ff5fd0"/>
    <path d="M62 103h76M62 110h76" stroke="#e03aab" stroke-width="2" stroke-linecap="round"/>
  </svg>
  <p class="txt"><?= e($s['text']) ?></p>
  <a class="btn-white" href="<?= url($s['b1'][1]) ?>"><?= e($s['b1'][0]) ?></a>
  <a class="btn-white" href="<?= url($s['b2'][1]) ?>"><?= e($s['b2'][0]) ?></a>
</main>
</body></html>
