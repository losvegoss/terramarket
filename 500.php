<?php
/**
 * 500.php - Halaman error 500. Juga dipakai sebagai ErrorDocument Apache (lihat .htaccess).
 * Tidak memakai database sehingga tetap aman ditampilkan saat terjadi gangguan.
 */
require_once __DIR__ . '/includes/bootstrap.php';
abort_page(500);
