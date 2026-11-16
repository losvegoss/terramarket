<?php
/**
 * admin/orders.php - Semua pesanan: pencarian, filter status, dan pagination.
 * Pencarian: ID pesanan (angka), nama/email Customer, atau nama penerima.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$q      = get_str('q', 100);
$status = get_choice('status', ORDER_STATUSES, '');   // hanya nilai dari whitelist yang diterima

$where  = [];
$params = [];
if ($status !== '') {
    $where[]  = 'o.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $like  = '%' . like_escape($q) . '%';
    $conds = ["u.name LIKE ? ESCAPE '|'", "u.email LIKE ? ESCAPE '|'", "o.recipient_name LIKE ? ESCAPE '|'"];
    array_push($params, $like, $like, $like);
    if (ctype_digit($q)) {
        $conds[]  = 'o.id = ?';
        $params[] = (int) $q;
    }
    $where[] = '(' . implode(' OR ', $conds) . ')';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$from = ' FROM orders o JOIN users u ON u.id = o.user_id JOIN payments p ON p.order_id = o.id';
$st = db()->prepare('SELECT COUNT(*)' . $from . $whereSql);
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), get_int('page'), (int) cfg('per_page_admin'));

$sql = 'SELECT o.id, o.total_amount, o.status, o.payment_method, o.created_at, u.name AS customer_name, p.status AS payment_status'
     . $from . $whereSql . ' ORDER BY o.created_at DESC, o.id DESC LIMIT ' . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset'];
$st = db()->prepare($sql);
$st->execute($params);
$orders = $st->fetchAll();

$pageTitle = 'Pesanan';
$activeNav = 'orders';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="toolbar">
    <form class="filter-form" method="get" action="<?= e(url('admin/orders.php')) ?>">
        <label class="sr-only" for="q">Cari pesanan</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="ID, nama Customer, email, atau penerima">
        <label class="sr-only" for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">Semua status</option>
            <?php foreach (ORDER_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Terapkan</button>
    </form>
</div>

<div class="card">
    <?php if (!$orders): ?>
        <p class="muted">Tidak ada pesanan yang cocok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>ID</th><th>Tanggal</th><th>Customer</th><th>Metode</th><th class="num">Total</th><th>Pembayaran</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= (int) $o['id'] ?></td>
                        <td><?= e(format_datetime($o['created_at'])) ?></td>
                        <td><?= e($o['customer_name']) ?></td>
                        <td><?= e(payment_method_label($o['payment_method'])) ?></td>
                        <td class="num"><?= e(rupiah($o['total_amount'])) ?></td>
                        <td><?= status_badge($o['payment_status']) ?></td>
                        <td><?= status_badge($o['status']) ?></td>
                        <td><a class="btn btn-outline btn-sm" href="<?= e(url('admin/order-detail.php?id=' . (int) $o['id'])) ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, ['q' => $q, 'status' => $status]) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
