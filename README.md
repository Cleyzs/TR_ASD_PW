# Toko Online UMKM - Modul Anggota 3

Modul PHP native untuk mengelola produk dan kategori pada panel Admin. Dibangun
menggunakan PHP 8+, PDO, MySQL, dan Bootstrap.

## Menjalankan lokal dengan Laragon

1. Import `database/schema.sql` melalui phpMyAdmin atau MySQL.
2. Salin project ke folder web Laragon.
3. Jika kredensial MySQL berbeda dari default Laragon, atur environment variable
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`. Default database adalah
   `tr_asd_pw`, user `root`, tanpa password.
4. Pastikan PHP dapat menulis ke `uploads/products` atau membuat folder tersebut.
5. Setelah login, anggota autentikasi perlu mengatur `$_SESSION['role'] = 'admin'`
   untuk sesi Admin. Halaman modul mengembalikan HTTP 403 untuk sesi tanpa role Admin.

## Kontrak integrasi

- Tabel `categories`: `id`, `name`, `description`.
- Tabel `products`: `id`, `category_id`, `name`, `description`, `price`, `stock`,
  `image_path`.
- `products.category_id` berelasi ke `categories.id`; kategori yang masih dipakai
  produk tidak dapat dihapus.
- File gambar disimpan dengan nama acak di `uploads/products`; database hanya
  menyimpan nama file.
- Autentikasi anggota 5 harus menyesuaikan session role ke `$_SESSION['role']`.

`database/schema.sql` adalah kontrak awal untuk integrasi karena repository belum
memiliki skema. Anggota database dapat menggabungkan definisi tabel ini ke file SQL
utama kelompok.

## Halaman Admin

- `admin/products/index.php` - daftar dan hapus produk.
- `admin/products/form.php` - tambah dan edit produk, termasuk unggah gambar.
- `admin/categories/index.php` - daftar dan hapus kategori.
- `admin/categories/form.php` - tambah dan edit kategori.
