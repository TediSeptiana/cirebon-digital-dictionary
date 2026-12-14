# Diagram Sistem Kamus Digital Bahasa Cirebon–Indonesia

Dokumen ini menggambarkan aplikasi Laravel di `folder-baru-untuk-laravel/`. Diagram disusun dari route, controller, konfigurasi autentikasi, dan migration yang ada. Implementasi PHP native di `kamus-web/` dan `php-migration-test/` tidak dimasukkan ke diagram proses utama.

> Diagram menggunakan Mermaid dan dapat dirender di GitHub atau ekstensi Mermaid di VS Code.

## 1. Entity Relationship Diagram (ERD)

`makna` merupakan kolom pada `kosakata`, bukan tabel terpisah. `staging_csv` merupakan tabel penampungan tanpa primary key maupun foreign key.

```mermaid
erDiagram
    TEMA {
        integer id_tema PK
        varchar nama_tema UK
    }

    KOSAKATA {
        varchar id_kandidat PK
        integer id_tema FK "nullable"
        varchar konsep_indonesia
        varchar lema_cirebon
        text makna
        varchar headword_asal
        varchar relation
        text catatan
        decimal qc_score
        varchar qc_status_detail
    }

    CONTOH {
        integer id_contoh PK
        varchar id_kandidat FK "nullable"
        text contoh_cirebon
        text terjemahan_contoh
        varchar status_contoh
    }

    VALIDASI {
        integer id_validasi PK
        varchar id_kandidat FK "unique, nullable"
        varchar status_seleksi
        varchar status_validasi_bahasa
    }

    ADMIN_USERS {
        bigint id PK
        varchar username UK
        varchar email UK "nullable"
        text password_hash
        timestamp created_at
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }

    STAGING_CSV {
        text id_kandidat
        text tema
        text konsep_indonesia
        text lema_cirebon
        text makna_dari_csv
        text contoh_cirebon
        text terjemahan_contoh
        text headword_asal
        text relation
        text status_seleksi
        text status_validasi_bahasa
        text status_contoh
        text catatan
        decimal qc_score
        text qc_status_detail
    }

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    TEMA o|--o{ KOSAKATA : "mengelompokkan"
    KOSAKATA o|--o{ CONTOH : "memiliki contoh"
    KOSAKATA o|--o| VALIDASI : "memiliki status validasi"
```

Keterangan:

- `KOSAKATA.id_kandidat` adalah primary key dengan panjang maksimum 20 karakter.
- Relasi pada `id_tema` dan `CONTOH.id_kandidat` opsional karena kolom foreign key dapat bernilai `NULL`.
- `VALIDASI.id_kandidat` nullable dan unique: satu kosakata memiliki paling banyak satu baris validasi.
- `PASSWORD_RESET_TOKENS.email` tidak memiliki foreign key ke `ADMIN_USERS`. Pada alur reset admin yang ada, kolom bernama `email` tersebut menyimpan username administrator.
- `USERS` adalah tabel bawaan Laravel. Autentikasi admin aplikasi menggunakan `ADMIN_USERS`; tidak ada route akun publik yang memakai tabel `USERS`.
- Tabel operasional Laravel seperti cache, session, dan jobs tidak ditampilkan.

## 2. Flowchart proses sistem

Flowchart ini menunjukkan alur akses publik dan alur admin secara ringkas. Rincian unggah/promosi CSV tersedia pada activity diagram.

