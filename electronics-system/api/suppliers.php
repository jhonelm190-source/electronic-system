<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
require_auth(['admin', 'staff']);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $sql = "SELECT s.*, COUNT(p.id) AS product_count
            FROM suppliers s
            LEFT JOIN products p ON p.supplier_id = s.id
            WHERE 1=1";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (s.company_name LIKE ? OR s.contact_person LIKE ? OR s.supplier_code LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= " GROUP BY s.id ORDER BY s.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(['success' => true, 'suppliers' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $d = get_json_input();
    $company = trim($d['company_name'] ?? '');
    $contact = trim($d['contact_person'] ?? '');
    $email   = trim($d['email'] ?? '');
    $phone   = trim($d['contact_number'] ?? '');
    $address = trim($d['address'] ?? '');
    $status  = in_array($d['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $d['status'] : 'Active';

    if ($company === '' || $contact === '') {
        json_response(['success' => false, 'message' => 'Company name and contact person are required.'], 400);
    }

    $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM suppliers")->fetchColumn();
    $code = 'SUP-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);

    $pdo->prepare("INSERT INTO suppliers (supplier_code, company_name, contact_person, email, contact_number, address, status) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([$code, $company, $contact, $email, $phone, $address, $status]);

    json_response(['success' => true, 'message' => 'Supplier added successfully.'], 201);
}

if ($method === 'PUT') {
    $d = get_json_input();
    $id      = (int)($d['id'] ?? 0);
    $company = trim($d['company_name'] ?? '');
    $contact = trim($d['contact_person'] ?? '');
    $email   = trim($d['email'] ?? '');
    $phone   = trim($d['contact_number'] ?? '');
    $address = trim($d['address'] ?? '');
    $status  = in_array($d['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $d['status'] : 'Active';

    if ($id <= 0 || $company === '' || $contact === '') {
        json_response(['success' => false, 'message' => 'Supplier ID, company name, and contact person are required.'], 400);
    }

    $pdo->prepare("UPDATE suppliers SET company_name = ?, contact_person = ?, email = ?, contact_number = ?, address = ?, status = ? WHERE id = ?")
        ->execute([$company, $contact, $email, $phone, $address, $status, $id]);

    json_response(['success' => true, 'message' => 'Supplier updated successfully.']);
}

if ($method === 'DELETE') {
    require_auth(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'Supplier ID is required.'], 400);
    }
    try {
        $pdo->prepare("DELETE FROM suppliers WHERE id = ?")->execute([$id]);
        json_response(['success' => true, 'message' => 'Supplier deleted successfully.']);
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'Cannot delete supplier with existing purchase records.'], 409);
    }
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
