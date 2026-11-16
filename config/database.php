<?php
/**
 * config/database.php
 *
 * Koneksi database memakai PDO. Nilai default di bawah cocok dengan instalasi XAMPP standar
 * (user "root" tanpa password). Ubah jika konfigurasi MySQL Anda berbeda.
 */
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'terramarket';
const DB_USER = 'root';
const DB_PASS = '';

/**
 * Mengembalikan satu objek PDO yang dipakai bersama selama satu request (pola singleton).
 * Dengan begitu koneksi tidak dibuka berulang kali.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            // Lempar exception saat query gagal supaya error tidak diam-diam diabaikan.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Hasil query berupa array asosiatif (nama kolom => nilai).
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Prepared statement NATIVE: query dan data dikirim terpisah ke MySQL.
            // Inilah perlindungan utama terhadap SQL Injection.
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Samakan zona waktu sesi MySQL dengan WIB agar NOW() konsisten dengan tampilan.
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, time_zone = '+07:00'",
        ]);
    } catch (PDOException $e) {
        // Detail teknis (host, user, pesan MySQL) hanya masuk ke log internal, tidak ke layar pengguna.
        log_error('Koneksi database gagal: ' . $e->getMessage());
        throw new RuntimeException('Koneksi database gagal.');
    }

    return $pdo;
}
