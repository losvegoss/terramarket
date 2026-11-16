<?php
/**
 * logout.php - Mengakhiri session.
 * Hanya menerima POST dengan token CSRF yang valid, sehingga situs lain tidak bisa memaksa pengguna logout
 * (mis. lewat tag gambar). Akses GET langsung dialihkan ke beranda.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php');
}
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    abort_page(403);
}

logout_user();                 // kosongkan data, hapus cookie, hancurkan session di server
redirect('login.php?logout=1');
