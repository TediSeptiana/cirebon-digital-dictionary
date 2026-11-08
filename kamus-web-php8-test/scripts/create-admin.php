<?php
declare(strict_types=1);

/*
 * Jalankan dari terminal:
 * php scripts/create-admin.php
 * Password disimpan menggunakan password_hash().
 */
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Jalankan script ini melalui terminal/CLI.\n");
}

$username = trim((string) readline('Username admin: '));
if ($username === '') {
    fwrite(STDERR, "Username tidak boleh kosong.\n");
    exit(1);
}

$password = (string) readline('Password admin (minimal 10 karakter): ');
if (strlen($password) < 10) {
    fwrite(STDERR, "Password minimal 10 karakter.\n");
    exit(1);
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO admin_users (username, password_hash)
         VALUES (:username, :password_hash)
         ON CONFLICT (username) DO UPDATE
         SET password_hash = EXCLUDED.password_hash'
    );
    $stmt->execute([
        ':username' => $username,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    echo "Admin berhasil dibuat/diperbarui: {$username}\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal membuat admin: " . $e->getMessage() . "\n");
    exit(1);
}
