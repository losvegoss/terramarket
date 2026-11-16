<?php
/**
 * login.php - Satu halaman login untuk Customer dan Admin.
 * Role ditentukan server dari database (lihat api/auth.php); halaman ini hanya menampilkan form.
 */
require_once __DIR__ . '/includes/bootstrap.php';

// Pengguna yang sudah login tidak perlu melihat form login lagi.
$current = current_user();
if ($current !== null) {
    redirect($current['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

// Setelah logout, logout.php mengarahkan ke sini dengan ?logout=1 supaya toast konfirmasi tampil.
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    flash_set('success', 'Anda telah logout.');
}

// Tujuan setelah login (mis. halaman yang tadi dibuka). Divalidasi agar bukan open redirect.
$next = safe_next(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : null, 'index.php');

$pageTitle   = 'Login';
$pageScripts = [];
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
    <div class="auth-card">
        <h1>Masuk ke TerraMarket</h1>
        <p class="auth-sub">Customer dan Admin masuk lewat halaman yang sama.</p>

        <form class="form" data-ajax="api/auth.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-group">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" autocomplete="username" required maxlength="150">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" autocomplete="current-password" required maxlength="200">
            </div>
            <button class="btn btn-primary btn-block" type="submit">Masuk</button>
        </form>

        <p class="auth-foot">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar sebagai Customer</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
