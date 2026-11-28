# Modul Anggota 2 - Sistem Keranjang & Transaksi

Modul ini mengerjakan bagian **Anggota 2** pada tema *Toko Online UMKM*:

- Keranjang belanja (tambah, ubah jumlah, hapus, kosongkan)
- Perhitungan total harga
- Checkout + validasi data pengiriman
- Menyimpan pesanan & rincian pesanan ke database (transaksi/ACID)
- Riwayat pesanan user
- Detail pesanan + status (diproses → dikirim → selesai)

Teknologi: PHP 8 native (PDO), MySQL, Bootstrap 5. Tanpa framework.

---

## 1. Cara menjalankan

1. Start Laragon (Apache + MySQL).
2. Import database secara berurutan:
   - `database/schema.sql` (modul anggota 3: `categories`, `products`)
   - `database/anggota2_schema.sql` (modul anggota 2: `users`, `pesanan`, `detail_pesanan` + data contoh)
3. Buka `http://tokoonline.test/` (atau folder Laragon kamu).

Data contoh yang dibuat:

| Email | Password | Role |
|---|---|---|
| `admin@toko.test` | `admin123` | admin |
| `user@toko.test` | `user123` | user |

4 produk contoh ikut dibuat, termasuk 1 produk **stok 0** untuk menguji validasi.

### Login sementara

Modul login adalah tugas **anggota 5** dan belum ada di repository. Supaya modul ini
bisa diuji sekarang, ada file bantu lokal:

- `dev_session.php` - pilih sesi Admin/User tanpa password. **File ini masuk `.gitignore`**
  dan otomatis tidak dipakai lagi begitu `login.php` tersedia (lihat `login_url()`).

Begitu anggota 5 selesai, cukup pastikan saat login berhasil ia mengisi:

```php
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['role']    = $user['role'];   // 'admin' atau 'user'
$_SESSION['nama']    = $user['nama'];   // opsional, untuk navbar
```

lalu hapus `dev_session.php`.

---

## 2. File yang dibuat / diubah

| File | Status | Isi |
|---|---|---|
| `database/anggota2_schema.sql` | baru | Tabel `users` (provisional), `pesanan`, `detail_pesanan` + data awal |
| `includes/app.php` | baru | Bootstrap tanpa cek role (session + DB + helper) |
| `includes/bootstrap.php` | diubah | Sekarang `require app.php` lalu `require_admin()` |
| `includes/helpers.php` | diubah | Tambah `rupiah()`, `pesanan_status_badge()`, `current_user_id()`, `require_user()`, `login_url()`, `katalog_url()` |
| `includes/cart.php` | baru | Seluruh logika keranjang + `cart_add_form()` untuk anggota 1 |
| `includes/user_header.php` | baru | Navbar + flash message halaman User |
| `includes/user_footer.php` | baru | Footer + JS Bootstrap |
| `cart.php` | baru | Halaman keranjang (POST: add/update/remove/clear) |
| `checkout.php` | baru | Form pengiriman + simpan pesanan |
| `orders.php` | baru | Riwayat pesanan user |
| `order_detail.php` | baru | Detail pesanan + timeline status |
| `demo_produk.php` | baru (sementara) | Katalog demo, pengganti sementara katalog anggota 1 |
| `dev_session.php` | baru (lokal) | Login sementara, di-`.gitignore` |
| `.gitignore` | baru | Abaikan `dev_session.php` + hasil upload |
| `admin/products/form.php` | diubah | Urutan `catch` diperbaiki (lihat bagian 6) |

---

## 3. Alur data

```
Katalog (anggota 1)
   │  tombol "Tambah ke Keranjang" (POST cart.php, action=add)
   ▼
$_SESSION['cart'] = [product_id => qty]        ← hanya id + qty
   │
   │  cart_items() mengambil ulang nama/harga/stok dari tabel products
   ▼
cart.php  → ubah qty / hapus / total
   │
   ▼
checkout.php (wajib login)
   │  BEGIN
   │  SELECT ... FOR UPDATE  (kunci stok)
   │  INSERT pesanan
   │  INSERT detail_pesanan (snapshot nama & harga)
   │  UPDATE products SET stock = stock - qty  (dengan guard stok)
   │  COMMIT
   ▼
order_detail.php  ←  orders.php (riwayat)
```

Status pesanan diubah oleh Admin (modul anggota 5): `diproses` → `dikirim` → `selesai`.

---

## 4. Skema tabel

```
users (provisional, milik anggota 4/5)
  id, nama, email, password, role ENUM('admin','user'), created_at, updated_at

pesanan
  id, kode_pesanan (unik), user_id → users.id,
  nama_penerima, telepon, alamat, catatan,
  total_harga DECIMAL(12,2), status ENUM('diproses','dikirim','selesai'),
  created_at, updated_at

detail_pesanan
  id, pesanan_id → pesanan.id (CASCADE),
  product_id → products.id (SET NULL),
  nama_produk, harga_satuan, qty, subtotal
```

