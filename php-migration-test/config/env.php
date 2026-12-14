<?php
// Loader .env sederhana. Aman di-include berulang.
// Tidak menimpa env var yang sudah diset OS/PHP-FPM (penting untuk production).

if (defined('KAMUS_ENV_LOADED')) {
    return;
}
define('KAMUS_ENV_LOADED', true);

$envPath = __DIR__ . '/../.env';
if (!is_file($envPath) || !is_readable($envPath)) {
    return;
}

$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($lines === false) {
    return;
}

foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') {
        continue;
    }

    $eq = strpos($line, '=');
    if ($eq === false) {
        continue;
    }

    $key = trim(substr($line, 0, $eq));
    $val = trim(substr($line, $eq + 1));

    if ($key === '' || !preg_match('/^[A-Z0-9_]+$/i', $key)) {
        continue;
    }

    if (strlen($val) >= 2) {
        $first = $val[0];
        $last = $val[strlen($val) - 1];
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            $val = substr($val, 1, -1);
        }
    }

    if (getenv($key) !== false) {
        continue;
    }

    putenv($key . '=' . $val);
    $_ENV[$key] = $val;
}
