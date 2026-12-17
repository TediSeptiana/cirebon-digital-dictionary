# Dokumentasi Diagram Sistem Kamus Cirebon

Dokumen ini menggambarkan struktur data dan alur aplikasi berdasarkan migration, route, dan controller yang ada.

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    ADMIN_USERS {
        bigint id PK
        varchar username UK
        varchar email UK "nullable"
        text password_hash
        timestamptz created_at
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK "menyimpan username admin"
        varchar token "hash token"
        timestamp created_at "nullable"
    }

    TEMA {
        integer id_tema PK
        varchar nama_tema UK
    }

    KOSAKATA {
        varchar id_kandidat PK
        integer id_tema FK "nullable"
        varchar konsep_indonesia "nullable"
        varchar lema_cirebon "nullable"
        text makna "nullable"
        varchar headword_asal "nullable"
        varchar relation "nullable"
        text catatan "nullable"
        varchar audio_path "nullable"
        varchar kelas_kata "nullable"
        varchar tingkat_tutur "nullable"
    }

    CONTOH {
        integer id_contoh PK
        varchar id_kandidat FK "nullable"
        text contoh_cirebon "nullable"
        text terjemahan_contoh "nullable"
        varchar status_contoh "nullable"
    }

    TEMA o|--o{ KOSAKATA : "mengelompokkan"
    KOSAKATA o|--o{ CONTOH : "memiliki contoh"
    ADMIN_USERS ||..o| PASSWORD_RESET_TOKENS : "username cocok dengan email"
```

**Keterangan relasi:**

- Satu tema dapat berisi nol atau banyak kosakata. `kosakata.id_tema` nullable.
- Satu kosakata dapat memiliki nol atau banyak contoh kalimat. `contoh.id_kandidat` nullable.
- Relasi `admin_users` ke `password_reset_tokens` bersifat logis: aplikasi menyimpan username admin pada kolom `email`. Database tidak menetapkan foreign key untuk relasi ini.
- Audio disimpan sebagai file pada storage publik; `kosakata.audio_path` menyimpan path file, bukan isi audio.
- Tabel `users` bawaan Laravel tidak ditampilkan karena login admin aplikasi memakai `admin_users`. Tabel infrastruktur Laravel seperti `sessions`, `cache`, dan `jobs` juga tidak ditampilkan.

## 2. Data Flow Diagram Level 0

Diagram konteks ini mencakup website kamus dan proses batch pembuat audio. Script pembuat audio berjalan terpisah dari request website.

```mermaid
flowchart LR
    visitor[Pengunjung]
    admin[Admin]
    operator[Operator script audio]
    elevenlabs[ElevenLabs API]
    system((0. Sistem Kamus Cirebon))

    visitor -->|Permintaan beranda, pencarian, kategori, detail| system
    system -->|Halaman, hasil pencarian, detail, audio jika tersedia| visitor
    admin -->|Login, pengelolaan data, unggah audio| system
    system -->|Dashboard, hasil proses, pesan validasi| admin
    operator -->|Menjalankan generator audio batch| system
    system -->|Teks kosakata dan permintaan sintesis suara| elevenlabs
    elevenlabs -->|Stream audio| system
    system -->|Ringkasan proses generator| operator
```

## 3. Data Flow Diagram Level 1

**Data store:**

- **D1 PostgreSQL:** `admin_users`, `password_reset_tokens`, `tema`, `kosakata`, dan `contoh`.
- **D2 Storage publik:** file audio pada `storage/app/public/audio`.

```mermaid
flowchart LR
    visitor[Pengunjung]
    admin[Admin]
    operator[Operator script audio]
    elevenlabs[ElevenLabs API]

    p1((1.0 Layanan publik))
    p2((2.0 Autentikasi dan dashboard admin))
    p3((3.0 Kelola kosakata))
    p4((4.0 Kelola tema dan contoh))
    p5((5.0 Unggah audio melalui website))
    p6((6.0 Generate audio melalui script batch))

    d1[(D1 PostgreSQL)]
    d2[(D2 Storage publik)]

    visitor -->|Permintaan beranda, daftar, kategori, pencarian, detail| p1
    p1 -->|Data kata, tema, contoh| d1
    d1 -->|Hasil baca data kamus| p1
    p1 -->|Halaman, hasil, detail, dan URL audio jika tersedia| visitor
    visitor -->|Meminta URL audio publik| d2
    d2 -->|File audio| visitor

    admin -->|Username dan password| p2
    p2 -->|Pemeriksaan akun dan token reset| d1
    d1 -->|Data admin dan token reset| p2
    p2 -->|Status login dan dashboard| admin

    admin -->|Tambah, ubah, atau hapus kosakata| p3
    p3 -->|Baca dan ubah data kosakata| d1
    d1 -->|Data kosakata| p3
    p3 -->|Hasil pengelolaan kosakata| admin

    admin -->|Tambah, ubah, atau hapus tema dan contoh| p4
    p4 -->|Baca dan ubah tema, kosakata, contoh| d1
    d1 -->|Data tema, kosakata, contoh| p4
    p4 -->|Hasil pengelolaan data| admin

    admin -->|File audio| p5
    p5 -->|Simpan atau ganti file audio| d2
    p5 -->|Simpan audio_path| d1
    p5 -->|Status unggah| admin

    operator -->|Menjalankan script| p6
    p6 -->|Baca kata yang belum memiliki audio| d1
    d1 -->|Teks kosakata dan ID| p6
    p6 -->|Permintaan text-to-speech| elevenlabs
    elevenlabs -->|Stream audio| p6
    p6 -->|Simpan file MP3| d2
    p6 -->|Perbarui audio_path| d1
    p6 -->|Ringkasan proses| operator
```

**Catatan batas sistem:** proses 6.0 adalah script Python yang dijalankan operator secara terpisah. Proses tersebut mengakses database dan storage, tetapi bukan route atau proses otomatis di dalam website Laravel.

## 4. UML Use Case Diagram

```plantuml
@startuml
left to right direction

actor "Pengunjung" as Visitor
actor "Admin" as Admin

rectangle "Sistem Kamus Cirebon - Website" {
    usecase "Melihat beranda" as UC_Home
    usecase "Menjelajahi daftar A-Z" as UC_List
    usecase "Menjelajahi kategori" as UC_Category
    usecase "Mencari kosakata" as UC_Search
    usecase "Melihat detail dan contoh kata" as UC_Detail
    usecase "Memutar audio jika tersedia" as UC_Audio

    usecase "Login admin" as UC_Login
    usecase "Logout admin" as UC_Logout
    usecase "Reset password" as UC_Reset
    usecase "Melihat dashboard" as UC_Dashboard
    usecase "Mengelola kosakata" as UC_Words
    usecase "Mengelola tema" as UC_Themes
    usecase "Mengelola contoh kalimat" as UC_Examples
    usecase "Mengunggah audio" as UC_Upload
}

Visitor --> UC_Home
Visitor --> UC_List
Visitor --> UC_Category
Visitor --> UC_Search
Visitor --> UC_Detail
Visitor --> UC_Audio

Admin --> UC_Login
Admin --> UC_Logout
Admin --> UC_Reset
Admin --> UC_Dashboard
Admin --> UC_Words
Admin --> UC_Themes
Admin --> UC_Examples
Admin --> UC_Upload

UC_Audio ..> UC_Detail : <<extend>>

note right of UC_Audio
Audio hanya dapat diputar jika
audio_path dan file audio tersedia.
end note

note bottom of Admin
Dashboard dan seluruh fungsi pengelolaan
memerlukan autentikasi admin.
end note
@enduml
```

## 5. UML Activity Diagram - Pengunjung

```plantuml
@startuml
start
:Membuka website;
:Sistem menampilkan beranda;

if (Mencari kosakata?) then (Ya)
    :Memilih arah pencarian;
    :Memasukkan kata kunci;
    :Sistem mencari kosakata;
    :Menampilkan hasil pencarian;
else (Tidak)
    if (Menjelajahi kategori?) then (Ya)
        :Memilih tema;
        :Sistem menampilkan kosakata dalam tema;
    else (Tidak)
        :Membuka daftar kosakata A-Z;
        :Memilih huruf atau halaman;
        :Sistem menampilkan daftar kosakata;
    endif
endif

if (Memilih sebuah kosakata?) then (Ya)
    :Sistem menampilkan detail dan contoh kalimat;
    if (Audio tersedia?) then (Ya)
        :Pengunjung menekan tombol putar;
        :Browser memutar file audio;
    else (Tidak)
        :Audio tidak ditampilkan;
    endif
else (Tidak)
    :Pengunjung mengubah pencarian atau navigasi;
endif

stop
@enduml
```

## 6. UML Activity Diagram - Admin

```plantuml
@startuml
start
:Membuka halaman login admin;

if (Lupa password?) then (Ya)
    :Meminta reset dengan username;
    :Sistem memvalidasi username;
    :Sistem membuat token reset;
    :Sistem menampilkan token untuk keperluan demo;
    :Admin mengirim token dan password baru;
    :Sistem memeriksa token dan masa berlaku;
    if (Token valid?) then (Ya)
        :Sistem menyimpan password baru;
        :Sistem menghapus token reset;
    else (Tidak)
        :Sistem menampilkan pesan kesalahan;
        stop
    endif
else (Tidak)
endif

:Admin memasukkan username dan password;
:Sistem memvalidasi kredensial dan batas percobaan;
if (Login berhasil?) then (Ya)
    :Sistem membuat sesi admin;
    :Sistem menampilkan dashboard;
else (Tidak)
    :Sistem menampilkan pesan login gagal;
    stop
endif

:Admin memilih menu;
switch (Menu yang dipilih?)
case (Kosakata)
    :Melihat atau mencari kosakata;
    :Menambah, mengubah, menghapus detail kosakata;
case (Tema)
    :Menambah, mengubah, atau menghapus tema;
case (Contoh kalimat)
    :Menambah, mengubah, atau menghapus contoh;
case (Audio)
    :Memilih dan mengunggah file audio;
    :Sistem menyimpan file dan memperbarui audio_path;
endswitch

:Sistem menampilkan hasil proses;
:Admin logout;
:Sistem mengakhiri sesi;
stop
@enduml
```
