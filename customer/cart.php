<?php
/**
 * customer/cart.php - Keranjang belanja Customer.
 * Isi keranjang dibaca dari database; ubah jumlah dan hapus produk dilakukan lewat AJAX (public/js/cart.js).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user  = require_customer();                 // wajib login sebagai Customer
$items = cart_items_for_user($user['id']);

$total       = 0;
$hasProblem  = false;                        // ada produk yang sudah nonaktif / stok habis
foreach ($items as $it) {
    $total += (int) $it['price'] * (int) $it['quantity'];
    if ((int) $it['is_active'] !== 1 || (int) $it['stock'] < 1) {
        $hasProblem = true;
    }
}

$pageTitle   = 'Keranjang';
$pageScripts = ['cart.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="page-title">Keranjang belanja</h1>

        <?php if (!$items): ?>
            <div class="empty">
                <p class="empty-title">Keranjang Anda masih kosong</p>
                <p>Pilih produk ramah lingkungan favorit Anda lalu tambahkan ke keranjang.</p>
                <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">Mulai belanja</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="table-wrap">
                    <table class="table cart-table">
                        <thead>
                            <tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $it): ?>
                            <?php $unavailable = (int) $it['is_active'] !== 1 || (int) $it['stock'] < 1; ?>
                            <tr data-cart-row data-item-id="<?= (int) $it['item_id'] ?>">
                                <td>
                                    <div class="cart-product">
                                        <img src="<?= e(product_image_url($it['image'])) ?>" alt="" width="64" height="64">
                                        <div>
                                            <a href="<?= e(url('product-detail.php?id=' . (int) $it['product_id'])) ?>"><?= e($it['name']) ?></a>
                                            <?php if ($unavailable): ?>
                                                <p class="text-danger">Produk tidak tersedia. Hapus dari keranjang untuk melanjutkan.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Harga"><?= e(rupiah($it['price'])) ?></td>
                                <td data-label="Jumlah">
                                    <div class="qty">
                                        <button type="button" data-qty-minus aria-label="Kurangi jumlah">&minus;</button>
                                        <input type="number" value="<?= (int) $it['quantity'] ?>" min="1" max="99" inputmode="numeric" data-cart-qty aria-label="Jumlah <?= e($it['name']) ?>">
                                        <button type="button" data-qty-plus aria-label="Tambah jumlah">+</button>
                                    </div>
                                </td>
                                <td data-label="Subtotal" data-subtotal><?= e(rupiah((int) $it['price'] * (int) $it['quantity'])) ?></td>
                                <td><button type="button" class="btn btn-ghost btn-sm" data-cart-remove>Hapus</button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <aside class="card summary-card">
                    <h2>Ringkasan</h2>
                    <dl class="summary-list">
                        <div><dt>Total barang</dt><dd data-cart-count-text><?= (int) cart_count($user['id']) ?></dd></div>
                        <div><dt>Ongkos kirim</dt><dd>Gratis</dd></div>
                        <div class="summary-total"><dt>Total pembayaran</dt><dd data-cart-total><?= e(rupiah($total)) ?></dd></div>
                    </dl>
                    <?php if ($hasProblem): ?>
                        <p class="text-danger">Hapus produk yang tidak tersedia sebelum checkout.</p>
                    <?php else: ?>
                        <a class="btn btn-primary btn-block" href="<?= e(url('customer/checkout.php')) ?>">Lanjut ke checkout</a>
                    <?php endif; ?>
                    <a class="btn btn-ghost btn-block" href="<?= e(url('products.php')) ?>">Lanjut belanja</a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
