<?php
/**
 * includes/bootstrap.php
 *
 * File pertama yang di-require oleh SETIAP halaman dan endpoint. Tugasnya menyiapkan:
 *  1. penanganan error (error detail ke log, bukan ke layar),
 *  2. pemuatan semua file pendukung,
 *  3. header keamanan,
 *  4. session yang aman.
 * Endpoint di folder api/ harus mendefinisikan IS_API = true SEBELUM memanggil file ini
 * agar error dikirim sebagai JSON, bukan halaman HTML.
 */

define('ROOT_PATH', dirname(__DIR__));

// Jangan pernah menampilkan error PHP ke pengunjung (bisa membocorkan path, query, atau kredensial).
// Semua error dicatat ke logs/error.log.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . '/logs/error.log');
error_reporting(E_ALL);

require_once ROOT_PATH . '/includes/functions.php';
date_default_timezone_set((string) cfg('timezone', 'Asia/Jakarta'));
mb_internal_encoding('UTF-8');

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/validation.php';
require_once ROOT_PATH . '/includes/csrf.php';
require_once ROOT_PATH . '/includes/auth.php';
require_once ROOT_PATH . '/includes/api.php';
require_once ROOT_PATH . '/includes/upload.php';
require_once ROOT_PATH . '/includes/notifications.php';
require_once ROOT_PATH . '/includes/products.php';
require_once ROOT_PATH . '/includes/cart.php';
require_once ROOT_PATH . '/includes/orders.php';
require_once ROOT_PATH . '/includes/waste.php';
require_once ROOT_PATH . '/includes/components.php';

/**
 * Penangkap semua exception yang tidak tertangani.
 * - Endpoint API  : balas JSON dengan pesan umum (AppException memakai pesannya sendiri).
 * - Halaman biasa : tampilkan halaman 500 tanpa detail teknis.
 * Detail lengkap selalu ditulis ke log internal.
 */
set_exception_handler(function (Throwable $e): void {
    $isApp = $e instanceof AppException;
    if (!$isApp) {
        log_error(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }

    if (defined('IS_API') && IS_API) {
        if (!headers_sent()) {
            http_response_code($isApp ? $e->httpStatus : 500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => false,
            'message' => $isApp ? $e->getMessage() : 'Terjadi kesalahan pada server. Silakan coba lagi.',
            'data'    => null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!headers_sent()) {
        http_response_code(500);
    }
    render_error_page(500, 'Terjadi kesalahan pada server', 'Maaf, permintaan Anda belum dapat diproses. Silakan coba lagi beberapa saat lagi.');
    exit;
});

send_security_headers();
start_secure_session();
