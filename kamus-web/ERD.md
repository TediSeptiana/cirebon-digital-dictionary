```mermaid
erDiagram
    TEMA ||--o{ KOSAKATA : "id_tema"
    KOSAKATA ||--o{ CONTOH : "id_kandidat"
    KOSAKATA ||--o| VALIDASI : "id_kandidat (UNIQUE)"

    TEMA {
        int id_tema PK
        varchar nama_tema UK
    }
    KOSAKATA {
        varchar id_kandidat PK
        int id_tema FK
        varchar konsep_indonesia
        varchar lema_cirebon
        text makna
        varchar headword_asal
        varchar relation
        text catatan
        numeric qc_score
        varchar qc_status_detail
    }
    CONTOH {
        int id_contoh PK
        varchar id_kandidat FK
        text contoh_cirebon
        text terjemahan_contoh
        varchar status_contoh
    }
    VALIDASI {
        int id_validasi PK
        varchar id_kandidat FK
        varchar status_seleksi
        varchar status_validasi_bahasa
    }
    ADMIN_USERS {
        bigint id PK
        varchar username UK
        text password_hash
        timestamptz created_at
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
        numeric qc_score
        text qc_status_detail
    }
