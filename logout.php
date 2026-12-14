<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php');
}
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    abort_page(403);
}

logout_user();          
redirect('login.php?logout=1');
