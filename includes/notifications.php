<?php
/**
 * includes/notifications.php
 *
 * Notifikasi internal. Fungsi notify_* hanya menjalankan INSERT pada koneksi PDO yang sama,
 * sehingga ketika dipanggil di dalam transaksi, notifikasi ikut ter-commit (atau ikut dibatalkan)
 * bersama perubahan datanya. Notifikasi tidak akan muncul untuk proses yang akhirnya gagal.
 */

/** Membuat notifikasi untuk satu pengguna. */
function notify_user(int $userId, string $title, string $message): void
{
    $st = db()->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)');
    $st->execute([$userId, mb_substr($title, 0, 150), mb_substr($message, 0, 500)]);
}

/** Membuat notifikasi untuk semua akun Admin. */
function notify_admins(string $title, string $message): void
{
    $ids = db()->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        notify_user((int) $id, $title, $message);
    }
}

/**
 * Daftar notifikasi milik satu pengguna (terbaru di atas), dengan pagination.
 * Filter "WHERE user_id = ?" memastikan pengguna hanya bisa membaca notifikasinya sendiri.
 */
function notifications_for_user(int $userId, int $page, int $perPage): array
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?');
    $st->execute([$userId]);
    $pg = paginate((int) $st->fetchColumn(), $page, $perPage);

    // LIMIT/OFFSET diisi dari integer hasil paginate() (bukan input mentah), sehingga aman.
    $sql = 'SELECT id, title, message, created_at FROM notifications WHERE user_id = ? '
         . 'ORDER BY created_at DESC, id DESC LIMIT ' . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset'];
    $st = db()->prepare($sql);
    $st->execute([$userId]);

    return ['items' => $st->fetchAll(), 'pagination' => $pg];
}
