<?php
function cart_items_for_user(int $userId): array
{
    $sql = 'SELECT ci.id AS item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.stock, p.image, p.is_active '
         . 'FROM cart_items ci JOIN products p ON p.id = ci.product_id '
         . 'WHERE ci.user_id = ? ORDER BY ci.id';
    $st = db()->prepare($sql);
    $st->execute([$userId]);
    return $st->fetchAll();
}


function cart_count(int $userId): int
{
    $st = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}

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

    $st = db()->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE quantity = ?'
    );
    $st->execute([$userId, $productId, $newQty, $newQty]);
}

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

function cart_remove(int $userId, int $itemId): void
{
    $st = db()->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
    $st->execute([$itemId, $userId]);
    if ($st->rowCount() < 1) {
        throw new AppException('Item keranjang tidak ditemukan.', 404);
    }
}
