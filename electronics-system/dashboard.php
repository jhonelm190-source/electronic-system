<?php
require_once __DIR__ . '/config/db.php';
get_db_connection();

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['user']['role'] === 'customer') {
    header('Location: index.php');
    exit;
}
$user = $_SESSION['user'];
$isAdmin = ($user['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ElectroHub — <?= $isAdmin ? 'Admin' : 'Staff' ?> Management Portal</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="app-shell">
    <!-- Fixed Left Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-header">
        <div id="sidebarLogo"></div>
        <div>
          <div class="sidebar-brand-title">ElectroHub</div>
          <div class="sidebar-role-tag"><?= $isAdmin ? 'ADMIN PANEL' : 'STAFF PANEL' ?></div>
        </div>
      </div>

      <nav class="sidebar-nav" id="sidebarNav">
        <button class="nav-item active" data-page="dashboard">Dashboard</button>
        <button class="nav-item" data-page="products">Products</button>
        <button class="nav-item" data-page="categories">Categories</button>
        <button class="nav-item" data-page="inventory">Inventory</button>
        <button class="nav-item" data-page="suppliers">Suppliers</button>
        <button class="nav-item" data-page="purchases">Purchases</button>
        <button class="nav-item" data-page="orders">Orders</button>
        <button class="nav-item" data-page="transactions">Sales &amp; Transactions</button>
        <button class="nav-item" data-page="customers">Customers</button>
        <button class="nav-item" data-page="reports">Reports</button>
        <?php if ($isAdmin): ?>
          <button class="nav-item" data-page="users">User Management</button>
          <button class="nav-item" data-page="settings">Settings</button>
        <?php endif; ?>
        <a href="index.php" class="nav-item">Customer Shopfront &nearr;</a>
        <button class="nav-item logout-btn" onclick="openLogoutModal()">Logout</button>
      </nav>
    </aside>

    <!-- Main Workspace -->
    <div class="main-area">
      <header class="topbar">
        <h1 class="topbar-title" id="pageTitle">Dashboard</h1>
        <div class="topbar-right">
          <button class="btn btn-primary btn-sm no-print" onclick="openPosModal()">+ Record POS Sale</button>
          <div class="user-pill">
            <span class="user-avatar"><?= htmlspecialchars(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
            <span><?= htmlspecialchars($user['full_name']) ?> (<?= ucfirst($user['role']) ?>)</span>
          </div>
        </div>
      </header>

      <main class="page-content" id="pageContent">
        <div class="card">Loading ElectroHub workspace...</div>
      </main>
    </div>
  </div>

  <!-- Generic Reusable Modal -->
  <div class="modal-backdrop" id="appModal">
    <div class="modal" id="appModalDialog">
      <div class="modal-header">
        <h3 class="modal-title" id="appModalTitle">Modal</h3>
        <button class="modal-close" onclick="closeAppModal()">&times;</button>
      </div>
      <div class="modal-body" id="appModalBody"></div>
      <div class="modal-footer" id="appModalFooter"></div>
    </div>
  </div>

  <!-- Logout Confirm Modal -->
  <div class="modal-backdrop" id="logoutModal">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 class="modal-title">Confirm Logout</h3>
        <button class="modal-close" onclick="document.getElementById('logoutModal').classList.remove('open')">&times;</button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to log out of your ElectroHub account?</p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline" onclick="document.getElementById('logoutModal').classList.remove('open')">Cancel</button>
        <button class="btn btn-danger" onclick="confirmLogout()">Logout</button>
      </div>
    </div>
  </div>

  <script>
    const CURRENT_USER = <?= json_encode($user) ?>;
    const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
  </script>
  <script src="assets/js/icons.js"></script>
  <script src="assets/js/dashboard.js"></script>
</body>
</html>
