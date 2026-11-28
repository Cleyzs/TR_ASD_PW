-- =====================================================================
-- KONTRAK SKEMA - MODUL ANGGOTA 2 (KERANJANG & TRANSAKSI)
-- Tema: Toko Online UMKM
--
-- File ini adalah USULAN STRUKTUR untuk tabel yang dibutuhkan modul
-- anggota 2. Anggota 4 (Database) silakan menggabungkan / menyesuaikan
-- definisi ini ke file SQL utama kelompok.
--
-- Isi:
--   - users          : dibutuhkan sebagai pemilik pesanan (provisional,
--                      milik anggota 4 & 5 - sesuaikan bila berbeda)
--   - pesanan        : header transaksi
--   - detail_pesanan : rincian item per pesanan
--
-- Catatan penting untuk anggota 4/5:
--   * `users` di sini hanya versi minimal agar modul bisa diuji.
--     Kolom yang dipakai modul ini: id, nama, role.
--   * `pesanan.user_id` -> users.id
--   * `detail_pesanan.pesanan_id` -> pesanan.id (ON DELETE CASCADE)
--   * `detail_pesanan.product_id` -> products.id (ON DELETE SET NULL)
--     Nama & harga produk disalin (snapshot) supaya riwayat pesanan
--     tetap utuh walau produk aslinya dihapus admin.
--   * Status pesanan mengikuti spesifikasi tugas:
--     diproses -> dikirim -> selesai (diubah oleh Admin / anggota 5).
-- =====================================================================

USE tr_asd_pw;

-- ---------------------------------------------------------------------
-- users (provisional)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pesanan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pesanan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
    user_id BIGINT UNSIGNED NOT NULL,
    nama_penerima VARCHAR(100) NOT NULL,
    telepon VARCHAR(20) NOT NULL,
    alamat VARCHAR(255) NOT NULL,
    catatan VARCHAR(500) NOT NULL DEFAULT '',
    total_harga DECIMAL(12, 2) NOT NULL DEFAULT 0,
    status ENUM('diproses', 'dikirim', 'selesai') NOT NULL DEFAULT 'diproses',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX pesanan_user_id_index (user_id),
    INDEX pesanan_status_index (status),
    CONSTRAINT pesanan_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- detail_pesanan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS detail_pesanan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    nama_produk VARCHAR(150) NOT NULL,
    harga_satuan DECIMAL(12, 2) NOT NULL,
    qty INT UNSIGNED NOT NULL,
    subtotal DECIMAL(12, 2) NOT NULL,
    INDEX detail_pesanan_pesanan_id_index (pesanan_id),
    INDEX detail_pesanan_product_id_index (product_id),
    CONSTRAINT detail_pesanan_pesanan_id_foreign
        FOREIGN KEY (pesanan_id) REFERENCES pesanan (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT detail_pesanan_product_id_foreign
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- DATA AWAL (minimal 1 Admin, 1 User + contoh produk)
-- Password: admin123 / user123  (hash bcrypt, dibuat dengan
-- password_hash() PHP)
-- =====================================================================
INSERT INTO users (nama, email, password, role) VALUES
    ('Administrator', 'admin@toko.test', '$2y$10$DdKpwBtNkg7IdUhy4AjiFu2mKQf9ykKQsKOvryuC5kOVYTo8N/Zuu', 'admin'),
    ('Budi Pembeli', 'user@toko.test', '$2y$10$fAup/7QL3vsVMRZGcd9xHOhxugm8KE16OoCinB4gMx0dGrY3YyTSi', 'user')
ON DUPLICATE KEY UPDATE email = email;

INSERT INTO categories (name, description) VALUES
    ('Elektronik', 'Perangkat elektronik dan aksesoris'),
    ('Pakaian', 'Pakaian pria dan wanita')
ON DUPLICATE KEY UPDATE name = name;

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Headset Bluetooth', 'Headset nirkabel dengan baterai tahan lama.', 249000.00, 10, NULL
FROM categories c
WHERE c.name = 'Elektronik'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Headset Bluetooth');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Powerbank 10000mAh', 'Powerbank cepat isi, 2 port USB.', 189000.00, 5, NULL
FROM categories c
WHERE c.name = 'Elektronik'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Powerbank 10000mAh');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Kaos Polos Katun', 'Kaos katun combed 30s, nyaman dipakai.', 75000.00, 20, NULL
FROM categories c
WHERE c.name = 'Pakaian'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Kaos Polos Katun');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Topi Baseball', 'Topi baseball adjustable, stok habis (contoh).', 55000.00, 0, NULL
FROM categories c
WHERE c.name = 'Pakaian'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Topi Baseball');
