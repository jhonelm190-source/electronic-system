<?php
require_once __DIR__ . '/config/db.php';
get_db_connection();

if (!empty($_SESSION['user'])) {
    if ($_SESSION['user']['role'] === 'customer') {
        header('Location: index.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — ElectroHub Electronics Management System</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .futuristic-body {
      min-height: 100vh;
      background: radial-gradient(circle at 15% 20%, #0f295c 0%, #060b19 45%, #02040a 100%);
      color: #f8fafc;
      position: relative;
      overflow-x: hidden;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    }

    /* Subtle Tech Grid Overlay */
    .tech-grid {
      position: fixed;
      inset: 0;
      background-image:
        linear-gradient(rgba(56, 189, 248, 0.045) 1px, transparent 1px),
        linear-gradient(90deg, rgba(56, 189, 248, 0.045) 1px, transparent 1px);
      background-size: 46px 46px;
      pointer-events: none;
      z-index: 0;
    }

    /* Glowing Ambient Orbs */
    .glow-orb {
      position: fixed;
      border-radius: 50%;
      filter: blur(90px);
      pointer-events: none;
      z-index: 0;
      animation: pulseGlow 8s ease-in-out infinite alternate;
    }
    .orb-1 { width: 420px; height: 420px; background: rgba(37, 99, 235, 0.35); top: -110px; left: -90px; }
    .orb-2 { width: 380px; height: 380px; background: rgba(6, 182, 212, 0.25); bottom: -100px; right: 25%; animation-delay: 2s; }
    .orb-3 { width: 300px; height: 300px; background: rgba(59, 130, 246, 0.22); top: 15%; right: -80px; animation-delay: 4s; }

    @keyframes pulseGlow {
      0% { transform: scale(1) translate(0, 0); opacity: 0.75; }
      100% { transform: scale(1.12) translate(16px, -14px); opacity: 1; }
    }
    @keyframes floatCard {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-7px); }
    }
    @keyframes fadeSlideUp {
      from { opacity: 0; transform: translateY(18px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .futuristic-shell {
      position: relative;
      z-index: 1;
      min-height: 100vh;
      display: grid;
      grid-template-columns: 1.15fr 0.95fr;
      max-width: 1480px;
      margin: 0 auto;
    }

    /* Left Showcase */
    .f-left {
      padding: 48px 56px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      animation: fadeSlideUp 0.7s ease-out;
    }
    .f-brand { display: flex; align-items: center; gap: 14px; }
    .f-logo-ring {
      width: 48px; height: 48px; border-radius: 14px;
      background: linear-gradient(135deg, #2563eb, #06b6d4);
      display: flex; align-items: center; justify-content: center;
      box-shadow: 0 0 24px rgba(6, 182, 212, 0.5);
    }
    .f-brand-name {
      font-size: 26px; font-weight: 800; letter-spacing: 0.5px;
      background: linear-gradient(90deg, #ffffff, #67e8f9);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .f-badge {
      display: inline-flex; align-items: center; gap: 8px;
      margin-top: 28px; padding: 7px 15px; border-radius: 999px;
      background: rgba(6, 182, 212, 0.12);
      border: 1px solid rgba(34, 211, 238, 0.35);
      color: #67e8f9; font-size: 11.5px; font-weight: 700; letter-spacing: 1.2px;
      box-shadow: 0 0 18px rgba(6, 182, 212, 0.15);
    }
    .f-badge-dot {
      width: 7px; height: 7px; border-radius: 50%; background: #22d3ee;
      box-shadow: 0 0 8px #22d3ee;
    }
    .f-title {
      font-size: 50px; font-weight: 800; line-height: 1.1; margin-top: 18px;
      letter-spacing: -0.5px;
    }
    .f-title span {
      background: linear-gradient(90deg, #38bdf8, #22d3ee, #60a5fa);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .f-desc {
      margin-top: 14px; font-size: 16px; color: #94a3b8; max-width: 500px; line-height: 1.6;
    }

    /* Electronics Visual Showcase Cards */
    .gadget-showcase {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      margin-top: 30px;
      max-width: 560px;
    }
    .gadget-card {
      background: rgba(15, 23, 42, 0.58);
      backdrop-filter: blur(14px);
      border: 1px solid rgba(56, 189, 248, 0.22);
      border-radius: 16px;
      padding: 10px;
      transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
      animation: floatCard 6s ease-in-out infinite;
    }
    .gadget-card:nth-child(2) { animation-delay: 1.2s; }
    .gadget-card:nth-child(3) { animation-delay: 2.4s; }
    .gadget-card:hover {
      transform: translateY(-6px) scale(1.02);
      border-color: rgba(34, 211, 238, 0.65);
      box-shadow: 0 12px 28px rgba(6, 182, 212, 0.22);
    }
    .gadget-img-wrap {
      height: 92px; border-radius: 10px; overflow: hidden;
      background: #0b132b; margin-bottom: 8px; position: relative;
    }
    .gadget-img-wrap img { width: 100%; height: 100%; object-fit: cover; opacity: 0.92; }
    .gadget-label {
      font-size: 12px; font-weight: 700; color: #e2e8f0;
      display: flex; align-items: center; justify-content: space-between;
    }
    .gadget-sub { font-size: 10.5px; color: #38bdf8; margin-top: 2px; }

    .f-cats { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
    .f-cat-pill {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 8px 14px; border-radius: 999px;
      background: rgba(30, 58, 138, 0.35);
      border: 1px solid rgba(96, 165, 250, 0.28);
      font-size: 12.5px; font-weight: 600; color: #dbeafe;
    }
    .f-footer {
      font-size: 13px; color: #64748b; letter-spacing: 0.4px; margin-top: 28px;
    }

    /* Right Glassmorphism Login Card */
    .f-right {
      display: flex; align-items: center; justify-content: center; padding: 36px 44px;
      animation: fadeSlideUp 0.85s ease-out;
    }
    .glass-card {
      width: 100%; max-width: 445px;
      background: rgba(15, 23, 42, 0.68);
      backdrop-filter: blur(22px);
      -webkit-backdrop-filter: blur(22px);
      border: 1px solid rgba(56, 189, 248, 0.28);
      border-radius: 22px;
      padding: 38px 36px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55), 0 0 40px rgba(37, 99, 235, 0.16);
    }
    .glass-card h2 {
      font-size: 27px; font-weight: 800; color: #ffffff; letter-spacing: -0.3px;
    }
    .glass-card .subtitle { color: #94a3b8; font-size: 14px; margin-top: 5px; margin-bottom: 24px; }

    /* Role Selector */
    .f-role-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 9px; margin-bottom: 20px; }
    .f-role-btn {
      display: flex; flex-direction: column; align-items: center; gap: 5px;
      padding: 11px 8px; border-radius: 12px;
      border: 1px solid rgba(148, 163, 184, 0.22);
      background: rgba(15, 23, 42, 0.55);
      color: #94a3b8; font-size: 12.5px; font-weight: 700;
      transition: all 0.2s ease;
    }
    .f-role-btn:hover { border-color: rgba(56, 189, 248, 0.5); color: #e2e8f0; }
    .f-role-btn.active {
      background: linear-gradient(135deg, rgba(37, 99, 235, 0.35), rgba(6, 182, 212, 0.25));
      border-color: #22d3ee;
      color: #ffffff;
      box-shadow: 0 0 18px rgba(6, 182, 212, 0.28);
    }

    /* Inputs */
    .f-label { display: block; font-size: 12.5px; font-weight: 600; color: #cbd5e1; margin-bottom: 7px; }
    .f-input-wrap { position: relative; display: flex; align-items: center; }
    .f-input-icon {
      position: absolute; left: 13px; color: #38bdf8; display: flex; pointer-events: none;
    }
    .f-input {
      width: 100%; padding: 12px 14px 12px 40px;
      border-radius: 11px;
      border: 1px solid rgba(148, 163, 184, 0.24);
      background: rgba(2, 6, 23, 0.65);
      color: #f8fafc; font-size: 14px;
      transition: border-color 0.2s, box-shadow 0.2s;
    }
    .f-input::placeholder { color: #64748b; }
    .f-input:focus {
      outline: none; border-color: #22d3ee;
      box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.18);
    }
    .f-toggle-btn {
      position: absolute; right: 12px; background: none; border: none;
      color: #38bdf8; font-size: 12.5px; font-weight: 700;
    }

    .f-login-btn {
      width: 100%; margin-top: 8px; padding: 13px 18px; border: none; border-radius: 12px;
      background: linear-gradient(90deg, #2563eb 0%, #06b6d4 100%);
      color: #ffffff; font-size: 14.5px; font-weight: 800; letter-spacing: 0.8px;
      box-shadow: 0 10px 26px rgba(37, 99, 235, 0.45);
      transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .f-login-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 14px 32px rgba(6, 182, 212, 0.5);
    }

    .f-links {
      margin-top: 18px; text-align: center; font-size: 13px; color: #94a3b8;
    }
    .f-links button, .f-links a {
      background: none; border: none; color: #38bdf8; font-weight: 700; cursor: pointer;
    }
    .f-links button:hover, .f-links a:hover { color: #67e8f9; text-decoration: underline; }

    .f-error {
      padding: 10px 13px; border-radius: 10px; margin-bottom: 16px;
      background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(248, 113, 113, 0.45);
      color: #fecaca; font-size: 13px; font-weight: 600;
    }

    /* Dark Glass Register Modal */
    .modal-backdrop .modal.glass-modal {
      background: #0f172a; color: #f8fafc; border: 1px solid rgba(56, 189, 248, 0.3);
    }
    .glass-modal .modal-header { border-bottom-color: rgba(148, 163, 184, 0.18); }
    .glass-modal .modal-footer { background: #0b1120; border-top-color: rgba(148, 163, 184, 0.18); }
    .glass-modal .form-label { color: #cbd5e1; }
    .glass-modal .form-control {
      background: #020617; border-color: rgba(148, 163, 184, 0.25); color: #f8fafc;
    }

    @media (max-width: 980px) {
      .futuristic-shell { grid-template-columns: 1fr; }
      .f-left { padding: 36px 28px 10px; }
      .f-title { font-size: 36px; }
      .gadget-showcase { display: none; }
      .f-right { padding: 24px 20px 44px; }
    }
  </style>
</head>
<body class="futuristic-body">
  <div class="tech-grid"></div>
  <div class="glow-orb orb-1"></div>
  <div class="glow-orb orb-2"></div>
  <div class="glow-orb orb-3"></div>

  <div class="futuristic-shell">
    <!-- Left Branding & Electronics Showcase -->
    <div class="f-left">
      <div>
        <div class="f-brand">
          <div class="f-logo-ring" id="brandLogo"></div>
          <span class="f-brand-name">ElectroHub</span>
        </div>

        <div class="f-badge">
          <span class="f-badge-dot"></span>
          ELECTRONICS BUSINESS MANAGEMENT SYSTEM
        </div>

        <h1 class="f-title">Smarter <span>Electronics</span> Business.</h1>
        <p class="f-desc">
          Manage your laptops, smartphones, computer hardware, inventory, suppliers, customer orders, and real-time sales in one futuristic workspace.
        </p>

        <!-- Floating Electronics Visuals -->
        <div class="gadget-showcase">
          <div class="gadget-card">
            <div class="gadget-img-wrap">
              <img src="assets/images/products/laptop.jpg" alt="Laptops">
            </div>
            <div class="gadget-label"><span>Laptops &amp; PCs</span></div>
            <div class="gadget-sub">Workstation &amp; Pro</div>
          </div>
          <div class="gadget-card">
            <div class="gadget-img-wrap">
              <img src="assets/images/products/smartphone.jpg" alt="Smartphones">
            </div>
            <div class="gadget-label"><span>Smartphones</span></div>
            <div class="gadget-sub">5G Flagship Devices</div>
          </div>
          <div class="gadget-card">
            <div class="gadget-img-wrap">
              <img src="assets/images/products/headphones.jpg" alt="Audio &amp; Gadgets">
            </div>
            <div class="gadget-label"><span>Audio &amp; Gear</span></div>
            <div class="gadget-sub">Peripherals &amp; Tech</div>
          </div>
        </div>

        <div class="f-cats">
          <span class="f-cat-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="2" y1="20" x2="22" y2="20"/></svg>
            Computing &amp; Laptops
          </span>
          <span class="f-cat-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
            Mobile &amp; Audio
          </span>
          <span class="f-cat-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M8 14h8"/></svg>
            Peripherals &amp; Accessories
          </span>
        </div>
      </div>

      <div class="f-footer">
        Quality Electronics Products &middot; Reliable Inventory &middot; Smart Ordering
      </div>
    </div>

    <!-- Right Glassmorphism Sign-in Card -->
    <div class="f-right">
      <div class="glass-card">
        <h2>Welcome Back</h2>
        <p class="subtitle">Sign in to access your ElectroHub account.</p>

        <div id="loginError" class="f-error" style="display:none;"></div>

        <form id="loginForm">
          <div class="form-group">
            <label class="f-label">Select Role</label>
            <div class="f-role-grid">
              <button type="button" class="f-role-btn active" data-role="admin">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Admin
              </button>
              <button type="button" class="f-role-btn" data-role="staff">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Staff
              </button>
              <button type="button" class="f-role-btn" data-role="customer">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                Customer
              </button>
            </div>
          </div>

          <div class="form-group">
            <label class="f-label" for="loginInput">Username or Email</label>
            <div class="f-input-wrap">
              <span class="f-input-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              </span>
              <input type="text" id="loginInput" class="f-input" placeholder="e.g. admin@electrohub.ph" required>
            </div>
          </div>

          <div class="form-group">
            <label class="f-label" for="passwordInput">Password</label>
            <div class="f-input-wrap">
              <span class="f-input-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              </span>
              <input type="password" id="passwordInput" class="f-input" style="padding-right:62px;" placeholder="Enter your password" required>
              <button type="button" id="togglePasswordBtn" class="f-toggle-btn">Show</button>
            </div>
          </div>

          <button type="submit" class="f-login-btn" id="loginSubmitBtn">SIGN IN TO ELECTROHUB</button>
        </form>

        <div class="f-links">
          New customer? <button type="button" onclick="openRegisterModal()">Create Customer Account</button>
          &nbsp;&middot;&nbsp; <a href="index.php">Browse Shop</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Register Modal -->
  <div class="modal-backdrop" id="registerModal">
    <div class="modal glass-modal">
      <div class="modal-header">
        <h3 class="modal-title">Create Customer Account</h3>
        <button class="modal-close" onclick="closeRegisterModal()">&times;</button>
      </div>
      <form id="registerForm">
        <div class="modal-body">
          <div id="regError" class="f-error" style="display:none;"></div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">Full Name *</label>
              <input type="text" id="regName" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Username *</label>
              <input type="text" id="regUser" class="form-control" required>
            </div>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">Email Address *</label>
              <input type="email" id="regEmail" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Contact Number</label>
              <input type="text" id="regPhone" class="form-control" placeholder="0917-000-0000">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Delivery Address</label>
            <input type="text" id="regAddress" class="form-control" placeholder="Street, Barangay, City">
          </div>
          <div class="form-group">
            <label class="form-label">Password *</label>
            <input type="password" id="regPass" class="form-control" minlength="6" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeRegisterModal()">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Account</button>
        </div>
      </form>
    </div>
  </div>

  <script src="assets/js/icons.js"></script>
  <script>
    document.getElementById('brandLogo').innerHTML = `
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
      </svg>`;

    let selectedRole = 'admin';

    document.querySelectorAll('.f-role-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.f-role-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        selectedRole = btn.dataset.role;
      });
    });

    document.getElementById('togglePasswordBtn').addEventListener('click', function () {
      const pwd = document.getElementById('passwordInput');
      if (pwd.type === 'password') {
        pwd.type = 'text';
        this.textContent = 'Hide';
      } else {
        pwd.type = 'password';
        this.textContent = 'Show';
      }
    });

    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('loginError');
      errBox.style.display = 'none';

      const login = document.getElementById('loginInput').value.trim();
      const password = document.getElementById('passwordInput').value;
      if (!login || !password) {
        errBox.textContent = 'Please fill in both username/email and password.';
        errBox.style.display = 'block';
        return;
      }

      try {
        const res = await fetch('api/auth.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ login, password, role: selectedRole })
        });
        const data = await res.json();
        if (!data.success) {
          errBox.textContent = data.message || 'Login failed.';
          errBox.style.display = 'block';
          return;
        }
        window.location.href = data.user.role === 'customer' ? 'index.php' : 'dashboard.php';
      } catch (err) {
        errBox.textContent = 'Server error. Ensure Apache & MySQL are running in XAMPP.';
        errBox.style.display = 'block';
      }
    });

    function openRegisterModal() { document.getElementById('registerModal').classList.add('open'); }
    function closeRegisterModal() { document.getElementById('registerModal').classList.remove('open'); }

    document.getElementById('registerForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('regError');
      errBox.style.display = 'none';
      const payload = {
        full_name: document.getElementById('regName').value.trim(),
        username: document.getElementById('regUser').value.trim(),
        email: document.getElementById('regEmail').value.trim(),
        contact_number: document.getElementById('regPhone').value.trim(),
        address: document.getElementById('regAddress').value.trim(),
        password: document.getElementById('regPass').value
      };
      const res = await fetch('api/auth.php?action=register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!data.success) {
        errBox.textContent = data.message;
        errBox.style.display = 'block';
        return;
      }
      window.location.href = 'index.php';
    });
  </script>
</body>
</html>
