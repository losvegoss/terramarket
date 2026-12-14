<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$pageTitle   = 'Notifikasi';
$activeNav   = 'notifications';
$pageScripts = ['notifications.js'];
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="card narrow-card">
    <ul class="notif-list" data-notif-list aria-live="polite"></ul>
    <p class="muted" data-notif-empty hidden>Belum ada notifikasi.</p>
    <button type="button" class="btn btn-outline" data-notif-more hidden>Muat lebih banyak</button>
    <noscript><p>Aktifkan JavaScript untuk melihat notifikasi.</p></noscript>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
