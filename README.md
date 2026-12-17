<div align="center">
  <img src="./folder-baru-untuk-laravel/public/images/kamus_logo.png" alt="Logo Kamus Digital Bahasa Cirebon–Indonesia" width="140" />

  <h1>Kamus Digital Bahasa Cirebon–Indonesia</h1>

  <p>
    Aplikasi kamus digital berbasis website untuk pelestarian dan pembelajaran bahasa Cirebon–Indonesia.
  </p>

  <p>
    <a href="https://cirebon-digital-dictionary-production.up.railway.app/">
      <img src="https://img.shields.io/badge/Live_Demo-Railway-0B0D0E?style=for-the-badge&logo=railway&logoColor=white" alt="Live Demo Railway" />
    </a>
    <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel" />
    <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4" />
    <img src="https://img.shields.io/badge/PostgreSQL-Neon-4169E1?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL" />
  </p>
</div>

---

Repositori ini menggabungkan aplikasi kamus digital utama berbasis Laravel, implementasi PHP native, bahan uji migrasi PHP, serta dataset kosakata Bahasa Cirebon–Indonesia. Aplikasi Laravel menjadi implementasi utama; folder PHP native dan berkas CSV mendukung prototipe serta proses kurasi data.

Dokumen [system-diagrams.md](./system-diagrams.md) berisi ERD, flowchart, DFD Level 0 dan Level 1, use case, serta activity diagram berdasarkan implementasi Laravel.

## Teknologi dan Versi

Versi berikut diambil dari `composer.json`, `composer.lock`, `package.json`, dan konfigurasi Docker:

| Komponen                   | Versi / Konfigurasi                                                                                      |
| -------------------------- | -------------------------------------------------------------------------------------------------------- |
| PHP untuk aplikasi Laravel | `^8.3` (production Docker: `php:8.4-apache`)                                                             |
| Laravel Framework          | Constraint `^13.17`; versi terkunci `13.40.0`                                                            |
| Filament                   | `4.13.3`                                                                                                 |
| PHPUnit                    | Constraint `^12.5.12`; versi terkunci `12.5.43`                                                          |
| Tailwind CSS               | `^4.0`                                                                                                   |
| Vite                       | `^8.0`                                                                                                   |
| Aplikasi uji PHP native    | Image Docker `php:8.3-apache`                                                                            |
| Database                   | SQLite untuk konfigurasi awal dan test Laravel; PostgreSQL (Neon) untuk production dan pencarian trigram |

Migrasi Laravel membuat ekstensi `pg_trgm` dan indeks GIN saat memakai PostgreSQL. Pada database lain, migrasi indeks trigram dilewati.

## Struktur Repository

```text
.
├── .idea/                         # Pengaturan project IDE JetBrains
├── dictionary-data-review/        # Dataset CSV terpisah untuk ditinjau
├── folder-baru-untuk-laravel/     # Aplikasi utama Laravel
│   ├── app/                       # Controller, model, provider, dan helper
│   ├── bootstrap/                 # Bootstrap aplikasi
│   ├── config/                    # Konfigurasi Laravel
│   ├── database/                  # Migration, factory, dan seeder
│   ├── public/                    # Entry point web dan aset publik
│   ├── resources/                 # Blade view, CSS, dan JavaScript
│   ├── routes/                    # Definisi route web dan console
│   └── tests/                     # Feature test dan unit test
├── kamus-web/                     # Implementasi kamus PHP native dan PostgreSQL
├── php-migration-test/            # Implementasi PHP native dalam container PHP 8.3
├── raw-data/                      # Sumber awal dataset, termasuk kamus.csv
├── *.csv                          # Dataset tematik dan tahap kurasi/QC/publikasi
├── carakan.js                     # Bundle pustaka transliterasi aksara
├── index.html                     # Demo HTML mandiri
├── jetBrains.php                  # Contoh mandiri class OrderProcessor
├── project-documentation.md       # Dokumentasi teknis yang sudah ada
└── website-design-proposal.md     # Usulan desain dan fitur website

```

