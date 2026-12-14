<?php
require_once __DIR__ . '/env.php';

$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$dbname = getenv('DB_NAME');
$user = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

$required = [
    'DB_HOST' => $host,
    'DB_PORT' => $port,
    'DB_NAME' => $dbname,
    'DB_USER' => $user,
    'DB_PASSWORD' => $password,
];

$missing = [];
foreach ($required as $name => $value) {
    if ($value === false || $value === '') {
        $missing[] = $name;
    }
}

if ($missing !== []) {
    error_log('Konfigurasi database tidak lengkap: ' . implode(', ', $missing));
    http_response_code(500);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit('Konfigurasi aplikasi tidak lengkap. Hubungi administrator.');
}

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(503);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit('Layanan sementara tidak tersedia.');
}
