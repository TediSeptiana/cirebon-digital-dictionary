# Dokumentasi Proyek: Kamus Digital Bahasa Cirebon–Indonesia

Dokumentasi teknis dan arsitektur untuk repositori **`kamus-web-coba`**, platform kamus digital Bahasa Cirebon–Indonesia yang mencakup dataset leksikal terkurasi, prototipe PHP Native, dan aplikasi utama berbasis Laravel.

---

## 1. Gambaran Umum Proyek

Proyek ini dikembangkan untuk menyediakan media pencarian, penjelajahan, dan pengelolaan kosakata Bahasa Cirebon ke Bahasa Indonesia secara digital. Repositori ini menyimpan tiga komponen utama:

1. **Dataset Leksikal & Quality Control (`./` & `raw_data/`)**: Kumpulan file CSV hasil ekstraksi, pembersihan, kategorisasi tematik, dan validasi bahasa.
2. **Implementasi Utama Laravel (`folder-baru-untuk-laravel/`)**: Aplikasi web modern berbasis Laravel 13, PHP 8.3+, Tailwind CSS v4, dan PostgreSQL (dengan dukungan pencarian trigram `pg_trgm`).
3. **Implementasi PHP Native (`kamus-web/` & `kamus-web-php8-test/`)**: Versi PHP Native berbasis PostgreSQL beserta lingkungan uji coba Docker.

---

## 2. Struktur Direktori Workspace

```text
kamus-web-coba/
├── folder-baru-untuk-laravel/      # Aplikasi utama berbasis Laravel
│   ├── app/
│   │   ├── Helpers/theme.php       # Helper tema tampilan
│   │   ├── Http/Controllers/       # Controller publik & panel admin
│   │   └── Models/                 # Model Eloquent domain kamus
│   ├── database/migrations/        # Skema tabel & indeks pencarian trigram
│   ├── resources/                  # Blade views, CSS (Tailwind v4), & JS
│   ├── routes/web.php              # Definisi rute publik & admin
│   ├── composer.json               # Dependensi PHP & Laravel
│   └── package.json                # Konfigurasi Vite & Tailwind CSS
├── kamus-web/                      # Aplikasi versi PHP Native + PostgreSQL
│   ├── config/                     # Konfigurasi environment & koneksi DB
│   ├── database/                   # Skema admin & SQL aktual PostgreSQL
│   ├── features/                   # Modul admin & pencarian
│   ├── scripts/create-admin.php    # Skrip CLI pembuatan akun admin
│   └── ERD.md                      # Diagram relasi entitas (Mermaid)
├── kamus-web-php8-test/            # Lingkungan uji coba PHP 8 + Docker
│   └── docker-compose.yml          # Konfigurasi kontainer pengujian
├── raw_data/                       # Data mentah awal (kamus.csv)
├── carakan.js                      # Skrip pendukung aksara/carakan Cirebon
├── struktur.md                     # Dokumen perancangan awal sistem
└── *.csv                           # Dataset bertahap (bersih, QC, publish)
```

---

## 3. Arsitektur & Fitur Aplikasi (`folder-baru-untuk-laravel/`)

### A. Tech Stack
* **Backend**: PHP `^8.3` / Laravel Framework `^13.17`
* **Admin Panel / Tooling**: Filament `4.13.3`, Laravel Pint, PHPUnit `^12.5`
* **Frontend**: Blade Templates, Tailwind CSS `^4.0`, Vite `^8.0`
* **Database**: PostgreSQL (menggunakan ekstensi `pg_trgm` dan indeks GIN untuk pencarian *fuzzy* / kemiripan teks yang cepat)

### B. Daftar Rute Publik
| Method | Endpoint | Controller | Nama Rute | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `HomeController@index` | `home` | Halaman beranda, pencarian cepat, & ringkasan kosakata |
| `GET` | `/kategori` | `KategoriController@index` | `kategori` | Penjelajahan kosakata berdasarkan tema/kategori |
| `GET` | `/pencarian` | `PencarianController@index` | `pencarian` | Hasil pencarian kosakata Cirebon–Indonesia |
| `GET` | `/kamus/{id}` | `KamusController@show` | `kamus.show` | Detail lema, makna, contoh kalimat, dan metadata |

### C. Daftar Rute Administrator (`/admin`)
Dilindungi oleh *middleware* `auth:admin` (kecuali halaman login `guest:admin`):

* **Autentikasi**:
  * `GET /admin/login` (`admin.login`) — Form login administrator.
  * `POST /admin/login` (`admin.login.submit`) — Proses autentikasi admin.
  * `POST /admin/logout` (`admin.logout`) — Keluar dari sesi admin.
* **Dashboard**:
  * `GET /admin` (`admin.dashboard`) — Ringkasan statistik kosakata, tema, dan status validasi.
