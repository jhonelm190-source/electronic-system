<?php
// Vercel PHP entry router for root pages
$allowed = ['index.php', 'login.php', 'dashboard.php'];
$page = $_GET['page'] ?? 'index.php';

if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

$target = __DIR__ . '/../' . $page;
if (!is_file($target)) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

chdir(__DIR__ . '/..');
require $target;
