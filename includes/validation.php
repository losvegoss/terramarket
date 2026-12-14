<?php
function clean_text($value, int $max = 255, bool $multiline = false): string
{
    if (is_array($value) || is_object($value)) {
        return '';
    }
    $s = (string) ($value ?? '');
    $pattern = $multiline ? '/[^\P{C}\n\r\t]/u' : '/\p{C}+/u';
    $s = preg_replace($pattern, '', $s) ?? '';  
    $s = trim($s);
    return mb_substr($s, 0, $max);
}

function validate_name(string $name): ?string
{
    $len = mb_strlen($name);
    if ($len < 3 || $len > 100) {
        return 'Nama harus terdiri dari 3 sampai 100 karakter.';
    }
    if (!preg_match('/^[\p{L}\p{M}\s.\'\-]+$/u', $name)) {
        return 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.';
    }
    return null;
}

function validate_email(string $email): ?string
{
    if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Format email tidak valid.';
    }
    return null;
}

function normalize_phone(string $phone): string
{
    return preg_replace('/[\s().\-]+/', '', $phone) ?? '';
}

function validate_phone(string $phone): ?string
{
    if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
        return 'Nomor telepon harus berisi 9 sampai 15 angka (boleh diawali +).';
    }
    return null;
}

function validate_password(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password minimal 8 karakter.';
    }
    if (strlen($password) > 72) {
        return 'Password maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password harus mengandung huruf dan angka.';
    }
    return null;
}

function validate_address(string $address): ?string
{
    $len = mb_strlen($address);
    if ($len < 10 || $len > 500) {
        return 'Alamat lengkap harus terdiri dari 10 sampai 500 karakter.';
    }
    return null;
}
