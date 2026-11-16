<?php
/**
 * includes/functions.php
 *
 * Kumpulan fungsi bantu umum (helper) yang dipakai hampir semua halaman:
 * konfigurasi, URL, escaping output, format angka/tanggal, flash message, pagination, dan konstanta status.
 */

/* ------------------------------------------------------------------
 * Konstanta status. Nilainya sama persis dengan isi ENUM di database,
 * sehingga tidak ada "string ajaib" yang tersebar dan rawan salah ketik.
 * ------------------------------------------------------------------ */
const ORDER_PENDING   = 'Menunggu Pembayaran';
const ORDER_PROCESS   = 'Diproses';
const ORDER_SHIPPED   = 'Dikirim';
const ORDER_DONE      = 'Selesai';
const ORDER_CANCELLED = 'Dibatalkan';
const ORDER_STATUSES  = [ORDER_PENDING, ORDER_PROCESS, ORDER_SHIPPED, ORDER_DONE, ORDER_CANCELLED];

/** Perpindahan status pesanan yang boleh dilakukan Admin secara manual. */
const ORDER_TRANSITIONS = [
    ORDER_PENDING   => [ORDER_CANCELLED],                 // menjadi "Diproses" hanya lewat verifikasi pembayaran
    ORDER_PROCESS   => [ORDER_SHIPPED, ORDER_CANCELLED],
    ORDER_SHIPPED   => [ORDER_DONE],
    ORDER_DONE      => [],
    ORDER_CANCELLED => [],
];

const PAY_PENDING  = 'Menunggu Verifikasi';
const PAY_VERIFIED = 'Terverifikasi';
const PAY_REJECTED = 'Ditolak';
const PAY_STATUSES = [PAY_PENDING, PAY_VERIFIED, PAY_REJECTED];

const WASTE_PENDING  = 'Menunggu Verifikasi';
const WASTE_APPROVED = 'Disetujui';
const WASTE_REJECTED = 'Ditolak';
const WASTE_DONE     = 'Selesai';
const WASTE_STATUSES = [WASTE_PENDING, WASTE_APPROVED, WASTE_REJECTED, WASTE_DONE];

const PAYMENT_METHODS = [
    'transfer' => 'Transfer Bank',
    'ewallet'  => 'E-Wallet',
    'cod'      => 'COD (Bayar di Tempat)',
];

/**
 * Exception untuk kesalahan yang BOLEH dilihat pengguna (mis. "Stok tidak mencukupi").
 * Exception jenis lain (mis. PDOException) dianggap kesalahan teknis: hanya dicatat di log
 * dan pengguna melihat pesan umum.
 */
class AppException extends Exception
{
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 400)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

/* ------------------------------------------------------------------
 * Konfigurasi dan URL
 * ------------------------------------------------------------------ */

/** Mengambil nilai dari config/app.php. Contoh: cfg('per_page_catalog'). */
function cfg(string $key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require ROOT_PATH . '/config/app.php';
    }
    return array_key_exists($key, $config) ? $config[$key] : $default;
}

/**
 * Awalan URL aplikasi, mis. "/terramarket". Dihitung dari posisi folder proyek terhadap
 * DOCUMENT_ROOT Apache supaya aplikasi tetap jalan walaupun nama folder diganti.
 */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $manual = cfg('base_url');
    if (is_string($manual) && $manual !== '') {
        return $base = rtrim($manual, '/');
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $root    = realpath(ROOT_PATH);
    if ($docRoot !== false && $root !== false) {
        // Samakan pemisah folder (Windows memakai "\") dan abaikan perbedaan huruf besar/kecil drive.
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $root    = str_replace('\\', '/', $root);
        if ($docRoot !== '' && stripos($root, $docRoot) === 0) {
            return $base = rtrim(substr($root, strlen($docRoot)), '/');
        }
    }
    return $base = '/terramarket';
}

/** Membuat URL absolut-path dari path relatif aplikasi. Contoh: url('products.php'). */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** URL untuk file di folder public/ (css, js, images). */
function asset(string $path): string
{
    return url('public/' . ltrim($path, '/'));
}

/** Alihkan ke halaman lain di dalam aplikasi (path relatif aplikasi) lalu hentikan script. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Alihkan ke URL yang sudah lengkap (mis. hasil safe_next()). */
function redirect_url(string $fullPath): never
{
    header('Location: ' . $fullPath);
    exit;
}

/**
 * Validasi parameter "next" (tujuan setelah login) agar tidak bisa dipakai untuk Open Redirect.
 * Hanya path di dalam aplikasi ini yang diterima; selain itu dipakai $default.
 */
function safe_next(?string $next, string $default): string
{
    $fallback = url($default);
    if ($next === null || $next === '') {
        return $fallback;
    }
    $prefix = base_url() . '/';
    $ok = strpos($next, $prefix) === 0                       // harus diawali folder aplikasi
        && strpos($next, '//') !== 0                         // bukan protocol-relative URL
        && strpos($next, '\\') === false                     // tidak ada backslash
        && !preg_match('/[\x00-\x1F\x7F]/', $next)           // tidak ada karakter kontrol / header injection
        && !preg_match('#^[a-z][a-z0-9+.\-]*:#i', $next);   // tidak ada skema (http:, javascript:, dst.)
    return $ok ? $next : $fallback;
}

/* ------------------------------------------------------------------
 * Output aman dan format tampilan
 * ------------------------------------------------------------------ */

