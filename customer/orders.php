<?php
/**
 * customer/orders.php - Riwayat pesanan Customer.
 * Menampilkan ID pesanan, produk, kuantitas, total, dan status. Metode pembayaran dan bukti pembayaran
 * sengaja tidak ditampilkan di halaman ini.
 * Query memakai user_id dari session sehingga Customer hanya dapat melihat pesanannya sendiri.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$user   = require_customer();
$pg     = paginate(customer_orders_count($user['id']), get_int('page'), (int) cfg('per_page_customer'));
$orders = customer_orders_list($user['id'], $pg['per_page'], $pg['offset']);
$items  = order_items_grouped(array_column($orders, 'id'));

$pageTitle = 'Riwayat Pesanan';
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="page-title">Riwayat pesanan</h1>

        <?php if (!$orders): ?>
            <div class="empty">
                <p class="empty-title">Belum ada pesanan</p>
                <p>Pesanan yang Anda buat akan muncul di sini.</p>
                <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">Lihat produk</a>
            </div>
        <?php else: ?>
            <div class="order-list">
                <?php foreach ($orders as $o): ?>
                    <article class="card order-card">
                        <header class="order-head">
                            <div>
                                <h2>Pesanan #<?= (int) $o['id'] ?></h2>
                                <p class="muted"><?= e(format_datetime($o['created_at'])) ?></p>
                            </div>
                            <?= status_badge($o['status']) ?>
                        </header>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Produk</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
                                <tbody>
                                <?php foreach (($items[(int) $o['id']] ?? []) as $row): ?>
                                    <tr>
                                        <td><?= e($row['product_name']) ?></td>
                                        <td class="num"><?= (int) $row['quantity'] ?></td>
                                        <td class="num"><?= e(rupiah($row['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <footer class="order-foot">
                            <span>Total pembayaran</span>
                            <strong><?= e(rupiah($o['total_amount'])) ?></strong>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </div>
            <?= render_pagination($pg) ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
