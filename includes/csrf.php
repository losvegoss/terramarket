<?php
/**
 * includes/csrf.php
 *
 * Perlindungan CSRF (Cross-Site Request Forgery).
 * Setiap session memiliki token acak. Token ikut dikirim bersama setiap aksi yang mengubah data
 * (form HTML maupun request AJAX), lalu dicocokkan dengan token di session pada sisi server.
 * Situs lain tidak dapat mengetahui token ini sehingga tidak bisa memalsukan request atas nama pengguna.
 */

/** Mengambil token CSRF session saat ini; dibuat otomatis jika belum ada. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        // random_bytes() menghasilkan bilangan acak yang aman secara kriptografi.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Input hidden berisi token, dipasang di setiap <form>. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Membandingkan token kiriman dengan token session. hash_equals() mencegah serangan timing. */
function csrf_verify($token): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
}

/**
 * Mengambil token dari request. Urutan: header X-CSRF-Token (dipakai fetch/AJAX),
 * lalu field "csrf_token" pada form biasa, lalu field yang sama pada body JSON.
 */
function csrf_token_from_request(): ?string
{
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        return $_SERVER['HTTP_X_CSRF_TOKEN'];
    }
    if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $body = api_input();
        if (isset($body['csrf_token']) && is_string($body['csrf_token'])) {
            return $body['csrf_token'];
        }
    }
    return null;
}
