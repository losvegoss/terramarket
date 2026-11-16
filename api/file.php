<?php
/**
 * api/file.php
 *
 * Penyaji file upload PRIVAT (bukti pembayaran dan foto sampah).
 * Folder uploads/payments dan uploads/waste ditutup dari akses langsung (.htaccess), sehingga satu-satunya
 * jalan membuka file adalah lewat endpoint ini, yang memeriksa login dan hak akses terlebih dahulu.
 *
 *   GET api/file.php?type=payment&id=<id pembayaran>[&download=1]   -> hanya Admin
 *   GET api/file.php?type=waste&id=<id pengajuan>[&download=1]      -> Admin atau pemilik pengajuan
 */
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

/** Untuk file/gambar cukup kode HTTP polos (bukan JSON) agar tag <img> dan unduhan berperilaku wajar. */
function file_fail(int $code): never
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $code === 401 ? 'Silakan login terlebih dahulu.' : ($code === 403 ? 'Akses ditolak.' : 'File tidak ditemukan.');
    exit;
}

$user = current_user();
if ($user === null) {
    file_fail(401);
}
// Endpoint ini hanya membaca session. Melepas kunci session lebih awal membuat banyak gambar
// (mis. daftar bukti pembayaran) dapat dimuat paralel tanpa saling menunggu.
session_write_close();

$type = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : '';
$id   = get_int('id', 0, 1);
if ($id < 1) {
    file_fail(404);
}

if ($type === 'payment') {
    // Bukti pembayaran: hanya Admin. Customer tidak boleh melihatnya (juga bukti milik sendiri).
    if ($user['role'] !== 'admin') {
        file_fail(403);
    }
    $st = db()->prepare('SELECT proof_file FROM payments WHERE id = ?');
    $st->execute([$id]);
    $fileName = $st->fetchColumn();
    $subDir   = 'payments';
    $label    = 'bukti-pembayaran-' . $id;
} elseif ($type === 'waste') {
    // Foto sampah: Admin boleh semua; Customer hanya pengajuan miliknya (pemeriksaan kepemilikan).
    $st = db()->prepare('SELECT photo_file, user_id FROM waste_submissions WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        file_fail(404);
    }
    if ($user['role'] !== 'admin' && (int) $row['user_id'] !== $user['id']) {
        file_fail(403);
    }
    $fileName = $row['photo_file'];
    $subDir   = 'waste';
    $label    = 'foto-sampah-' . $id;
} else {
    file_fail(404);
}

// upload_file_path() menolak nama file yang mengandung path atau karakter aneh (path traversal).
$path = ($fileName === false || $fileName === null) ? null : upload_file_path($subDir, (string) $fileName);
if ($path === null) {
    file_fail(404);
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
    file_fail(404);   // hanya gambar yang boleh dilayani
}
$ext         = $mime === 'image/png' ? 'png' : 'jpg';
$disposition = (isset($_GET['download']) && $_GET['download'] === '1') ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . $disposition . '; filename="' . $label . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;
