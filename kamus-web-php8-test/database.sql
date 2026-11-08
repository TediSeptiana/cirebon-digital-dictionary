-- 1. Membuat database
CREATE DATABASE kamus_cirebon
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE kamus_cirebon;

-- 2. Tabel tema
CREATE TABLE tema (
    id_tema INT AUTO_INCREMENT PRIMARY KEY,
    nama_tema VARCHAR(100) NOT NULL UNIQUE
);

-- 3. Tabel kosakata
CREATE TABLE kosakata (
    id_kandidat VARCHAR(20) PRIMARY KEY,
    id_tema INT NOT NULL,
    konsep_indonesia VARCHAR(255) NOT NULL,
    lema_cirebon VARCHAR(255) NOT NULL,
    makna TEXT,
    headword_asal VARCHAR(255),
    relation VARCHAR(100),
    catatan TEXT,
    qc_score DECIMAL(5,2),
    qc_status_detail VARCHAR(50),

    FOREIGN KEY (id_tema)
        REFERENCES tema(id_tema)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- 4. Tabel contoh
CREATE TABLE contoh (
    id_contoh INT AUTO_INCREMENT PRIMARY KEY,
    id_kandidat VARCHAR(20) NOT NULL,
    contoh_cirebon TEXT,
    terjemahan_contoh TEXT,
    status_contoh VARCHAR(50),

    FOREIGN KEY (id_kandidat)
        REFERENCES kosakata(id_kandidat)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- 5. Tabel validasi
CREATE TABLE validasi (
    id_validasi INT AUTO_INCREMENT PRIMARY KEY,
    id_kandidat VARCHAR(20) NOT NULL,
    status_seleksi VARCHAR(50),
    status_validasi_bahasa VARCHAR(50),

    FOREIGN KEY (id_kandidat)
        REFERENCES kosakata(id_kandidat)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);