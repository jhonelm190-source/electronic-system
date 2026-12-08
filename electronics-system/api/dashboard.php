<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$me = require_auth(['admin', 'staff']);

$range = $_GET['range'] ?? 'month';
$dateFilterSql = '';
if ($range === 'today') {
    $dateFilterSql = " AND DATE(created_at) = CURDATE()";
} elseif ($range === 'week') {
    $dateFilterSql = " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($range === 'month') {
    $dateFilterSql = " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$totalProducts  = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalOrders    = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE 1=1 $dateFilterSql")->fetchColumn();
$totalSales     = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status != 'Cancelled' $dateFilterSql")->fetchColumn();
$totalInventory = (int)$pdo->query("SELECT COALESCE(SUM(stock_qty), 0) FROM products")->fetchColumn();
$lowStockCount  = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock_qty <= reorder_level")->fetchColumn();

// Daily sales trend (last 7 days)
$salesTrend = $pdo->query("
    SELECT DATE(created_at) AS day, COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS orders_count
    FROM orders
    WHERE order_status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
")->fetchAll();

// Inventory distribution by category
$invByCategory = $pdo->query("
    SELECT c.name AS category_name, COALESCE(SUM(p.stock_qty), 0) AS total_units, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.id ASC
")->fetchAll();

// Best-selling products
$bestSelling = $pdo->query("
    SELECT oi.product_id, oi.product_name, SUM(oi.quantity) AS total_sold, SUM(oi.line_total) AS total_revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.order_status != 'Cancelled'
    GROUP BY oi.product_id, oi.product_name
    ORDER BY total_sold DESC
    LIMIT 5
")->fetchAll();

// Recent orders
$recentOrders = $pdo->query("
    SELECT o.id, o.order_code, u.full_name AS customer_name, o.total_amount, o.order_status, o.payment_status, o.created_at
    FROM orders o
    JOIN users u ON u.id = o.customer_id
    ORDER BY o.created_at DESC
    LIMIT 6
")->fetchAll();

// Low-stock alerts
$lowStockItems = $pdo->query("
    SELECT p.id, p.product_code, p.name, c.name AS category_name, p.stock_qty, p.reorder_level, p.unit
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.stock_qty <= p.reorder_level
    ORDER BY p.stock_qty ASC
    LIMIT 8
")->fetchAll();

json_response([
    'success' => true,
    'summary' => [
        'total_products'  => $totalProducts,
        'total_customers' => $totalCustomers,
        'total_orders'    => $totalOrders,
        'total_sales'     => $totalSales,
        'total_inventory' => $totalInventory,
        'low_stock_count' => $lowStockCount,
    ],
    'sales_trend'     => $salesTrend,
    'inv_by_category' => $invByCategory,
    'best_selling'    => $bestSelling,
    'recent_orders'   => $recentOrders,
    'low_stock_items' => $lowStockItems,
]);
