<?php
/**
 * customer/profile.php - Profil Customer: ubah nama, nomor telepon, dan password.
 * Email tidak dapat diubah. Perubahan diproses di api/auth.php.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user = require_customer();

$pageTitle = 'Profil Saya';
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container narrow">
        <h1 class="page-title">Profil saya</h1>

        <div class="card">
            <h2>Data akun</h2>
            <form class="form" data-ajax="api/auth.php" data-reload novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" value="<?= e($user['email']) ?>" disabled>
                    <p class="help">Email tidak dapat diubah.</p>
                </div>
                <div class="form-group">
                    <label for="name">Nama lengkap</label>
                    <input class="input" type="text" id="name" name="name" value="<?= e($user['name']) ?>" required minlength="3" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="phone">Nomor telepon</label>
                    <input class="input" type="tel" id="phone" name="phone" value="<?= e($user['phone']) ?>" required maxlength="30">
                </div>
                <button class="btn btn-primary" type="submit">Simpan perubahan</button>
            </form>
        </div>

        <div class="card">
            <h2>Ubah password</h2>
            <form class="form" data-ajax="api/auth.php" data-reset-on-success novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="current_password">Password saat ini</label>
                    <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required maxlength="200">
                </div>
                <div class="form-group">
                    <label for="new_password">Password baru</label>
                    <input class="input" type="password" id="new_password" name="new_password" autocomplete="new-password" required minlength="8" maxlength="72">
                    <p class="help">Minimal 8 karakter, mengandung huruf dan angka.</p>
                </div>
                <div class="form-group">
                    <label for="new_password_confirm">Konfirmasi password baru</label>
                    <input class="input" type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password" required maxlength="72">
                </div>
                <button class="btn btn-primary" type="submit">Ubah password</button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