```mermaid
flowchart TD
    START([Mulai]) --> OPEN[Buka aplikasi]
    OPEN --> ACTOR{Pilih area}

    ACTOR -->|Publik| PUBLIC[Halaman publik]
    PUBLIC --> PUBLIC_ACTION{Pilih aktivitas}
    PUBLIC_ACTION -->|Beranda| HOME[Tampilkan ringkasan kosakata dan tema]
    PUBLIC_ACTION -->|Kategori| CATEGORY[Tampilkan tema dan daftar kosakata]
    PUBLIC_ACTION -->|Pencarian| SEARCH[Masukkan kata dan arah pencarian]
    PUBLIC_ACTION -->|Detail| DETAIL[Pilih lema untuk melihat detail]
    HOME --> PUBLIC_END[Tampilkan hasil kepada pengunjung]
    CATEGORY --> PUBLIC_END
    SEARCH --> PUBLIC_END
    DETAIL --> PUBLIC_END
    PUBLIC_END --> FINISH([Selesai])

    ACTOR -->|Administrator| LOGIN[Masukkan username dan password]
    LOGIN --> AUTH{Kredensial valid?}
    AUTH -->|Tidak| LOGIN_ERROR[Tampilkan pesan gagal]
    LOGIN_ERROR --> LOGIN
    AUTH -->|Ya| DASHBOARD[Tampilkan dashboard]
    DASHBOARD --> ADMIN_ACTION{Pilih modul}
    ADMIN_ACTION -->|Kosakata atau tema| MASTER[Tambah, ubah, atau hapus data]
    ADMIN_ACTION -->|Contoh atau validasi| REVIEW[Kelola contoh dan status validasi]
    ADMIN_ACTION -->|CSV| CSV[Unggah, bersihkan, atau promosikan CSV]
    ADMIN_ACTION -->|Ekspor| EXPORT[Ekspor kosakata ke CSV]
    MASTER --> SAVE[Simpan perubahan ke database]
    REVIEW --> SAVE
    CSV --> SAVE
    SAVE --> RESULT[Tampilkan status operasi]
    EXPORT --> RESULT
    RESULT --> MORE{Lanjut mengelola?}
    MORE -->|Ya| ADMIN_ACTION
    MORE -->|Tidak| LOGOUT[Logout dan akhiri sesi]
    LOGOUT --> FINISH
```

Administrator yang lupa password dapat meminta token reset dengan username. Implementasi saat ini menampilkan token pada halaman internal/demo, bukan mengirimkannya melalui email.

## 3. DFD Level 0 (Context Diagram)

Satu proses utama berinteraksi dengan dua entitas eksternal: pengunjung dan administrator. Data store internal tidak ditampilkan pada level konteks.

```mermaid
flowchart LR
    VISITOR[Pengunjung]
    ADMIN[Administrator]
    SYSTEM((0. Sistem Kamus Digital))

    VISITOR -->|Permintaan beranda, kategori, pencarian, atau detail lema| SYSTEM
    SYSTEM -->|Halaman, daftar hasil, dan detail kosakata| VISITOR

    ADMIN -->|Kredensial, permintaan pengelolaan, dan file CSV| SYSTEM
    SYSTEM -->|Dashboard, status proses, token reset, dan file ekspor| ADMIN
```

## 4. DFD Level 1

Proses utama diuraikan menjadi layanan publik, autentikasi, pengelolaan data, impor CSV, validasi, serta dashboard dan ekspor.

```mermaid
flowchart LR
    VISITOR[Pengunjung]
    ADMIN[Administrator]

    P1((1.0 Layanan publik))
    P2((2.0 Autentikasi dan reset admin))
    P3((3.0 Kelola kosakata dan tema))
    P4((4.0 Impor dan promosi CSV))
    P5((5.0 Kelola contoh dan validasi))
    P6((6.0 Dashboard dan ekspor))

    D1[(D1 admin_users)]
    D2[(D2 tema)]
    D3[(D3 kosakata)]
    D4[(D4 contoh)]
    D5[(D5 validasi)]
    D6[(D6 staging_csv)]
    D7[(D7 password_reset_tokens)]

    VISITOR -->|Kata kunci, filter tema, atau ID lema| P1
    D2 -->|Daftar tema| P1
    D3 -->|Data lema dan makna| P1
    D4 -->|Contoh kalimat| P1
    P1 -->|Halaman publik dan hasil pencarian| VISITOR

    ADMIN -->|Username dan password / permintaan reset| P2
    D1 -->|Data akun admin| P2
    P2 -->|Token reset dibuat atau dihapus| D7
    D7 -->|Token reset tersimpan| P2
    P2 -->|Password baru setelah token valid| D1
    P2 -->|Hasil autentikasi atau token reset demo| ADMIN

    ADMIN -->|Permintaan CRUD kosakata/tema| P3
    D2 -->|Data tema| P3
    D3 -->|Data kosakata| P3
    P3 -->|Perubahan tema| D2
    P3 -->|Perubahan kosakata| D3
    P3 -->|Status operasi| ADMIN

    ADMIN -->|File CSV, permintaan clear/promote| P4
    P4 -->|Baris tervalidasi untuk staging| D6
    D6 -->|Baris staging untuk promosi| P4
    P4 -->|Data tema hasil promosi| D2
    P4 -->|Data kosakata hasil promosi| D3
    P4 -->|Contoh baru bila belum ada| D4
    P4 -->|Validasi baru bila belum ada| D5
    P4 -->|Hapus baris staging setelah promosi sukses| D6
    P4 -->|Status impor/promosi| ADMIN

    ADMIN -->|Perubahan contoh dan status validasi| P5
    D3 -->|Kosakata yang dipilih| P5
    D4 -->|Contoh terkait| P5
    D5 -->|Status validasi| P5
    P5 -->|Perubahan contoh| D4
    P5 -->|Perubahan status validasi| D5
    P5 -->|Status operasi| ADMIN

    ADMIN -->|Permintaan dashboard atau ekspor| P6
    D2 -->|Data tema| P6
    D3 -->|Data kosakata| P6
    D4 -->|Jumlah contoh| P6
    D5 -->|Jumlah dan status validasi| P6
    P6 -->|Ringkasan dashboard atau file CSV| ADMIN
```

