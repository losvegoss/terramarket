<?php
/**
 * customer/waste.php - Jual Sampah.
 * Tarif dapat dilihat siapa saja. Formulir pengajuan dan daftar status hanya untuk Customer yang login.
 * Perkiraan harga di layar hanya bantuan tampilan (public/js/waste.js); harga resmi dihitung ulang di server.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user       = current_user();                       // boleh null: halaman ini dapat dilihat tanpa login
$isCustomer = $user !== null && $user['role'] === 'customer';
$rates      = get_waste_categories();

$submissions = [];
$pg = null;
if ($isCustomer) {
    $pg          = paginate(customer_waste_count($user['id']), get_int('page'), (int) cfg('per_page_customer'));
    $submissions = customer_waste_list($user['id'], $pg['per_page'], $pg['offset']);
}

$pageTitle   = 'Jual Sampah';
$activeNav   = 'waste';
$pageScripts = ['waste.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Jual sampah ke TerraMarket</h1>
        <p>Kirim foto, kategori, deskripsi, dan berat. Harga dihitung otomatis dari tarif tetap, lalu Admin memverifikasi pengajuan Anda.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container waste-layout">
        <div class="waste-side">
            <div class="card">
                <h2>Tarif per kilogram</h2>
                <ul class="rate-list rate-list-light">
                    <?php foreach ($rates as $r): ?>
                        <li><span><?= e($r['name']) ?></span><strong><?= e(rupiah($r['rate_per_kg'])) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
                <p class="help">Contoh: plastik 5 kg &times; Rp5.000 = Rp25.000. Tarif tidak dapat ditawar maupun diubah.</p>
            </div>
        </div>

        <div class="waste-main">
            <div class="card">
                <h2>Formulir pengajuan</h2>
                <?php if ($isCustomer): ?>
                    <form class="form" data-ajax="api/waste.php" data-reset-on-success enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit">

                        <div class="form-group">
                            <label for="category_id">Kategori sampah</label>
                            <select class="select" id="category_id" name="category_id" required data-waste-category>
                                <option value="" data-rate="0">Pilih kategori</option>
                                <?php foreach ($rates as $r): ?>
                                    <option value="<?= (int) $r['id'] ?>" data-rate="<?= (int) $r['rate_per_kg'] ?>"><?= e($r['name']) ?> (<?= e(rupiah($r['rate_per_kg'])) ?>/kg)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="description">Deskripsi</label>
                            <textarea class="textarea" id="description" name="description" rows="3" required minlength="5" maxlength="1000" placeholder="Contoh: botol plastik bekas minuman, sudah dibilas dan dipisahkan dari tutupnya"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="weight">Berat (kg)</label>
                                <input class="input" type="text" id="weight" name="weight" inputmode="decimal" required maxlength="7" placeholder="Contoh: 2,5" data-waste-weight>
                            </div>
                            <div class="form-group">
                                <label for="photo">Foto sampah</label>
                                <input class="input" type="file" id="photo" name="photo" accept=".jpg,.jpeg,image/jpeg" required>
                                <p class="help">Format JPG/JPEG, maksimal 3 MB.</p>
                            </div>
                        </div>

                        <div class="price-preview" aria-live="polite">
                            <span>Perkiraan harga</span>
                            <strong data-waste-price>Rp0</strong>
                        </div>
                        <button class="btn btn-primary" type="submit">Kirim pengajuan</button>
                    </form>
                <?php elseif ($user !== null): ?>
                    <p class="notice">Akun Admin tidak dapat mengirim pengajuan sampah. Gunakan akun Customer.</p>
                <?php else: ?>
                    <p>Anda perlu login terlebih dahulu untuk mengirim pengajuan.</p>
                    <a class="btn btn-primary" href="<?= e(url('login.php?next=' . rawurlencode(url('customer/waste.php')))) ?>">Login untuk mengajukan</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($isCustomer): ?>
<section class="section section-tight">
    <div class="container">
        <h2>Status pengajuan saya</h2>
        <?php if (!$submissions): ?>
            <div class="empty"><p>Belum ada pengajuan. Pengajuan yang Anda kirim akan muncul di sini.</p></div>
        <?php else: ?>
            <div class="table-wrap card">
                <table class="table">
                    <thead>
                        <tr><th>Tanggal</th><th>Kategori</th><th class="num">Berat</th><th class="num">Harga</th><th>Status</th><th>Catatan Admin</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($submissions as $w): ?>
                        <tr>
                            <td data-label="Tanggal"><?= e(format_date($w['created_at'])) ?></td>
                            <td data-label="Kategori"><?= e($w['category_name']) ?></td>
                            <td data-label="Berat" class="num"><?= e(format_weight($w['weight_kg'])) ?></td>
                            <td data-label="Harga" class="num"><?= e(rupiah($w['total_price'])) ?></td>
                            <td data-label="Status"><?= status_badge($w['status']) ?></td>
                            <td data-label="Catatan"><?= $w['admin_note'] ? e($w['admin_note']) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= render_pagination($pg) ?>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
