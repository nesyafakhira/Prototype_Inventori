<?php

require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/includes/auth.php';

mulai_sesi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf_token'] ?? null)) {
    redirect('index.php');
}

hapus_sesi();
set_flash('success', 'Anda telah logout.');
redirect('login.php');
