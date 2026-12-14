<?php
const ORDER_PENDING   = 'Menunggu Pembayaran';
const ORDER_PROCESS   = 'Diproses';
const ORDER_SHIPPED   = 'Dikirim';
const ORDER_DONE      = 'Selesai';
const ORDER_CANCELLED = 'Dibatalkan';
const ORDER_STATUSES  = [ORDER_PENDING, ORDER_PROCESS, ORDER_SHIPPED, ORDER_DONE, ORDER_CANCELLED];

const ORDER_TRANSITIONS = [
    ORDER_PENDING   => [ORDER_CANCELLED],              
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

class AppException extends Exception
{
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 400)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

function cfg(string $key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require ROOT_PATH . '/config/app.php';
    }
    return array_key_exists($key, $config) ? $config[$key] : $default;
}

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
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $root    = str_replace('\\', '/', $root);
        if ($docRoot !== '' && stripos($root, $docRoot) === 0) {
            return $base = rtrim(substr($root, strlen($docRoot)), '/');
        }
    }
    return $base = '/terramarket';
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('public/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function redirect_url(string $fullPath): never
{
    header('Location: ' . $fullPath);
    exit;
}

function safe_next(?string $next, string $default): string
{
    $fallback = url($default);
    if ($next === null || $next === '') {
        return $fallback;
    }
    $prefix = base_url() . '/';
    $ok = strpos($next, $prefix) === 0            
        && strpos($next, '//') !== 0        
        && strpos($next, '\\') === false                
        && !preg_match('/[\x00-\x1F\x7F]/', $next)          
        && !preg_match('#^[a-z][a-z0-9+.\-]*:#i', $next);   
    return $ok ? $next : $fallback;
}










function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function rupiah($amount): string
{
    return 'Rp' . number_format((int) $amount, 0, ',', '.');
}


function format_weight($kg): string
{
    $s = number_format((float) $kg, 2, ',', '.');
    $s = rtrim(rtrim($s, '0'), ',');
    return $s . ' kg';
}


function format_date(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    return $ts ? date('d-m-Y', $ts) : '-';
}


function format_datetime(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    return $ts ? date('d-m-Y H:i', $ts) : '-';
}


function payment_method_label(string $method): string
{
    return PAYMENT_METHODS[$method] ?? $method;
}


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





function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}


function flash_pull(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}






function get_int(string $key, int $default = 1, int $min = 1, int $max = PHP_INT_MAX): int
{
    if (!isset($_GET[$key]) || is_array($_GET[$key])) {
        return $default;
    }
    $v = filter_var($_GET[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $v === false ? $default : $v;
}


function get_str(string $key, int $max = 100): string
{
    if (!isset($_GET[$key]) || is_array($_GET[$key])) {
        return '';
    }
    return clean_text($_GET[$key], $max);
}


function get_choice(string $key, array $allowed, string $default = ''): string
{
    $v = get_str($key, 60);
    return in_array($v, $allowed, true) ? $v : $default;
}


function like_escape(string $s): string
{
    return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $s);
}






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






function product_image_url(?string $file): string
{
    if ($file !== null && $file !== '' && $file === basename($file)
        && preg_match('/^[A-Za-z0-9._-]+$/', $file)
        && is_file(ROOT_PATH . '/uploads/products/' . $file)) {
        return url('uploads/products/' . rawurlencode($file));
    }
    return asset('images/placeholder.png');
}






function log_error(string $message): void
{
    $dir = ROOT_PATH . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($dir . '/error.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}


function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}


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
