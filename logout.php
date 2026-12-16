<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
startGeetapanSession();

if (empty($_SESSION['authenticated'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

$submittedToken = $_POST['csrf_token'] ?? '';
if (
    !is_string($submittedToken)
    || !isset($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $submittedToken)
) {
    http_response_code(403);
    exit('Permintaan logout tidak valid. Muat ulang dashboard lalu coba lagi.');
}

$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(
    session_name(),
    '',
    time() - 42000,
    $cookie['path'],
    $cookie['domain'],
    $cookie['secure'],
    $cookie['httponly']
);
session_destroy();

header('Location: login.php?logged_out=1');
exit;