/**
 * Escape output HTML (pencegah XSS). SELALU dipakai saat menampilkan data pengguna ke halaman.
 * ENT_QUOTES  : tanda kutip tunggal dan ganda ikut di-escape (aman di dalam atribut HTML).
 * ENT_SUBSTITUTE : byte UTF-8 yang rusak diganti, bukan menghasilkan string kosong.
 */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format Rupiah: 25000 -> "Rp25.000". */
function rupiah($amount): string
{
    return 'Rp' . number_format((int) $amount, 0, ',', '.');
}

/** Format berat: 2.50 -> "2,5 kg", 10.00 -> "10 kg". */
function format_weight($kg): string
{
    $s = number_format((float) $kg, 2, ',', '.');
    $s = rtrim(rtrim($s, '0'), ',');
    return $s . ' kg';
}

/** Format tanggal DD-MM-YYYY. */
function format_date(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    return $ts ? date('d-m-Y', $ts) : '-';
}

/** Format tanggal dan jam: DD-MM-YYYY HH:MM. */
function format_datetime(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    return $ts ? date('d-m-Y H:i', $ts) : '-';
}

/** Label metode pembayaran untuk tampilan. */
function payment_method_label(string $method): string
{
    return PAYMENT_METHODS[$method] ?? $method;
}

/** Badge status berwarna. Semua teks sudah di-escape. */
function status_badge(string $status): string
{
    $class = 'badge-info';
    switch ($status) {
        case ORDER_PENDING:   // "Menunggu Pembayaran"
        case PAY_PENDING:     // "Menunggu Verifikasi" (dipakai juga oleh pengajuan sampah)
            $class = 'badge-warn';
            break;
        case ORDER_DONE:
        case PAY_VERIFIED:
        case WASTE_APPROVED:
            $class = 'badge-ok';
            break;
        case ORDER_CANCELLED:
        case PAY_REJECTED:
            $class = 'badge-bad';
            break;
        case ORDER_PROCESS:
        case ORDER_SHIPPED:
            $class = 'badge-info';
            break;
    }
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

/* ------------------------------------------------------------------
 * Flash message (pesan satu kali tampil, mis. setelah redirect)
 * ------------------------------------------------------------------ */

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Mengambil lalu menghapus flash message. */
function flash_pull(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* ------------------------------------------------------------------
 * Input dari query string (GET) yang divalidasi
 * ------------------------------------------------------------------ */

/** Ambil integer dari $_GET dengan batas min/max; jika tidak valid dipakai $default. */
function get_int(string $key, int $default = 1, int $min = 1, int $max = PHP_INT_MAX): int
{
    if (!isset($_GET[$key]) || is_array($_GET[$key])) {
        return $default;
    }
    $v = filter_var($_GET[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $v === false ? $default : $v;
}

/** Ambil teks dari $_GET: dipangkas, karakter kontrol dibuang, panjang dibatasi. */
function get_str(string $key, int $max = 100): string
{
    if (!isset($_GET[$key]) || is_array($_GET[$key])) {
        return '';
    }
    return clean_text($_GET[$key], $max);
}

/** Ambil nilai $_GET yang HARUS salah satu dari daftar yang diizinkan (whitelist). */
function get_choice(string $key, array $allowed, string $default = ''): string
{
    $v = get_str($key, 60);
    return in_array($v, $allowed, true) ? $v : $default;
}

/** Escape karakter khusus LIKE (% _ dan karakter escape "|") agar input pengguna dianggap teks biasa. */
function like_escape(string $s): string
{
    return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $s);
}

/* ------------------------------------------------------------------
 * Pagination
 * ------------------------------------------------------------------ */

/** Menghitung halaman aktif, total halaman, dan offset. */
function paginate(int $total, int $page, int $perPage): array
{
    $perPage = max(1, $perPage);
    $pages   = max(1, (int) ceil($total / $perPage));
    $page    = min(max(1, $page), $pages);
    return [
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => $pages,
        'offset'   => ($page - 1) * $perPage,
    ];
}

/* ------------------------------------------------------------------
 * Gambar produk
 * ------------------------------------------------------------------ */

/** URL gambar produk; jika file tidak ada dipakai gambar pengganti. */
function product_image_url(?string $file): string
{
    if ($file !== null && $file !== '' && $file === basename($file)
        && preg_match('/^[A-Za-z0-9._-]+$/', $file)
        && is_file(ROOT_PATH . '/uploads/products/' . $file)) {
        return url('uploads/products/' . rawurlencode($file));
    }
    return asset('images/placeholder.png');
}

/* ------------------------------------------------------------------
 * Logging internal
 * ------------------------------------------------------------------ */

/** Menulis detail teknis ke logs/error.log (folder ini diblokir dari akses web). */
function log_error(string $message): void
{
    $dir = ROOT_PATH . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($dir . '/error.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/** Alamat IP klien. Sengaja memakai REMOTE_ADDR saja karena header X-Forwarded-For mudah dipalsukan. */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Header keamanan dasar untuk semua halaman dinamis. */
function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');                       // browser tidak boleh "menebak" tipe file
    header('X-Frame-Options: DENY');                                 // cegah clickjacking
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // CSP: hanya script/style dari domain sendiri. Karena itu tidak ada script atau style inline di aplikasi ini.
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    // Halaman dinamis tidak boleh disimpan cache (mencegah tombol Back menampilkan data setelah logout).
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header_remove('X-Powered-By');
}
