<?php
/**
 * index.php - Homepage TerraMarket.
 * Bagian: hero, kategori, produk unggulan, produk terbaru, ajakan jual sampah, tentang TerraMarket.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle   = 'Beranda';
$activeNav   = 'home';
$pageScripts = ['cart.js'];

$categories = get_categories();
$featured   = products_featured(4);
$latest     = products_latest(4);
$rates      = get_waste_categories();

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1>Barang bekas dipakai lagi, bukan dibuang.</h1>
            <p class="hero-lead">
                TerraMarket mengolah plastik, tekstil, kayu, besi, dan kertas menjadi produk yang layak pakai.
                Beli hasil olahannya, atau setor sampah terpilah Anda dengan harga tetap per kilogram.
            </p>
            <div class="hero-actions">
                <a class="btn btn-accent" href="<?= e(url('products.php')) ?>">Belanja produk</a>
                <a class="btn btn-outline-light" href="<?= e(url('customer/waste.php')) ?>">Jual sampah</a>
            </div>
        </div>
        <div class="hero-media">
            <img src="<?= e(asset('images/hero.png')) ?>" width="1200" height="960"
                 alt="Tote bag denim, vas dari botol kaca, dan buku catatan kertas daur ulang">
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Belanja per kategori</h2>
            <a class="link-more" href="<?= e(url('products.php')) ?>">Lihat semua produk</a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $c): ?>
                <?php $cover = category_cover_image((int) $c['id']); ?>
                <a class="category-tile" href="<?= e(url('products.php?kategori=' . rawurlencode($c['slug']))) ?>">
                    <img src="<?= e(product_image_url($cover)) ?>" alt="" width="400" height="400" loading="lazy">
                    <span><?= e($c['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($featured): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Produk unggulan</h2>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $p): product_card($p); endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Produk terbaru</h2>
            <a class="link-more" href="<?= e(url('products.php')) ?>">Lihat semua produk</a>
        </div>
        <div class="product-grid">
            <?php foreach ($latest as $p): product_card($p); endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Punya sampah yang masih bisa diolah?</h2>
                <p>Foto, timbang, dan ajukan. Harga dihitung otomatis dari berat dan tarif tetap, tanpa tawar-menawar.</p>
                <a class="btn btn-accent" href="<?= e(url('customer/waste.php')) ?>">Ajukan penjualan sampah</a>
            </div>
            <ul class="rate-list" aria-label="Tarif pembelian sampah per kilogram">
                <?php foreach ($rates as $r): ?>
                    <li><span><?= e($r['name']) ?></span><strong><?= e(rupiah($r['rate_per_kg'])) ?>/kg</strong></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<section class="section">
    <div class="container about-teaser">
        <div>
            <h2>Tentang TerraMarket</h2>
            <p>
                TerraMarket adalah toko yang dikelola langsung oleh tim kami dan berjalan dengan konsep ekonomi sirkular:
                bahan yang sudah dipakai dikumpulkan, diolah menjadi barang baru, lalu dijual kembali.
                Pelanggan berperan ganda, sebagai pembeli produk dan sebagai pemasok bahan daur ulang.
            </p>
            <a class="link-more" href="<?= e(url('about.php')) ?>">Baca selengkapnya</a>
        </div>
        <img src="<?= e(asset('images/circular-economy.svg')) ?>" width="760" height="420"
             alt="Alur ekonomi sirkular: setor sampah, olah menjadi produk, lalu dipakai kembali" loading="lazy">
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
