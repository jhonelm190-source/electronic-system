<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$me = require_auth(['admin', 'staff']);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT id, user_code, full_name, username, email, contact_number, address, role, status, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            json_response(['success' => false, 'message' => 'User not found.'], 404);
        }
        $orders = $pdo->prepare("SELECT id, order_code, total_amount, order_status, payment_status, created_at FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
        $orders->execute([$id]);
        $user['orders'] = $orders->fetchAll();
        json_response(['success' => true, 'user' => $user]);
    }

    $type = $_GET['type'] ?? 'all'; // customers | staff | all
    $where = "WHERE 1=1";
    if ($type === 'customers') {
        $where .= " AND u.role = 'customer'";
    } elseif ($type === 'staff') {
        $where .= " AND u.role IN ('admin', 'staff')";
    }

    $rows = $pdo->query("
        SELECT u.id, u.user_code, u.full_name, u.username, u.email, u.contact_number, u.address, u.role, u.status, u.created_at,
               COUNT(o.id) AS total_orders,
               COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_purchases
        FROM users u
        LEFT JOIN orders o ON o.customer_id = u.id
        $where
        GROUP BY u.id
        ORDER BY u.id ASC
    ")->fetchAll();

    json_response(['success' => true, 'users' => $rows]);
}

if ($method === 'POST') {
    require_auth(['admin']);
    $d = get_json_input();
    $fullName = trim($d['full_name'] ?? '');
    $username = trim($d['username'] ?? '');
    $email    = trim($d['email'] ?? '');
    $password = $d['password'] ?? 'staff123';
    $phone    = trim($d['contact_number'] ?? '');
    $address  = trim($d['address'] ?? '');
    $role     = in_array($d['role'] ?? 'staff', ['admin', 'staff', 'customer'], true) ? $d['role'] : 'staff';
    $status   = in_array($d['status'] ?? 'Active', ['Active', 'Inactive'], true) ? $d['status'] : 'Active';

    if ($fullName === '' || $username === '' || $email === '') {
        json_response(['success' => false, 'message' => 'Full name, username, and email are required.'], 400);
    }

    $dup = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $dup->execute([$username, $email]);
    if ($dup->fetch()) {
        json_response(['success' => false, 'message' => 'Username or email already exists.'], 409);
    }

    $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM users")->fetchColumn();
    $prefix = $role === 'customer' ? 'CUST-' : 'USR-';
    $code = $prefix . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);
    $hash = password_hash($password !== '' ? $password : 'staff123', PASSWORD_DEFAULT);

    $pdo->prepare("INSERT INTO users (user_code, full_name, username, email, password_hash, contact_number, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$code, $fullName, $username, $email, $hash, $phone, $address, $role, $status]);

    json_response(['success' => true, 'message' => ucfirst($role) . ' account created successfully.'], 201);
}

if ($method === 'PUT') {
    $d = get_json_input();
    $id = (int)($d['id'] ?? 0);
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'User ID is required.'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'User not found.'], 404);
    }

    // Staff can only edit customers; Admin can edit anyone
    if ($me['role'] !== 'admin' && $existing['role'] !== 'customer') {
        json_response(['success' => false, 'message' => 'Only administrators can modify staff accounts.'], 403);
    }

    $fullName = trim($d['full_name'] ?? $existing['full_name']);
    $username = trim($d['username'] ?? $existing['username']);
    $email    = trim($d['email'] ?? $existing['email']);
    $phone    = trim($d['contact_number'] ?? $existing['contact_number']);
    $address  = trim($d['address'] ?? $existing['address']);
    $role     = ($me['role'] === 'admin' && in_array($d['role'] ?? $existing['role'], ['admin', 'staff', 'customer'], true))
                ? ($d['role'] ?? $existing['role']) : $existing['role'];
    $status   = in_array($d['status'] ?? $existing['status'], ['Active', 'Inactive'], true)
                ? ($d['status'] ?? $existing['status']) : $existing['status'];

    $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, contact_number = ?, address = ?, role = ?, status = ? WHERE id = ?")
        ->execute([$fullName, $username, $email, $phone, $address, $role, $status, $id]);

    json_response(['success' => true, 'message' => 'Account updated successfully.']);
}

if ($method === 'DELETE') {
    require_auth(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0 || $id === (int)$me['id']) {
        json_response(['success' => false, 'message' => 'Cannot delete your own active admin account.'], 400);
    }
    try {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        json_response(['success' => true, 'message' => 'User deleted successfully.']);
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'Cannot delete user with existing orders. Deactivate instead.'], 409);
    }
}

json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
