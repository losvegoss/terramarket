<?php
/**
 * api/auth.php
 *
 * Endpoint AJAX untuk akun: login, register, update_profile, change_password.
 * Request: POST dengan body JSON (atau form), header X-CSRF-Token wajib.
 * Respons: JSON { success, message, data }.
 */
define('IS_API', true);   // memberi tahu bootstrap agar error dikirim sebagai JSON
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('POST');
api_require_csrf();      // login/register juga dilindungi CSRF (mencegah "login CSRF")
$in     = api_input();
$action = input_str($in, 'action', 40);

/** Membaca password mentah dari input. Password tidak boleh di-trim atau dibersihkan karena bagian dari rahasia. */
function raw_password(array $in, string $key): string
{
    return (isset($in[$key]) && is_string($in[$key])) ? $in[$key] : '';
}

/** Login Customer maupun Admin lewat satu endpoint; role ditentukan dari database. */
function auth_login(array $in): never
{
    $email    = strtolower(input_str($in, 'email', 150));
    $password = raw_password($in, 'password');
    if ($email === '' || $password === '') {
        json_fail('Email dan password wajib diisi.', 422);
    }
    if (strlen($password) > 200) {
        json_fail('Email atau password salah.', 401);   // batasi panjang agar tidak dipakai membebani server
    }

    $ip = client_ip();
    // Rate limiting: terlalu banyak kegagalan -> tolak sebelum memeriksa password sama sekali.
    if (login_is_blocked($email, $ip)) {
        json_fail('Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam ' . (int) cfg('login_window_minutes') . ' menit.', 429);
    }

    // Prepared statement: email dari pengguna tidak pernah digabung ke teks SQL.
    $st = db()->prepare('SELECT id, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $row = $st->fetch();

    // password_verify() selalu dijalankan (memakai hash palsu bila email tidak ada) agar waktu respons seragam.
    $hash  = $row ? (string) $row['password_hash'] : DUMMY_PASSWORD_HASH;
    $valid = password_verify($password, $hash);
    if (!$row || !$valid) {
        record_login_failure($email, $ip);
        // Pesan sengaja sama untuk "email tidak ada" dan "password salah" (mencegah enumerasi akun).
        json_fail('Email atau password salah.', 401);
    }

    // Jika algoritma/cost hash default PHP berubah di masa depan, hash lama diperbarui otomatis saat login.
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $up->execute([password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]);
    }

    clear_login_failures($email);
    login_user((int) $row['id']);   // regenerasi session ID + token CSRF baru

    // Tujuan setelah login ditentukan server berdasarkan role dari database, bukan dari browser.
    $default = $row['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php';
    $next    = (isset($in['next']) && is_string($in['next'])) ? $in['next'] : null;
    json_ok('Login berhasil. Selamat datang kembali!', ['redirect' => safe_next($next, $default)]);
}

/** Registrasi Customer. Role SELALU 'customer'; nilai role dari browser diabaikan. */
function auth_register(array $in): never
{
    $name     = input_str($in, 'name', 100);
    $email    = strtolower(input_str($in, 'email', 150));
    $phone    = normalize_phone(input_str($in, 'phone', 30));
    $password = raw_password($in, 'password');
    $confirm  = raw_password($in, 'password_confirm');

    $error = validate_name($name) ?? validate_email($email) ?? validate_phone($phone) ?? validate_password($password);
    if ($error === null && $password !== $confirm) {
        $error = 'Konfirmasi password tidak sama dengan password.';
    }
    if ($error !== null) {
        json_fail($error, 422);
    }

    $st = db()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    if ($st->fetchColumn()) {
        json_fail('Email sudah terdaftar. Silakan login atau gunakan email lain.', 409);
    }

    try {
        // password_hash() membuat hash bcrypt dengan salt acak; password asli tidak pernah disimpan.
        $st = db()->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), 'customer']);
    } catch (PDOException $e) {
        // Kode 1062 = duplikat pada kolom UNIQUE (dua pendaftaran email sama bersamaan).
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            json_fail('Email sudah terdaftar. Silakan login atau gunakan email lain.', 409);
        }
        throw $e;
    }

    login_user((int) db()->lastInsertId());   // akun langsung aktif dan langsung login
    json_ok('Registrasi berhasil. Selamat datang di TerraMarket!', ['redirect' => url('index.php')]);
}

/** Mengubah nama dan nomor telepon. Email tidak dapat diubah. */
function auth_update_profile(array $in): never
{
    $user  = api_require_customer();
    $name  = input_str($in, 'name', 100);
    $phone = normalize_phone(input_str($in, 'phone', 30));

    $error = validate_name($name) ?? validate_phone($phone);
    if ($error !== null) {
        json_fail($error, 422);
    }

    // "WHERE id = ?" memakai id dari session, bukan dari request, sehingga hanya akun sendiri yang berubah.
    $st = db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
    $st->execute([$name, $phone, $user['id']]);
    json_ok('Profil berhasil diperbarui.', ['name' => $name, 'phone' => $phone]);
}

/** Mengubah password: wajib menyertakan password lama. */
function auth_change_password(array $in): never
{
    $user    = api_require_customer();
    $current = raw_password($in, 'current_password');
    $new     = raw_password($in, 'new_password');
    $confirm = raw_password($in, 'new_password_confirm');

    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$user['id']]);
    $hash = (string) $st->fetchColumn();
    if ($current === '' || !password_verify($current, $hash)) {
        json_fail('Password saat ini tidak sesuai.', 422);
    }

    $error = validate_password($new);
    if ($error === null && $new !== $confirm) {
        $error = 'Konfirmasi password baru tidak sama.';
    }
    if ($error === null && hash_equals($current, $new)) {
        $error = 'Password baru harus berbeda dari password saat ini.';
    }
    if ($error !== null) {
        json_fail($error, 422);
    }

    $st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $st->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
    session_regenerate_id(true);   // ID session diganti setelah perubahan kredensial
    json_ok('Password berhasil diubah.');
}

switch ($action) {
    case 'login':           auth_login($in);
    case 'register':        auth_register($in);
    case 'update_profile':  auth_update_profile($in);
    case 'change_password': auth_change_password($in);
    default:                json_fail('Aksi tidak dikenal.', 400);
}
