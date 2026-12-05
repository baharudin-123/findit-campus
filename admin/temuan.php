<?php
require_once __DIR__ . '/../includes/admin_reports.php';
admin_guard();
render_laporan_page($db, 'Temuan');
