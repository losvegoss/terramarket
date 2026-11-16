<?php
/**
 * admin/dashboard.php - Dashboard Admin sederhana: jumlah data dan ringkasan terbaru (tanpa grafik).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();   // hanya role admin (dibaca dari database); Customer mendapat 403

$pdo = db();
$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$orderCount   = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$wasteCount   = (int) $pdo->query('SELECT COUNT(*) FROM waste_submissions')->fetchColumn();

// Petunjuk pekerjaan yang menunggu tindakan Admin.
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Menunggu Pembayaran'")->fetchColumn();
$pendingWaste  = (int) $pdo->query("SELECT COUNT(*) FROM waste_submissions WHERE status = 'Menunggu Verifikasi'")->fetchColumn();

$recentOrders = $pdo->query(
    'SELECT o.id, o.total_amount, o.status, o.created_at, u.name AS customer_name '
    . 'FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC, o.id DESC LIMIT 5'
)->fetchAll();

$recentWaste = $pdo->query(
    'SELECT w.id, w.weight_kg, w.total_price, w.status, w.created_at, u.name AS customer_name, c.name AS category_name '
    . 'FROM waste_submissions w JOIN users u ON u.id = w.user_id JOIN waste_categories c ON c.id = w.waste_category_id '
    . 'ORDER BY w.created_at DESC, w.id DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-label">Jumlah produk</p>
        <p class="stat-value"><?= $productCount ?></p>
        <a href="<?= e(url('admin/products.php')) ?>">Kelola produk</a>
    </div>
    <div class="stat-card">
        <p class="stat-label">Jumlah pesanan</p>
        <p class="stat-value"><?= $orderCount ?></p>
        <a href="<?= e(url('admin/payments.php')) ?>"><?= $pendingOrders ?> menunggu verifikasi</a>
    </div>
    <div class="stat-card">
        <p class="stat-label">Jumlah pengajuan sampah</p>
        <p class="stat-value"><?= $wasteCount ?></p>
        <a href="<?= e(url('admin/waste.php?status=' . rawurlencode(WASTE_PENDING))) ?>"><?= $pendingWaste ?> menunggu verifikasi</a>
    </div>
</div>

<div class="two-col">
    <section class="card">
        <div class="card-head"><h2>Pesanan terbaru</h2><a href="<?= e(url('admin/orders.php')) ?>">Semua pesanan</a></div>
        <?php if (!$recentOrders): ?>
            <p class="muted">Belum ada pesanan.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>ID</th><th>Customer</th><th class="num">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/order-detail.php?id=' . (int) $o['id'])) ?>">#<?= (int) $o['id'] ?></a></td>
                            <td><?= e($o['customer_name']) ?></td>
                            <td class="num"><?= e(rupiah($o['total_amount'])) ?></td>
                            <td><?= status_badge($o['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head"><h2>Pengajuan sampah terbaru</h2><a href="<?= e(url('admin/waste.php')) ?>">Semua pengajuan</a></div>
        <?php if (!$recentWaste): ?>
            <p class="muted">Belum ada pengajuan.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>ID</th><th>Customer</th><th>Kategori</th><th class="num">Harga</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentWaste as $w): ?>
                        <tr>
                            <td>#<?= (int) $w['id'] ?></td>
                            <td><?= e($w['customer_name']) ?></td>
                            <td><?= e($w['category_name']) ?> <small class="muted"><?= e(format_weight($w['weight_kg'])) ?></small></td>
                            <td class="num"><?= e(rupiah($w['total_price'])) ?></td>
                            <td><?= status_badge($w['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
