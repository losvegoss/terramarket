<?php
/**
 * products.php - Katalog produk: pencarian (setelah tombol Cari/Enter), filter kategori, dan pagination.
 * Semua parameter URL divalidasi: kategori dicocokkan dengan daftar dari database, q dibersihkan, page dibatasi.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$q          = get_str('q', 100);
$slug       = get_str('kategori', 60);
$categoryId = $slug !== '' ? category_id_from_slug($slug) : null;   // slug yang tidak dikenal diabaikan
$slug       = $categoryId !== null ? $slug : '';

$total    = catalog_count($categoryId, $q, true);
$pg       = paginate($total, get_int('page'), (int) cfg('per_page_catalog'));
$products = catalog_list($categoryId, $q, true, $pg['per_page'], $pg['offset']);

$pageTitle   = 'Produk';
$activeNav   = 'products';
$pageScripts = ['cart.js'];

/** Tautan kategori yang mempertahankan kata kunci pencarian. */
$categoryLink = static function (string $catSlug) use ($q): string {
    $params = array_filter(['kategori' => $catSlug, 'q' => $q], static fn($v) => $v !== '');
    return url('products.php') . ($params ? '?' . http_build_query($params) : '');
};

require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Produk ramah lingkungan</h1>
        <p>Semua barang di sini dibuat dari bahan yang sudah dipakai. Setiap produk punya cerita bahan yang berbeda.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <div class="catalog-tools">
            <form class="search-form" method="get" action="<?= e(url('products.php')) ?>" role="search">
                <?php if ($slug !== ''): ?>
                    <input type="hidden" name="kategori" value="<?= e($slug) ?>">
                <?php endif; ?>
                <label class="sr-only" for="q">Cari produk</label>
                <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari nama produk">
                <button class="btn btn-primary" type="submit">Cari</button>
            </form>

            <nav class="chips" aria-label="Filter kategori">
                <a class="chip <?= $categoryId === null ? 'is-active' : '' ?>" href="<?= e($categoryLink('')) ?>">Semua</a>
                <?php foreach (get_categories() as $c): ?>
                    <a class="chip <?= $categoryId === (int) $c['id'] ? 'is-active' : '' ?>" href="<?= e($categoryLink($c['slug'])) ?>"><?= e($c['name']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <p class="result-note">
            <?= (int) $total ?> produk ditemukan<?php if ($q !== ''): ?> untuk &ldquo;<?= e($q) ?>&rdquo;<?php endif; ?>.
        </p>

        <?php if ($products): ?>
            <div class="product-grid">
                <?php foreach ($products as $p): product_card($p); endforeach; ?>
            </div>
            <?= render_pagination($pg, ['q' => $q, 'kategori' => $slug]) ?>
        <?php else: ?>
            <div class="empty">
                <p class="empty-title">Produk tidak ditemukan</p>
                <p>Coba kata kunci lain atau pilih kategori yang berbeda.</p>
                <a class="btn btn-outline" href="<?= e(url('products.php')) ?>">Tampilkan semua produk</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
