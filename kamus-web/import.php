
<?php
$pdo = new PDO(
    "mysql:host=127.0.0.1;dbname=kamus_cirebon;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$csv = __DIR__ . "/kamus_cirebon.csv";

if (!file_exists($csv)) {
    exit("ERROR: File CSV tidak ditemukan.\n");
}

$file = fopen($csv, "r");
$header = fgetcsv($file, 0, ",", '"', "");

if (!$header) {
    exit("ERROR: CSV kosong.\n");
}

$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
$header = array_map(
    fn($v) => trim($v, " \t\n\r\0\x0B\"*"),
    $header
);

$pdo->beginTransaction();

try {
    $temaQuery = $pdo->prepare(
        "INSERT INTO tema (nama_tema)
         VALUES (?)
         ON DUPLICATE KEY UPDATE id_tema = LAST_INSERT_ID(id_tema)"
    );

    $temaIdQuery = $pdo->prepare(
        "SELECT id_tema FROM tema WHERE nama_tema = ?"
    );

    $kosakataQuery = $pdo->prepare("
        INSERT INTO kosakata (
            id_kandidat, id_tema, konsep_indonesia,
            lema_cirebon, makna, headword_asal,
            relation, catatan, qc_score, qc_status_detail
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            id_tema = VALUES(id_tema),
            konsep_indonesia = VALUES(konsep_indonesia),
            lema_cirebon = VALUES(lema_cirebon),
            makna = VALUES(makna),
            headword_asal = VALUES(headword_asal),
            relation = VALUES(relation),
            catatan = VALUES(catatan),
            qc_score = VALUES(qc_score),
            qc_status_detail = VALUES(qc_status_detail)
    ");

    $contohQuery = $pdo->prepare("
        INSERT INTO contoh (
            id_kandidat, contoh_cirebon,
            terjemahan_contoh, status_contoh
        )
        SELECT ?, ?, ?, ?
        WHERE NOT EXISTS (
            SELECT 1 FROM contoh WHERE id_kandidat = ?
        )
    ");

    $validasiQuery = $pdo->prepare("
        INSERT INTO validasi (
            id_kandidat, status_seleksi,
            status_validasi_bahasa
        )
        SELECT ?, ?, ?
        WHERE NOT EXISTS (
            SELECT 1 FROM validasi WHERE id_kandidat = ?
        )
    ");

    $jumlah = 0;

    while (($row = fgetcsv($file, 0, ",", '"', "")) !== false) {
        if (count($row) !== count($header)) {
            throw new RuntimeException(
                "Jumlah kolom tidak sesuai pada baris " . ($jumlah + 2)
            );
        }

        $d = array_combine($header, $row);

        foreach ([
            'id_kandidat', 'tema', 'konsep_indonesia',
            'lema_cirebon', 'makna_dari_csv', 'contoh_cirebon',
            'terjemahan_contoh', 'headword_asal', 'relation',
            'status_seleksi', 'status_validasi_bahasa',
            'status_contoh', 'catatan', 'qc_score',
            'qc_status_detail'
        ] as $kolom) {
            if (!array_key_exists($kolom, $d)) {
                throw new RuntimeException(
                    "Kolom CSV tidak ditemukan: " . $kolom
                );
            }
        }

        $temaQuery->execute([$d['tema']]);
        $temaIdQuery->execute([$d['tema']]);
        $idTema = $temaIdQuery->fetchColumn();

        $kosakataQuery->execute([
            $d['id_kandidat'], $idTema,
            $d['konsep_indonesia'], $d['lema_cirebon'],
            $d['makna_dari_csv'], $d['headword_asal'],
            $d['relation'], $d['catatan'],
            $d['qc_score'] === '' ? null : $d['qc_score'],
            $d['qc_status_detail']
        ]);

        $contohQuery->execute([
            $d['id_kandidat'], $d['contoh_cirebon'],
            $d['terjemahan_contoh'], $d['status_contoh'],
            $d['id_kandidat']
        ]);

        $validasiQuery->execute([
            $d['id_kandidat'], $d['status_seleksi'],
            $d['status_validasi_bahasa'], $d['id_kandidat']
        ]);

        $jumlah++;
    }

    $pdo->commit();
    echo "Import berhasil: $jumlah baris diproses.\n";

} catch (Throwable $e) {
    $pdo->rollBack();
    echo "Import gagal: " . $e->getMessage() . "\n";
    exit(1);
} finally {
    fclose($file);
}
