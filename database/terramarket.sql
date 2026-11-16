-- =====================================================================
-- TerraMarket - Skema Database dan Data Awal
-- Kompatibel dengan MySQL 5.7+ / MariaDB 10.3+ (XAMPP).
-- Cara pakai: phpMyAdmin > Import > pilih file ini > Go.
-- PERHATIAN: file ini menghapus tabel lama dengan nama yang sama lalu membuatnya ulang.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS terramarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terramarket;
SET NAMES utf8mb4;

-- Hapus tabel lama (urutan: tabel anak dulu, lalu tabel induk).
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS waste_submissions;
DROP TABLE IF EXISTS waste_categories;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users: akun Customer dan Admin. Role disimpan di database, bukan di browser.
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  phone         VARCHAR(20)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,                 -- hasil password_hash(), bukan password asli
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts: catatan login gagal untuk pembatasan percobaan (rate limiting).
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email        VARCHAR(150) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_login_email_time (email, attempted_at),
  KEY idx_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: 4 kategori produk permanen (tidak bisa diubah dari website).
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(60) NOT NULL,
  slug VARCHAR(60) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- products: produk daur ulang / upcycling yang dijual TerraMarket.
-- stock bertipe UNSIGNED sebagai lapisan pengaman tambahan agar tidak bisa negatif.
-- ---------------------------------------------------------------------
CREATE TABLE products (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  price       INT UNSIGNED NOT NULL,                   -- Rupiah, tanpa desimal
  stock       INT UNSIGNED NOT NULL DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,           -- tampil di "Produk Unggulan" homepage
  image       VARCHAR(255) NOT NULL,                   -- nama file di folder uploads/products/
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_category (category_id),
  KEY idx_products_active_created (is_active, created_at),
  KEY idx_products_name (name),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- cart_items: keranjang tersimpan di database. Satu baris per produk per Customer.
-- ---------------------------------------------------------------------
CREATE TABLE cart_items (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity   INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_user_product (user_id, product_id),  -- produk yang sama digabung dalam satu baris
  KEY idx_cart_product (product_id),
  CONSTRAINT fk_cart_user    FOREIGN KEY (user_id)    REFERENCES users (id)    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_cart_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- orders: pesanan Customer. total_amount dihitung server dari harga di database.
-- stock_deducted menandai apakah stok sudah dikurangi (agar tidak dikurangi dua kali
-- dan agar stok dapat dikembalikan saat pesanan dibatalkan).
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  recipient_name   VARCHAR(100) NOT NULL,
  recipient_phone  VARCHAR(20)  NOT NULL,
  shipping_address TEXT NOT NULL,
  payment_method   ENUM('transfer','ewallet','cod') NOT NULL,
  total_amount     INT UNSIGNED NOT NULL,
  status           ENUM('Menunggu Pembayaran','Diproses','Dikirim','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Pembayaran',
  stock_deducted   TINYINT(1) NOT NULL DEFAULT 0,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_user_created (user_id, created_at),
  KEY idx_orders_status_created (status, created_at),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- order_items: isi pesanan. Nama dan harga disalin (snapshot) saat checkout
-- supaya riwayat tetap benar walaupun produk diubah atau dihapus Admin.
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id     INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NULL,
  product_name VARCHAR(150) NOT NULL,
  unit_price   INT UNSIGNED NOT NULL,
  quantity     INT UNSIGNED NOT NULL,
  subtotal     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_order (order_id),
  KEY idx_items_product (product_id),
  CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders (id)   ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- payments: satu pembayaran per pesanan. proof_file kosong untuk COD.
-- ---------------------------------------------------------------------
CREATE TABLE payments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id    INT UNSIGNED NOT NULL,
  method      ENUM('transfer','ewallet','cod') NOT NULL,
  amount      INT UNSIGNED NOT NULL,
  proof_file  VARCHAR(255) NULL,
  status      ENUM('Menunggu Verifikasi','Terverifikasi','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
  admin_note  VARCHAR(500) NULL,
  verified_by INT UNSIGNED NULL,
  verified_at DATETIME NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_order (order_id),
  KEY idx_payments_status_created (status, created_at),
  KEY idx_payments_verified_by (verified_by),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id)    REFERENCES orders (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_payments_admin FOREIGN KEY (verified_by) REFERENCES users (id)  ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- waste_categories: 4 kategori sampah beserta tarif tetap per kg (ditentukan sistem).
-- ---------------------------------------------------------------------
CREATE TABLE waste_categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(60) NOT NULL,
  rate_per_kg INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_waste_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- waste_submissions: pengajuan penjualan sampah. rate_per_kg dan total_price
-- disalin saat pengajuan dibuat sehingga tidak berubah walaupun tarif berubah.
-- ---------------------------------------------------------------------
CREATE TABLE waste_submissions (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED NOT NULL,
  waste_category_id INT UNSIGNED NOT NULL,
  description       TEXT NOT NULL,
  weight_kg         DECIMAL(8,2) NOT NULL,
  rate_per_kg       INT UNSIGNED NOT NULL,
  total_price       INT UNSIGNED NOT NULL,
  photo_file        VARCHAR(255) NOT NULL,
  status            ENUM('Menunggu Verifikasi','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Menunggu Verifikasi',
  admin_note        VARCHAR(500) NULL,
  reviewed_by       INT UNSIGNED NULL,
  reviewed_at       DATETIME NULL,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_waste_user_created (user_id, created_at),
  KEY idx_waste_status_created (status, created_at),
  KEY idx_waste_category (waste_category_id),
  KEY idx_waste_reviewed_by (reviewed_by),
  CONSTRAINT fk_waste_user     FOREIGN KEY (user_id)           REFERENCES users (id)            ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_waste_category FOREIGN KEY (waste_category_id) REFERENCES waste_categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_waste_reviewer FOREIGN KEY (reviewed_by)       REFERENCES users (id)            ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_waste_weight CHECK (weight_kg > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- notifications: notifikasi internal untuk Customer dan Admin.
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(150) NOT NULL,
  message    VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user_created (user_id, created_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL
-- =====================================================================

-- Kategori produk permanen
INSERT INTO categories (id, name, slug) VALUES
  (1, 'Dekorasi', 'dekorasi'),
  (2, 'Fashion dan Aksesoris', 'fashion-aksesoris'),
  (3, 'Perlengkapan Harian', 'perlengkapan-harian'),
  (4, 'Alat Tulis Kantor', 'alat-tulis-kantor');

-- Kategori dan tarif sampah (tarif ditentukan sistem, bukan Admin)
INSERT INTO waste_categories (id, name, rate_per_kg) VALUES
  (1, 'Plastik', 5000),
  (2, 'Tekstil / pakaian bekas', 3000),
  (3, 'Kayu atau besi', 4000),
  (4, 'Kertas', 2000);

-- Akun Admin awal. Login memakai email di bawah ini.
-- Email    : admin@terramarket.com
-- Password : TerraAdmin#2026
-- Kolom password_hash berisi hasil password_hash() (bcrypt), bukan password asli.
INSERT INTO users (id, name, email, phone, password_hash, role) VALUES
  (1, 'Administrator TerraMarket', 'admin@terramarket.com', '081200000000', '$2y$10$9uYr7AFLGyRhUJxjXom3r.XjxD94fhWje8O.znIe1OdUmMAEwB342', 'admin');

-- Produk contoh (16 produk, gambar ada di folder uploads/products/)
INSERT INTO products (name, category_id, description, price, stock, is_featured, image, is_active, created_at) VALUES
  ('Vas Botol Kaca Daur Ulang', 1, 'Vas bunga dari botol kaca bekas yang dibersihkan, dipotong rapi, dan dihaluskan bagian bibirnya. Cocok untuk bunga kering atau satu tangkai bunga segar di meja makan, rak buku, atau sudut ruang kerja. Setiap botol memiliki warna kaca yang sedikit berbeda sehingga tidak ada dua vas yang benar-benar sama.', 45000, 12, 1, 'vas-botol-kaca.png', 1, NOW() - INTERVAL 15 DAY),
  ('Lampu Hias Kaleng Bekas', 1, 'Lampu gantung kecil dari kaleng bekas yang dilubangi membentuk pola titik. Cahaya hangat menembus lubang dan membentuk bayangan lembut di dinding. Sudah dilengkapi fitting dan kabel 1,5 meter; bola lampu LED dijual terpisah.', 85000, 8, 1, 'lampu-hias-kaleng.png', 1, NOW() - INTERVAL 14 DAY),
  ('Bingkai Foto Kayu Palet', 1, 'Bingkai foto ukuran 10R yang dibuat dari kayu palet bekas. Permukaan kayu diamplas dan dipernis tipis sehingga serat serta bekas pakunya tetap terlihat. Tersedia penyangga di bagian belakang dan lubang gantung.', 65000, 10, 0, 'bingkai-foto-palet.png', 1, NOW() - INTERVAL 13 DAY),
  ('Pot Tanaman Ban Bekas', 1, 'Pot tanaman berdiameter sekitar 40 cm dari ban luar bekas yang dibersihkan dan dicat tahan cuaca. Kuat untuk dipakai di teras atau taman, dan sudah memiliki lubang drainase. Tanaman dijual terpisah.', 120000, 5, 0, 'pot-tanaman-ban.png', 1, NOW() - INTERVAL 12 DAY),
  ('Tote Bag Denim Upcycle', 2, 'Tas jinjing dari celana jeans bekas yang dijahit ulang dengan lapisan dalam kain katun. Memiliki satu kantong depan, tali bahu yang kuat, dan cukup luas untuk laptop 14 inci. Pola jahitan dan warna denim bisa sedikit berbeda pada tiap tas.', 95000, 15, 1, 'tote-bag-denim.png', 1, NOW() - INTERVAL 11 DAY),
  ('Dompet Kain Perca', 2, 'Dompet lipat dari potongan kain perca sisa konveksi yang disusun menjadi pola patchwork. Memiliki empat slot kartu, satu ruang uang kertas, dan kancing tekan. Ringan dan mudah dibersihkan.', 55000, 20, 0, 'dompet-kain-perca.png', 1, NOW() - INTERVAL 10 DAY),
  ('Gelang Karet Ban Dalam', 2, 'Gelang elastis dari ban dalam sepeda bekas yang dipotong melingkar. Tahan air, lentur, dan nyaman dipakai sehari-hari. Dijual per tiga gelang dengan lebar berbeda, cocok untuk ditumpuk.', 30000, 25, 0, 'gelang-karet-ban.png', 1, NOW() - INTERVAL 9 DAY),
  ('Kalung Kayu Palet', 2, 'Kalung dengan liontin segi enam dari kayu palet bekas yang diamplas halus. Rantai berbahan stainless steel dengan panjang 45 cm dan pengait yang bisa disesuaikan. Stok sedang kosong dan akan diisi ulang setelah pengolahan berikutnya.', 40000, 0, 0, 'kalung-kayu-palet.png', 1, NOW() - INTERVAL 8 DAY),
  ('Gelas Kaca Daur Ulang (Set 2)', 3, 'Sepasang gelas minum dari botol kaca bekas yang dipotong dan dihaluskan tepinya hingga aman di bibir. Kapasitas sekitar 300 ml. Cocok untuk minuman dingin maupun hangat; cuci dengan tangan agar awet.', 50000, 18, 1, 'gelas-kaca-daur-ulang.png', 1, NOW() - INTERVAL 7 DAY),
  ('Keranjang Anyaman Plastik', 3, 'Keranjang serbaguna dari anyaman tali plastik kemasan bekas dengan kombinasi warna cerah. Kuat menahan beban hingga 5 kg dan mudah dibersihkan. Bisa dipakai untuk belanja, penyimpanan, atau pembungkus pot.', 75000, 9, 0, 'keranjang-anyaman-plastik.png', 1, NOW() - INTERVAL 6 DAY),
  ('Set Alas Gelas Kayu (4 pcs)', 3, 'Empat alas gelas dari irisan kayu bekas berdiameter 10 cm. Permukaan dilapisi minyak kayu alami sehingga tahan percikan air. Setiap potongan memiliki pola lingkaran kayu yang unik.', 35000, 30, 0, 'alas-gelas-kayu.png', 1, NOW() - INTERVAL 5 DAY),
  ('Celemek Denim Bekas', 3, 'Celemek dapur dari kain jeans bekas yang dijahit ulang dengan tali pinggang panjang dan satu kantong depan. Bahannya tebal dan tahan noda. Ukuran all size dengan tali leher yang dapat diatur.', 70000, 11, 0, 'celemek-denim.png', 1, NOW() - INTERVAL 4 DAY),
  ('Buku Catatan Kertas Daur Ulang', 4, 'Buku catatan ukuran A5 dengan 80 lembar kertas daur ulang bergaris dan sampul karton kraft. Dijilid spiral dan dilengkapi tali elastis penutup. Nyaman ditulis dengan pulpen maupun pensil.', 28000, 40, 1, 'buku-catatan-daur-ulang.png', 1, NOW() - INTERVAL 3 DAY),
  ('Pensil Koran Bekas (Isi 6)', 4, 'Enam pensil yang dibalut gulungan koran bekas sebagai pengganti kayu. Ujung pensil dapat diraut seperti biasa dan dilengkapi penghapus di ujung belakang. Cocok untuk menulis maupun menggambar sketsa.', 24000, 35, 0, 'pensil-koran-bekas.png', 1, NOW() - INTERVAL 2 DAY),
  ('Tempat Pensil Kaleng Bekas', 4, 'Tempat alat tulis dari kaleng bekas yang sisi dalamnya dihaluskan dan bagian luarnya dicat. Cukup besar untuk pensil, pulpen, penggaris, dan gunting kecil. Berdiri stabil dan tidak mudah terguling.', 32000, 14, 0, 'tempat-pensil-kaleng.png', 1, NOW() - INTERVAL 1 DAY),
  ('Map Dokumen Karton Bekas', 4, 'Map penyimpan dokumen ukuran A4 dari karton kemasan bekas dengan tali elastis pengunci. Kuat dan ringan, cocok untuk menyimpan berkas tugas atau surat penting.', 22000, 22, 0, 'map-dokumen-karton.png', 1, NOW() - INTERVAL 0 DAY);
