<?php
/**
 * api/product.php
 *
 * Endpoint AJAX pengelolaan produk (CRUD) - HANYA Admin.
 * Aksi: save (tambah/ubah, mendukung upload gambar lewat multipart), delete, toggle (aktif/nonaktif).
 */
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('POST');
api_require_admin();      // pemeriksaan role di server; tombol yang disembunyikan di frontend tidak cukup
api_require_csrf();
$in     = api_input();
$action = input_str($in, 'action', 40);

switch ($action) {
    case 'save':
        // id kosong = produk baru; id terisi = ubah produk yang ada.
        $id = null;
        if (isset($in['id']) && $in['id'] !== '') {
            $id = input_int($in, 'id');
            if ($id === null) {
                json_fail('ID produk tidak valid.', 422);
            }
        }
        $file  = isset($_FILES['image']) && is_array($_FILES['image']) ? $_FILES['image'] : null;
        $newId = product_save($id, $in, $file);
        json_ok($id === null ? 'Produk berhasil ditambahkan.' : 'Produk berhasil diperbarui.', [
            'id'       => $newId,
            'redirect' => url('admin/products.php'),
        ]);

    case 'delete':
        $id = input_int($in, 'id');
        if ($id === null) {
            json_fail('ID produk tidak valid.', 422);
        }
        product_delete($id);
        json_ok('Produk berhasil dihapus.');

    case 'toggle':
        $id = input_int($in, 'id');
        if ($id === null) {
            json_fail('ID produk tidak valid.', 422);
        }
        $st = db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?');
        $st->execute([$id]);
        $product = product_find($id, false);
        if ($product === null) {
            json_fail('Produk tidak ditemukan.', 404);
        }
        json_ok((int) $product['is_active'] === 1 ? 'Produk diaktifkan.' : 'Produk dinonaktifkan.', ['is_active' => (int) $product['is_active']]);

    default:
        json_fail('Aksi tidak dikenal.', 400);
}
