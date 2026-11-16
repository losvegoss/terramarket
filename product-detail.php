<?php
/**
 * product-detail.php - Detail satu produk (hanya produk aktif).
 * Customer tidak melihat jumlah stok, hanya status "Tersedia" atau "Stok Habis".
 */
require_once __DIR__ . '/includes/bootstrap.php';

$id      = get_int('id', 0, 1);
$product = $id > 0 ? product_find($id, true) : null;
if ($product === null) {
    abort_page(404);
}
$inStock = (int) $product['stock'] > 0;

$pageTitle   = $product['name'];
$activeNav   = 'products';
$pageScripts = ['cart.js'];

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Jejak halaman">
            <a href="<?= e(url('products.php')) ?>">Produk</a>
            <span aria-hidden="true">/</span>
            <a href="<?= e(url('products.php?kategori=' . rawurlencode($product['category_slug']))) ?>"><?= e($product['category_name']) ?></a>
        </nav>

        <div class="detail-grid">
            <div class="detail-media">
                <img src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>" width="800" height="800">
            </div>

            <div class="detail-info">
                <p class="product-cat"><?= e($product['category_name']) ?></p>
                <h1><?= e($product['name']) ?></h1>
                <p class="detail-price"><?= e(rupiah($product['price'])) ?></p>
                <p><span class="stock-tag <?= $inStock ? 'is-in' : 'is-out' ?>"><?= $inStock ? 'Tersedia' : 'Stok Habis' ?></span></p>

                <div class="detail-desc">
                    <h2>Deskripsi</h2>
                    <!-- nl2br(e(...)): teks di-escape dulu, baru baris baru diubah menjadi <br>. Aman dari XSS. -->
                    <p><?= nl2br(e($product['description'])) ?></p>
                </div>

                <?php if ($inStock): ?>
                    <div class="detail-buy">
                        <label for="qty" class="sr-only">Jumlah</label>
                        <div class="qty">
                            <button type="button" data-qty-minus aria-label="Kurangi jumlah">&minus;</button>
                            <input type="number" id="qty" value="1" min="1" max="99" inputmode="numeric">
                            <button type="button" data-qty-plus aria-label="Tambah jumlah">+</button>
                        </div>
                        <button type="button" class="btn btn-primary" data-add-to-cart data-product-id="<?= (int) $product['id'] ?>" data-qty-source="#qty">Tambah ke keranjang</button>
                    </div>
                <?php else: ?>
                    <p class="notice">Produk ini sedang tidak dapat dibeli karena stok habis.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
