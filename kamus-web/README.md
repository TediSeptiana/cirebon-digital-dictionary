erDiagram
KOSAKATA {
bigint kosakata_id PK
varchar id_kandidat UK
varchar tema
varchar konsep_indonesia
varchar lema_cirebon
varchar headword_asal
varchar relation
varchar status_seleksi
varchar status_validasi_bahasa
varchar status_contoh
text catatan
numeric qc_score
varchar qc_status_detail
}

    MAKNA {
        bigint makna_id PK
        bigint kosakata_id FK
        text makna
        int urutan
    }

    CONTOH_PENGGUNAAN {
        bigint contoh_id PK
        bigint makna_id FK
        text contoh_cirebon
        text terjemahan_contoh
    }

    PENGGUNA_ADMIN {
        bigint pengguna_id PK
        varchar nama
        varchar email UK
        varchar password_hash
        varchar peran
    }

    RELASI_LINGUISTIK {
        bigint relasi_id PK
        bigint kosakata_sumber_id FK
        bigint kosakata_tujuan_id FK
        varchar jenis_relasi
    }

    KOSAKATA ||--o{ MAKNA : memiliki
    MAKNA ||--o{ CONTOH_PENGGUNAAN : memiliki
    KOSAKATA ||--o{ RELASI_LINGUISTIK : sumber
    KOSAKATA ||--o{ RELASI_LINGUISTIK : tujuan

## Setup Database
Aplikasi ini menggunakan **PostgreSQL**. Jalankan:

    createdb kamus_cirebon
    psql -d kamus_cirebon -f postgres_schema_actual.sql

> `_arsip/database.mysql-legacy.sql` adalah skema versi lama (MySQL), **tidak dipakai**.
