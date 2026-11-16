<?php
/**
 * admin/products.php - Daftar produk untuk Admin: cari, filter kategori, pagination, serta aksi
 * ubah / aktif-nonaktif / hapus. Aksi dijalankan lewat AJAX ke api/product.php.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$q          = get_str('q', 100);
$slug       = get_str('kategori', 60);
$categoryId = $slug !== '' ? category_id_from_slug($slug) : null;
$slug       = $categoryId !== null ? $slug : '';

// onlyActive = false: Admin melihat juga produk yang dinonaktifkan.
$pg       = paginate(catalog_count($categoryId, $q, false), get_int('page'), (int) cfg('per_page_admin'));
$products = catalog_list($categoryId, $q, false, $pg['per_page'], $pg['offset']);

$pageTitle   = 'Produk';
$activeNav   = 'products';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="toolbar">
    <form class="filter-form" method="get" action="<?= e(url('admin/products.php')) ?>">
        <label class="sr-only" for="q">Cari produk</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari nama produk">
        <label class="sr-only" for="kategori">Kategori</label>
        <select class="select" id="kategori" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach (get_categories() as $c): ?>
                <option value="<?= e($c['slug']) ?>" <?= $slug === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Terapkan</button>
    </form>
    <a class="btn btn-primary" href="<?= e(url('admin/product-form.php')) ?>">Tambah produk</a>
</div>

<div class="card">
    <?php if (!$products): ?>
        <p class="muted">Tidak ada produk yang cocok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Gambar</th><th>Nama</th><th>Kategori</th><th class="num">Harga</th><th class="num">Stok</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <?php $payload = e(json_encode(['id' => (int) $p['id']])); ?>
                    <tr>
                        <td><img class="thumb" src="<?= e(product_image_url($p['image'])) ?>" alt="" width="56" height="56"></td>
                        <td>
                            <strong><?= e($p['name']) ?></strong>
                            <?php if ((int) $p['is_featured'] === 1): ?><span class="badge badge-info">Unggulan</span><?php endif; ?>
                        </td>
                        <td><?= e($p['category_name']) ?></td>
                        <td class="num"><?= e(rupiah($p['price'])) ?></td>
                        <td class="num"><?= (int) $p['stock'] ?><?php if ((int) $p['stock'] === 0): ?> <span class="badge badge-bad">Habis</span><?php endif; ?></td>
                        <td><?= (int) $p['is_active'] === 1 ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-muted">Nonaktif</span>' ?></td>
                        <td class="actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/product-form.php?id=' . (int) $p['id'])) ?>">Ubah</a>
                            <button type="button" class="btn btn-ghost btn-sm" data-api="api/product.php" data-action="toggle" data-payload="<?= $payload ?>">
                                <?= (int) $p['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" data-api="api/product.php" data-action="delete" data-payload="<?= $payload ?>"
                                    data-confirm="Hapus produk &quot;<?= e($p['name']) ?>&quot;? Tindakan ini tidak dapat dibatalkan.">Hapus</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, ['q' => $q, 'kategori' => $slug]) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
