<?php
// Single Vercel PHP entry router (keeps Serverless Functions count = 1 on Hobby plan)

$allowedPages = ['index.php', 'login.php', 'dashboard.php'];
$allowedApis = [
    'auth.php',
    'categories.php',
    'dashboard.php',
    'inventory.php',
    'orders.php',
    'products.php',
    'purchases.php',
    'reports.php',
    'settings.php',
    'suppliers.php',
    'transactions.php',
    'users.php',
];

if (isset($_GET['__api'])) {
    $api = basename((string)$_GET['__api']);
    unset($_GET['__api']);
    if (!in_array($api, $allowedApis, true)) {
        http_response_code(404);
        echo '404 Not Found';
        exit;
    }
    $target = __DIR__ . '/' . $api;
    if (!is_file($target)) {
        http_response_code(404);
        echo '404 Not Found';
        exit;
    }
    chdir(__DIR__);
    require $target;
    exit;
}

$page = basename((string)($_GET['__page'] ?? 'index.php'));
unset($_GET['__page']);
if (!in_array($page, $allowedPages, true)) {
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
