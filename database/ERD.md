# ERD — Warung Rasa (Makanan)

Dokumen ini melengkapi hasil **Tahap 1 (Anggota 4 – Database)**. Skema fisiknya ada di
[`tr_asd_pw.sql`](tr_asd_pw.sql). Diagram di bawah ini dirender otomatis di GitHub
atau editor yang mendukung Mermaid.

```mermaid
erDiagram
    CATEGORIES ||--o{ PRODUCTS : "memiliki (RESTRICT)"
    USERS      ||--o{ PESANAN   : "membuat (RESTRICT)"
    PESANAN    ||--|{ DETAIL_PESANAN : "berisi (CASCADE)"
    PRODUCTS   ||--o{ DETAIL_PESANAN : "dirujuk (SET NULL)"

    CATEGORIES {
        BIGINT id PK "AUTO_INCREMENT"
        VARCHAR name UK "UNIQUE"
        VARCHAR description
        TIMESTAMP created_at
        TIMESTAMP updated_at "ON UPDATE"
    }

    PRODUCTS {
        BIGINT id PK "AUTO_INCREMENT"
        BIGINT category_id FK "-> categories.id"
        VARCHAR name
        TEXT description
        DECIMAL price
        INT stock "UNSIGNED, 0 = habis"
        VARCHAR image_path UK "nama file acak, NULL allowed"
        TIMESTAMP created_at
        TIMESTAMP updated_at "ON UPDATE"
    }

    USERS {
        BIGINT id PK "AUTO_INCREMENT"
        VARCHAR username UK "UNIQUE, dipakai login"
        VARCHAR nama
        VARCHAR password "bcrypt / password_hash()"
        ENUM role "'admin' | 'user'"
        TIMESTAMP created_at
        TIMESTAMP updated_at "ON UPDATE"
    }

    PESANAN {
        BIGINT id PK "AUTO_INCREMENT"
        VARCHAR kode_pesanan UK "INV-YYYYMMDD-XXXXXX"
        BIGINT user_id FK "-> users.id"
        VARCHAR nama_penerima
        VARCHAR telepon
        VARCHAR alamat
        VARCHAR catatan
        DECIMAL total_harga
        ENUM status "'diproses' | 'dikirim' | 'selesai'"
        TIMESTAMP created_at
        TIMESTAMP updated_at "ON UPDATE"
    }

    DETAIL_PESANAN {
        BIGINT id PK "AUTO_INCREMENT"
        BIGINT pesanan_id FK "-> pesanan.id (CASCADE)"
        BIGINT product_id FK "-> products.id (NULLABLE, SET NULL)"
        VARCHAR nama_produk "snapshot"
        DECIMAL harga_satuan "snapshot"
        INT qty "UNSIGNED"
        DECIMAL subtotal "harga_satuan x qty"
    }
```

## Relasi dan aturan integritas

| Relasi | Kardinalitas | On Update | On Delete | Alasan |
|---|---|---|---|---|
| `categories.id` → `products.category_id` | 1 : N | CASCADE | RESTRICT | Kategori yang masih dipakai produk tidak boleh dihapus |
| `users.id` → `pesanan.user_id` | 1 : N | CASCADE | RESTRICT | Pesanan harus punya pemilik |
| `pesanan.id` → `detail_pesanan.pesanan_id` | 1 : N | CASCADE | CASCADE | Rincian ikut terhapus bersama pesanan |
| `products.id` → `detail_pesanan.product_id` | 1 : N (opsional) | CASCADE | SET NULL | Riwayat pesanan tetap utuh walau produk dihapus admin |

## Catatan desain

- `nama_produk` dan `harga_satuan` **disalin** ke `detail_pesanan` saat checkout. Riwayat
  transaksi tidak berubah walaupun admin mengubah harga atau menghapus produk.
- `subtotal` dihitung ulang di server (`harga_satuan * qty`), bukan dipercaya dari browser.
- `status` pesanan mengikuti alur `diproses → dikirim → selesai` dan diubah Admin
  (`admin/orders.php`, `admin/order_detail.php`).
- Login hanya menerima `username`; tabel `users` tidak menyimpan email.
- Sesi login yang dipakai seluruh modul: `$_SESSION['user_id']` (int), `$_SESSION['nama']`,
  `$_SESSION['role']` (`admin`/`user`). Halaman admin memakai `require_admin()`.
- `stock = 0` berarti stok habis; keranjang otomatis membuang produk tersebut.
