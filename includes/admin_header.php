<?php
/**
 * includes/admin_header.php
 *
 * Kerangka bagian atas halaman Admin: <head>, sidebar, dan pembuka area konten.
 * Variabel: $pageTitle, $activeNav (dashboard|products|orders|payments|waste|notifications).
 * Halaman Admin harus memanggil require_admin() SEBELUM meng-include file ini.
 */
$user      = current_user();
$flash     = flash_pull();
$pageTitle = $pageTitle ?? 'Admin';
$activeNav = $activeNav ?? '';
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Admin TerraMarket</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#main">Lewati ke konten utama</a>
<div class="admin-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <h1><?= e($pageTitle) ?></h1>
            <p class="admin-user">Masuk sebagai <strong><?= e($user['name']) ?></strong></p>
        </header>
        <main id="main" class="admin-content">