Nama folder aplikasi Laravel dipertahankan agar direktori lokal yang dikecualikan dari perubahan tetap aman. Folder inti Laravel (`app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, dan `tests`) mengikuti struktur framework.

## Persyaratan Sistem

Untuk aplikasi Laravel:

- PHP 8.3 atau lebih baru (disarankan PHP 8.4 sesuai image production)
- Composer
- Node.js dan npm
- SQLite untuk konfigurasi lokal bawaan, atau PostgreSQL untuk fitur pencarian trigram
- Ekstensi PDO sesuai database (`pdo_pgsql` untuk PostgreSQL) serta ekstensi `intl`

Untuk menjalankan container PHP native, diperlukan Docker dengan Docker Compose. Container tersebut tidak menjalankan server PostgreSQL; sediakan PostgreSQL secara terpisah.

## Instalasi dan Konfigurasi

Perintah berikut dijalankan dari PowerShell pada Windows.

1. Masuk ke aplikasi Laravel dan pasang dependensi:

```powershell
Set-Location folder-baru-untuk-laravel
composer install

```

2. Buat konfigurasi lokal dari contoh (jangan menimpa `.env` yang sudah ada):

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
}
php artisan key:generate

```

3. Konfigurasi database di `.env`:

- **SQLite (bawaan `.env.example`):** pastikan berkas database tersedia:

```powershell
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}

```

- **PostgreSQL:** atur `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai server Anda. Migrasi pencarian trigram memerlukan izin untuk mengaktifkan ekstensi `pg_trgm`.

4. Jalankan migrasi database:

```powershell
php artisan migrate

```

5. Pasang dependensi frontend, bangun aset, lalu jalankan server:

```powershell
npm install
npm run build
php artisan serve

```

Aplikasi tersedia secara lokal pada alamat yang ditampilkan oleh `php artisan serve` (biasanya `http://127.0.0.1:8000`).

## Menjalankan Test

Dari folder aplikasi Laravel:

```powershell
php artisan test

```

Konfigurasi PHPUnit memakai SQLite in-memory untuk test, sehingga test tidak memerlukan database PostgreSQL.

## Menjalankan Uji PHP Native

Folder `php-migration-test/` menyediakan Docker Compose dengan Apache dan PHP 8.3:

```powershell
Set-Location php-migration-test
docker compose up

```

Jalankan perintah tersebut dari root repository, lalu akses `http://localhost:8080`. PostgreSQL harus dijalankan secara terpisah; atur `DB_HOST` agar dapat dijangkau dari container (misalnya `host.docker.internal` ketika database berjalan di host Docker). Contoh environment di folder tersebut menggunakan `localhost`, yang di dalam container menunjuk ke container itu sendiri.

## Catatan Migrasi PHP

Constraint `composer.json` aplikasi Laravel adalah PHP `^8.3`, sedangkan deployment production (Railway) memakai `php:8.4-apache` dengan ekstensi `intl` dan `pdo_pgsql`. Konfigurasi Docker uji PHP native di `php-migration-test/` masih memakai `php:8.3-apache`. Jika menguji versi lain, ubah image pada konfigurasi uji secara terencana dan jalankan ulang test serta pemeriksaan aplikasi pada runtime sasaran.

## Lisensi

Belum ada lisensi yang ditetapkan untuk keseluruhan repository. `composer.json` aplikasi Laravel mencantumkan MIT untuk aplikasi tersebut, tetapi itu tidak menetapkan lisensi bagi seluruh kode, dokumentasi, dan dataset di repository ini. Jangan menganggap materi repository ini berlisensi tertentu sebelum pemilik proyek menetapkannya.

```

Tinggal salin seluruh teks di dalam blok kode di atas, tempel ke editor `README.md` di GitHub, lalu klik tab **Preview** untuk mengecek tampilannya sebelum di-commit.
```
