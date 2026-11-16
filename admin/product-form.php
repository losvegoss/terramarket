<?php
/**
 * admin/product-form.php - Form tambah / ubah produk (satu gambar per produk).
 * Penyimpanan diproses oleh api/product.php (aksi "save") lewat AJAX multipart.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$product = null;
if (isset($_GET['id'])) {
    // ?id= ada: mode ubah. Id tidak valid / tidak ditemukan -> 404.
    $id      = get_int('id', 0, 1);
    $product = $id > 0 ? product_find($id, false) : null;
    if ($product === null) {
        abort_page(404);
    }
}
$isEdit = $product !== null;

// Nilai awal form (saat tambah: default kosong, aktif).
$v = $product ?? ['name' => '', 'category_id' => 0, 'price' => '', 'stock' => '', 'description' => '', 'is_active' => 1, 'is_featured' => 0, 'image' => null];

$pageTitle = $isEdit ? 'Ubah Produk' : 'Tambah Produk';
$activeNav = 'products';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="card form-card">
    <form class="form" data-ajax="api/product.php" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="name">Nama produk</label>
            <input class="input" type="text" id="name" name="name" value="<?= e($v['name']) ?>" required minlength="3" maxlength="150">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Kategori</label>
                <select class="select" id="category_id" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach (get_categories() as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $v['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="price">Harga (Rp)</label>
                <input class="input" type="number" id="price" name="price" value="<?= e($v['price']) ?>" required min="1" max="100000000" step="1" inputmode="numeric">
            </div>
            <div class="form-group">
                <label for="stock">Stok</label>
                <input class="input" type="number" id="stock" name="stock" value="<?= e($v['stock']) ?>" required min="0" max="100000" step="1" inputmode="numeric">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Deskripsi</label>
            <textarea class="textarea" id="description" name="description" rows="6" required minlength="10" maxlength="3000"><?= e($v['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label for="image">Gambar produk<?= $isEdit ? ' (kosongkan jika tidak diganti)' : '' ?></label>
            <?php if ($isEdit): ?>
                <img class="thumb thumb-lg" src="<?= e(product_image_url($v['image'])) ?>" alt="Gambar produk saat ini" width="120" height="120">
            <?php endif; ?>
            <input class="input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png" <?= $isEdit ? '' : 'required' ?>>
            <p class="help">Format JPG atau PNG, maksimal 2 MB. Satu gambar per produk.</p>
        </div>

        <div class="check-row">
            <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) $v['is_active'] === 1 ? 'checked' : '' ?>> Produk aktif (tampil di katalog)</label>
            <label class="check"><input type="checkbox" name="is_featured" value="1" <?= (int) $v['is_featured'] === 1 ? 'checked' : '' ?>> Tampilkan sebagai produk unggulan di beranda</label>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan perubahan' : 'Tambah produk' ?></button>
            <a class="btn btn-ghost" href="<?= e(url('admin/products.php')) ?>">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