Kenapa `nama_produk` dan `harga_satuan` disalin? Supaya **riwayat pesanan tetap benar**
walau admin menghapus atau mengubah harga produk. `product_id` memakai `ON DELETE SET NULL`
sehingga detail lama tidak ikut terhapus.

---

## 5. Kontrak integrasi

### Untuk anggota 1 (frontend/katalog)
Tampilkan tombol tambah ke keranjang dengan helper yang sudah disiapkan:

```php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/cart.php';

echo cart_add_form((int) $product['id'], (int) $product['stock']);
```

Helper menghasilkan `<form method="post" action="cart.php">` lengkap dengan CSRF token,
dan otomatis menampilkan tombol "Stok Habis" bila stok 0. Jika halaman katalog berada
di subfolder, kirim parameter `$actionUrl` (mis. `'../cart.php'`).

### Untuk anggota 4 (database)
- Gabungkan `database/anggota2_schema.sql` ke file SQL utama.
- Tabel `users` di file itu hanya versi minimal (dipakai: `id`, `nama`, `role`).
  Silakan sesuaikan; yang penting `pesanan.user_id` tetap mengarah ke `users.id`.
- Tabel `categories` & `products` berasal dari `database/schema.sql` (anggota 3).

### Untuk anggota 5 (autentikasi & admin)
- Saat login berhasil set `$_SESSION['user_id']`, `$_SESSION['role']`, `$_SESSION['nama']`.
- Halaman admin pesanan bisa memakai `pesanan_status_badge()` dari `includes/helpers.php`.
- Ubah status: `UPDATE pesanan SET status = :status WHERE id = :id` dengan nilai
  `diproses` / `dikirim` / `selesai`.
- Setelah login selesai, hapus `dev_session.php`.

---

## 6. Bug yang diperbaiki

1. **`includes/helpers.php`** - `store_product_image()` menolak request yang tidak
   mengirim field `image` sama sekali ("Data file gambar tidak valid"), padahal kode
   sudah memakai `$_FILES['image'] ?? null`. Sekarang `null` dianggap "tidak ada file".

2. **`admin/products/form.php`** - urutan `catch` salah. `PDOException` adalah turunan
   `RuntimeException`, jadi blok `catch (RuntimeException)` menangkap error database lebih
   dulu dan pesan SQL mentah tampil ke pengguna. Urutan dibalik: `PDOException` dulu.

3. **`checkout.php`** (saat pengembangan) - query `UPDATE ... stock - :qty ... stock >= :qty`
   memakai nama parameter sama dua kali. Dengan `PDO::ATTR_EMULATE_PREPARES => false`
   MySQL menolak (`HY093`). Diganti menjadi `:qty_decrement` dan `:qty_check`.

---

## 7. Poin yang sering ditanya saat responsi

**Kenapa keranjang disimpan di session, bukan tabel?**
Keranjang bersifat sementara dan milik satu sesi browser. Yang wajib tersimpan di database
adalah pesanan final. Harga selalu dibaca ulang dari tabel `products` agar tidak bisa
diubah dari browser.

**Bagaimana mencegah stok minus saat dua user checkout bersamaan?**
`checkout.php` memakai transaksi + `SELECT ... FOR UPDATE` (mengunci baris produk) lalu
`UPDATE products SET stock = stock - qty WHERE id = ? AND stock >= qty`. Jika
`rowCount() !== 1`, transaksi di-`rollBack()`.

**Kenapa total dihitung ulang di server?**
Total dari browser tidak dipercaya. Server menghitung `harga_satuan * qty` dari data
produk di database saat checkout.

**Bagaimana memastikan user tidak bisa membuka pesanan orang lain?**
Query detail selalu memakai `WHERE id = :id AND user_id = :user_id`. Jika tidak cocok,
halaman mengembalikan 404.

**Apa fungsi CSRF token?**
Setiap form POST membawa token dari session. `verify_csrf_token()` membandingkan dengan
`hash_equals()`, sehingga form dari situs lain tidak bisa menambah/mengubah data.

---

## 8. Yang masih menunggu anggota lain

| Kebutuhan | Pemilik | Dampak sementara |
|---|---|---|
| `login.php`, `register.php`, `logout.php` | Anggota 5 | Pakai `dev_session.php` |
| Halaman katalog & detail produk | Anggota 1 | Pakai `demo_produk.php` |
| Dashboard admin + kelola pesanan | Anggota 5 | Status pesanan masih `diproses` |
| Finalisasi skema `users` | Anggota 4 | `users` masih versi minimal |
