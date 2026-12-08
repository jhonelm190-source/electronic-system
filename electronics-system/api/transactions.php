<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
require_auth(['admin', 'staff']);

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("
        SELECT t.*, o.order_code, o.order_type, o.delivery_fee, o.order_status,
               u.full_name AS customer_name, u.email AS customer_email, u.contact_number AS customer_phone, u.address AS customer_address
        FROM transactions t
        JOIN orders o ON o.id = t.order_id
        JOIN users u ON u.id = t.customer_id
        WHERE t.id = ?
    ");
    $stmt->execute([$id]);
    $tx = $stmt->fetch();
    if (!$tx) {
        json_response(['success' => false, 'message' => 'Transaction not found.'], 404);
    }
    $items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $items->execute([$tx['order_id']]);
    $tx['items'] = $items->fetchAll();
    json_response(['success' => true, 'transaction' => $tx]);
}

$rows = $pdo->query("
    SELECT t.*, o.order_code, u.full_name AS customer_name
    FROM transactions t
    JOIN orders o ON o.id = t.order_id
    JOIN users u ON u.id = t.customer_id
    ORDER BY t.transaction_date DESC
")->fetchAll();

json_response(['success' => true, 'transactions' => $rows]);
