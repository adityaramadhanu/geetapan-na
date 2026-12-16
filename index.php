<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
startGeetapanSession();

if (empty($_SESSION['authenticated'])) {
    header('Location: login.php');
    exit;
}

$authConfig = getGeetapanAuthConfig();
if ($authConfig === null) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;

$dashboardHtml = file_get_contents(__DIR__ . '/index.html');
if ($dashboardHtml === false) {
    error_log('Unable to read the Geetapan Na dashboard HTML.');
    http_response_code(500);
    exit('Dashboard tidak dapat dimuat.');
}

$escapedToken = htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$profileName = htmlspecialchars($authConfig['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$profileInitial = htmlspecialchars(strtoupper(substr($authConfig['name'], 0, 1)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
echo str_replace(
    ['__LOGOUT_CSRF_TOKEN__', '__PROFILE_NAME__', '__PROFILE_INITIAL__'],
    [$escapedToken, $profileName, $profileInitial],
    $dashboardHtml
);
