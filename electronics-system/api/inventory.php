<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$me = require_auth(['admin', 'staff']);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';
    if ($action === 'movements') {
        $productId = (int)($_GET['product_id'] ?? 0);
        $sql = "SELECT m.*, p.product_code, p.name AS product_name, u.full_name AS actor_name
                FROM stock_movements m
                JOIN products p ON p.id = m.product_id
                LEFT JOIN users u ON u.id = m.created_by
                WHERE 1=1";
        $params = [];
        if ($productId > 0) {
            $sql .= " AND m.product_id = ?";
            $params[] = $productId;
        }
        $sql .= " ORDER BY m.created_at DESC LIMIT 100";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        json_response(['success' => true, 'movements' => $stmt->fetchAll()]);
    }

    $rows = $pdo->query("
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        ORDER BY p.stock_qty ASC, p.id ASC
    ")->fetchAll();

    foreach ($rows as &$r) {
        $q = (int)$r['stock_qty'];
        $rl = (int)$r['reorder_level'];
        $r['stock_status'] = $q <= 0 ? 'Out of Stock' : ($q <= $rl ? 'Low Stock' : 'In Stock');
    }
    json_response(['success' => true, 'inventory' => $rows]);
}

if ($method === 'POST') {
    $d = get_json_input();
    $productId = (int)($d['product_id'] ?? 0);
    $type      = trim($d['movement_type'] ?? 'Stock In'); // Stock In | Stock Out
    $qty       = (int)($d['quantity'] ?? 0);
    $notes     = trim($d['notes'] ?? '');

    if ($productId <= 0 || $qty <= 0) {
        json_response(['success' => false, 'message' => 'Valid product and positive quantity are required.'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, product_code, stock_qty FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();
    if (!$prod) {
        json_response(['success' => false, 'message' => 'Product not found.'], 404);
    }

    $prev = (int)$prod['stock_qty'];
    if ($type === 'Stock Out') {
        if ($qty > $prev) {
            json_response(['success' => false, 'message' => 'Stock Out quantity exceeds available stock (' . $prev . ').'], 400);
        }
        $newQty = $prev - $qty;
    } else {
        $type = 'Stock In';
        $newQty = $prev + $qty;
    }

    $pdo->prepare("UPDATE products SET stock_qty = ? WHERE id = ?")->execute([$newQty, $productId]);
    $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$productId, $type, $qty, $prev, $newQty, $prod['product_code'], $notes !== '' ? $notes : ($type . ' recorded'), $me['id']]);

    json_response(['success' => true, 'message' => $type . ' recorded. New stock: ' . $newQty]);
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
