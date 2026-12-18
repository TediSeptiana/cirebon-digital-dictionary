# Diagram Sistem Kamus Digital Bahasa Cirebon-Indonesia

Dokumen ini menggambarkan **aplikasi website Laravel** berdasarkan route, controller, dan migration yang tersedia. DFD dan UML berfokus pada interaksi pengunjung dan admin dengan website. Script Python pembuat audio (`generate_audio_db.py`) tidak dimasukkan ke alur website karena dijalankan terpisah dan tidak memiliki route Laravel.

ERD memakai Mermaid, DFD memakai Mermaid flowchart dengan simbol proses dan data store, sedangkan UML Use Case dan Activity memakai PlantUML.

## 1. Entity Relationship Diagram (ERD)

ERD berikut menunjukkan tabel domain kamus dan tabel yang digunakan dalam autentikasi admin. Kolom `qc_score` dan `qc_status_detail` serta tabel `staging_csv` tidak dicantumkan karena sudah dihapus oleh migration.

```mermaid
erDiagram
    ADMIN_USERS {
        bigint id PK
        varchar username UK "maksimal 80 karakter"
        varchar email UK "nullable"
        text password_hash
        timestamptz created_at
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK "berisi username admin"
        varchar token "hash token"
        timestamp created_at "nullable"
    }

    TEMA {
        integer id_tema PK
        varchar nama_tema UK "maksimal 100 karakter"
    }

    KOSAKATA {
        varchar id_kandidat PK "maksimal 20 karakter"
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
```

Keterangan:

- Setiap kosakata memiliki nol atau satu tema; satu tema dapat mengelompokkan nol atau banyak kosakata.
- Setiap contoh terkait dengan nol atau satu kosakata; satu kosakata dapat memiliki nol atau banyak contoh.
- `PASSWORD_RESET_TOKENS.email` menyimpan username admin pada alur reset password, tetapi **tidak memiliki foreign key** ke `ADMIN_USERS`; karena itu tidak digambar sebagai relasi ERD.
- `audio_path` adalah path file pada disk `public`, bukan isi file audio.
- Tabel `users` bawaan Laravel tidak digunakan oleh login admin. Tabel infrastruktur seperti `sessions`, `cache`, dan `jobs` tidak ditampilkan.

## 2. DFD Level 0 (Diagram Konteks)

Proses 0 adalah website Kamus Cirebon. Entitas eksternalnya hanya pengunjung dan admin. Generator audio batch tidak ditampilkan karena berjalan di luar alur website.

```mermaid
flowchart LR
    PENGUNJUNG[Pengunjung]
    ADMIN[Admin]
    SISTEM((0. Website Kamus Cirebon))

    PENGUNJUNG -->|Permintaan beranda, daftar, kategori, pencarian, detail, dan audio| SISTEM
    SISTEM -->|Halaman, hasil pencarian, detail kosakata, dan audio| PENGUNJUNG

    ADMIN -->|Kredensial, permintaan reset, dan perubahan data| SISTEM
    SISTEM -->|Dashboard, token reset demo, dan status proses| ADMIN
```

## 3. DFD Level 1

Website diuraikan menjadi layanan publik, autentikasi, dashboard, dan pengelolaan data. Data store merujuk pada tabel dan storage yang digunakan oleh proses tersebut.

