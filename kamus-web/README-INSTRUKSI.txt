Kamus Cirebon: Login dan Dashboard Admin

1. Salin folder `features/admin/login.php`, `features/admin/logout.php`, dan `features/admin/dashboard.php` ke folder proyek Anda.
2. Salin `database/admin_schema.sql` dan `scripts/create-admin.php` ke folder proyek Anda.
3. Pastikan `config/database.php` membuat koneksi PDO PostgreSQL dalam variabel `$pdo`.
4. Dari PowerShell pada folder utama proyek, jalankan:
   psql -U postgres -d kamus_cirebon -f database/admin_schema.sql
5. Buat akun admin lewat CLI:
   php scripts/create-admin.php
   Masukkan username dan password (minimal 10 karakter). Password disimpan sebagai hash.
6. Jalankan server:
   php -S localhost:8000
7. Buka:
   http://localhost:8000/features/admin/login.php

Catatan:
- Jangan publikasikan kredensial database.
- Dashboard menghitung tabel `kosakata`, `tema`, `contoh`, `validasi` dan mengasumsikan skema yang sudah digunakan pada proyek ini.
- Link Kelola Kosakata, Validasi, dan Import adalah placeholder navigasi; halaman fitur tersebut belum dibuat.
