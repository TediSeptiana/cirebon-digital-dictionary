<?php
declare(strict_types=1);

session_start();

$expected = (string)($_SESSION['csrf_token'] ?? '');
$provided = (string)($_GET['token'] ?? '');

if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

header('Location: login.php');
exit;