* **Manajemen Kosakata**:
  * `GET /admin/kosakata` (`admin.kosakata`) — Daftar & pencarian data kosakata.
  * `GET /admin/kosakata/export` (`admin.kosakata.export`) — Ekspor data kosakata.
  * `POST /admin/kosakata/create`, `/update`, `/delete` — Operasi CRUD entri kosakata.
* **Alur Impor CSV (*Staging Pipeline*)**:
  * `GET /admin/import` (`admin.import`) — Antarmuka unggah dataset CSV.
  * `POST /admin/import/upload` (`admin.import.upload`) — Memuat data CSV ke tabel `staging_csv`.
  * `POST /admin/import/clear` (`admin.import.clear`) — Membersihkan tabel staging.
  * `POST /admin/import/promote` (`admin.import.promote`) — Memindahkan data tervalidasi dari staging ke tabel produksi (`kosakata`, `tema`, `contoh`, `validasi`).
* **Manajemen Tema, Validasi, & Contoh**:
  * `/admin/tema` (`admin.tema`) — CRUD kategori tematik kosakata.
  * `/admin/validasi` (`admin.validasi`) — Pembaruan status seleksi dan validasi bahasa.
  * `/admin/contoh/{id}` (`admin.contoh`) — CRUD contoh kalimat bahasa Cirebon dan terjemahannya.

---

## 4. Skema Database & Relasi Entitas

Struktur basis data dirancang menggunakan 6 tabel utama pada PostgreSQL:

1. **`admin_users`**: Menyimpan kredensial administrator (`id`, `username`, `password_hash`, `created_at`).
2. **`tema`**: Daftar kategori tematik kosakata (`id_tema`, `nama_tema`).
3. **`kosakata`**: Tabel inti entri kamus (`id_kandidat` sebagai Primary Key `VARCHAR(20)`, `id_tema` FK, `konsep_indonesia`, `lema_cirebon`, `makna`, `headword_asal`, `relation`, `catatan`, `qc_score`, `qc_status_detail`).
4. **`contoh`**: Contoh kalimat penggunaan per lema (`id_contoh`, `id_kandidat` FK, `contoh_cirebon`, `terjemahan_contoh`, `status_contoh`).
5. **`validasi`**: Status kurasi dan validasi linguistik (`id_validasi`, `id_kandidat` FK unik, `status_seleksi`, `status_validasi_bahasa`).
6. **`staging_csv`**: Tabel penampungan sementara sebelum data CSV dipromosikan ke tabel utama.

### Optimasi Pencarian (PostgreSQL GIN Trigram)
Migrasi `2026_11_13_041727_add_dictionary_trigram_search_indexes.php` mengaktifkan ekstensi `pg_trgm` dan membuat indeks GIN pada kolom `headword_asal`, `konsep_indonesia`, `lema_cirebon`, dan `makna` agar pencarian substring maupun kemiripan kata berjalan cepat.

---

## 5. Alur Kurasi Dataset CSV

File CSV pada direktori utama mencerminkan tahapan pengolahan data leksikal:

1. **Data Mentah (`raw_data/kamus.csv`)** → Ekstraksi awal sumber kamus.
2. **Kategorisasi Tematik** → Pemisahan berdasarkan domain seperti `alam_hewan_dan_tumbuhan_fix.csv`, `bilangan_waktu_dan_arah.csv`, `kekerabatan.csv`, `makanan_minuman_dan_memasak.csv`, `rumah_dan_benda_sehari_hari.csv`, `tubuh_dan_kesehatan_seharihari.csv`, dll.
3. **Normalisasi Lema & Sense** → `kamus_bersih.csv`, `kamus_lema_final.csv`, `kamus_sense_final_v3.csv`, `kamus_contoh_final_v2.csv`.
4. **Quality Control (QC)** → `kamus_qc_score.csv`, `qc_validasi_makna.csv`, `qc_review_bahasa.csv`, `kamus_final_qc_v2.csv`.
5. **Siap Publikasi** → `kamus_publish_final.csv` & `kamus_siappakai.csv` (siap diunggah melalui fitur `/admin/import`).

---

## 6. Panduan Instalasi & Menjalankan Proyek (Laravel)

### Prasyarat
* PHP >= 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `xml`, `ctype`, `json`
* Composer
* Node.js & NPM
* PostgreSQL Server

### Langkah Instalasi
1. **Masuk ke direktori Laravel**:
   ```bash
   cd folder-baru-untuk-laravel
   ```
2. **Instal dependensi PHP dan salin konfigurasi environment**:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. **Konfigurasi database di `.env`**:
   Sesuaikan kredensial PostgreSQL (`DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
4. **Jalankan migrasi database**:
   ```bash
   php artisan migrate
   ```
5. **Instal aset frontend & jalankan server pengembangan**:
   ```bash
   npm install
   npm run build
   php artisan serve
   ```
   *(Atau jalankan `composer run dev` untuk mode pengembangan terintegrasi)*.

### Menjalankan Pengujian
```bash
php artisan test
```
