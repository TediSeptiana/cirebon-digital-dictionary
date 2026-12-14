# Rancangan Final Website Kamus Bahasa Cirebon–Indonesia

Berdasarkan pembahasan kita, saya menyarankan website KamusCirebon dibuat dengan konsep minimalis, modern, mudah digunakan, dan tidak terlalu banyak fitur.

Karena website ini akan menjadi proyek skripsi PTIK menggunakan PHP Native dan MySQL, fokus utamanya adalah pencarian kosakata, pengelolaan database, dan pengalaman pengguna yang baik.

Kita tidak perlu menambahkan audio, AI, fitur kuis, atau algoritma pencarian khusus.

## 1. Struktur website yang direkomendasikan

Saya membaginya menjadi dua bagian, yaitu website publik untuk pengunjung dan dashboard admin untuk pengelolaan data.

KamusCirebon

Website Kamus Digital Cirebon–Indonesia

Pengunjung

Beranda

Kamus

Jelajahi Kata

Tentang

Administrator

Login

Dashboard

Kelola Kosakata

Kelola Kategori

## 2. Fitur utama website

| Fitur                 | Keterangan                                   | Prioritas |
| --------------------- | -------------------------------------------- | --------- |
| Pencarian kosakata    | Mencari arti kata bahasa Cirebon             | Wajib     |
| Detail kosakata       | Arti dan contoh kalimat jika tersedia        | Wajib     |
| Jelajahi A–Z          | Menjelajahi kata berdasarkan alfabet         | Wajib     |
| Kategori kosakata     | Mengelompokkan kata berdasarkan tema         | Wajib     |
| Pagination            | Membagi daftar kata menjadi beberapa halaman | Wajib     |
| Login admin           | Membatasi akses pengelolaan data             | Wajib     |
| CRUD kosakata         | Tambah, ubah, hapus dan tampilkan data       | Wajib     |
| Kelola kategori       | Mengatur kategori kosakata                   | Wajib     |
| Impor CSV             | Memasukkan banyak kata sekaligus             | Opsional  |
| Statistik jumlah kata | Menampilkan total kosakata dalam database    | Opsional  |

Fitur audio pengucapan, latihan kuis, pendaftaran akun pengunjung, dan favorit tidak dimasukkan ke ruang lingkup awal.

## 3. Rancangan desain website

Saya sarankan mempertahankan karakter desain Canva sebelumnya, terutama warna biru, latar putih keabu-abuan, dan kartu pencarian. Namun, beberapa komponen bisa dibuat lebih konsisten.

### Palet warna

Primary

\#4F6BFF

White

\#FFFFFF

Background

\#F5F7FA

Border

\#CBD5E1

Text

\#1F2937

Gunakan font Poppins untuk heading dan Inter untuk teks isi, atau gunakan Inter untuk seluruh website agar lebih sederhana. Tombol dan kartu memakai sudut membulat 8–12 px. Berikan jarak antarelemen yang cukup dan batasi lebar konten utama agar mudah dibaca.

## 4. Isi setiap halaman publik

### Halaman 1. Beranda (Homepage)

KamusCirebon

Beranda

Kamus

Jelajahi

KAMUS BAHASA CIREBON

# Mengenal Bahasa Cirebon Lebih Mudah

Temukan arti kosakata bahasa Cirebon dalam bahasa Indonesia melalui satu pencarian.

Cari kosakata bahasa Cirebon...

Jelajahi Berdasarkan Kategori

Alam

Keluarga

Sehari-hari

Kosakata Pilihan

banyu

air

watu

batu

wulan

bulan

bayem

bayam

KamusCirebon • Tentang • Sumber Referensi

Wireframe konseptual Homepage. Nama kategori dan kosakata pilihan menggunakan contoh, bukan seluruh database final.

Isi utama Homepage adalah pengenalan website, pencarian cepat, kategori, dan beberapa kosakata pilihan. Semua komponen dapat mengambil data dari database yang sama.

### Halaman 2. Kamus (Dictionary)

Ini merupakan halaman paling penting, sesuai desain Canva yang sudah kamu buat.

KamusCirebon

## Cari Arti Kata

banyu

Cari

Contoh hasil pencarian untuk "banyu"

## banyu

Alam

Arti Bahasa Indonesia

air

Contoh penggunaan dari sumber

\-- kanggo nginum sing bersih

Teks asli mengandung tanda pengganti lema dan masih perlu dirapikan sebelum dipublikasikan.

1

2

3

...

Konten halaman Kamus meliputi kolom pencarian, informasi jumlah hasil, daftar kartu kosakata, pesan apabila kata tidak ditemukan, dan pagination. Untuk satu kata dengan banyak arti, tampilkan arti secara terstruktur dalam kartu yang sama.

