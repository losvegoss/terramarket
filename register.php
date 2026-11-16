<?php
/**
 * register.php - Registrasi akun Customer (Admin tidak dapat mendaftar lewat website).
 */
require_once __DIR__ . '/includes/bootstrap.php';

$current = current_user();
if ($current !== null) {
    redirect($current['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$pageTitle = 'Daftar';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
    <div class="auth-card">
        <h1>Buat akun Customer</h1>
        <p class="auth-sub">Akun langsung aktif setelah pendaftaran berhasil.</p>

        <form class="form" data-ajax="api/auth.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="register">

            <div class="form-group">
                <label for="name">Nama lengkap</label>
                <input class="input" type="text" id="name" name="name" autocomplete="name" required minlength="3" maxlength="100">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" autocomplete="email" required maxlength="150">
            </div>
            <div class="form-group">
                <label for="phone">Nomor telepon</label>
                <input class="input" type="tel" id="phone" name="phone" autocomplete="tel" required maxlength="30" placeholder="081234567890">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72">
                <p class="help">Minimal 8 karakter, mengandung huruf dan angka.</p>
            </div>
            <div class="form-group">
                <label for="password_confirm">Konfirmasi password</label>
                <input class="input" type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required maxlength="72">
            </div>
            <button class="btn btn-primary btn-block" type="submit">Daftar</button>
        </form>

        <p class="auth-foot">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