```mermaid
flowchart LR
    PENGUNJUNG[Pengunjung]
    ADMIN[Admin]

    P1((1.0 Layanan kamus publik))
    P2((2.0 Autentikasi dan reset password))
    P3((3.0 Menampilkan dashboard))
    P4((4.0 Kelola kosakata))
    P5((5.0 Kelola tema))
    P6((6.0 Kelola contoh kalimat))
    P7((7.0 Unggah audio))

    D1[(D1 admin_users)]
    D2[(D2 password_reset_tokens)]
    D3[(D3 tema)]
    D4[(D4 kosakata)]
    D5[(D5 contoh)]
    D6[(D6 storage publik audio)]

    PENGUNJUNG -->|Permintaan halaman, filter, kata kunci, atau ID kosakata| P1
    D3 -->|Data tema| P1
    D4 -->|Data kosakata| P1
    D5 -->|Contoh kalimat| P1
    P1 -->|Halaman, daftar, hasil pencarian, dan detail| PENGUNJUNG
    PENGUNJUNG -->|Permintaan file melalui URL audio| P1
    P1 -->|Permintaan file berdasarkan audio_path| D6
    D6 -->|File audio| P1
    P1 -->|Audio jika tersedia| PENGUNJUNG

    ADMIN -->|Username dan password atau data reset| P2
    D1 -->|Data akun admin| P2
    P2 -->|Simpan password baru| D1
    P2 -->|Buat, periksa, atau hapus token| D2
    D2 -->|Token reset tersimpan| P2
    P2 -->|Hasil login, token demo, atau status reset| ADMIN

    ADMIN -->|Permintaan dashboard| P3
    D3 -->|Jumlah tema| P3
    D4 -->|Jumlah dan kosakata terbaru| P3
    D5 -->|Jumlah contoh| P3
    P3 -->|Ringkasan dashboard| ADMIN

    ADMIN -->|Tambah, ubah, atau hapus kosakata| P4
    D4 -->|Data kosakata| P4
    P4 -->|Perubahan kosakata| D4
    P4 -->|Status pengelolaan| ADMIN

    ADMIN -->|Tambah, ubah, atau hapus tema| P5
    D3 -->|Data tema| P5
    P5 -->|Perubahan tema| D3
    P5 -->|Status pengelolaan| ADMIN

    ADMIN -->|Tambah, ubah, atau hapus contoh| P6
    D4 -->|Data kosakata induk| P6
    D5 -->|Contoh terkait| P6
    P6 -->|Perubahan contoh| D5
    P6 -->|Status pengelolaan| ADMIN

    ADMIN -->|File audio kosakata| P7
    P7 -->|Simpan atau ganti file audio| D6
    P7 -->|Simpan audio_path| D4
    P7 -->|Status unggah| ADMIN
```

Catatan:

- Semua proses admin selain login dan reset password dilindungi autentikasi admin.
- Audio pada website berasal dari file yang sudah tersimpan. Proses pembuatan audio melalui script Python dan API ElevenLabs berada di luar DFD website ini.

## 4. UML Use Case Diagram

```plantuml
@startuml
left to right direction

actor "Pengunjung" as Pengunjung
actor "Admin" as Admin

rectangle "Website Kamus Cirebon" {
    usecase "Melihat beranda" as UC_Beranda
    usecase "Menjelajahi daftar A-Z" as UC_Daftar
    usecase "Menjelajahi kategori" as UC_Kategori
    usecase "Mencari kosakata dua arah" as UC_Cari
    usecase "Melihat detail kosakata" as UC_Detail
    usecase "Melihat contoh kalimat" as UC_ContohPublik
    usecase "Memutar audio jika tersedia" as UC_Audio

    usecase "Login admin" as UC_Login
    usecase "Reset password" as UC_Reset
    usecase "Melihat dashboard" as UC_Dashboard
    usecase "Mengelola kosakata" as UC_Kosakata
    usecase "Mengelola tema" as UC_Tema
    usecase "Mengelola contoh kalimat" as UC_ContohAdmin
    usecase "Mengunggah audio kosakata" as UC_UnggahAudio
    usecase "Logout admin" as UC_Logout
}

Pengunjung --> UC_Beranda
Pengunjung --> UC_Daftar
Pengunjung --> UC_Kategori
Pengunjung --> UC_Cari
Pengunjung --> UC_Detail
Pengunjung --> UC_ContohPublik
Pengunjung --> UC_Audio

Admin --> UC_Login
Admin --> UC_Reset
Admin --> UC_Dashboard
Admin --> UC_Kosakata
Admin --> UC_Tema
Admin --> UC_ContohAdmin
Admin --> UC_UnggahAudio
Admin --> UC_Logout

UC_Detail ..> UC_ContohPublik : <<include>>
UC_Audio ..> UC_Detail : <<extend>>

note right of UC_Dashboard
Dashboard dan pengelolaan data
hanya dapat diakses setelah login.
end note

note right of UC_Reset
Token reset ditampilkan pada halaman
internal/demo, tidak dikirim melalui email.
end note
@enduml
```

