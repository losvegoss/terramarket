<?php
/**
 * includes/api.php
 *
 * Fungsi bantu untuk endpoint AJAX (folder api/). Semua endpoint membalas JSON dengan format tetap:
 *   { "success": true|false, "message": "...", "data": ... }
 */

/** Mengirim respons JSON lalu menghentikan script. */
function json_response(bool $success, string $message, $data = null, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_ok(string $message, $data = []): never
{
    json_response(true, $message, $data, 200);
}

function json_fail(string $message, int $status = 400, $data = null): never
{
    json_response(false, $message, $data, $status);
}

/**
 * Membaca input request. Mendukung body JSON (Content-Type: application/json)
 * maupun form biasa/multipart ($_POST), karena upload file harus memakai multipart.
 */
function api_input(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw === false ? '' : $raw, true);
        if (!is_array($data)) {
            json_fail('Format permintaan tidak valid.', 400);
        }
        return $cache = $data;
    }
    return $cache = $_POST;
}

/** Mengambil integer dari input dengan batas; null jika tidak ada / tidak valid. */
function input_int(array $in, string $key, int $min = 1, int $max = PHP_INT_MAX): ?int
{
    if (!isset($in[$key]) || is_array($in[$key]) || is_bool($in[$key])) {
        return null;
    }
    $v = filter_var($in[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $v === false ? null : $v;
}

/** Mengambil teks yang sudah dibersihkan dari input. */
function input_str(array $in, string $key, int $max = 255, bool $multiline = false): string
{
    return clean_text($in[$key] ?? '', $max, $multiline);
}

/** Memastikan metode HTTP sesuai; selain itu balas 405. */
function api_require_method(string ...$methods): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        json_fail('Metode permintaan tidak diizinkan.', 405);
    }
}

/** Memastikan token CSRF valid; selain itu balas 419. */
function api_require_csrf(): void
{
    if (!csrf_verify(csrf_token_from_request())) {
        json_fail('Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.', 419);
    }
}

/** Autentikasi: harus sudah login (401 jika belum). Role dibaca dari database, bukan dari request. */
function api_require_login(): array
{
    $user = current_user();
    if ($user === null) {
        json_fail('Silakan login terlebih dahulu.', 401, ['redirect' => url('login.php')]);
    }
    return $user;
}

/** Otorisasi: hanya Customer (403 untuk role lain). */
function api_require_customer(): array
{
    $user = api_require_login();
    if ($user['role'] !== 'customer') {
        json_fail('Akses ditolak.', 403);
    }
    return $user;
}

/** Otorisasi: hanya Admin (403 untuk role lain). */
function api_require_admin(): array
{
    $user = api_require_login();
    if ($user['role'] !== 'admin') {
        json_fail('Akses ditolak.', 403);
    }
    return $user;
}
