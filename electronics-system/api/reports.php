<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
require_auth(['admin', 'staff']);

$type       = $_GET['type'] ?? 'sales';
$dateFrom   = trim($_GET['date_from'] ?? '');
$dateTo     = trim($_GET['date_to'] ?? '');
$categoryId = (int)($_GET['category_id'] ?? 0);

$dateWhere = '';
$params = [];
if ($dateFrom !== '') {
    $dateWhere .= " AND DATE(o.created_at) >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $dateWhere .= " AND DATE(o.created_at) <= ?";
    $params[] = $dateTo;
}

if ($type === 'sales' || $type === 'orders') {
    $stmt = $pdo->prepare("
        SELECT o.order_code, u.full_name AS customer_name, o.order_type, o.payment_method, o.payment_status, o.order_status, o.subtotal, o.delivery_fee, o.total_amount, o.created_at
        FROM orders o
        JOIN users u ON u.id = o.customer_id
        WHERE 1=1 $dateWhere
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $totalSales = 0;
    foreach ($rows as $r) {
        if ($r['order_status'] !== 'Cancelled') {
            $totalSales += (float)$r['total_amount'];
        }
    }
    json_response([
        'success' => true,
        'title'   => $type === 'sales' ? 'Sales Report' : 'Order Report',
        'summary' => ['total_records' => count($rows), 'total_sales' => $totalSales],
        'rows'    => $rows,
    ]);
}

if ($type === 'product_sales') {
    $catSql = $categoryId > 0 ? " AND p.category_id = " . $categoryId : "";
    $stmt = $pdo->prepare("
        SELECT p.product_code, p.name AS product_name, c.name AS category_name,
               COALESCE(SUM(oi.quantity), 0) AS units_sold,
               COALESCE(SUM(oi.line_total), 0) AS revenue
        FROM products p
        JOIN categories c ON c.id = p.category_id
        LEFT JOIN order_items oi ON oi.product_id = p.id
        LEFT JOIN orders o ON o.id = oi.order_id AND o.order_status != 'Cancelled' $dateWhere
        WHERE 1=1 $catSql
        GROUP BY p.id, p.product_code, p.name, c.name
        ORDER BY revenue DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $totalRev = array_sum(array_column($rows, 'revenue'));
    json_response([
        'success' => true,
        'title'   => 'Product Sales Report',
        'summary' => ['total_records' => count($rows), 'total_sales' => $totalRev],
        'rows'    => $rows,
    ]);
}

if ($type === 'inventory' || $type === 'low_stock') {
    $where = $type === 'low_stock' ? " AND p.stock_qty <= p.reorder_level" : "";
    if ($categoryId > 0) {
        $where .= " AND p.category_id = " . $categoryId;
    }
    $rows = $pdo->query("
        SELECT p.product_code, p.name AS product_name, c.name AS category_name, p.stock_qty, p.unit, p.reorder_level, p.price, (p.stock_qty * p.price) AS valuation
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE 1=1 $where
        ORDER BY p.stock_qty ASC
    ")->fetchAll();
    $val = array_sum(array_column($rows, 'valuation'));
    json_response([
        'success' => true,
        'title'   => $type === 'low_stock' ? 'Low Stock Report' : 'Inventory Valuation Report',
        'summary' => ['total_records' => count($rows), 'total_valuation' => $val],
        'rows'    => $rows,
    ]);
}

if ($type === 'customers') {
    $rows = $pdo->query("
        SELECT u.user_code, u.full_name, u.email, u.contact_number, u.status,
               COUNT(o.id) AS total_orders,
               COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON o.customer_id = u.id
        WHERE u.role = 'customer'
        GROUP BY u.id
        ORDER BY total_spent DESC
    ")->fetchAll();
    json_response([
        'success' => true,
        'title'   => 'Customer Report',
        'summary' => ['total_records' => count($rows)],
        'rows'    => $rows,
    ]);
}

if ($type === 'transactions') {
    $rows = $pdo->query("
        SELECT t.transaction_code, o.order_code, u.full_name AS customer_name, t.payment_method, t.payment_status, t.subtotal, t.total_amount, t.transaction_date
        FROM transactions t
        JOIN orders o ON o.id = t.order_id
        JOIN users u ON u.id = t.customer_id
        ORDER BY t.transaction_date DESC
    ")->fetchAll();
    $total = array_sum(array_column($rows, 'total_amount'));
    json_response([
        'success' => true,
        'title'   => 'Transaction Report',
        'summary' => ['total_records' => count($rows), 'total_sales' => $total],
        'rows'    => $rows,
    ]);
}

json_response(['success' => false, 'message' => 'Unknown report type.'], 400);
