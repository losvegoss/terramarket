<?php
/**
 * admin/order-detail.php - Detail pesanan untuk Admin: Customer, alamat penerima, produk, pembayaran,
 * serta aksi verifikasi pembayaran dan perubahan status.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$id = get_int('id', 0, 1);
if ($id < 1) {
    abort_page(404);
}

$st = db()->prepare(
    'SELECT o.id, o.recipient_name, o.recipient_phone, o.shipping_address, o.payment_method, o.total_amount, o.status, '
    . 'o.stock_deducted, o.created_at, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone, '
    . 'p.id AS payment_id, p.status AS payment_status, p.proof_file, p.admin_note '
    . 'FROM orders o JOIN users u ON u.id = o.user_id JOIN payments p ON p.order_id = o.id WHERE o.id = ?'
);
$st->execute([$id]);
$order = $st->fetch();
if (!$order) {
    abort_page(404);
}

$st = db()->prepare('SELECT product_name, unit_price, quantity, subtotal FROM order_items WHERE order_id = ? ORDER BY id');
$st->execute([$id]);
$items = $st->fetchAll();

$nextStatuses = ORDER_TRANSITIONS[$order['status']] ?? [];
$canVerify    = $order['status'] === ORDER_PENDING && $order['payment_status'] === PAY_PENDING;
$isCod        = $order['payment_method'] === 'cod';
$orderPayload = e(json_encode(['order_id' => (int) $order['id']]));
$rejectPayload = $orderPayload;

$pageTitle = 'Pesanan #' . (int) $order['id'];
$activeNav = 'orders';
require __DIR__ . '/../includes/admin_header.php';
?>

<p><a href="<?= e(url('admin/orders.php')) ?>">&larr; Kembali ke daftar pesanan</a></p>

<div class="two-col">
    <section class="card">
        <div class="card-head"><h2>Informasi pesanan</h2><?= status_badge($order['status']) ?></div>
        <dl class="detail-list">
            <div><dt>ID pesanan</dt><dd>#<?= (int) $order['id'] ?></dd></div>
            <div><dt>Tanggal</dt><dd><?= e(format_datetime($order['created_at'])) ?></dd></div>
            <div><dt>Customer</dt><dd><?= e($order['customer_name']) ?><br><small class="muted"><?= e($order['customer_email']) ?> &middot; <?= e($order['customer_phone']) ?></small></dd></div>
            <div><dt>Penerima</dt><dd><?= e($order['recipient_name']) ?><br><small class="muted"><?= e($order['recipient_phone']) ?></small></dd></div>
            <div><dt>Alamat</dt><dd><?= nl2br(e($order['shipping_address'])) ?></dd></div>
        </dl>
    </section>

    <section class="card">
        <div class="card-head"><h2>Pembayaran</h2><?= status_badge($order['payment_status']) ?></div>
        <dl class="detail-list">
            <div><dt>Metode</dt><dd><?= e(payment_method_label($order['payment_method'])) ?></dd></div>
            <div><dt>Total</dt><dd><strong><?= e(rupiah($order['total_amount'])) ?></strong></dd></div>
            <?php if ($order['admin_note']): ?>
                <div><dt>Catatan Admin</dt><dd><?= e($order['admin_note']) ?></dd></div>
            <?php endif; ?>
            <?php if (!$isCod): ?>
                <div>
                    <dt>Bukti</dt>
                    <dd>
                        <?php if ($order['proof_file']): ?>
                            <a href="<?= e(url('api/file.php?type=payment&id=' . (int) $order['payment_id'])) ?>" target="_blank" rel="noopener">
                                <img class="proof-thumb" src="<?= e(url('api/file.php?type=payment&id=' . (int) $order['payment_id'])) ?>" alt="Bukti pembayaran pesanan #<?= (int) $order['id'] ?>">
                            </a>
                            <p>
                                <a href="<?= e(url('api/file.php?type=payment&id=' . (int) $order['payment_id'])) ?>" target="_blank" rel="noopener">Buka ukuran penuh</a>
                                &middot;
                                <a href="<?= e(url('api/file.php?type=payment&id=' . (int) $order['payment_id'] . '&download=1')) ?>">Unduh</a>
                            </p>
                        <?php else: ?>
                            <span class="muted">Tidak ada file.</span>
                        <?php endif; ?>
                    </dd>
                </div>
            <?php else: ?>
                <div><dt>Bukti</dt><dd class="muted">COD tidak memerlukan bukti pembayaran.</dd></div>
            <?php endif; ?>
        </dl>

        <?php if ($canVerify): ?>
            <div class="action-row">
                <button type="button" class="btn btn-primary" data-api="api/payment.php" data-action="approve" data-payload="<?= $orderPayload ?>"
                        data-confirm="<?= $isCod ? 'Konfirmasi pesanan COD ini? Stok produk akan dikurangi.' : 'Setujui pembayaran ini? Stok produk akan dikurangi.' ?>">
                    <?= $isCod ? 'Konfirmasi COD' : 'Setujui pembayaran' ?>
                </button>
                <button type="button" class="btn btn-danger" data-api="api/payment.php" data-action="reject" data-payload="<?= $rejectPayload ?>"
                        data-prompt="Alasan penolakan (akan dikirim ke Customer)">Tolak</button>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <h2>Produk dipesan</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Produk</th><th class="num">Harga satuan</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['product_name']) ?></td>
                    <td class="num"><?= e(rupiah($it['unit_price'])) ?></td>
                    <td class="num"><?= (int) $it['quantity'] ?></td>
                    <td class="num"><?= e(rupiah($it['subtotal'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="3" class="num">Total</th><th class="num"><?= e(rupiah($order['total_amount'])) ?></th></tr>
            </tfoot>
        </table>
    </div>
</section>

<section class="card">
    <h2>Ubah status pesanan</h2>
    <?php if ($nextStatuses): ?>
        <form class="inline-fields" data-ajax="api/order.php" data-reload novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
            <div class="form-group">
                <label for="status">Status baru</label>
                <select class="select" id="status" name="status" required>
                    <?php foreach ($nextStatuses as $s): ?>
                        <option value="<?= e($s) ?>"><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group grow">
                <label for="note">Catatan untuk Customer (opsional)</label>
                <input class="input" type="text" id="note" name="note" maxlength="300">
            </div>
            <button class="btn btn-primary" type="submit">Simpan status</button>
        </form>
        <?php if ($order['status'] === ORDER_PENDING): ?>
            <p class="help">Untuk memproses pesanan ini gunakan tombol verifikasi pembayaran di atas.</p>
        <?php endif; ?>
    <?php else: ?>
        <p class="muted">Pesanan berstatus &ldquo;<?= e($order['status']) ?>&rdquo; sudah final dan tidak dapat diubah lagi.</p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
