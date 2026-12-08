<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$pdo = get_db_connection();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'me') {
    if (empty($_SESSION['user'])) {
        json_response(['success' => true, 'user' => null]);
    }
    json_response(['success' => true, 'user' => $_SESSION['user']]);
}

if ($action === 'login' && $method === 'POST') {
    $data = get_json_input();
    $login = trim($data['login'] ?? '');
    $password = $data['password'] ?? '';
    $role = trim($data['role'] ?? '');

    if ($login === '' || $password === '') {
        json_response(['success' => false, 'message' => 'Please enter both username/email and password.'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_response(['success' => false, 'message' => 'Invalid credentials. Please check your username/email and password.'], 401);
    }

    if ($role !== '' && $user['role'] !== $role) {
        json_response(['success' => false, 'message' => 'Selected role does not match this account (' . ucfirst($user['role']) . ').'], 403);
    }

    if ($user['status'] !== 'Active') {
        json_response(['success' => false, 'message' => 'This account is currently inactive. Please contact the administrator.'], 403);
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    json_response(['success' => true, 'message' => 'Login successful.', 'user' => $user]);
}

if ($action === 'register' && $method === 'POST') {
    $data = get_json_input();
    $fullName = trim($data['full_name'] ?? '');
    $username = trim($data['username'] ?? '');
    $email    = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $phone    = trim($data['contact_number'] ?? '');
    $address  = trim($data['address'] ?? '');

    if ($fullName === '' || $username === '' || $email === '' || $password === '') {
        json_response(['success' => false, 'message' => 'All required fields must be filled out.'], 400);
    }

    $dup = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $dup->execute([$username, $email]);
    if ($dup->fetch()) {
        json_response(['success' => false, 'message' => 'Username or email already exists.'], 409);
    }

    $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM users")->fetchColumn();
    $code = 'CUST-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $ins = $pdo->prepare("INSERT INTO users (user_code, full_name, username, email, password_hash, contact_number, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'customer', 'Active')");
    $ins->execute([$code, $fullName, $username, $email, $hash, $phone, $address]);

    $id = (int)$pdo->lastInsertId();
    $u = $pdo->prepare("SELECT id, user_code, full_name, username, email, contact_number, address, role, status, created_at FROM users WHERE id = ?");
    $u->execute([$id]);
    $user = $u->fetch();
    $_SESSION['user'] = $user;

    json_response(['success' => true, 'message' => 'Customer account created.', 'user' => $user], 201);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_response(['success' => true, 'message' => 'Logged out successfully.']);
}

if ($action === 'change_password' && $method === 'POST') {
    $me = require_auth();
    $data = get_json_input();
    $current = $data['current_password'] ?? '';
    $newPass = $data['new_password'] ?? '';

    if (strlen($newPass) < 6) {
        json_response(['success' => false, 'message' => 'New password must be at least 6 characters.'], 400);
    }

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$me['id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        json_response(['success' => false, 'message' => 'Current password is incorrect.'], 400);
    }

    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([password_hash($newPass, PASSWORD_DEFAULT), $me['id']]);
    json_response(['success' => true, 'message' => 'Password updated successfully.']);
}

json_response(['success' => false, 'message' => 'Invalid auth action.'], 400);