Semua proses admin selain permintaan login/reset password berada di balik middleware autentikasi admin. `staging_csv` hanya digunakan sebagai penampung; data dipromosikan ke tabel utama dalam transaksi.

## 5. Use case diagram

Diagram ini menggambarkan fungsi yang tersedia melalui route aplikasi. Aktivitas admin di dalam boundary memerlukan autentikasi, kecuali login dan reset password.

```mermaid
flowchart LR
    VISITOR{{Pengunjung}}
    ADMIN{{Administrator}}

    subgraph SYSTEM["Sistem Kamus Digital"]
        UC_HOME([Melihat beranda])
        UC_CATEGORY([Menjelajahi kategori])
        UC_SEARCH([Mencari kosakata dua arah])
        UC_DETAIL([Melihat detail lema dan contoh])

        UC_LOGIN([Login admin])
        UC_RESET([Meminta dan memakai token reset])
        UC_DASH([Melihat dashboard])
        UC_WORD([Mengelola kosakata])
        UC_THEME([Mengelola tema])
        UC_EXAMPLE([Mengelola contoh kalimat])
        UC_VALIDATE([Memperbarui status validasi])
        UC_IMPORT([Mengunggah CSV ke staging])
        UC_PROMOTE([Mempromosikan staging])
        UC_CLEAR([Membersihkan staging])
        UC_EXPORT([Mengekspor kosakata ke CSV])
        UC_LOGOUT([Logout])
    end

    VISITOR --> UC_HOME
    VISITOR --> UC_CATEGORY
    VISITOR --> UC_SEARCH
    VISITOR --> UC_DETAIL

    ADMIN --> UC_LOGIN
    ADMIN --> UC_RESET
    ADMIN --> UC_DASH
    ADMIN --> UC_WORD
    ADMIN --> UC_THEME
    ADMIN --> UC_EXAMPLE
    ADMIN --> UC_VALIDATE
    ADMIN --> UC_IMPORT
    ADMIN --> UC_PROMOTE
    ADMIN --> UC_CLEAR
    ADMIN --> UC_EXPORT
    ADMIN --> UC_LOGOUT
```

## 6. Activity diagram

### 6.1 Pencarian kosakata

Pencarian publik membatasi query hingga 100 karakter, menerima arah `id-to-crb` atau `crb-to-id`, dan menampilkan 18 hasil per halaman.

```mermaid
flowchart TD
    START([Mulai]) --> FORM[Pengunjung mengisi kata kunci dan arah]
    FORM --> NORMALIZE[Sistem memangkas spasi dan membatasi query 100 karakter]
    NORMALIZE --> VALID_DIRECTION{Arah pencarian valid?}
    VALID_DIRECTION -->|Tidak| DEFAULT_DIRECTION[Gunakan arah id-to-crb]
    VALID_DIRECTION -->|Ya| USE_DIRECTION[Gunakan arah yang dipilih]
    DEFAULT_DIRECTION --> EMPTY{Kata kunci kosong?}
    USE_DIRECTION --> EMPTY

    EMPTY -->|Ya| EMPTY_RESULT[Tampilkan halaman tanpa hasil pencarian]
    EMPTY -->|Tidak| DIRECTION{Arah pencarian}

    DIRECTION -->|id-to-crb| ID_QUERY[Cari pada konsep_indonesia atau makna]
    DIRECTION -->|crb-to-id| CRB_QUERY[Cari pada lema_cirebon atau headword_asal]
    ID_QUERY --> DB[(Baca kosakata dan tema)]
    CRB_QUERY --> DB
    DB --> QUERY_OK{Query database berhasil?}
    QUERY_OK -->|Tidak| ERROR[Tampilkan pesan gangguan pencarian]
    QUERY_OK -->|Ya| PAGINATE[Urutkan lema dan paginasi 18 hasil]
    PAGINATE --> RESULTS[Tampilkan hasil dan total kecocokan]

    EMPTY_RESULT --> END([Selesai])
    ERROR --> END
    RESULTS --> END
```

