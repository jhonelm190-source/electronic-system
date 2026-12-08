<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$me = require_auth(['admin', 'staff']);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query("
        SELECT pu.*, s.company_name AS supplier_name, p.product_code, p.name AS product_name
        FROM purchases pu
        JOIN suppliers s ON s.id = pu.supplier_id
        JOIN products p ON p.id = pu.product_id
        ORDER BY pu.purchase_date DESC
    ")->fetchAll();
    json_response(['success' => true, 'purchases' => $rows]);
}

if ($method === 'POST') {
    $d = get_json_input();
    $supplierId = (int)($d['supplier_id'] ?? 0);
    $productId  = (int)($d['product_id'] ?? 0);
    $qty        = (int)($d['quantity'] ?? 0);
    $unitCost   = (float)($d['unit_cost'] ?? 0);
    $status     = in_array($d['purchase_status'] ?? 'Pending', ['Pending', 'Received'], true) ? $d['purchase_status'] : 'Pending';
    $notes      = trim($d['notes'] ?? '');

    if ($supplierId <= 0 || $productId <= 0 || $qty <= 0 || $unitCost <= 0) {
        json_response(['success' => false, 'message' => 'Supplier, product, quantity, and unit cost are required.'], 400);
    }

    $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM purchases")->fetchColumn();
    $code = 'PO-' . date('Y') . '-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);
    $total = $qty * $unitCost;

    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO purchases (purchase_code, supplier_id, product_id, quantity, unit_cost, total_cost, purchase_status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$code, $supplierId, $productId, $qty, $unitCost, $total, $status, $notes]);

        if ($status === 'Received') {
            $prev = (int)$pdo->query("SELECT stock_qty FROM products WHERE id = " . (int)$productId)->fetchColumn();
            $newQ = $prev + $qty;
            $pdo->prepare("UPDATE products SET stock_qty = ? WHERE id = ?")->execute([$newQ, $productId]);
            $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, 'Purchase Received', ?, ?, ?, ?, ?, ?)")
                ->execute([$productId, $qty, $prev, $newQ, $code, 'Stock received from supplier purchase', $me['id']]);
        }

        $pdo->commit();
        json_response(['success' => true, 'message' => 'Purchase order recorded (' . $code . ').'], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Failed to create purchase: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    $d = get_json_input();
    $id = (int)($d['id'] ?? 0);
    $newStatus = trim($d['purchase_status'] ?? '');

    if ($id <= 0 || !in_array($newStatus, ['Pending', 'Received', 'Cancelled'], true)) {
        json_response(['success' => false, 'message' => 'Valid purchase ID and status required.'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM purchases WHERE id = ?");
    $stmt->execute([$id]);
    $pur = $stmt->fetch();
    if (!$pur) {
        json_response(['success' => false, 'message' => 'Purchase not found.'], 404);
    }

    $pdo->beginTransaction();
    try {
        if ($pur['purchase_status'] !== 'Received' && $newStatus === 'Received') {
            $prev = (int)$pdo->query("SELECT stock_qty FROM products WHERE id = " . (int)$pur['product_id'])->fetchColumn();
            $qty = (int)$pur['quantity'];
            $newQ = $prev + $qty;
            $pdo->prepare("UPDATE products SET stock_qty = ? WHERE id = ?")->execute([$newQ, $pur['product_id']]);
            $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, 'Purchase Received', ?, ?, ?, ?, ?, ?)")
                ->execute([$pur['product_id'], $qty, $prev, $newQ, $pur['purchase_code'], 'Purchase marked as Received', $me['id']]);
        }

        $pdo->prepare("UPDATE purchases SET purchase_status = ? WHERE id = ?")->execute([$newStatus, $id]);
        $pdo->commit();
        json_response(['success' => true, 'message' => 'Purchase status updated to ' . $newStatus . '.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Failed to update purchase.'], 500);
    }
}

if ($method === 'DELETE') {
    require_auth(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    $pdo->prepare("DELETE FROM purchases WHERE id = ?")->execute([$id]);
    json_response(['success' => true, 'message' => 'Purchase record deleted.']);
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