## 5. UML Activity Diagram - Pengunjung

```plantuml
@startuml
|Pengunjung|
start
:Membuka website;

|Sistem|
:Menampilkan beranda;

|Pengunjung|
if (Pilih layanan?) then (Cari kosakata)
    :Memasukkan kata kunci;
    :Memilih arah pencarian;
    |Sistem|
    :Mencari kosakata;
    if (Hasil ditemukan?) then (Ya)
        :Menampilkan hasil pencarian;
    else (Tidak)
        :Menampilkan hasil kosong;
    endif
elseif (Pilih layanan?) then (Kategori)
    |Pengunjung|
    :Memilih tema;
    |Sistem|
    :Menampilkan daftar tema dan kosakata;
else (Daftar A-Z)
    |Pengunjung|
    :Memilih huruf atau halaman;
    |Sistem|
    :Menampilkan daftar kosakata;
endif

|Pengunjung|
if (Memilih kosakata?) then (Ya)
    |Sistem|
    :Menampilkan detail kosakata dan contoh kalimat;
    if (Audio tersedia?) then (Ya)
        |Pengunjung|
        :Menekan tombol putar;
        |Sistem|
        :Mengirim file audio;
        |Pengunjung|
        :Mendengarkan audio;
    else (Tidak)
        :Audio tidak ditampilkan;
    endif
else (Tidak)
    :Melanjutkan pencarian atau navigasi;
endif

stop
@enduml
```

## 6. UML Activity Diagram - Admin

```plantuml
@startuml
|Admin|
start
:Membuka halaman login;

if (Lupa password?) then (Ya)
    :Meminta reset dengan username;
    |Sistem|
    :Memvalidasi username;
    if (Username ditemukan?) then (Ya)
        :Membuat dan menyimpan token reset;
        :Menampilkan token pada halaman demo;
        |Admin|
        :Memasukkan username, token,\ndan password baru;
        |Sistem|
        :Memeriksa token dan masa berlaku;
        if (Token valid?) then (Ya)
            :Menyimpan password baru;
            :Menghapus token reset;
        else (Tidak)
            :Menampilkan pesan kesalahan;
        endif
    else (Tidak)
        :Menampilkan pesan username tidak ditemukan;
    endif
    |Admin|
    :Kembali ke halaman login;
endif

|Admin|
:Memasukkan username dan password;
|Sistem|
:Memvalidasi kredensial dan batas percobaan login;
while (Kredensial tidak valid?) is (Ya)
    :Menampilkan pesan login gagal;
    |Admin|
    :Memasukkan username dan password kembali;
    |Sistem|
    :Memvalidasi kredensial;
endwhile (Tidak)
:Membuat sesi admin;
:Menampilkan dashboard;

|Admin|
repeat
    :Memilih menu pengelolaan;
    if (Menu yang dipilih?) then (Kosakata)
        :Menambah, mengubah,\natau menghapus kosakata;
    elseif (Menu yang dipilih?) then (Tema)
        :Menambah, mengubah,\natau menghapus tema;
    elseif (Menu yang dipilih?) then (Contoh)
        :Menambah, mengubah,\natau menghapus contoh kalimat;
    else (Audio)
        :Memilih file audio kosakata;
    endif

    |Sistem|
    if (Mengunggah audio?) then (Ya)
        :Menyimpan file dan memperbarui audio_path;
    else (Tidak)
        :Menyimpan perubahan data;
    endif
    :Menampilkan status proses;
    |Admin|
repeat while (Mengelola data lagi?) is (Ya)

:Memilih logout;
|Sistem|
:Mengakhiri sesi admin;
stop
@enduml
```
