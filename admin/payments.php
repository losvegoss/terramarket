<?php
/**
 * admin/payments.php - Verifikasi pembayaran: daftar pembayaran, bukti transfer/e-wallet (tampil langsung,
 * dapat dibuka ukuran penuh dan diunduh), serta tombol setujui / tolak. Pesanan COD dikonfirmasi di sini juga.
 * Gambar bukti dilayani oleh api/file.php yang memeriksa bahwa pengguna adalah Admin.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$q      = get_str('q', 100);
$status = get_choice('status', PAY_STATUSES, '');

$where  = [];
$params = [];
if ($status !== '') {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $like  = '%' . like_escape($q) . '%';
    $conds = ["u.name LIKE ? ESCAPE '|'", "u.email LIKE ? ESCAPE '|'"];
    array_push($params, $like, $like);
    if (ctype_digit($q)) {
        $conds[]  = 'p.order_id = ?';
        $params[] = (int) $q;
    }
    $where[] = '(' . implode(' OR ', $conds) . ')';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$from = ' FROM payments p JOIN orders o ON o.id = p.order_id JOIN users u ON u.id = o.user_id';
$st = db()->prepare('SELECT COUNT(*)' . $from . $whereSql);
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), get_int('page'), (int) cfg('per_page_admin'));

// Pembayaran yang menunggu verifikasi ditampilkan paling atas.
$sql = 'SELECT p.id, p.order_id, p.method, p.amount, p.proof_file, p.status, p.admin_note, p.created_at, '
     . 'u.name AS customer_name, o.status AS order_status'
     . $from . $whereSql
     . " ORDER BY (p.status = 'Menunggu Verifikasi') DESC, p.created_at DESC, p.id DESC LIMIT " . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset'];
$st = db()->prepare($sql);
$st->execute($params);
$payments = $st->fetchAll();

$pageTitle = 'Verifikasi Pembayaran';
$activeNav = 'payments';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="toolbar">
    <form class="filter-form" method="get" action="<?= e(url('admin/payments.php')) ?>">
        <label class="sr-only" for="q">Cari pembayaran</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="ID pesanan, nama, atau email Customer">
        <label class="sr-only" for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">Semua status</option>
            <?php foreach (PAY_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Terapkan</button>
    </form>
</div>

<div class="card">
    <?php if (!$payments): ?>
        <p class="muted">Tidak ada pembayaran yang cocok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Pesanan</th><th>Customer</th><th>Metode</th><th class="num">Jumlah</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($payments as $p): ?>
                    <?php
                    $isCod     = $p['method'] === 'cod';
                    $isPending = $p['status'] === PAY_PENDING && $p['order_status'] === ORDER_PENDING;
                    $payload   = e(json_encode(['order_id' => (int) $p['order_id']]));
                    $fileUrl   = url('api/file.php?type=payment&id=' . (int) $p['id']);
                    ?>
                    <tr>
                        <td><a href="<?= e(url('admin/order-detail.php?id=' . (int) $p['order_id'])) ?>">#<?= (int) $p['order_id'] ?></a><br><small class="muted"><?= e(format_datetime($p['created_at'])) ?></small></td>
                        <td><?= e($p['customer_name']) ?></td>
                        <td><?= e(payment_method_label($p['method'])) ?></td>
                        <td class="num"><?= e(rupiah($p['amount'])) ?></td>
                        <td>
                            <?php if ($isCod): ?>
                                <span class="muted">Tanpa bukti (COD)</span>
                            <?php elseif ($p['proof_file']): ?>
                                <a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener"><img class="proof-thumb" src="<?= e($fileUrl) ?>" alt="Bukti pembayaran pesanan #<?= (int) $p['order_id'] ?>"></a>
                                <small><a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener">Buka</a> &middot; <a href="<?= e($fileUrl . '&download=1') ?>">Unduh</a></small>
                            <?php else: ?>
                                <span class="muted">Tidak ada file</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= status_badge($p['status']) ?>
                            <?php if ($p['admin_note']): ?><br><small class="muted"><?= e($p['admin_note']) ?></small><?php endif; ?>
                        </td>
                        <td class="actions">
                            <?php if ($isPending): ?>
                                <button type="button" class="btn btn-primary btn-sm" data-api="api/payment.php" data-action="approve" data-payload="<?= $payload ?>"
                                        data-confirm="<?= $isCod ? 'Konfirmasi pesanan COD ini? Stok produk akan dikurangi.' : 'Setujui pembayaran ini? Stok produk akan dikurangi.' ?>">
                                    <?= $isCod ? 'Konfirmasi COD' : 'Setujui' ?>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm" data-api="api/payment.php" data-action="reject" data-payload="<?= $payload ?>"
                                        data-prompt="Alasan penolakan (akan dikirim ke Customer)">Tolak</button>
                            <?php else: ?>
                                <span class="muted">Selesai diproses</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($pg, ['q' => $q, 'status' => $status]) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
