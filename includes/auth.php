<?php
/**
 * includes/auth.php
 *
 * Autentikasi (siapa pengguna ini?) dan otorisasi (apa yang boleh dilakukannya?).
 * Aturan penting: identitas dan role SELALU dibaca dari database berdasarkan user_id di session.
 * Role tidak pernah diambil dari cookie, form, atau parameter URL yang bisa diubah pengguna.
 */

/**
 * Hash bcrypt "palsu" untuk menyamakan waktu respons login. Jika email tidak terdaftar,
 * password_verify() tetap dijalankan terhadap hash ini sehingga penyerang tidak bisa menebak
 * apakah sebuah email terdaftar hanya dari lama respons. Password aslinya tidak dipakai di mana pun.
 */
const DUMMY_PASSWORD_HASH = '$2y$10$4faqODJqB8t2g6ZYbxnP/.XTfTxczJzn97lPmILfXu2k9Hj7jbP/2';

/** Memulai session dengan pengaturan cookie yang aman. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $idle = (int) cfg('session_idle_timeout', 7200);
    ini_set('session.use_strict_mode', '1');      // server menolak session ID yang tidak pernah dibuatnya (anti session fixation)
    ini_set('session.use_only_cookies', '1');     // session ID tidak boleh dikirim lewat URL
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) $idle);

    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_name((string) cfg('session_name', 'TERRAMARKET_SID'));
    session_set_cookie_params([
        'lifetime' => 0,                           // cookie hilang saat browser ditutup
        'path'     => base_url() . '/',            // cookie hanya dikirim ke aplikasi ini
        'secure'   => $https,                      // hanya lewat HTTPS jika situs memakai HTTPS
        'httponly' => true,                        // tidak dapat dibaca JavaScript (mengurangi dampak XSS)
        'samesite' => 'Lax',                       // tidak ikut terkirim pada request lintas situs yang berbahaya
    ]);
    session_start();

    // Session yang tidak aktif terlalu lama dianggap kedaluwarsa: data dikosongkan dan ID diganti.
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
}

/**
 * Data pengguna yang sedang login (tanpa password_hash), atau null jika belum login.
 * Dibaca dari database pada setiap request sehingga perubahan role/akun langsung berlaku.
 * $refresh = true memaksa baca ulang (dipakai setelah profil diubah).
 */
function current_user(bool $refresh = false): ?array
{
    static $cache = null;
    if (empty($_SESSION['user_id'])) {
        $cache = null;
        return null;
    }
    if (!$refresh && $cache !== null && (int) $cache['id'] === (int) $_SESSION['user_id']) {
        return $cache;
    }

    $st = db()->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ? LIMIT 1');
    $st->execute([(int) $_SESSION['user_id']]);
    $row = $st->fetch();
    if (!$row) {
        // Akun sudah tidak ada: session dianggap tidak sah.
        unset($_SESSION['user_id']);
        $cache = null;
        return null;
    }
    $row['id'] = (int) $row['id'];
    return $cache = $row;
}

/**
 * Menandai pengguna sebagai sudah login.
 * session_regenerate_id(true) mengganti ID session lama sehingga session yang mungkin sudah
 * diketahui penyerang sebelum login tidak berguna (mencegah session fixation).
 */
function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = $userId;
    $_SESSION['login_time'] = time();
    unset($_SESSION['csrf_token']);   // token CSRF baru untuk session yang baru
}

/** Logout: kosongkan data session, hapus cookie, dan hancurkan session di server. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    // Menghancurkan session di server: ID lama tidak bisa dipakai lagi walaupun cookie-nya disimpan orang lain.
    session_destroy();
}

/** Halaman yang mewajibkan login. Belum login -> diarahkan ke halaman login. */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash_set('error', 'Silakan login terlebih dahulu.');
        redirect_url(url('login.php') . '?next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '')));
    }
    return $user;
}

/** Halaman khusus Customer. Admin yang membuka halaman ini mendapat 403. */
function require_customer(): array
{
    $user = require_login();
    if ($user['role'] !== 'customer') {
        abort_page(403);
    }
    return $user;
}

/** Halaman khusus Admin. Customer yang membuka halaman ini mendapat 403 (bukan sekadar tombol disembunyikan). */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort_page(403);
    }
    return $user;
}

/**
 * Pembatasan percobaan login (rate limiting).
 * Diblokir jika email yang sama gagal login >= batas dalam jendela waktu, atau jika satu IP
 * menghasilkan sangat banyak kegagalan (batas IP lebih longgar karena beberapa orang bisa berbagi IP).
 * Catatan desain: pemblokiran per email dapat dimanfaatkan untuk mengunci akun orang lain sementara;
 * itu kompromi yang umum dan dibatasi oleh jendela waktu yang singkat.
 */
function login_is_blocked(string $email, string $ip): bool
{
    $max    = (int) cfg('login_max_attempts', 5);
    $cutoff = date('Y-m-d H:i:s', time() - ((int) cfg('login_window_minutes', 15)) * 60);

    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > ?');
    $st->execute([$email, $cutoff]);
    if ((int) $st->fetchColumn() >= $max) {
        return true;
    }

    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > ?');
    $st->execute([$ip, $cutoff]);
    return (int) $st->fetchColumn() >= $max * 4;
}

/** Mencatat satu kegagalan login dan sekalian membersihkan catatan lama (> 1 hari). */
function record_login_failure(string $email, string $ip): void
{
    $st = db()->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)');
    $st->execute([mb_substr($email, 0, 150), mb_substr($ip, 0, 45)]);

    $old = date('Y-m-d H:i:s', time() - 86400);
    $st = db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?');
    $st->execute([$old]);
}

/** Menghapus catatan gagal login untuk email tertentu setelah login berhasil. */
function clear_login_failures(string $email): void
{
    $st = db()->prepare('DELETE FROM login_attempts WHERE email = ?');
    $st->execute([$email]);
}
