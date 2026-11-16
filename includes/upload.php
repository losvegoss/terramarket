<?php
/**
 * includes/upload.php
 *
 * Penanganan upload gambar yang aman. Ekstensi dan MIME dari browser bisa dipalsukan, jadi
 * file diperiksa berlapis: error upload, ukuran, ekstensi, tipe asli (finfo), dan isi gambar (getimagesize).
 * File disimpan dengan nama acak buatan sistem, tidak pernah dengan nama asli dari pengguna.
 */

/** Daftar MIME yang diizinkan beserta ekstensi penyimpanannya. */
const UPLOAD_JPEG_ONLY = ['image/jpeg' => 'jpg'];
const UPLOAD_JPEG_PNG  = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

/**
 * Memvalidasi dan menyimpan satu file gambar.
 *
 * @param array  $file        Elemen dari $_FILES.
 * @param array  $allowedMime Peta MIME => ekstensi, mis. UPLOAD_JPEG_PNG.
 * @param int    $maxBytes    Ukuran maksimum dalam byte.
 * @param string $subDir      Subfolder di dalam uploads/ (products, payments, waste).
 * @return string Nama file baru yang disimpan (acak).
 * @throws AppException bila file tidak lolos validasi.
 */
function save_uploaded_image(array $file, array $allowedMime, int $maxBytes, string $subDir): string
{
    // 1) Cek status upload dari PHP.
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new AppException('Data upload tidak valid.');
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new AppException('Silakan pilih file terlebih dahulu.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new AppException('Ukuran file melebihi batas maksimum ' . format_bytes($maxBytes) . '.');
        default:
            throw new AppException('Upload file gagal. Silakan coba lagi.');
    }

    // 2) Pastikan file benar-benar hasil upload HTTP (bukan path yang disisipkan pengguna).
    if (!isset($file['tmp_name']) || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new AppException('Data upload tidak valid.');
    }

    // 3) Batas ukuran, dicek ulang di server dengan ukuran file yang sebenarnya.
    $size = filesize($file['tmp_name']);
    if ($size === false || $size <= 0) {
        throw new AppException('File kosong atau tidak dapat dibaca.');
    }
    if ($size > $maxBytes) {
        throw new AppException('Ukuran file melebihi batas maksimum ' . format_bytes($maxBytes) . '.');
    }

    // 4) Validasi ekstensi dari nama file asli (hanya sebagai salah satu lapisan pemeriksaan).
    $allowedExt = array_values($allowedMime);
    if (in_array('jpg', $allowedExt, true)) {
        $allowedExt[] = 'jpeg';
    }
    $origExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($origExt, $allowedExt, true)) {
        throw new AppException('Format file tidak diizinkan. Gunakan: ' . strtoupper(implode('/', $allowedExt)) . '.');
    }

    // 5) Validasi tipe file yang SEBENARNYA dengan membaca isi file (bukan header kiriman browser).
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($file['tmp_name']);
    if (!isset($allowedMime[$mime])) {
        throw new AppException('Isi file bukan gambar dengan format yang diizinkan.');
    }

    // 6) getimagesize() gagal untuk file yang bukan gambar utuh (mis. script yang diberi header gambar palsu).
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowedMime[$info['mime'] ?? ''])) {
        throw new AppException('File bukan gambar yang valid.');
    }
    if ($info[0] < 50 || $info[1] < 50 || $info[0] > 8000 || $info[1] > 8000) {
        throw new AppException('Dimensi gambar tidak wajar (minimal 50x50 px dan maksimal 8000x8000 px).');
    }

    // 7) Simpan dengan nama acak. Ekstensi ditentukan dari MIME hasil deteksi, bukan dari nama asli.
    $name = bin2hex(random_bytes(16)) . '.' . $allowedMime[$mime];
    $dir  = ROOT_PATH . '/uploads/' . $subDir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new AppException('Folder penyimpanan tidak dapat dibuat.', 500);
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new AppException('File tidak dapat disimpan. Periksa izin folder uploads.', 500);
    }
    @chmod($dir . '/' . $name, 0644);   // hak baca saja, tanpa izin eksekusi

    return $name;
}

/** True jika $_FILES[$key] berisi file yang dipilih pengguna. */
function has_uploaded_file(string $key): bool
{
    return isset($_FILES[$key]) && is_array($_FILES[$key])
        && isset($_FILES[$key]['error']) && !is_array($_FILES[$key]['error'])
        && $_FILES[$key]['error'] !== UPLOAD_ERR_NO_FILE;
}

/** Path lengkap file di folder uploads jika nama aman dan file ada; selain itu null. */
function upload_file_path(string $subDir, ?string $name): ?string
{
    if ($name === null || $name === '' || $name !== basename($name) || !preg_match('/^[A-Za-z0-9._-]+$/', $name)) {
        return null;
    }
    $path = ROOT_PATH . '/uploads/' . $subDir . '/' . $name;
    return is_file($path) ? $path : null;
}

/** Menghapus file upload (dipakai saat produk dihapus/gambar diganti, atau membersihkan file jika DB gagal). */
function delete_uploaded_file(string $subDir, ?string $name): void
{
    $path = upload_file_path($subDir, $name);
    if ($path !== null) {
        @unlink($path);
    }
}

/** Format ukuran: 2097152 -> "2 MB". */
function format_bytes(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
}