### Halaman 3. Jelajahi Kata

Halaman ini menggantikan menu Latihan. Tujuannya agar pengunjung dapat menemukan kosakata tanpa harus mengetahui kata yang ingin dicari.

## Jelajahi Kosakata

Temukan berbagai kosakata bahasa Cirebon berdasarkan huruf awal atau kategori.

A

B

C

D

E

F

G

H

I

J

K

L

M

N

O

P

Q

R

S

T

U

V

W

X

Y

Z

Daftar Kosakata

badak

badak

banyu

air

bawang

bawang

bayem

bayam

Isi halaman Jelajahi Kata terdiri dari filter A–Z, filter kategori, daftar kosakata, dan pagination. Halaman ini bisa memakai query MySQL yang sama dengan halaman Kamus, hanya parameter filternya berbeda.

### Halaman 4. Tentang

## Tentang KamusCirebon

KamusCirebon merupakan aplikasi kamus digital berbasis web yang dikembangkan untuk membantu pengguna mencari padanan kosakata bahasa Cirebon dalam bahasa Indonesia.

Tujuan Pengembangan

Menyediakan media pencarian kosakata yang sederhana dan dapat digunakan melalui browser desktop maupun perangkat seluler.

Sumber Kosakata

Data berasal dari sumber kamus yang dicatat dalam proses penyusunan dataset dan disesuaikan dengan cakupan penelitian.

Informasi Pengembang

Nama mahasiswa, program studi, perguruan tinggi, dan tahun pengembangan.

Halaman Tentang cukup statis. Sertakan referensi kamus resmi, informasi batasan data, serta keterangan pengembang. Jangan mengklaim seluruh kosakata bahasa Cirebon telah tercakup apabila dataset masih terbatas.

## 5. Struktur halaman administrator

Bagian ini tidak perlu dipamerkan di navigasi utama pengunjung. Aksesnya dapat ditempatkan melalui ikon admin atau URL khusus, kemudian dilindungi dengan autentikasi.

| Halaman admin   | Isi utama                                                       |
| --------------- | --------------------------------------------------------------- |
| Login           | Username, password, tombol masuk                                |
| Dashboard       | Total kosakata, total kategori, navigasi pengelolaan            |
| Kelola Kosakata | Tabel kata, pencarian, tombol tambah, edit, hapus               |
| Form Kosakata   | Kata Cirebon, arti Indonesia, kategori, contoh opsional, sumber |
| Kelola Kategori | Daftar kategori dan tambah/edit/hapus kategori                  |

Struktur ini cukup menggunakan tabel `admin`, `kategori`, dan `kosakata` sebagai fondasi awal. Metadata sumber sebaiknya tetap disimpan agar kosakata dapat ditelusuri kembali.

## 6. Struktur folder untuk implementasi PHP Native

Setelah desain disetujui, saya menyarankan struktur awal berikut:

```
kamus-cirebon/
├── index.php
├── kamus.php
├── jelajahi.php
├── tentang.php
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── images/
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── kosakata.php
│   ├── form-kosakata.php
│   └── kategori.php
└── database/
    └── kamus_cirebon.sql
```

Gunakan PDO prepared statements untuk seluruh query dengan input pengguna. Password admin disimpan dengan `password_hash()`, bukan dalam bentuk teks biasa.

## 7. Urutan pengerjaan yang paling efisien

Checklist Pengembangan

0/7 selesai

Rapikan desain Homepage di Canva

Finalisasi desain halaman Kamus

Desain halaman Jelajahi Kata dan Tentang

Siapkan database dan bersihkan CSV kosakata

Implementasikan halaman publik dengan PHP Native

Buat dashboard dan fitur CRUD admin

Lakukan pengujian Black Box dan perbaikan

## Kesimpulan

Saya menyarankan kamu menetapkan empat halaman publik, yaitu Beranda, Kamus, Jelajahi Kata, dan Tentang, ditambah halaman admin yang sederhana.

Pertahankan desain Canva yang sudah dibuat sebagai dasar. Tidak perlu membuat semuanya penuh dengan ilustrasi atau menambahkan fitur yang tidak relevan.

Keunggulan website ini nantinya terletak pada struktur informasi yang rapi, database kosakata yang jelas, pencarian yang mudah, tampilan responsif, dan pengujian sistem yang terdokumentasi.

Untuk skripsi PTIK, rancangan ini sudah menjadi dasar proyek yang realistis. Kelayakan akademik akhirnya tetap bergantung pada masalah penelitian yang dapat dibuktikan dan ketentuan pembimbing.
