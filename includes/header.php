<?php
/**
 * includes/header.php
 *
 * Kerangka bagian atas halaman publik dan Customer: <head>, navbar horizontal, dan pembuka <main>.
 * Variabel yang dapat disiapkan halaman sebelum meng-include file ini:
 *   $pageTitle (judul), $activeNav (menu aktif: home|products|waste|about), $bodyClass (kelas tambahan).
 */
$user      = current_user();
$isCustomer = $user !== null && $user['role'] === 'customer';
$cartCount = $isCustomer ? cart_count($user['id']) : 0;
$flash     = flash_pull();                       // pesan satu kali tampil dari redirect sebelumnya
$pageTitle = $pageTitle ?? 'Toko Produk Ramah Lingkungan';
$activeNav = $activeNav ?? '';
$bodyClass = $bodyClass ?? '';
$navItems  = [
    'home'     => ['Beranda', 'index.php'],
    'products' => ['Produk', 'products.php'],
    'waste'    => ['Jual Sampah', 'customer/waste.php'],
    'about'    => ['Tentang Kami', 'about.php'],
];
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | TerraMarket</title>
    <meta name="description" content="TerraMarket: toko produk ramah lingkungan berbasis ekonomi sirkular. Beli produk daur ulang dan jual sampah Anda.">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Lewati ke konten utama</a>

<header class="site-header">
    <div class="container nav">
        <a class="nav-brand" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(asset('images/logo.svg')) ?>" width="36" height="36" alt="">
            <span>TerraMarket</span>
        </a>

        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">Menu</button>

        <nav id="site-nav" class="nav-links" aria-label="Navigasi utama">
            <?php foreach ($navItems as $key => [$label, $path]): ?>
                <a href="<?= e(url($path)) ?>" class="<?= $activeNav === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="nav-actions">
            <?php if ($user === null || $isCustomer): ?>
                <a class="cart-link" href="<?= e(url('customer/cart.php')) ?>" aria-label="Keranjang belanja">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 7H6"/></svg>
                    <span>Keranjang</span>
                    <span class="cart-count" data-cart-count><?= (int) $cartCount ?></span>
                </a>
            <?php endif; ?>

            <?php if ($isCustomer): ?>
                <details class="user-menu" data-user-menu>
                    <summary><?= e(mb_strstr($user['name'], ' ', true) ?: $user['name']) ?></summary>
                    <div class="user-menu-panel">
                        <a href="<?= e(url('customer/profile.php')) ?>">Profil</a>
                        <a href="<?= e(url('customer/orders.php')) ?>">Riwayat pesanan</a>
                        <a href="<?= e(url('customer/waste.php')) ?>">Pengajuan sampah</a>
                        <a href="<?= e(url('customer/notifications.php')) ?>">Notifikasi</a>
                        <form method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit">Logout</button>
                        </form>
                    </div>
                </details>
            <?php elseif ($user !== null): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/dashboard.php')) ?>">Admin panel</a>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Masuk</a>
                <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main">