### 6.2 Impor dan promosi CSV oleh administrator

Diagram ini mengikuti validasi file, staging, dan promosi transaksional pada route admin.

```mermaid
flowchart TD
    START([Mulai]) --> AUTH[Administrator sudah login]
    AUTH --> UPLOAD[Pilih dan unggah file CSV]
    UPLOAD --> FILE_VALID{CSV/TXT dan ukuran maksimal 10 MB?}
    FILE_VALID -->|Tidak| FILE_ERROR[Tampilkan kesalahan file]
    FILE_VALID -->|Ya| READ_HEADER[Baca header dengan delimiter koma]
    READ_HEADER --> HEADER_VALID{Header terbaca dan memuat id_kandidat?}
    HEADER_VALID -->|Tidak| HEADER_ERROR[Tampilkan kesalahan header]
    HEADER_VALID -->|Ya| MAP_COLUMNS[Petakan hanya kolom yang tersedia di staging_csv]
    MAP_COLUMNS --> INSERT_STAGE[Masukkan baris cocok ke staging dalam transaksi]
    INSERT_STAGE --> UPLOAD_OK{Penyimpanan berhasil?}
    UPLOAD_OK -->|Tidak| ROLLBACK_UPLOAD[Rollback dan tampilkan kegagalan]
    UPLOAD_OK -->|Ya| UPLOAD_SUMMARY[Tampilkan jumlah baris masuk/dilewati]

    UPLOAD_SUMMARY --> PROMOTE_CHOICE{Administrator memilih promosi?}
    PROMOTE_CHOICE -->|Tidak| KEEP_STAGE[Biarkan data tetap di staging]
    PROMOTE_CHOICE -->|Ya| STAGE_EMPTY{Staging kosong?}
    STAGE_EMPTY -->|Ya| EMPTY_ERROR[Tampilkan pesan staging kosong]
    STAGE_EMPTY -->|Tidak| BEGIN_PROMOTE[Mulai transaksi promosi]
    BEGIN_PROMOTE --> CHUNK[Ambil baris staging per chunk hingga 500]
    CHUNK --> VALID_ID{ID kosong atau lebih dari 20 karakter?}
    VALID_ID -->|Kosong| SKIP_ROW[Lewati baris tanpa ID]
    VALID_ID -->|Lebih dari 20| ROLLBACK_PROMOTE[Rollback; staging dipertahankan]
    VALID_ID -->|Valid| UPSERT_THEME[Tambahkan tema yang belum ada]
    UPSERT_THEME --> UPSERT_WORD[Upsert kosakata berdasarkan id_kandidat]
    UPSERT_WORD --> RELATED[Tambahkan contoh dan validasi hanya jika belum tersedia]
    RELATED --> MORE_ROWS{Masih ada baris?}
    SKIP_ROW --> MORE_ROWS
    MORE_ROWS -->|Ya| CHUNK
    MORE_ROWS -->|Tidak| CLEAR_STAGE[Hapus staging dan commit transaksi]
    CLEAR_STAGE --> PROMOTE_OK[Tampilkan jumlah data yang diproses]

    FILE_ERROR --> END([Selesai])
    HEADER_ERROR --> END
    ROLLBACK_UPLOAD --> END
    KEEP_STAGE --> END
    EMPTY_ERROR --> END
    ROLLBACK_PROMOTE --> END
    PROMOTE_OK --> END
```

Catatan implementasi promosi: bila ID yang sama muncul beberapa kali di staging, data utama menggunakan baris terakhir. Untuk record contoh dan validasi yang belum ada, data awal menggunakan baris pertama; record terkait yang sudah ada tidak ditimpa. Baris dengan jumlah kolom berbeda dari header dilewati saat upload.
