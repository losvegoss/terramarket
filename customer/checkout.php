<?php
/**
 * customer/checkout.php - Halaman checkout: ringkasan pesanan, alamat penerima, dan metode pembayaran.
 * Jumlah produk tidak dapat diubah di sini (ubah lewat keranjang). Pembuatan pesanan terjadi di api/order.php.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user  = require_customer();
$items = cart_items_for_user($user['id']);
if (!$items) {
    flash_set('error', 'Keranjang Anda masih kosong.');
    redirect('customer/cart.php');
}

$total = 0;
foreach ($items as $it) {
    $total += (int) $it['price'] * (int) $it['quantity'];
}
$payInfo = cfg('payment_info', []);

$pageTitle   = 'Checkout';
$pageScripts = ['checkout.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="page-title">Checkout</h1>

        <form class="checkout-layout" data-ajax="api/order.php" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="checkout">

            <div class="checkout-main">
                <div class="card">
                    <h2>Alamat penerima</h2>
                    <p class="help">Alamat diisi setiap kali checkout dan tidak disimpan di profil.</p>
                    <div class="form-group">
                        <label for="recipient_name">Nama penerima</label>
                        <input class="input" type="text" id="recipient_name" name="recipient_name" value="<?= e($user['name']) ?>" required minlength="3" maxlength="100">
                    </div>
                    <div class="form-group">
                        <label for="recipient_phone">Nomor telepon penerima</label>
                        <input class="input" type="tel" id="recipient_phone" name="recipient_phone" value="<?= e($user['phone']) ?>" required maxlength="30">
                    </div>
                    <div class="form-group">
                        <label for="shipping_address">Alamat lengkap</label>
                        <textarea class="textarea" id="shipping_address" name="shipping_address" rows="4" required minlength="10" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, provinsi, kode pos"></textarea>
                    </div>
                </div>

                <div class="card">
                    <h2>Metode pembayaran</h2>
                    <div class="pay-options" role="radiogroup" aria-label="Metode pembayaran">
                        <?php foreach (PAYMENT_METHODS as $value => $label): ?>
                            <label class="pay-option">
                                <input type="radio" name="payment_method" value="<?= e($value) ?>" data-pay-method>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <?php foreach (['transfer' => 'Transfer ke salah satu rekening berikut:', 'ewallet' => 'Kirim ke salah satu akun e-wallet berikut:'] as $key => $caption): ?>
                        <div class="pay-panel" data-pay-panel="<?= e($key) ?>" hidden>
                            <p><?= e($caption) ?></p>
                            <ul class="pay-accounts">
                                <?php foreach (($payInfo[$key] ?? []) as $acc): ?>
                                    <li>
                                        <strong><?= e($acc['name']) ?></strong>
                                        <span><?= e($acc['number']) ?></span>
                                        <small>a.n. <?= e($acc['holder']) ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="help">Nominal yang harus dibayar: <strong><?= e(rupiah($total)) ?></strong></p>
                        </div>
                    <?php endforeach; ?>

                    <div class="pay-panel" data-pay-panel="cod" hidden>
                        <p>Anda membayar saat barang diterima. Pesanan diproses setelah Admin mengonfirmasi pesanan COD ini.</p>
                    </div>

                    <div class="form-group" data-proof-box hidden>
                        <label for="proof">Bukti pembayaran</label>
                        <input class="input" type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        <p class="help">Format JPG atau PNG, maksimal 2 MB.</p>
                    </div>
                </div>
            </div>

            <aside class="card summary-card">
                <h2>Ringkasan pesanan</h2>
                <ul class="summary-items">
                    <?php foreach ($items as $it): ?>
                        <li>
                            <span><?= e($it['name']) ?> <small>&times; <?= (int) $it['quantity'] ?></small></span>
                            <strong><?= e(rupiah((int) $it['price'] * (int) $it['quantity'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <dl class="summary-list">
                    <div><dt>Ongkos kirim</dt><dd>Gratis</dd></div>
                    <div class="summary-total"><dt>Total pembayaran</dt><dd><?= e(rupiah($total)) ?></dd></div>
                </dl>
                <button class="btn btn-primary btn-block" type="submit">Buat pesanan</button>
                <a class="btn btn-ghost btn-block" href="<?= e(url('customer/cart.php')) ?>">Kembali ke keranjang</a>
            </aside>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
