<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$me = require_auth();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $orderId = (int)($_GET['id'] ?? 0);
    if ($orderId > 0) {
        $stmt = $pdo->prepare("
            SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, u.contact_number AS customer_phone
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            WHERE o.id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            json_response(['success' => false, 'message' => 'Order not found.'], 404);
        }
        if ($me['role'] === 'customer' && (int)$order['customer_id'] !== (int)$me['id']) {
            json_response(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $items->execute([$orderId]);
        $order['items'] = $items->fetchAll();

        json_response(['success' => true, 'order' => $order]);
    }

    $sql = "SELECT o.*, u.full_name AS customer_name,
                   (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
                   (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_qty
            FROM orders o
            JOIN users u ON u.id = o.customer_id
            WHERE 1=1";
    $params = [];

    if ($me['role'] === 'customer') {
        $sql .= " AND o.customer_id = ?";
        $params[] = $me['id'];
    }

    $sql .= " ORDER BY o.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(['success' => true, 'orders' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $d = get_json_input();
    $items = $d['items'] ?? [];
    if (!is_array($items) || count($items) === 0) {
        json_response(['success' => false, 'message' => 'Your order must include at least one product.'], 400);
    }

    $customerId = ($me['role'] === 'customer') ? (int)$me['id'] : (int)($d['customer_id'] ?? $me['id']);
    $orderType  = in_array($d['order_type'] ?? 'Delivery', ['Delivery', 'Store Pickup'], true) ? $d['order_type'] : 'Delivery';
    $address    = trim($d['delivery_address'] ?? '');
    $phone      = trim($d['contact_number'] ?? ($me['contact_number'] ?? ''));
    $payMethod  = trim($d['payment_method'] ?? 'Cash on Delivery');
    $notes      = trim($d['notes'] ?? '');
    $isPos      = !empty($d['is_pos']) && in_array($me['role'], ['admin', 'staff'], true);

    if ($orderType === 'Delivery' && $address === '' && !$isPos) {
        json_response(['success' => false, 'message' => 'Delivery address is required for delivery orders.'], 400);
    }

    $deliveryFee = ($orderType === 'Delivery' && !$isPos) ? 150.00 : 0.00;
    $orderStatus = $isPos ? 'Completed' : 'Pending';
    $payStatus   = $isPos ? 'Paid' : (in_array($payMethod, ['GCash', 'Maya', 'Bank Transfer'], true) ? 'Paid' : 'Unpaid');

    $pdo->beginTransaction();
    try {
        $subtotal = 0;
        $resolvedItems = [];
        $pStmt = $pdo->prepare("SELECT id, name, price, stock_qty FROM products WHERE id = ? FOR UPDATE");

        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $qty = (int)($it['quantity'] ?? 0);
            if ($pid <= 0 || $qty <= 0) {
                throw new RuntimeException('Invalid product or quantity.');
            }
            $pStmt->execute([$pid]);
            $prod = $pStmt->fetch();
            if (!$prod) {
                throw new RuntimeException('Product not found.');
            }
            if ((int)$prod['stock_qty'] < $qty) {
                throw new RuntimeException('Insufficient stock for ' . $prod['name'] . ' (Available: ' . $prod['stock_qty'] . ').');
            }
            $line = (float)$prod['price'] * $qty;
            $subtotal += $line;
            $resolvedItems[] = [
                'product_id' => $pid,
                'name'       => $prod['name'],
                'quantity'   => $qty,
                'price'      => (float)$prod['price'],
                'line_total' => $line,
            ];
        }

        $total = $subtotal + $deliveryFee;
        $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM orders")->fetchColumn();
        $orderCode = 'ORD-' . date('Y') . '-' . str_pad((string)(1000 + $nextNum), 4, '0', STR_PAD_LEFT);

        $pdo->prepare("INSERT INTO orders (order_code, customer_id, order_type, delivery_address, contact_number, payment_method, payment_status, order_status, stock_deducted, subtotal, delivery_fee, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)")
            ->execute([$orderCode, $customerId, $orderType, $address !== '' ? $address : 'Store Pickup — ElectroHub Main Branch', $phone, $payMethod, $payStatus, $orderStatus, $subtotal, $deliveryFee, $total, $notes]);
        $orderId = (int)$pdo->lastInsertId();

        $oiStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($resolvedItems as $ri) {
            $oiStmt->execute([$orderId, $ri['product_id'], $ri['name'], $ri['quantity'], $ri['price'], $ri['line_total']]);
        }

        // Create matching Transaction record
        $txNum = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM transactions")->fetchColumn();
        $txCode = 'TXN-' . date('Y') . '-' . str_pad((string)(2000 + $txNum), 4, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO transactions (transaction_code, order_id, customer_id, recorded_by, payment_method, subtotal, total_amount, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$txCode, $orderId, $customerId, $me['id'], $payMethod, $subtotal, $total, $payStatus]);

        // Deduct stock immediately for POS or Paid orders
        if ($isPos || $payStatus === 'Paid') {
            deduct_order_stock_once($pdo, $orderId, (int)$me['id']);
        }

        $pdo->commit();
        json_response([
            'success'    => true,
            'message'    => 'Order placed successfully!',
            'order_id'   => $orderId,
            'order_code' => $orderCode,
        ], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

if ($method === 'PUT') {
    require_auth(['admin', 'staff']);
    $d = get_json_input();
    $id = (int)($d['id'] ?? 0);
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'Order ID is required.'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    if (!$order) {
        json_response(['success' => false, 'message' => 'Order not found.'], 404);
    }

    $orderStatus = $d['order_status'] ?? $order['order_status'];
    $payStatus   = $d['payment_status'] ?? $order['payment_status'];

    $pdo->beginTransaction();
    try {
        if ($orderStatus === 'Cancelled') {
            restore_order_stock_if_deducted($pdo, $id, (int)$me['id']);
        } elseif (in_array($orderStatus, ['Confirmed', 'Preparing', 'Ready for Pickup', 'Out for Delivery', 'Completed'], true)) {
            deduct_order_stock_once($pdo, $id, (int)$me['id']);
        }

        $pdo->prepare("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?")->execute([$orderStatus, $payStatus, $id]);
        $pdo->prepare("UPDATE transactions SET payment_status = ? WHERE order_id = ?")->execute([$payStatus, $id]);

        $pdo->commit();
        json_response(['success' => true, 'message' => 'Order status updated to ' . $orderStatus . '.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Failed to update order: ' . $e->getMessage()], 500);
    }
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
