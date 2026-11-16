<?php
/**
 * includes/waste.php
 *
 * Logika penjualan sampah: perhitungan harga otomatis, pembuatan pengajuan, dan verifikasi Admin.
 * Tarif ditentukan sistem (tabel waste_categories). Admin tidak dapat mengubah tarif maupun harga.
 */

/** Daftar kategori sampah beserta tarifnya. */
function get_waste_categories(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT id, name, rate_per_kg FROM waste_categories ORDER BY id')->fetchAll();
    }
    return $cache;
}

/**
 * Mengubah input berat (mis. "2,5" atau "2.5") menjadi satuan 1/100 kg (integer) agar perhitungan
 * tidak terkena kesalahan pembulatan bilangan desimal. Null jika tidak valid.
 * Rentang yang diterima: 0,01 kg sampai 1000 kg, maksimal 2 angka di belakang koma.
 */
function waste_parse_weight(string $raw): ?int
{
    $raw = trim(str_replace(',', '.', $raw));
    if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $raw)) {
        return null;
    }
    $hundredths = (int) round(((float) $raw) * 100);
    return ($hundredths >= 1 && $hundredths <= 100000) ? $hundredths : null;
}

/**
 * Harga = Berat (kg) x Tarif per kg. Contoh: 5 kg plastik -> 500 x 5000 / 100 = Rp25.000.
 * Dihitung di SERVER; angka harga dari browser tidak pernah dipakai.
 */
function waste_price(int $weightHundredths, int $ratePerKg): int
{
    return (int) round($weightHundredths * $ratePerKg / 100);
}

/**
 * Membuat pengajuan penjualan sampah. Tarif dibaca dari database pada saat pengajuan dan disalin ke
 * kolom rate_per_kg supaya harga pengajuan ini tetap walaupun tarif berubah di masa depan.
 *
 * @return int id pengajuan
 */
function waste_submit(int $userId, string $customerName, int $categoryId, string $description,
                      int $weightHundredths, string $photoFile): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id, name, rate_per_kg FROM waste_categories WHERE id = ?');
        $st->execute([$categoryId]);
        $cat = $st->fetch();
        if (!$cat) {
            throw new AppException('Kategori sampah tidak valid.');
        }

        $rate  = (int) $cat['rate_per_kg'];
        $price = waste_price($weightHundredths, $rate);

        $st = $pdo->prepare(
            'INSERT INTO waste_submissions (user_id, waste_category_id, description, weight_kg, rate_per_kg, total_price, photo_file, status) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $userId, $categoryId, $description,
            number_format($weightHundredths / 100, 2, '.', ''),   // "5.00" (titik desimal untuk MySQL)
            $rate, $price, $photoFile, WASTE_PENDING,
        ]);
        $id = (int) $pdo->lastInsertId();

        notify_admins('Pengajuan sampah baru', 'Pengajuan #' . $id . ' dari ' . $customerName . ': ' . $cat['name']
            . ' ' . format_weight($weightHundredths / 100) . ' (' . rupiah($price) . ') menunggu verifikasi.');

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Admin menyetujui atau menolak pengajuan. Harga tidak dapat diubah di sini.
 * Persetujuan langsung menyelesaikan proses: status menjadi "Selesai" (sesuai aturan bisnis,
 * tidak ada langkah pembayaran ke Customer). Penolakan wajib disertai alasan.
 */
function waste_review(int $id, int $adminId, bool $approve, string $note = ''): void
{
    if (!$approve && mb_strlen($note) < 3) {
        throw new AppException('Alasan penolakan wajib diisi (minimal 3 karakter).');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Kunci baris agar dua Admin tidak memproses pengajuan yang sama secara bersamaan.
        $st = $pdo->prepare(
            'SELECT w.id, w.user_id, w.status, w.total_price, c.name AS category_name '
            . 'FROM waste_submissions w JOIN waste_categories c ON c.id = w.waste_category_id WHERE w.id = ? FOR UPDATE'
        );
        $st->execute([$id]);
        $w = $st->fetch();
        if (!$w) {
            throw new AppException('Pengajuan tidak ditemukan.', 404);
        }
        if ($w['status'] !== WASTE_PENDING) {
            throw new AppException('Pengajuan ini sudah diverifikasi sebelumnya.');
        }

        $newStatus = $approve ? WASTE_DONE : WASTE_REJECTED;
        $st = $pdo->prepare('UPDATE waste_submissions SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?');
        $st->execute([$newStatus, $approve ? null : mb_substr($note, 0, 500), $adminId, $id]);

        if ($approve) {
            notify_user((int) $w['user_id'], 'Pengajuan sampah disetujui', 'Pengajuan #' . $id . ' (' . $w['category_name'] . ') disetujui dengan nilai '
                . rupiah($w['total_price']) . ' dan telah diselesaikan.');
        } else {
            notify_user((int) $w['user_id'], 'Pengajuan sampah ditolak', 'Pengajuan #' . $id . ' (' . $w['category_name'] . ') ditolak. Alasan: ' . $note);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ------------------------------------------------------------------
 * Query baca untuk halaman Customer
 * ------------------------------------------------------------------ */

/** Jumlah pengajuan milik satu Customer. */
function customer_waste_count(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM waste_submissions WHERE user_id = ?');
    $st->execute([$userId]);
    return (int) $st->fetchColumn();
}

/** Daftar pengajuan milik satu Customer (filter user_id mencegah melihat pengajuan orang lain). */
function customer_waste_list(int $userId, int $limit, int $offset): array
{
    $sql = 'SELECT w.id, w.weight_kg, w.total_price, w.status, w.admin_note, w.created_at, c.name AS category_name '
         . 'FROM waste_submissions w JOIN waste_categories c ON c.id = w.waste_category_id '
         . 'WHERE w.user_id = ? ORDER BY w.created_at DESC, w.id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    $st = db()->prepare($sql);
    $st->execute([$userId]);
    return $st->fetchAll();
}
