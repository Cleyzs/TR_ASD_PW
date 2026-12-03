# Modul Anggota 5: autentikasi, dashboard, kelola pesanan

File baru:
- login.php, register.php, logout.php
- admin/index.php (dashboard), admin/pesanan.php, admin/pesanan_detail.php

File milik Anggota 3 yang DIUBAH (koordinasi dengan Anggota 3):
- admin/_header.php : menu ditambah Dashboard, Pesanan, Keluar; link menyesuaikan folder.
  admin/_footer.php tidak berubah.

Database: tidak ada SQL baru. Import berurutan database/schema.sql lalu database/anggota2_schema.sql.
Akun uji: admin@toko.test / admin123, user@toko.test / user123.
Session saat login: user_id (int), nama, role.
