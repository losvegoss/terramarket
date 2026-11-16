# TerraMarket

Website toko produk ramah lingkungan berbasis konsep **ekonomi sirkular**. Customer dapat membeli produk hasil daur ulang/upcycling **dan** menjual sampah terpilah dengan tarif tetap per kilogram. Seluruh produk dikelola langsung oleh TerraMarket (tidak ada penjual pihak ketiga).

Proyek ini dibuat untuk dijalankan di **XAMPP (Windows)** dan dirancang agar dapat diuji manual, termasuk dengan Burp Suite dan checklist OWASP Top 10:2025.

---

## 1. Akun Admin awal

| Keterangan | Nilai |
|---|---|
| Halaman login | `http://localhost/terramarket/login.php` (satu halaman login untuk Customer dan Admin) |
| Email / username Admin | **`admin@terramarket.com`** |
| Password Admin | **`TerraAdmin#2026`** |

Password di database disimpan sebagai hash bcrypt (`password_hash`), bukan teks asli. Segera ganti jika dipakai di luar lingkungan belajar. Akun Customer dibuat sendiri lewat halaman **Daftar**.

---

## 2. Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.2+ (PDO, tanpa framework) |
| Database | MySQL / MariaDB (InnoDB, utf8mb4) |
| Frontend | HTML5, CSS3 (tanpa framework), JavaScript Vanilla |
| AJAX | Fetch API dengan format JSON |
| Server | Apache (XAMPP) |
| Dokumentasi | Draw.io (diagrams.net) untuk ERD dan flowchart |

## 3. Persyaratan sistem

- Windows 10/11 (macOS/Linux juga dapat memakai XAMPP/LAMP).
- **XAMPP dengan PHP 8.2 atau lebih baru** (modul Apache dan MySQL/MariaDB).
- Ekstensi PHP (aktif secara bawaan di XAMPP): `pdo_mysql`, `mbstring`, `fileinfo`, `session`, `json`.
- Browser modern (Chrome, Edge, Firefox) dengan JavaScript aktif.

---

## 4. Cara memasang dan menjalankan

### 4.1 Memasang XAMPP
1. Unduh XAMPP versi PHP 8.2+ dari https://www.apachefriends.org lalu pasang (lokasi bawaan `C:\xampp`).
2. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**. Keduanya harus berwarna hijau.

### 4.2 Menempatkan folder proyek
1. Ekstrak file ZIP. Di dalamnya ada satu folder bernama `terramarket`.
2. Salin folder `terramarket` ke `C:\xampp\htdocs\` sehingga strukturnya menjadi `C:\xampp\htdocs\terramarket\index.php`.

> Jika folder diberi nama lain, lihat bagian Troubleshooting nomor 6.

### 4.3 Membuat database dan mengimpor `terramarket.sql`
1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import** > **Choose File** > pilih `terramarket\database\terramarket.sql` > klik **Import** (paling bawah).
3. File SQL otomatis membuat database `terramarket`, seluruh tabel, kategori, produk contoh, tarif sampah, dan akun Admin. **Tidak perlu membuat database manual.**

> Perhatian: mengimpor ulang file ini menghapus dan membuat ulang semua tabel (data lama hilang).

### 4.4 Mengatur koneksi database
Buka `config/database.php`. Nilai bawaan sudah cocok untuk XAMPP standar:

```php
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'terramarket';
const DB_USER = 'root';
const DB_PASS = '';
```
Ubah hanya jika MySQL Anda memakai password atau port lain.

### 4.5 Menjalankan website
Buka browser dan akses: **`http://localhost/terramarket/`**

| Halaman | URL |
|---|---|
| Beranda | `http://localhost/terramarket/` |
| Produk | `http://localhost/terramarket/products.php` |
| Login | `http://localhost/terramarket/login.php` |
| Admin Dashboard | `http://localhost/terramarket/admin/dashboard.php` |

---

## 5. Struktur folder

