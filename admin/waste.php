<?php
/**
 * admin/waste.php - Pengajuan penjualan sampah: pencarian, filter status & kategori, pagination, foto,
 * serta tombol setujui / tolak. Admin TIDAK dapat mengubah harga atau tarif; harga dihitung otomatis.
 * Foto dilayani oleh api/file.php (khusus Admin atau pemilik pengajuan).
 */
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin();

$q      = get_str('q', 100);
$status = get_choice('status', WASTE_STATUSES, '');

// Filter kategori: hanya id yang benar-benar ada di tabel waste_categories yang diterima.
$validCatIds = array_map(static fn($c) => (int) $c['id'], get_waste_categories());
$catId       = get_int('kategori', 0, 1);
$catId       = in_array($catId, $validCatIds, true) ? $catId : 0;

$where  = [];
$params = [];
if ($status !== '') {
    $where[]  = 'w.status = ?';
    $params[] = $status;
}
if ($catId > 0) {
    $where[]  = 'w.waste_category_id = ?';
    $params[] = $catId;
}
if ($q !== '') {
    $like  = '%' . like_escape($q) . '%';
    $conds = ["u.name LIKE ? ESCAPE '|'", "u.email LIKE ? ESCAPE '|'", "w.description LIKE ? ESCAPE '|'"];
    array_push($params, $like, $like, $like);
    if (ctype_digit($q)) {
        $conds[]  = 'w.id = ?';
        $params[] = (int) $q;
    }
    $where[] = '(' . implode(' OR ', $conds) . ')';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$from = ' FROM waste_submissions w JOIN users u ON u.id = w.user_id JOIN waste_categories c ON c.id = w.waste_category_id';
$st = db()->prepare('SELECT COUNT(*)' . $from . $whereSql);
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), get_int('page'), (int) cfg('per_page_admin'));

$sql = 'SELECT w.id, w.description, w.weight_kg, w.rate_per_kg, w.total_price, w.status, w.admin_note, w.created_at, '
     . 'u.name AS customer_name, u.email AS customer_email, c.name AS category_name'
     . $from . $whereSql
     . " ORDER BY (w.status = 'Menunggu Verifikasi') DESC, w.created_at DESC, w.id DESC LIMIT " . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset'];
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Pengajuan Sampah';
$activeNav = 'waste';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="toolbar">
    <form class="filter-form" method="get" action="<?= e(url('admin/waste.php')) ?>">
        <label class="sr-only" for="q">Cari pengajuan</label>
        <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="ID, nama, email, atau deskripsi">
        <label class="sr-only" for="status">Status</label>
        <select class="select" id="status" name="status">
            <option value="">Semua status</option>
            <?php foreach (WASTE_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="kategori">Kategori</label>
        <select class="select" id="kategori" name="kategori">
            <option value="">Semua kategori</option>
            <?php foreach (get_waste_categories() as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Terapkan</button>
    </form>
</div>

<div class="card">
    <?php if (!$rows): ?>
        <p class="muted">Tidak ada pengajuan yang cocok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Foto</th><th>Customer</th><th>Kategori dan deskripsi</th><th class="num">Berat</th><th class="num">Harga otomatis</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $w): ?>
                    <?php
                    $fileUrl   = url('api/file.php?type=waste&id=' . (int) $w['id']);
                    $payload   = e(json_encode(['id' => (int) $w['id']]));
                    $isPending = $w['status'] === WASTE_PENDING;
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener"><img class="proof-thumb" src="<?= e($fileUrl) ?>" alt="Foto sampah pengajuan #<?= (int) $w['id'] ?>"></a>
                            <small><a href="<?= e($fileUrl . '&download=1') ?>">Unduh</a></small>
                        </td>
                        <td>#<?= (int) $w['id'] ?><br><?= e($w['customer_name']) ?><br><small class="muted"><?= e($w['customer_email']) ?></small><br><small class="muted"><?= e(format_datetime($w['created_at'])) ?></small></td>
                        <td><strong><?= e($w['category_name']) ?></strong><br><?= nl2br(e($w['description'])) ?></td>
                        <td class="num"><?= e(format_weight($w['weight_kg'])) ?></td>
                        <td class="num"><?= e(rupiah($w['total_price'])) ?><br><small class="muted"><?= e(rupiah($w['rate_per_kg'])) ?>/kg</small></td>
                        <td>
                            <?= status_badge($w['status']) ?>
                            <?php if ($w['admin_note']): ?><br><small class="muted"><?= e($w['admin_note']) ?></small><?php endif; ?>
                        </td>
                        <td class="actions">
                            <?php if ($isPending): ?>
                                <button type="button" class="btn btn-primary btn-sm" data-api="api/waste.php" data-action="approve" data-payload="<?= $payload ?>"
                                        data-confirm="Setujui pengajuan ini? Status akan langsung menjadi Selesai.">Setujui</button>
                                <button type="button" class="btn btn-danger btn-sm" data-api="api/waste.php" data-action="reject" data-payload="<?= $payload ?>"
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
        <?= render_pagination($pg, ['q' => $q, 'status' => $status, 'kategori' => $catId > 0 ? (string) $catId : '']) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
