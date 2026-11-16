<?php
/**
 * api/cart.php
 *
 * Endpoint AJAX keranjang: add, update, remove. Hanya untuk Customer yang sudah login.
 * Setiap respons sukses menyertakan ringkasan keranjang terbaru (subtotal, total, jumlah barang)
 * yang dihitung server sehingga tampilan di browser selalu sama dengan data di database.
 */
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('POST');
$user = api_require_customer();   // autentikasi + otorisasi (Admin tidak punya keranjang)
api_require_csrf();
$in     = api_input();
$action = input_str($in, 'action', 40);

switch ($action) {
    case 'add':
        $productId = input_int($in, 'product_id');
        if ($productId === null) {
            json_fail('Produk tidak valid.', 422);
        }
        $quantity = array_key_exists('quantity', $in) ? input_int($in, 'quantity', 1, 99) : 1;
        if ($quantity === null) {
            json_fail('Jumlah produk tidak valid.', 422);
        }
        cart_add($user['id'], $productId, $quantity);
        json_ok('Produk ditambahkan ke keranjang.', cart_payload($user['id']));

    case 'update':
        $itemId   = input_int($in, 'item_id');
        $quantity = input_int($in, 'quantity', 1, 99);
        if ($itemId === null || $quantity === null) {
            json_fail('Data keranjang tidak valid.', 422);
        }
        cart_update_quantity($user['id'], $itemId, $quantity);
        json_ok('Keranjang diperbarui.', cart_payload($user['id']));

    case 'remove':
        $itemId = input_int($in, 'item_id');
        if ($itemId === null) {
            json_fail('Data keranjang tidak valid.', 422);
        }
        cart_remove($user['id'], $itemId);
        json_ok('Produk dihapus dari keranjang.', cart_payload($user['id']));

    default:
        json_fail('Aksi tidak dikenal.', 400);
}