```
terramarket/
├── admin/                    Halaman Admin
│   ├── dashboard.php         Ringkasan jumlah data + data terbaru
│   ├── products.php          Daftar produk (cari, filter, ubah, aktif/nonaktif, hapus)
│   ├── product-form.php      Form tambah/ubah produk
│   ├── orders.php            Daftar pesanan (cari, filter status)
│   ├── order-detail.php      Detail pesanan + verifikasi + ubah status
│   ├── payments.php          Verifikasi pembayaran (bukti transfer, COD)
│   ├── waste.php             Verifikasi pengajuan sampah
│   └── notifications.php     Notifikasi Admin
├── customer/                 Halaman Customer
│   ├── cart.php  checkout.php  orders.php  waste.php  notifications.php  profile.php
├── api/                      Endpoint AJAX (JSON), dipisah per fitur
│   ├── auth.php              login, register, update_profile, change_password
│   ├── cart.php              add, update, remove
│   ├── product.php           save, delete, toggle (Admin)
│   ├── order.php             checkout (Customer), update_status (Admin)
│   ├── payment.php           approve, reject (Admin)
│   ├── waste.php             submit (Customer), approve, reject (Admin)
│   ├── notification.php      list (GET)
│   └── file.php              Penyaji file privat (bukti pembayaran, foto sampah) + cek hak akses
├── config/
│   ├── app.php               Pengaturan umum, batas upload, info rekening/e-wallet (contoh)
│   └── database.php          Koneksi PDO
├── includes/                 Logika bersama (bukan halaman)
│   ├── bootstrap.php         Pintu masuk: error handling, header keamanan, session
│   ├── functions.php         Helper umum, konstanta status, escaping, pagination
│   ├── auth.php              Session aman, login/logout, require_admin/customer, rate limit
│   ├── csrf.php              Token CSRF
│   ├── validation.php        Validasi dan pembersihan input
│   ├── api.php               Helper respons JSON dan penjaga endpoint
│   ├── upload.php            Validasi dan penyimpanan upload gambar
│   ├── products.php  cart.php  orders.php  waste.php  notifications.php   Logika bisnis + operasi database
│   ├── components.php        Kartu produk, pagination, halaman error
│   └── header.php  footer.php  sidebar.php  admin_header.php  admin_footer.php   Tampilan
├── public/                   Aset yang boleh diakses langsung
│   ├── css/ (style.css, admin.css)   js/ (app.js, cart.js, checkout.js, waste.js, notifications.js)
│   ├── images/               Logo, hero, banner, diagram, gambar pengganti
│   └── assets/
├── uploads/
│   ├── products/             Gambar produk (publik, tidak dapat dieksekusi)
│   ├── payments/             Bukti pembayaran (PRIVAT, hanya lewat api/file.php)
│   └── waste/                Foto sampah (PRIVAT, hanya lewat api/file.php)
├── database/terramarket.sql  Skema + data awal
├── docs/
│   ├── terramarket-erd.drawio
│   └── flowcharts/           12 flowchart (.drawio) + 1 file gabungan
├── logs/                     error.log (detail teknis; diblokir dari web)
├── index.php  products.php  product-detail.php  about.php
├── login.php  register.php  logout.php  403.php  404.php  500.php
├── .htaccess
└── README.md
```

---

## 6. Fitur Customer

- **Registrasi dan login** (akun langsung aktif), profil (ubah nama, telepon, password; email tetap).
- **Katalog**: pencarian nama (setelah tombol Cari/Enter), filter 4 kategori, pagination, halaman detail. Customer hanya melihat status "Tersedia" atau "Stok Habis" (tanpa angka stok).
- **Keranjang** tersimpan di database: produk yang sama digabung, ubah jumlah dan hapus lewat AJAX, total dihitung server.
- **Checkout**: alamat penerima diketik setiap checkout, metode pembayaran Transfer Bank, E-Wallet, atau COD. Transfer/e-wallet wajib unggah bukti (JPG/PNG maks. 2 MB); COD tidak.
- **Riwayat pesanan**: ID, produk, jumlah, total, status. Metode pembayaran dan bukti **tidak** ditampilkan. Customer tidak dapat membatalkan pesanan.
- **Jual sampah**: pilih kategori (Plastik Rp5.000/kg, Tekstil Rp3.000/kg, Kayu atau besi Rp4.000/kg, Kertas Rp2.000/kg), deskripsi, berat, foto JPG (maks. 3 MB). Perkiraan harga tampil langsung; **harga resmi dihitung server**.
- **Notifikasi** sederhana (tanpa badge) dan status pengajuan sampah (disetujui otomatis menjadi *Selesai*, atau *Ditolak* beserta alasan).

## 7. Fitur Admin

- **Dashboard**: jumlah produk, pesanan, pengajuan sampah, serta data terbaru.
- **Produk**: tambah, ubah, hapus, aktif/nonaktif, upload satu gambar, tandai "unggulan" untuk beranda.
- **Pesanan**: cari (ID/nama/email/penerima), filter status, detail lengkap, ubah status.
- **Verifikasi pembayaran**: bukti tampil langsung, bisa dibuka ukuran penuh dan diunduh; setujui atau tolak dengan alasan; konfirmasi COD.
- **Pengajuan sampah**: cari, filter status dan kategori, lihat foto, setujui atau tolak (alasan wajib). Admin **tidak dapat** mengubah harga atau tarif.
- **Notifikasi** untuk pesanan baru dan pengajuan sampah baru.

