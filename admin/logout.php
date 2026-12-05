<?php
require_once __DIR__ . '/../includes/admin.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('success', 'Anda berhasil logout.');
}
redirect('admin/login.php');
