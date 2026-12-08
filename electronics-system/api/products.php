<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search   = trim($_GET['search'] ?? '');
    $category = $_GET['category_id'] ?? '';
    $stock    = $_GET['stock_status'] ?? '';

    $sql = "SELECT p.*, c.name AS category_name, s.company_name AS supplier_name
            FROM products p
            JOIN categories c ON c.id = p.category_id
            LEFT JOIN suppliers s ON s.id = p.supplier_id
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (p.name LIKE ? OR p.product_code LIKE ? OR p.description LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($category !== '') {
        $sql .= " AND p.category_id = ?";
        $params[] = (int)$category;
    }

    $sql .= " ORDER BY p.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $result = [];
    foreach ($rows as $row) {
        $qty = (int)$row['stock_qty'];
        $reorder = (int)$row['reorder_level'];
        if ($qty <= 0) {
            $row['stock_status'] = 'Out of Stock';
        } elseif ($qty <= $reorder) {
            $row['stock_status'] = 'Low Stock';
        } else {
            $row['stock_status'] = 'In Stock';
        }

        if ($stock !== '' && $row['stock_status'] !== $stock) {
            continue;
        }
        $result[] = $row;
    }

    json_response(['success' => true, 'products' => $result]);
}

if ($method === 'POST') {
    $me = require_auth(['admin', 'staff']);
    $d = get_json_input();

    $code        = trim($d['product_code'] ?? '');
    $name        = trim($d['name'] ?? '');
    $categoryId  = (int)($d['category_id'] ?? 0);
    $supplierId  = !empty($d['supplier_id']) ? (int)$d['supplier_id'] : null;
    $description = trim($d['description'] ?? '');
    $unit        = trim($d['unit'] ?? 'unit');
    $price       = (float)($d['price'] ?? 0);
    $stockQty    = (int)($d['stock_qty'] ?? 0);
    $reorder     = (int)($d['reorder_level'] ?? 5);
    $warranty    = (int)($d['warranty_months'] ?? 12);
    $batch       = trim($d['serial_batch'] ?? '');
    $imageKey    = trim($d['image_key'] ?? 'laptop');
    $status      = in_array($d['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $d['status'] : 'Active';

    if ($name === '' || $categoryId <= 0 || $price <= 0) {
        json_response(['success' => false, 'message' => 'Product name, category, and valid price are required.'], 400);
    }

    if ($code === '') {
        $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM products")->fetchColumn();
        $code = 'EL-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);
    }

    $dup = $pdo->prepare("SELECT id FROM products WHERE product_code = ?");
    $dup->execute([$code]);
    if ($dup->fetch()) {
        json_response(['success' => false, 'message' => 'Product ID/Code already exists.'], 409);
    }

    $ins = $pdo->prepare("INSERT INTO products (product_code, name, category_id, supplier_id, description, unit, price, stock_qty, reorder_level, warranty_months, serial_batch, image_key, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([$code, $name, $categoryId, $supplierId, $description, $unit, $price, $stockQty, $reorder, $warranty, $batch, $imageKey, $status]);

    $newId = (int)$pdo->lastInsertId();
    if ($stockQty > 0) {
        $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, 'Stock In', ?, 0, ?, ?, 'Initial product stock', ?)")
            ->execute([$newId, $stockQty, $stockQty, $code, $me['id']]);
    }

    json_response(['success' => true, 'message' => 'Electronics product added successfully.', 'id' => $newId], 201);
}

if ($method === 'PUT') {
    $me = require_auth(['admin', 'staff']);
    $d = get_json_input();
    $id = (int)($d['id'] ?? 0);
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'Product ID is required.'], 400);
    }

    $curr = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $curr->execute([$id]);
    $existing = $curr->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'Product not found.'], 404);
    }

    $name        = trim($d['name'] ?? $existing['name']);
    $code        = trim($d['product_code'] ?? $existing['product_code']);
    $categoryId  = (int)($d['category_id'] ?? $existing['category_id']);
    $supplierId  = array_key_exists('supplier_id', $d) ? (!empty($d['supplier_id']) ? (int)$d['supplier_id'] : null) : $existing['supplier_id'];
    $description = trim($d['description'] ?? $existing['description']);
    $unit        = trim($d['unit'] ?? $existing['unit']);
    $price       = (float)($d['price'] ?? $existing['price']);
    $stockQty    = isset($d['stock_qty']) ? (int)$d['stock_qty'] : (int)$existing['stock_qty'];
    $reorder     = isset($d['reorder_level']) ? (int)$d['reorder_level'] : (int)$existing['reorder_level'];
    $warranty    = isset($d['warranty_months']) ? (int)$d['warranty_months'] : (int)$existing['warranty_months'];
    $batch       = trim($d['serial_batch'] ?? $existing['serial_batch']);
    $imageKey    = trim($d['image_key'] ?? $existing['image_key']);
    $status      = in_array($d['status'] ?? $existing['status'], ['Active', 'Inactive'], true) ? ($d['status'] ?? $existing['status']) : 'Active';

    $upd = $pdo->prepare("UPDATE products SET product_code = ?, name = ?, category_id = ?, supplier_id = ?, description = ?, unit = ?, price = ?, stock_qty = ?, reorder_level = ?, warranty_months = ?, serial_batch = ?, image_key = ?, status = ? WHERE id = ?");
    $upd->execute([$code, $name, $categoryId, $supplierId, $description, $unit, $price, $stockQty, $reorder, $warranty, $batch, $imageKey, $status, $id]);

    $prevQty = (int)$existing['stock_qty'];
    if ($stockQty !== $prevQty) {
        $diff = abs($stockQty - $prevQty);
        $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by) VALUES (?, 'Adjustment', ?, ?, ?, ?, 'Product stock updated via Edit Product', ?)")
            ->execute([$id, $diff, $prevQty, $stockQty, $code, $me['id']]);
    }

    json_response(['success' => true, 'message' => 'Product updated successfully.']);
}

if ($method === 'DELETE') {
    require_auth(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'Product ID is required.'], 400);
    }

    try {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        json_response(['success' => true, 'message' => 'Product deleted successfully.']);
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'Cannot delete product referenced by existing orders or purchases.'], 409);
    }
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