### Aturan bisnis penting
| Aturan | Penerapan |
|---|---|
| Stok berkurang | Saat Admin **menyetujui pembayaran** atau **mengonfirmasi COD**, bukan saat checkout. |
| Stok tidak boleh negatif | Transaksi database + `SELECT ... FOR UPDATE` + `UPDATE ... WHERE stock >= jumlah`. Dua transaksi yang berebut stok terakhir tidak bisa lolos bersamaan. |
| Pembayaran ditolak | Wajib beri alasan; pesanan otomatis **Dibatalkan**; Customer menerima notifikasi berisi alasan dan dapat membuat pesanan baru. *(Keputusan desain: Customer tidak dapat mengunggah ulang bukti.)* |
| Pembatalan oleh Admin | Jika stok sudah dikurangi, stok **dikembalikan**. |
| Status pesanan | `Menunggu Pembayaran → Diproses → Dikirim → Selesai` atau `Dibatalkan`. Dari *Menunggu Pembayaran* ke *Diproses* hanya lewat verifikasi pembayaran. Status final tidak dapat diubah. |
| Tanpa pembatalan otomatis | Tidak ada timeout; pesanan menunggu tindakan Admin. |
| Riwayat tetap benar | `order_items` menyimpan salinan nama dan harga; produk yang dihapus tidak merusak riwayat. |

---

## 8. Struktur database

Detail lengkap ada di `database/terramarket.sql` dan `docs/terramarket-erd.drawio`.

| Tabel | Fungsi | Relasi utama |
|---|---|---|
| `users` | Akun Customer dan Admin (`role`) | induk dari hampir semua tabel |
| `login_attempts` | Pembatasan percobaan login | berdiri sendiri |
| `categories` | 4 kategori produk permanen | 1 : N `products` |
| `products` | Produk, harga, stok, gambar, aktif, unggulan | N : 1 `categories` |
| `cart_items` | Keranjang (unik per `user_id` + `product_id`) | `users`, `products` |
| `orders` | Pesanan + `stock_deducted` | `users` 1 : N |
| `order_items` | Isi pesanan (snapshot nama/harga) | `orders`, `products` (SET NULL) |
| `payments` | Satu pembayaran per pesanan | `orders` 1 : 1, `users` (verified_by) |
| `waste_categories` | 4 kategori sampah + tarif per kg | 1 : N `waste_submissions` |
| `waste_submissions` | Pengajuan sampah (tarif disalin saat pengajuan) | `users`, `waste_categories` |
| `notifications` | Notifikasi internal | `users` |

## 9. Lokasi aset dan upload

- Aset tampilan: `public/css`, `public/js`, `public/images`. Semua **lokal**, tanpa tautan eksternal.
- **Gambar produk contoh** (16 file di `uploads/products/`) adalah ilustrasi vektor-gaya-datar yang dibuat khusus untuk proyek ini, **bukan foto asli**. Ganti lewat Admin > Produk > Ubah jika ingin foto produk sungguhan.
- `uploads/payments/` dan `uploads/waste/` ditutup dari akses langsung (`.htaccess`); file hanya dapat dibuka lewat `api/file.php` setelah pemeriksaan login dan hak akses.
- File upload disimpan dengan **nama acak** dan ekstensi dari tipe file asli. Folder upload tidak dapat mengeksekusi script.
- Log kesalahan: `logs/error.log`.

---

## 10. Ringkasan keamanan (untuk pengujian OWASP)

| Area | Penerapan |
|---|---|
| Broken Access Control | Role dibaca dari database pada setiap request; `require_admin()` / `require_customer()` di server; semua query data pribadi memakai `user_id` dari session (anti-IDOR); bukti pembayaran hanya Admin; foto sampah hanya Admin/pemilik. |
| Injection (SQL) | PDO prepared statement native (`EMULATE_PREPARES = false`); sorting/filter/pagination divalidasi dengan whitelist atau integer. |
| XSS | Semua output di-escape (`e()` = `htmlspecialchars`); JavaScript memakai `textContent`; CSP `script-src 'self'; style-src 'self'` (tidak ada script/style inline). |
| CSRF | Token acak per session, diverifikasi dengan `hash_equals`, untuk semua form dan AJAX; logout hanya via POST + token. |
| Autentikasi | `password_hash`/`password_verify`, pesan login seragam, hash palsu penyama waktu, rate limiting (5 gagal / 15 menit per email), `session_regenerate_id` saat login/ganti password. |
| Session | Cookie `HttpOnly`, `SameSite=Lax`, `Secure` otomatis di HTTPS, `use_strict_mode`, timeout idle 2 jam, `session_destroy` + hapus cookie saat logout. |
| Upload | Cek error upload, ukuran, ekstensi, MIME asli (`finfo`), `getimagesize`, nama acak, folder non-eksekusi. |
| Race condition | Transaksi + `FOR UPDATE` untuk stok, verifikasi pembayaran, dan keranjang saat checkout. |
| Misconfiguration | `display_errors` mati, error ke log, halaman 403/404/500 kustom, `Options -Indexes`, folder `config/ includes/ database/ docs/ logs/` ditolak dari web, header `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`. |
| Open redirect | Parameter `next` hanya menerima path internal aplikasi. |

