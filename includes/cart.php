<?php
/**
 * includes/cart.php
 *
 * Logika keranjang belanja. Keranjang disimpan di tabel cart_items (bukan di session/cookie),
 * sehingga isinya tetap ada setelah Customer logout atau menutup browser.
 * Harga TIDAK pernah diterima dari browser: selalu dibaca dari tabel products.
 */

/** Isi keranjang satu Customer, lengkap dengan harga dan stok terkini dari tabel products. */
function cart_items_for_user(int $userId): array
{
    $sql = 'SELECT ci.id AS item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.stock, p.image, p.is_active '
         . 'FROM cart_items ci JOIN products p ON p.id = ci.product_id '
         . 'WHERE ci.user_id = ? ORDER BY ci.id';
    $st = db()->prepare($sql);
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** Total jumlah barang di keranjang (untuk angka di navbar). */
function cart_count(int $userId): int
{
    $st = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}

/**
 * Ringkasan keranjang untuk respons AJAX: subtotal per baris, total harga, dan jumlah barang.
 * Semua angka dihitung ulang di server dari data database.
 */
function cart_payload(int $userId): array
{
    $lines = [];
    $total = 0;
    $count = 0;
    foreach (cart_items_for_user($userId) as $it) {
        $sub = (int) $it['price'] * (int) $it['quantity'];
        $total += $sub;
        $count += (int) $it['quantity'];
        $lines[] = [
            'item_id'  => (int) $it['item_id'],
            'quantity' => (int) $it['quantity'],
            'subtotal' => $sub,
        ];
    }
    return ['lines' => $lines, 'total' => $total, 'count' => $count];
}

/**
 * Menambah produk ke keranjang. Produk yang sama digabung menjadi satu baris (jumlah bertambah),
 * dan jumlah akhir tidak boleh melebihi stok yang tersedia.
 */
function cart_add(int $userId, int $productId, int $quantity): void
{
    if ($quantity < 1 || $quantity > 99) {
        throw new AppException('Jumlah produk tidak valid.');
    }
    $product = product_find($productId, true);
    if ($product === null) {
        throw new AppException('Produk tidak ditemukan atau sudah tidak dijual.', 404);
    }
    if ((int) $product['stock'] < 1) {
        throw new AppException('Maaf, stok produk ini sedang habis.');
    }

    $st = db()->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
    $st->execute([$userId, $productId]);
    $existing = $st->fetchColumn();
    $newQty   = ($existing === false ? 0 : (int) $existing) + $quantity;
    if ($newQty > (int) $product['stock']) {
        throw new AppException('Jumlah di keranjang tidak boleh melebihi stok yang tersedia.');
    }

    // UPSERT: kolom (user_id, product_id) bersifat UNIQUE, jadi baris yang sudah ada diperbarui, bukan diduplikasi.
    $st = db()->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE quantity = ?'
    );
    $st->execute([$userId, $productId, $newQty, $newQty]);
}

/**
 * Mengubah jumlah satu baris keranjang.
 * Kondisi "ci.user_id = ?" memastikan Customer hanya dapat mengubah baris keranjang miliknya sendiri
 * walaupun ia mengirim item_id milik orang lain (pencegahan IDOR / Broken Access Control).
 */
function cart_update_quantity(int $userId, int $itemId, int $quantity): void
{
    $st = db()->prepare(
        'SELECT ci.id, p.stock, p.is_active FROM cart_items ci JOIN products p ON p.id = ci.product_id '
        . 'WHERE ci.id = ? AND ci.user_id = ?'
    );
    $st->execute([$itemId, $userId]);
    $row = $st->fetch();
    if (!$row) {
        throw new AppException('Item keranjang tidak ditemukan.', 404);
    }
    if ($quantity < 1) {
        throw new AppException('Jumlah minimal 1. Gunakan tombol hapus untuk mengeluarkan produk.');
    }
    if ($quantity > (int) $row['stock']) {
        throw new AppException('Jumlah melebihi stok yang tersedia (' . (int) $row['stock'] . ').');
    }
    $st = db()->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?');
    $st->execute([$quantity, $itemId, $userId]);
}

/** Menghapus satu baris keranjang milik Customer yang sedang login. */
function cart_remove(int $userId, int $itemId): void
{
    $st = db()->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
    $st->execute([$itemId, $userId]);
    if ($st->rowCount() < 1) {
        throw new AppException('Item keranjang tidak ditemukan.', 404);
    }
}
