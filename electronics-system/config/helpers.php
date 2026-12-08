<?php
// Shared API helpers for ElectroHub

function json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function get_json_input(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function require_auth(?array $allowedRoles = null): array {
    if (empty($_SESSION['user'])) {
        json_response(['success' => false, 'message' => 'Authentication required. Please log in.'], 401);
    }
    $user = $_SESSION['user'];
    if ($allowedRoles !== null && !in_array($user['role'], $allowedRoles, true)) {
        json_response(['success' => false, 'message' => 'Access denied for your role.'], 403);
    }
    return $user;
}

function deduct_order_stock_once(PDO $pdo, int $orderId, ?int $actorId = null): void {
    $stmt = $pdo->prepare("SELECT id, order_code, stock_deducted FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order || (int)$order['stock_deducted'] === 1) {
        return;
    }

    $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll();

    $prodSel = $pdo->prepare("SELECT stock_qty FROM products WHERE id = ?");
    $prodUpd = $pdo->prepare("UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?");
    $movIns  = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, 'Order Deduction', ?, ?, ?, ?, ?, ?)");

    foreach ($items as $item) {
        $prodSel->execute([$item['product_id']]);
        $prev = (int)$prodSel->fetchColumn();
        $qty  = (int)$item['quantity'];
        $newQ = max(0, $prev - $qty);
        $prodUpd->execute([$qty, $item['product_id']]);
        $movIns->execute([
            $item['product_id'], $qty, $prev, $newQ,
            $order['order_code'], 'Stock deducted upon order confirmation/completion', $actorId
        ]);
    }

    $pdo->prepare("UPDATE orders SET stock_deducted = 1 WHERE id = ?")->execute([$orderId]);
}

function restore_order_stock_if_deducted(PDO $pdo, int $orderId, ?int $actorId = null): void {
    $stmt = $pdo->prepare("SELECT id, order_code, stock_deducted FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order || (int)$order['stock_deducted'] === 0) {
        return;
    }

    $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll();

    $prodSel = $pdo->prepare("SELECT stock_qty FROM products WHERE id = ?");
    $prodUpd = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?");
    $movIns  = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, 'Adjustment', ?, ?, ?, ?, ?, ?)");

    foreach ($items as $item) {
        $prodSel->execute([$item['product_id']]);
        $prev = (int)$prodSel->fetchColumn();
        $qty  = (int)$item['quantity'];
        $newQ = $prev + $qty;
        $prodUpd->execute([$qty, $item['product_id']]);
        $movIns->execute([
            $item['product_id'], $qty, $prev, $newQ,
            $order['order_code'], 'Stock restored on order cancellation', $actorId
        ]);
    }

    $pdo->prepare("UPDATE orders SET stock_deducted = 0 WHERE id = ?")->execute([$orderId]);
}
