<?php
const UPLOAD_JPEG_ONLY = ['image/jpeg' => 'jpg'];
const UPLOAD_JPEG_PNG  = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

function save_uploaded_image(array $file, array $allowedMime, int $maxBytes, string $subDir): string
{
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

    if (!isset($file['tmp_name']) || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new AppException('Data upload tidak valid.');
    }

    $size = filesize($file['tmp_name']);
    if ($size === false || $size <= 0) {
        throw new AppException('File kosong atau tidak dapat dibaca.');
    }
    if ($size > $maxBytes) {
        throw new AppException('Ukuran file melebihi batas maksimum ' . format_bytes($maxBytes) . '.');
    }

    $allowedExt = array_values($allowedMime);
    if (in_array('jpg', $allowedExt, true)) {
        $allowedExt[] = 'jpeg';
    }
    $origExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($origExt, $allowedExt, true)) {
        throw new AppException('Format file tidak diizinkan. Gunakan: ' . strtoupper(implode('/', $allowedExt)) . '.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($file['tmp_name']);
    if (!isset($allowedMime[$mime])) {
        throw new AppException('Isi file bukan gambar dengan format yang diizinkan.');
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowedMime[$info['mime'] ?? ''])) {
        throw new AppException('File bukan gambar yang valid.');
    }
    if ($info[0] < 50 || $info[1] < 50 || $info[0] > 8000 || $info[1] > 8000) {
        throw new AppException('Dimensi gambar tidak wajar (minimal 50x50 px dan maksimal 8000x8000 px).');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowedMime[$mime];
    $dir  = ROOT_PATH . '/uploads/' . $subDir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new AppException('Folder penyimpanan tidak dapat dibuat.', 500);
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new AppException('File tidak dapat disimpan. Periksa izin folder uploads.', 500);
    }
    @chmod($dir . '/' . $name, 0644);  

    return $name;
}

function has_uploaded_file(string $key): bool
{
    return isset($_FILES[$key]) && is_array($_FILES[$key])
        && isset($_FILES[$key]['error']) && !is_array($_FILES[$key]['error'])
        && $_FILES[$key]['error'] !== UPLOAD_ERR_NO_FILE;
}

function upload_file_path(string $subDir, ?string $name): ?string
{
    if ($name === null || $name === '' || $name !== basename($name) || !preg_match('/^[A-Za-z0-9._-]+$/', $name)) {
        return null;
    }
    $path = ROOT_PATH . '/uploads/' . $subDir . '/' . $name;
    return is_file($path) ? $path : null;
}

function delete_uploaded_file(string $subDir, ?string $name): void
{
    $path = upload_file_path($subDir, $name);
    if ($path !== null) {
        @unlink($path);
    }
}

function format_bytes(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
}