**Endpoint untuk Burp Suite** (semua `POST` JSON/multipart dengan header `X-CSRF-Token`, kecuali dicatat): `api/auth.php`, `api/cart.php`, `api/product.php` (Admin), `api/order.php`, `api/payment.php` (Admin), `api/waste.php`, `api/notification.php` (GET), `api/file.php?type=payment|waste&id=` (GET).

---

## 11. Skenario uji cepat

1. Daftar Customer A dan B (dua browser/profil berbeda). Login Admin di browser ketiga.
2. Customer A: tambah produk ke keranjang, checkout dengan **Transfer** + unggah bukti.
3. Admin: **Verifikasi Pembayaran** > lihat bukti > **Setujui**. Cek stok produk berkurang dan Customer A menerima notifikasi.
4. Customer A: checkout dengan **COD**. Admin: **Konfirmasi COD**; lalu ubah status Dikirim, Selesai.
5. Tolak satu pembayaran dengan alasan; periksa pesanan menjadi *Dibatalkan* dan alasan muncul di notifikasi Customer.
6. Customer A: ajukan sampah (mis. Plastik 2,5 kg = Rp12.500). Admin: setujui satu, tolak satu dengan alasan.
7. Uji akses: Customer B membuka `api/file.php?type=waste&id=<id milik A>` (harus 403) dan `admin/dashboard.php` (403).
8. Uji stok terakhir: produk dengan stok 1, dua pesanan menunggu; setujui keduanya (yang kedua harus gagal dengan pesan stok).

---

## 12. Troubleshooting

| Masalah | Penyebab dan solusi |
|---|---|
| **Halaman 500 / "Terjadi kesalahan pada server"** | Lihat `logs/error.log` untuk detail. Penyebab paling umum: database belum diimpor atau kredensial di `config/database.php` salah. |
| **"Koneksi database gagal"** (di `error.log`) | Pastikan MySQL di XAMPP berstatus Start, nama database `terramarket`, user/password sesuai. |
| **Tampilan tanpa gaya (CSS tidak termuat)** | Folder harus berada di `htdocs/terramarket`. Buka `http://localhost/terramarket/public/css/style.css`; jika 404 berarti lokasi folder salah. |
| **Tombol tidak bekerja / tidak ada notifikasi** | Buka Console browser (F12). Pastikan JavaScript aktif dan file `public/js/app.js` termuat (tidak 404). |
| **"Class finfo not found" saat upload** | Buka `C:\xampp\php\php.ini`, hapus tanda `;` pada `extension=fileinfo`, simpan, lalu Restart Apache. |
| **Folder diberi nama selain `terramarket`** | Aplikasi mendeteksi alamat folder otomatis. Hanya baris `ErrorDocument ... /terramarket/...` di `.htaccess` yang perlu disesuaikan (halaman error kustom). |
| **`.htaccess` tidak berfungsi / halaman Forbidden pada gambar** | Di `C:\xampp\apache\conf\httpd.conf`, pastikan `AllowOverride All` pada direktori `htdocs`, lalu Restart Apache. |
| **Upload gagal / ukuran terlalu besar** | Batas aplikasi: bukti 2 MB, foto sampah 3 MB, gambar produk 2 MB. Pastikan `upload_max_filesize` dan `post_max_size` di `php.ini` minimal 4M. |
| **Login terus gagal ("terlalu banyak percobaan")** | Tunggu 15 menit, atau di phpMyAdmin kosongkan tabel `login_attempts`. |
| **Lupa password Admin** | Impor ulang `database/terramarket.sql` (mengembalikan akun Admin awal, tetapi menghapus data lain). |
| **Port 80 dipakai aplikasi lain** | Ubah port Apache di XAMPP (mis. 8080) lalu akses `http://localhost:8080/terramarket/`. |

---

## 13. Catatan status pengujian

Proyek ini disusun di lingkungan yang **tidak memiliki PHP maupun MySQL**, sehingga aplikasi **belum dijalankan** secara langsung oleh pembuatnya. Pemeriksaan yang sudah dilakukan: sintaks JavaScript (`node --check`), keseimbangan kurung dan struktur seluruh 52 file PHP, definisi fungsi, path `require`, keseimbangan tag HTML pada template, kecocokan nama tabel/kolom pada seluruh query SQL dengan skema, validitas XML seluruh file Draw.io, serta keberadaan hash bcrypt Admin yang valid. Mohon lakukan skenario uji pada bagian 11 saat pertama kali menjalankan, dan periksa `logs/error.log` bila ada error.
