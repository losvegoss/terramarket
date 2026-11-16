<?php
/**
 * customer/notifications.php - Daftar notifikasi sederhana milik Customer.
 * Data dimuat lewat AJAX dari api/notification.php (public/js/notifications.js).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_customer();

$pageTitle   = 'Notifikasi';
$pageScripts = ['notifications.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container narrow">
        <h1 class="page-title">Notifikasi</h1>
        <ul class="notif-list" data-notif-list aria-live="polite"></ul>
        <p class="empty" data-notif-empty hidden>Belum ada notifikasi.</p>
        <button type="button" class="btn btn-outline" data-notif-more hidden>Muat lebih banyak</button>
        <noscript><p>Aktifkan JavaScript untuk melihat notifikasi.</p></noscript>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
