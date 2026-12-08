<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $sql = "SELECT c.*, COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id
            WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (c.name LIKE ? OR c.description LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    $sql .= " GROUP BY c.id ORDER BY c.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(['success' => true, 'categories' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    require_auth(['admin']);
    $d = get_json_input();
    $name = trim($d['name'] ?? '');
    $desc = trim($d['description'] ?? '');
    $status = in_array($d['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $d['status'] : 'Active';

    if ($name === '') {
        json_response(['success' => false, 'message' => 'Category name is required.'], 400);
    }

    $dup = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $dup->execute([$name]);
    if ($dup->fetch()) {
        json_response(['success' => false, 'message' => 'Category already exists.'], 409);
    }

    $pdo->prepare("INSERT INTO categories (name, description, status) VALUES (?, ?, ?)")->execute([$name, $desc, $status]);
    json_response(['success' => true, 'message' => 'Category created successfully.'], 201);
}

if ($method === 'PUT') {
    require_auth(['admin']);
    $d = get_json_input();
    $id = (int)($d['id'] ?? 0);
    $name = trim($d['name'] ?? '');
    $desc = trim($d['description'] ?? '');
    $status = in_array($d['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $d['status'] : 'Active';

    if ($id <= 0 || $name === '') {
        json_response(['success' => false, 'message' => 'Category ID and name are required.'], 400);
    }

    $pdo->prepare("UPDATE categories SET name = ?, description = ?, status = ? WHERE id = ?")->execute([$name, $desc, $status, $id]);
    json_response(['success' => true, 'message' => 'Category updated successfully.']);
}

if ($method === 'DELETE') {
    require_auth(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'Category ID is required.'], 400);
    }

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $cnt->execute([$id]);
    if ((int)$cnt->fetchColumn() > 0) {
        json_response(['success' => false, 'message' => 'Cannot delete category that still contains products. Reassign those products first.'], 409);
    }

    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    json_response(['success' => true, 'message' => 'Category deleted successfully.']);
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
