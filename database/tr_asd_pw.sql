CREATE DATABASE IF NOT EXISTS tr_asd_pw
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tr_asd_pw;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(500) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12, 2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image_path VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX products_category_id_index (category_id),
    CONSTRAINT products_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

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

INSERT INTO users (username, nama, password, role) VALUES
    ('archyeza', 'archyeza', '$2y$12$1USg/BhILIUTX0kL0lUOo.zE8mi0GufJGwvB3NAo8KX5vSfI6Jop2', 'admin'),
    ('valen', 'valen', '$2y$12$1USg/BhILIUTX0kL0lUOo.zE8mi0GufJGwvB3NAo8KX5vSfI6Jop2', 'admin'),
    ('clemens', 'clemens', '$2y$12$1USg/BhILIUTX0kL0lUOo.zE8mi0GufJGwvB3NAo8KX5vSfI6Jop2', 'admin'),
    ('julio', 'julio', '$2y$12$1USg/BhILIUTX0kL0lUOo.zE8mi0GufJGwvB3NAo8KX5vSfI6Jop2', 'admin'),
    ('elbert', 'elbert', '$2y$12$1USg/BhILIUTX0kL0lUOo.zE8mi0GufJGwvB3NAo8KX5vSfI6Jop2', 'admin'),
    ('raphael', 'raphael', '$2y$12$hp38GaS.ifCyBB4VvfNfQ.IwdDH5CbUehB4qN16vBL799k3DnMJLq', 'user')
ON DUPLICATE KEY UPDATE username = username;

INSERT INTO categories (name, description) VALUES
    ('Camilan Kering', 'Camilan kering kemasan siap kirim'),
    ('Frozen Food', 'Makanan beku yang dikirim dengan packing frozen')
ON DUPLICATE KEY UPDATE name = name;

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Keripik Singkong Original', 'Keripik singkong kemasan 150 g, rasa original.', 20000.00, 20, 'no-brand_keripik-singkong-original-500gram-_full01.webp'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Keripik Singkong Original');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Keripik Singkong Balado', 'Keripik singkong kemasan 150 g, rasa balado.', 21000.00, 15, 'cbdca60c088b3307adf9d32b88d31a21.png_720x720q80.png'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Keripik Singkong Balado');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Keripik Pisang Madu', 'Keripik pisang kemasan 150 g, rasa madu.', 22000.00, 18, 'sg-11134201-22120-j572xe1gu8kv91.jpg'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Keripik Pisang Madu');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Basreng Pedas', 'Basreng (bakso goreng) kemasan 100 g, rasa pedas.', 18000.00, 25, 'b0c494a0aaedf0d1777ac2b925b0fac8.jpg'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Basreng Pedas');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Makaroni Pedas', 'Makaroni goreng kemasan 80 g, rasa pedas.', 15000.00, 30, 'no_brand_makaroni_pedas_100_gram_full01_fedjbtit.webp'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Makaroni Pedas');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Cookies Butter', 'Cookies butter kemasan 200 g.', 35000.00, 12, 'Holiday-Butter-Cookies-75.jpg'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Cookies Butter');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Brownies Panggang', 'Brownies panggang kemasan 150 g.', 40000.00, 10, 'resep-brownies-panggang.jpg'
FROM categories c
WHERE c.name = 'Camilan Kering'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Brownies Panggang');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Risoles Isi Ayam', 'Risoles isi ayam, isi 10 pcs, dikirim dalam keadaan frozen.', 45000.00, 10, 'maxresdefault.jpg'
FROM categories c
WHERE c.name = 'Frozen Food'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Risoles Isi Ayam');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Pastel Goreng', 'Pastel goreng isi sayur dan daging, isi 10 pcs, dikirim frozen.', 40000.00, 12, 'photo.jpg'
FROM categories c
WHERE c.name = 'Frozen Food'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Pastel Goreng');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Dimsum Ayam', 'Dimsum ayam, isi 10 pcs, dikirim dalam keadaan frozen.', 50000.00, 8, 'Resep-Dimsum-Ayam-Lembut-Ala-Rumahan-Rasa-Restoran-.jpg'
FROM categories c
WHERE c.name = 'Frozen Food'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Dimsum Ayam');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Cireng Isi', 'Cireng isi ayam pedas, isi 10 pcs, dikirim frozen.', 35000.00, 14, 'd70e76a5-0c79-43af-a16f-7557a5cbdc20.jpg~tplv-aphluv4xwc-resize-jpeg_700_0.jpg'
FROM categories c
WHERE c.name = 'Frozen Food'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Cireng Isi');

INSERT INTO products (category_id, name, description, price, stock, image_path)
SELECT c.id, 'Cireng Isi Pedas', 'Cireng isi pedas ekstra, isi 10 pcs.', 36000.00, 0, 'resep-cireng-isi-ayam-suwir-pedas.jpg'
FROM categories c
WHERE c.name = 'Frozen Food'
  AND NOT EXISTS (SELECT 1 FROM products p WHERE p.name = 'Cireng Isi Pedas');
