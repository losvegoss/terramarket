<?php
/**
 * includes/components.php
 *
 * Potongan tampilan yang dipakai ulang di banyak halaman: halaman error, kartu produk, dan pagination.
 */

/**
 * Menampilkan halaman error lengkap. Sengaja TIDAK memakai database/session pengguna
 * supaya tetap bisa tampil ketika database sedang bermasalah (halaman 500).
 */
function render_error_page(int $code, string $title, string $message): void
{
    ?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= (int) $code ?> <?= e($title) ?> | TerraMarket</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<main class="error-page">
    <div class="error-card">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="56" height="56" alt="TerraMarket">
        <p class="error-code"><?= (int) $code ?></p>
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Kembali ke beranda</a>
    </div>
</main>
</body>
</html>
<?php
}

/** Menghentikan request dengan halaman 403/404/500 yang sesuai. */
function abort_page(int $code): never
{
    http_response_code($code);
    switch ($code) {
        case 403:
            render_error_page(403, 'Akses ditolak', 'Anda tidak memiliki izin untuk membuka halaman ini.');
            break;
        case 404:
            render_error_page(404, 'Halaman tidak ditemukan', 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.');
            break;
        default:
            render_error_page(500, 'Terjadi kesalahan pada server', 'Maaf, permintaan Anda belum dapat diproses. Silakan coba lagi beberapa saat lagi.');
    }
    exit;
}

/**
 * Kartu produk untuk katalog dan homepage. Seluruh data dari database di-escape dengan e().
 * Tombol keranjang ditangani oleh public/js/cart.js lewat atribut data-add-to-cart.
 */
function product_card(array $p): void
{
    $inStock = (int) $p['stock'] > 0;
    $href    = url('product-detail.php?id=' . (int) $p['id']);
    ?>
    <article class="product-card">
        <a class="product-media" href="<?= e($href) ?>">
            <img src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="400" height="400" loading="lazy">
        </a>
        <div class="product-body">
            <p class="product-cat"><?= e($p['category_name']) ?></p>
            <h3 class="product-name"><a href="<?= e($href) ?>"><?= e($p['name']) ?></a></h3>
            <div class="product-foot">
                <span class="price"><?= e(rupiah($p['price'])) ?></span>
                <span class="stock-tag <?= $inStock ? 'is-in' : 'is-out' ?>"><?= $inStock ? 'Tersedia' : 'Stok Habis' ?></span>
            </div>
            <?php if ($inStock): ?>
                <button type="button" class="btn btn-primary btn-sm btn-block" data-add-to-cart data-product-id="<?= (int) $p['id'] ?>">Tambah ke keranjang</button>
            <?php else: ?>
                <button type="button" class="btn btn-sm btn-block" disabled>Stok habis</button>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

/**
 * Tautan pagination. $params = filter yang harus dipertahankan (mis. q, kategori, status).
 * Parameter kosong dibuang agar URL tetap bersih.
 */
function render_pagination(array $pg, array $params = []): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    $link = static function (int $n) use ($params): string {
        $params['page'] = $n;
        return '?' . http_build_query($params);
    };

    $html = '<nav class="pagination" aria-label="Navigasi halaman">';
    if ($pg['page'] > 1) {
        $html .= '<a class="page-link" href="' . e($link($pg['page'] - 1)) . '">Sebelumnya</a>';
    }
    $start = max(1, $pg['page'] - 2);
    $end   = min($pg['pages'], $pg['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        if ($i === $pg['page']) {
            $html .= '<span class="page-link is-current" aria-current="page">' . $i . '</span>';
        } else {
            $html .= '<a class="page-link" href="' . e($link($i)) . '">' . $i . '</a>';
        }
    }
    if ($pg['page'] < $pg['pages']) {
        $html .= '<a class="page-link" href="' . e($link($pg['page'] + 1)) . '">Berikutnya</a>';
    }
    return $html . '</nav>';
}
