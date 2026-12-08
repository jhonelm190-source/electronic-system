<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[$r['setting_key']] = $r['setting_value'];
    }
    json_response(['success' => true, 'settings' => $map]);
}

if ($method === 'POST' || $method === 'PUT') {
    require_auth(['admin']);
    $d = get_json_input();
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($d as $k => $v) {
        $stmt->execute([(string)$k, is_bool($v) ? ($v ? '1' : '0') : (string)$v]);
    }
    json_response(['success' => true, 'message' => 'Settings saved successfully.']);
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
