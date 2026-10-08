<?php
$config = [
    'host'     => 'localhost',
    'port'     => '5432',
    'dbname'   => 'kamus_db',
    'user'     => 'postgres',
    'password' => 'septiana08',
];

try {
    $pdo = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s',
            $config['host'], $config['port'], $config['dbname']),
        $config['user'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Berhasil connect ke PostgreSQL\n";
    $stmt = $pdo->query("SELECT version()");
    echo $stmt->fetchColumn() . "\n";

    $stmt = $pdo->query("SELECT COUNT(*) FROM kamus.lemmas");
    echo "Total lemmas: " . $stmt->fetchColumn() . "\n";
} catch (PDOException $e) {
    echo "❌ Gagal: " . $e->getMessage() . "\n";
}