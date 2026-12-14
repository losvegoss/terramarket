<?php

const DUMMY_PASSWORD_HASH = '$2y$10$4faqODJqB8t2g6ZYbxnP/.XTfTxczJzn97lPmILfXu2k9Hj7jbP/2';


function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $idle = (int) cfg('session_idle_timeout', 7200);
    ini_set('session.use_strict_mode', '1');      
    ini_set('session.use_only_cookies', '1');    
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) $idle);

    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_name((string) cfg('session_name', 'TERRAMARKET_SID'));
    session_set_cookie_params([
        'lifetime' => 0,                           
        'path'     => base_url() . '/',          
        'secure'   => $https,                     
        'httponly' => true,                      
        'samesite' => 'Lax',               
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
}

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
        unset($_SESSION['user_id']);
        $cache = null;
        return null;
    }
    $row['id'] = (int) $row['id'];
    return $cache = $row;
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = $userId;
    $_SESSION['login_time'] = time();
    unset($_SESSION['csrf_token']);  
}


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
    session_destroy();
}


function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash_set('error', 'Silakan login terlebih dahulu.');
        redirect_url(url('login.php') . '?next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '')));
    }
    return $user;
}

function require_customer(): array
{
    $user = require_login();
    if ($user['role'] !== 'customer') {
        abort_page(403);
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort_page(403);
    }
    return $user;
}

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

function record_login_failure(string $email, string $ip): void
{
    $st = db()->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)');
    $st->execute([mb_substr($email, 0, 150), mb_substr($ip, 0, 45)]);

    $old = date('Y-m-d H:i:s', time() - 86400);
    $st = db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?');
    $st->execute([$old]);
}

function clear_login_failures(string $email): void
{
    $st = db()->prepare('DELETE FROM login_attempts WHERE email = ?');
    $st->execute([$email]);
}
