<?php
/**
 * includes/orders.php
 *
 * Logika bisnis pesanan dan pembayaran: checkout, verifikasi pembayaran, pengurangan stok,
 * dan perubahan status. Setiap proses yang mengubah lebih dari satu tabel dibungkus TRANSAKSI database:
 * semua langkah berhasil bersama-sama, atau dibatalkan seluruhnya (rollback) jika ada yang gagal.
 */

/* ------------------------------------------------------------------
 * Checkout (Customer)
 * ------------------------------------------------------------------ */

/**
 * Membuat pesanan dari isi keranjang.
 *  - Harga dan total dihitung ulang dari database (bukan dari browser).
 *  - Stok diperiksa ulang, tetapi BELUM dikurangi; stok baru berkurang saat Admin memverifikasi pembayaran / mengonfirmasi COD.
 *  - Pesanan, isi pesanan, pembayaran, pengosongan keranjang, dan notifikasi dibuat dalam satu transaksi.
 *
 * @return int id pesanan baru
 */
function order_create(int $userId, string $customerName, string $recipientName, string $recipientPhone,
                      string $address, string $method, ?string $proofFile): int
{
    if (!isset(PAYMENT_METHODS[$method])) {
        throw new AppException('Metode pembayaran tidak valid.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Mengunci baris keranjang Customer ini. Jika tombol checkout ditekan dua kali (atau request diulang),
        // request kedua menunggu sampai yang pertama selesai, lalu mendapati keranjang sudah kosong.
        $st = $pdo->prepare('SELECT id FROM cart_items WHERE user_id = ? FOR UPDATE');
        $st->execute([$userId]);

        $lines = cart_items_for_user($userId);
        if (!$lines) {
            throw new AppException('Keranjang Anda masih kosong.');
        }

        $items = [];
        $total = 0;
        foreach ($lines as $line) {
            $qty   = (int) $line['quantity'];
            $stock = (int) $line['stock'];
            if ((int) $line['is_active'] !== 1) {
                throw new AppException('Produk "' . $line['name'] . '" sudah tidak dijual. Hapus dari keranjang untuk melanjutkan.');
            }
            if ($stock < 1) {
                throw new AppException('Stok "' . $line['name'] . '" sudah habis. Hapus dari keranjang untuk melanjutkan.');
            }
            if ($qty > $stock) {
                throw new AppException('Stok "' . $line['name'] . '" tidak mencukupi. Tersisa ' . $stock . ', Anda memesan ' . $qty . '.');
            }
            $subtotal = (int) $line['price'] * $qty;
            $total   += $subtotal;
            $items[]  = [
                'product_id' => (int) $line['product_id'],
                'name'       => (string) $line['name'],
                'price'      => (int) $line['price'],
                'quantity'   => $qty,
                'subtotal'   => $subtotal,
            ];
        }

        $st = $pdo->prepare(
            'INSERT INTO orders (user_id, recipient_name, recipient_phone, shipping_address, payment_method, total_amount, status, stock_deducted) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
        );
        $st->execute([$userId, $recipientName, $recipientPhone, $address, $method, $total, ORDER_PENDING]);
        $orderId = (int) $pdo->lastInsertId();

        // Salin nama dan harga ke order_items (snapshot) agar riwayat tidak berubah jika produk diedit nanti.
        $st = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($items as $it) {
            $st->execute([$orderId, $it['product_id'], $it['name'], $it['price'], $it['quantity'], $it['subtotal']]);
        }

        // Catatan pembayaran. COD tidak memiliki bukti (proof_file = NULL) dan menunggu konfirmasi Admin.
        $st = $pdo->prepare('INSERT INTO payments (order_id, method, amount, proof_file, status) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$orderId, $method, $total, $proofFile, PAY_PENDING]);

        // Keranjang dikosongkan karena seluruh isinya sudah menjadi pesanan.
        $st = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
        $st->execute([$userId]);

        notify_admins('Pesanan baru', 'Pesanan #' . $orderId . ' dari ' . $customerName . ' senilai ' . rupiah($total) . ' menunggu verifikasi.');
        notify_user($userId, 'Pesanan berhasil dibuat', 'Pesanan #' . $orderId . ' senilai ' . rupiah($total) . ' telah diterima dan menunggu verifikasi Admin.');

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ------------------------------------------------------------------
 * Fungsi internal untuk Admin
 * ------------------------------------------------------------------ */

/**
 * Mengunci baris pesanan + pembayarannya (SELECT ... FOR UPDATE) lalu mengembalikan datanya.
 * Dua Admin yang menekan tombol bersamaan akan berjalan bergantian, bukan saling menimpa.
 * HARUS dipanggil di dalam transaksi.
 */
function order_lock(int $orderId): array
{
    $st = db()->prepare(
        'SELECT o.id, o.user_id, o.status, o.payment_method, o.total_amount, o.stock_deducted, '
        . 'p.id AS payment_id, p.status AS payment_status '
        . 'FROM orders o JOIN payments p ON p.order_id = o.id WHERE o.id = ? FOR UPDATE'
    );
    $st->execute([$orderId]);
    $row = $st->fetch();
    if (!$row) {
        throw new AppException('Pesanan tidak ditemukan.', 404);
    }
    return $row;
}

/**
 * Mengurangi stok seluruh item pesanan secara aman.
 *  1. Baris produk dikunci (FOR UPDATE) dengan urutan id yang sama selalu (menghindari deadlock).
 *  2. Stok dicek lagi setelah terkunci, sehingga dua transaksi yang berebut stok terakhir tidak bisa lolos bersamaan.
 *  3. UPDATE memakai syarat "stock >= jumlah" sebagai pengaman terakhir; stok tidak mungkin negatif.
 */
function order_stock_deduct(int $orderId): void
{
    $pdo = db();
    $st = $pdo->prepare('SELECT product_id, product_name, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
    $st->execute([$orderId]);
    $items = $st->fetchAll();
    if (!$items) {
        throw new AppException('Pesanan tidak memiliki item.');
    }

    $ids = [];
    foreach ($items as $it) {
        if ($it['product_id'] === null) {
            throw new AppException('Produk "' . $it['product_name'] . '" sudah dihapus dari katalog sehingga pesanan tidak dapat diproses. Silakan tolak pesanan ini.');
        }
        $ids[] = (int) $it['product_id'];
    }
    sort($ids);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare('SELECT id, stock FROM products WHERE id IN (' . $placeholders . ') ORDER BY id FOR UPDATE');
    $st->execute($ids);
    $stocks = [];
    foreach ($st->fetchAll() as $r) {
        $stocks[(int) $r['id']] = (int) $r['stock'];
    }

    foreach ($items as $it) {
        $pid = (int) $it['product_id'];
        $qty = (int) $it['quantity'];
        $available = $stocks[$pid] ?? 0;
        if ($available < $qty) {
            throw new AppException('Stok "' . $it['product_name'] . '" tidak mencukupi (tersisa ' . $available . '). Tolak pesanan ini atau tambah stok produk terlebih dahulu.');
        }
    }

    $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
    foreach ($items as $it) {
        $qty = (int) $it['quantity'];
        $upd->execute([$qty, (int) $it['product_id'], $qty]);
        if ($upd->rowCount() !== 1) {
            throw new AppException('Stok "' . $it['product_name'] . '" berubah saat diproses. Silakan coba lagi.');
        }
    }
}

/** Mengembalikan stok item pesanan (dipakai saat pesanan yang stoknya sudah dikurangi dibatalkan). */
function order_stock_restore(int $orderId): void
{
    $pdo = db();
    $st = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL ORDER BY product_id');
    $st->execute([$orderId]);
    $upd = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    foreach ($st->fetchAll() as $it) {
        $upd->execute([(int) $it['quantity'], (int) $it['product_id']]);
    }
}

/* ------------------------------------------------------------------
 * Verifikasi pembayaran (Admin)
 * ------------------------------------------------------------------ */

/**
 * Menyetujui pembayaran transfer/e-wallet ATAU mengonfirmasi pesanan COD.
 * Hasilnya sama: stok dikurangi, pembayaran ditandai terverifikasi, status pesanan menjadi "Diproses".
 */
function order_approve_payment(int $orderId, int $adminId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = order_lock($orderId);
        if ($o['status'] !== ORDER_PENDING || $o['payment_status'] !== PAY_PENDING || (int) $o['stock_deducted'] === 1) {
            throw new AppException('Pembayaran pesanan ini sudah diproses sebelumnya.');
        }

        order_stock_deduct($orderId);

        $st = $pdo->prepare('UPDATE orders SET status = ?, stock_deducted = 1 WHERE id = ?');
        $st->execute([ORDER_PROCESS, $orderId]);
        $st = $pdo->prepare('UPDATE payments SET status = ?, admin_note = NULL, verified_by = ?, verified_at = NOW() WHERE id = ?');
        $st->execute([PAY_VERIFIED, $adminId, (int) $o['payment_id']]);

        if ($o['payment_method'] === 'cod') {
            notify_user((int) $o['user_id'], 'Pesanan COD dikonfirmasi', 'Pesanan #' . $orderId . ' dikonfirmasi dan sedang diproses. Siapkan pembayaran saat barang diterima.');
        } else {
            notify_user((int) $o['user_id'], 'Pembayaran diverifikasi', 'Pembayaran pesanan #' . $orderId . ' telah diverifikasi. Pesanan Anda sedang diproses.');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Menolak pembayaran (atau menolak konfirmasi COD) dengan alasan wajib.
 * Karena stok belum pernah dikurangi untuk pesanan ini dan Customer tidak dapat mengirim ulang bukti,
 * pesanan otomatis menjadi "Dibatalkan". Customer menerima notifikasi berisi alasan penolakan
 * dan dapat membuat pesanan baru.
 */
function order_reject_payment(int $orderId, int $adminId, string $note): void
{
    if (mb_strlen($note) < 3) {
        throw new AppException('Alasan penolakan wajib diisi (minimal 3 karakter).');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = order_lock($orderId);
        if ($o['status'] !== ORDER_PENDING || $o['payment_status'] !== PAY_PENDING) {
            throw new AppException('Pembayaran pesanan ini sudah diproses sebelumnya.');
        }

        $st = $pdo->prepare('UPDATE payments SET status = ?, admin_note = ?, verified_by = ?, verified_at = NOW() WHERE id = ?');
        $st->execute([PAY_REJECTED, mb_substr($note, 0, 500), $adminId, (int) $o['payment_id']]);
        $st = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $st->execute([ORDER_CANCELLED, $orderId]);

        $label = $o['payment_method'] === 'cod' ? 'Pesanan COD' : 'Pembayaran';
        notify_user((int) $o['user_id'], $label . ' ditolak', $label . ' untuk pesanan #' . $orderId . ' ditolak. Alasan: ' . $note . ' Pesanan dibatalkan; Anda dapat membuat pesanan baru.');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ------------------------------------------------------------------
 * Perubahan status pesanan (Admin)
 * ------------------------------------------------------------------ */

/**
 * Mengubah status pesanan sesuai aturan di ORDER_TRANSITIONS.
 * Dari "Menunggu Pembayaran" Admin tidak boleh langsung memilih "Diproses" (harus lewat verifikasi
 * pembayaran) supaya tidak ada pesanan terproses tanpa pembayaran dan tanpa pengurangan stok.
 * Pembatalan pesanan yang stoknya sudah dikurangi akan mengembalikan stok.
 */
function order_change_status(int $orderId, string $newStatus, int $adminId, string $note = ''): void
{
    if (!in_array($newStatus, ORDER_STATUSES, true)) {
        throw new AppException('Status pesanan tidak valid.');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = order_lock($orderId);
        $allowed = ORDER_TRANSITIONS[$o['status']] ?? [];
        if (!in_array($newStatus, $allowed, true)) {
            throw new AppException('Status "' . $o['status'] . '" tidak dapat diubah menjadi "' . $newStatus . '".');
        }

        if ($newStatus === ORDER_CANCELLED) {
            if ((int) $o['stock_deducted'] === 1) {
                order_stock_restore($orderId);
                $st = $pdo->prepare('UPDATE orders SET stock_deducted = 0 WHERE id = ?');
                $st->execute([$orderId]);
            }
            if ($o['payment_status'] === PAY_PENDING) {
                $st = $pdo->prepare('UPDATE payments SET status = ?, admin_note = ?, verified_by = ?, verified_at = NOW() WHERE id = ?');
                $st->execute([PAY_REJECTED, 'Pesanan dibatalkan oleh Admin.', $adminId, (int) $o['payment_id']]);
            }
        }

        $st = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $st->execute([$newStatus, $orderId]);

        $message = 'Status pesanan #' . $orderId . ' berubah menjadi "' . $newStatus . '".';
        if ($note !== '') {
            $message .= ' Catatan: ' . $note;
        }
        notify_user((int) $o['user_id'], 'Status pesanan berubah', $message);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ------------------------------------------------------------------
 * Query baca (dipakai halaman Customer dan Admin)
 * ------------------------------------------------------------------ */

/** Jumlah pesanan milik satu Customer. */
function customer_orders_count(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}

/** Daftar pesanan milik satu Customer. Filter user_id memastikan Customer hanya melihat pesanannya sendiri. */
function customer_orders_list(int $userId, int $limit, int $offset): array
{
    $sql = 'SELECT id, total_amount, status, created_at FROM orders WHERE user_id = ? '
         . 'ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    $st = db()->prepare($sql);
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** Item dari beberapa pesanan sekaligus, dikelompokkan per id pesanan. */
function order_items_grouped(array $orderIds): array
{
    if (!$orderIds) {
        return [];
    }
    $orderIds = array_map('intval', $orderIds);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $st = db()->prepare(
        'SELECT order_id, product_name, unit_price, quantity, subtotal FROM order_items '
        . 'WHERE order_id IN (' . $placeholders . ') ORDER BY id'
    );
    $st->execute($orderIds);
    $grouped = [];
    foreach ($st->fetchAll() as $row) {
        $grouped[(int) $row['order_id']][] = $row;
    }
    return $grouped;
}
