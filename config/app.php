<?php
/**
 * config/app.php
 *
 * Pengaturan umum aplikasi TerraMarket. File ini hanya mengembalikan sebuah array;
 * nilai diambil di seluruh aplikasi melalui fungsi cfg('nama_kunci') (lihat includes/functions.php).
 *
 * Informasi rekening / e-wallet di bawah ini adalah DATA CONTOH (dummy) sesuai kebutuhan tugas,
 * disimpan di sini sebagai konfigurasi tetap, bukan di database dan bukan dari halaman Admin.
 */
return [
    'app_name' => 'TerraMarket',
    'timezone' => 'Asia/Jakarta',

    // Awalan URL aplikasi. Biarkan null agar dideteksi otomatis dari lokasi folder di htdocs
    // (mis. folder htdocs/terramarket -> '/terramarket'). Isi manual hanya jika deteksi otomatis keliru.
    'base_url' => null,

    // Pengaturan session
    'session_name'         => 'TERRAMARKET_SID',
    'session_idle_timeout' => 7200,     // detik; tanpa aktivitas selama 2 jam, session dianggap kedaluwarsa

    // Pembatasan percobaan login (rate limiting)
    'login_max_attempts'   => 5,        // gagal 5x untuk email yang sama -> diblokir sementara
    'login_window_minutes' => 15,       // lama jendela perhitungan sekaligus lama blokir

    // Jumlah data per halaman (pagination)
    'per_page_catalog'  => 8,
    'per_page_admin'    => 10,
    'per_page_customer' => 5,

    // Batas ukuran upload (byte)
    'max_payment_proof_bytes' => 2 * 1024 * 1024,   // bukti pembayaran: maks 2 MB
    'max_waste_photo_bytes'   => 3 * 1024 * 1024,   // foto sampah: maks 3 MB
    'max_product_image_bytes' => 2 * 1024 * 1024,   // gambar produk: maks 2 MB

    // Informasi pembayaran (data contoh)
    'payment_info' => [
        'transfer' => [
            ['name' => 'Bank BCA',     'number' => '1234567890',    'holder' => 'TerraMarket (rekening contoh)'],
            ['name' => 'Bank Mandiri', 'number' => '1400012345678', 'holder' => 'TerraMarket (rekening contoh)'],
        ],
        'ewallet' => [
            ['name' => 'GoPay', 'number' => '081234567890', 'holder' => 'TerraMarket (akun contoh)'],
            ['name' => 'DANA',  'number' => '081234567891', 'holder' => 'TerraMarket (akun contoh)'],
        ],
    ],
];
