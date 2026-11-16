<?php
/**
 * includes/sidebar.php
 *
 * Sidebar navigasi Admin. Di-include oleh admin_header.php.
 * Item "Logout" memakai form POST + token CSRF agar tidak bisa dipicu dari situs lain.
 */
$adminMenu = [
    'dashboard'     => ['Dashboard', 'admin/dashboard.php'],
    'products'      => ['Produk', 'admin/products.php'],
    'orders'        => ['Pesanan', 'admin/orders.php'],
    'payments'      => ['Verifikasi Pembayaran', 'admin/payments.php'],
    'waste'         => ['Pengajuan Sampah', 'admin/waste.php'],
    'notifications' => ['Notifikasi', 'admin/notifications.php'],
];
?>
<aside class="sidebar" aria-label="Menu Admin">
    <a class="sidebar-brand" href="<?= e(url('admin/dashboard.php')) ?>">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="34" height="34" alt="">
        <span>TerraMarket</span>
    </a>
    <nav class="sidebar-nav">
        <?php foreach ($adminMenu as $key => [$label, $path]): ?>
            <a href="<?= e(url($path)) ?>" class="<?= $activeNav === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(url('index.php')) ?>" class="sidebar-secondary">Lihat toko</a>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout">Logout</button>
        </form>
    </nav>
</aside>
