<?php
require_once __DIR__ . '/config/db.php';
get_db_connection();
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ElectroHub — Electronics Store &amp; Online Ordering</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="store-header">
    <div class="store-header-inner">
      <div style="display:flex;align-items:center;gap:10px;">
        <div id="storeLogo"></div>
        <div>
          <div style="font-size:18px;font-weight:800;color:var(--maroon);line-height:1;">ElectroHub</div>
          <div style="font-size:10.5px;font-weight:700;color:var(--text-muted);">ELECTRONICS SHOP</div>
        </div>
      </div>

      <nav class="store-nav">
        <button class="store-nav-btn active" onclick="showStoreSection('home', this)">Home</button>
        <button class="store-nav-btn" onclick="showStoreSection('products', this)">Shop Products</button>
        <button class="store-nav-btn" onclick="showStoreSection('orders', this)">My Orders</button>
        <button class="store-nav-btn" onclick="openCartModal()">
          Cart (<span id="cartBadge">0</span>)
        </button>
        <?php if ($user): ?>
          <?php if ($user['role'] !== 'customer'): ?>
            <a href="dashboard.php" class="btn btn-outline btn-sm">Admin/Staff Panel</a>
          <?php endif; ?>
          <span class="user-pill">
            <span class="user-avatar"><?= htmlspecialchars(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
            <?= htmlspecialchars($user['full_name']) ?>
          </span>
          <button class="btn btn-outline btn-sm" onclick="openLogoutModal()">Logout</button>
        <?php else: ?>
          <a href="login.php" class="btn btn-primary btn-sm">Sign In</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="store-container">
    <!-- Home + Shop Section -->
    <div id="sectionHome">
      <section class="store-hero" id="heroBanner">
        <div>
          <span class="badge" style="background:rgba(255,255,255,0.18);color:#fff;margin-bottom:12px;">OFFICIAL ELECTRONICS STORE</span>
          <h1>Quality Electronics for Every Workspace.</h1>
          <p>Shop laptops, smartphones, desktop computers, monitors, printers, audio gear, and essential accessories from ElectroHub.</p>
          <div style="margin-top:22px;display:flex;gap:12px;flex-wrap:wrap;">
            <button class="btn" style="background:#fff;color:var(--maroon);" onclick="scrollToProducts()">Shop Now</button>
            <button class="btn" style="background:rgba(255,255,255,0.16);color:#fff;border:1px solid rgba(255,255,255,0.35);" onclick="openCartModal()">View Cart</button>
          </div>
        </div>
      </section>

      <div class="cat-banners" id="categoryBanners"></div>

      <div class="toolbar" id="productsAnchor">
        <h2 style="font-size:22px;font-weight:800;">Electronics Catalog</h2>
        <div class="toolbar-filters">
          <input type="text" id="storeSearch" class="form-control search-input" placeholder="Search smartphones, laptops, mice...">
          <select id="storeCatFilter" class="form-control" style="width:auto;">
            <option value="">All Categories</option>
          </select>
        </div>
      </div>

      <div class="product-grid" id="storeProductGrid"></div>
    </div>

    <!-- My Orders Section -->
    <div id="sectionOrders" style="display:none;">
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">My Order History</h2>
          <button class="btn btn-outline btn-sm" onclick="loadMyOrders()">Refresh</button>
        </div>
        <div id="myOrdersBody"></div>
      </div>
    </div>
  </main>

  <!-- Cart Modal -->
  <div class="modal-backdrop" id="cartModal">
    <div class="modal modal-lg">
      <div class="modal-header">
        <h3 class="modal-title">Shopping Cart</h3>
        <button class="modal-close" onclick="closeModal('cartModal')">&times;</button>
      </div>
      <div class="modal-body" id="cartModalBody"></div>
      <div class="modal-footer" id="cartModalFooter"></div>
    </div>
  </div>

  <!-- Checkout Modal -->
  <div class="modal-backdrop" id="checkoutModal">
    <div class="modal modal-lg">
      <div class="modal-header">
        <h3 class="modal-title">Checkout &amp; Order Placement</h3>
        <button class="modal-close" onclick="closeModal('checkoutModal')">&times;</button>
      </div>
      <form id="checkoutForm">
        <div class="modal-body">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">Full Name *</label>
              <input type="text" id="chkName" class="form-control" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Contact Number *</label>
              <input type="text" id="chkPhone" class="form-control" value="<?= htmlspecialchars($user['contact_number'] ?? '') ?>" required>
            </div>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">Order Option *</label>
              <select id="chkOrderType" class="form-control" onchange="renderCheckoutSummary()">
                <option value="Delivery">Delivery (₱150.00 fee)</option>
                <option value="Store Pickup">Store Pickup (Free)</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Payment Method *</label>
              <select id="chkPayMethod" class="form-control">
                <option value="Cash on Delivery">Cash on Delivery</option>
                <option value="Cash on Pickup">Cash on Pickup</option>
                <option value="GCash">GCash</option>
                <option value="Maya">Maya</option>
                <option value="Bank Transfer">Bank Transfer</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Delivery Address</label>
            <input type="text" id="chkAddress" class="form-control" value="<?= htmlspecialchars($user['address'] ?? '') ?>" placeholder="House/Unit, Street, Barangay, City">
          </div>
          <div id="checkoutSummaryBox" class="card" style="background:var(--bg-cream);"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" onclick="closeModal('checkoutModal');openCartModal();">Back to Cart</button>
          <button type="submit" class="btn btn-primary" id="placeOrderBtn">Place Order</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Order Details Modal -->
  <div class="modal-backdrop" id="orderDetailModal">
    <div class="modal modal-lg">
      <div class="modal-header">
        <h3 class="modal-title">Order Details</h3>
        <button class="modal-close" onclick="closeModal('orderDetailModal')">&times;</button>
      </div>
      <div class="modal-body" id="orderDetailBody"></div>
    </div>
  </div>

  <!-- Logout Confirm Modal -->
  <div class="modal-backdrop" id="logoutModal">
    <div class="modal modal-sm">
      <div class="modal-header">
        <h3 class="modal-title">Confirm Logout</h3>
        <button class="modal-close" onclick="closeModal('logoutModal')">&times;</button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to log out of your ElectroHub account?</p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline" onclick="closeModal('logoutModal')">Cancel</button>
        <button class="btn btn-danger" onclick="confirmLogout()">Logout</button>
      </div>
    </div>
  </div>

  <script src="assets/js/icons.js"></script>
  <script>
    const CURRENT_USER = <?= json_encode($user) ?>;
    document.getElementById('storeLogo').innerHTML = ELECTRO_ICONS.logo(36, false);

    let storeProducts = [];
    let storeCategories = [];
    let cart = JSON.parse(localStorage.getItem('electrohub_cart') || '[]');
    let activeCatId = '';

    function saveCart() {
      localStorage.setItem('electrohub_cart', JSON.stringify(cart));
      const totalItems = cart.reduce((s, i) => s + i.qty, 0);
      document.getElementById('cartBadge').textContent = totalItems;
    }

    function openModal(id) { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }
    function openLogoutModal() { openModal('logoutModal'); }

    async function confirmLogout() {
      await fetch('api/auth.php?action=logout');
      window.location.href = 'login.php';
    }

    function showStoreSection(sec, btn) {
      document.querySelectorAll('.store-nav-btn').forEach(b => b.classList.remove('active'));
      if (btn) btn.classList.add('active');
      document.getElementById('sectionHome').style.display = (sec === 'home' || sec === 'products') ? 'block' : 'none';
      document.getElementById('heroBanner').style.display = sec === 'home' ? 'flex' : 'none';
      document.getElementById('sectionOrders').style.display = sec === 'orders' ? 'block' : 'none';
      if (sec === 'orders') loadMyOrders();
    }

    function scrollToProducts() {
      document.getElementById('productsAnchor').scrollIntoView({ behavior: 'smooth' });
    }

    async function initStore() {
      saveCart();
      const [cRes, pRes] = await Promise.all([
        fetch('api/categories.php'),
        fetch('api/products.php')
      ]);
      const cData = await cRes.json();
      const pData = await pRes.json();
      storeCategories = cData.categories || [];
      storeProducts = pData.products || [];

      const sel = document.getElementById('storeCatFilter');
      sel.innerHTML = '<option value="">All Categories</option>' +
        storeCategories.map(c => `<option value="${c.id}">${c.name}</option>`).join('');

      document.getElementById('categoryBanners').innerHTML = storeCategories.map(c => `
        <div class="cat-banner" onclick="filterByCategory('${c.id}')">
          <h3>${c.name}</h3>
          <p>${c.description}</p>
          <div style="margin-top:8px;font-size:12px;font-weight:700;color:var(--maroon);">${c.product_count} Products &rarr;</div>
        </div>
      `).join('');

      renderStoreProducts();
    }

    function filterByCategory(catId) {
      activeCatId = catId;
      document.getElementById('storeCatFilter').value = catId;
      renderStoreProducts();
      scrollToProducts();
    }

    function renderStoreProducts() {
      const q = document.getElementById('storeSearch').value.toLowerCase();
      const cat = document.getElementById('storeCatFilter').value;
      const list = storeProducts.filter(p => {
        if (p.status !== 'Active') return false;
        if (cat && String(p.category_id) !== String(cat)) return false;
        if (q && !p.name.toLowerCase().includes(q) && !p.product_code.toLowerCase().includes(q) && !(p.description || '').toLowerCase().includes(q)) return false;
        return true;
      });

      const grid = document.getElementById('storeProductGrid');
      if (list.length === 0) {
        grid.innerHTML = '<div class="card" style="grid-column:1/-1;text-align:center;padding:40px;">No electronics products found matching your search.</div>';
        return;
      }

      grid.innerHTML = list.map(p => {
        const out = Number(p.stock_qty) <= 0;
        const badgeClass = out ? 'badge-red' : (p.stock_status === 'Low Stock' ? 'badge-yellow' : 'badge-green');
        return `
          <div class="product-card">
            <div class="product-thumb">
              <span class="product-thumb-code">${p.product_code}</span>
              <span class="badge ${badgeClass} product-thumb-badge">${p.stock_status}</span>
              ${getProductSvg(p.image_key)}
            </div>
            <div class="product-body">
              <div class="product-cat">${p.category_name}</div>
              <div class="product-title">${p.name}</div>
              <div class="product-desc">${p.description || ''}</div>
              <div class="product-meta">
                <span class="product-price">${formatPeso(p.price)}</span>
                <span class="product-stock">${p.stock_qty} ${p.unit} left</span>
              </div>
              <div class="product-actions">
                <input type="number" id="qty_${p.id}" class="form-control" value="1" min="1" max="${Math.max(1, p.stock_qty)}" style="width:74px;" ${out ? 'disabled' : ''}>
                <button class="btn btn-primary" style="flex:1;" ${out ? 'disabled' : ''} onclick="addToCart(${p.id})">
                  ${out ? 'Out of Stock' : 'Add to Cart'}
                </button>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    document.getElementById('storeSearch').addEventListener('input', renderStoreProducts);
    document.getElementById('storeCatFilter').addEventListener('change', renderStoreProducts);

    function addToCart(productId) {
      const p = storeProducts.find(x => Number(x.id) === Number(productId));
      if (!p || Number(p.stock_qty) <= 0) return;
      const qtyInput = document.getElementById('qty_' + productId);
      const addQty = Math.max(1, parseInt(qtyInput ? qtyInput.value : 1, 10) || 1);

      const existing = cart.find(c => Number(c.product_id) === Number(productId));
      const newQty = (existing ? existing.qty : 0) + addQty;
      if (newQty > Number(p.stock_qty)) {
        showToast('Cannot exceed available stock (' + p.stock_qty + ' ' + p.unit + ').', 'error');
        return;
      }

      if (existing) {
        existing.qty = newQty;
      } else {
        cart.push({ product_id: p.id, name: p.name, price: Number(p.price), image_key: p.image_key, max_stock: Number(p.stock_qty), qty: addQty });
      }
      saveCart();
      showToast(p.name + ' added to cart.');
    }

    function openCartModal() {
      renderCartModal();
      openModal('cartModal');
    }

    function renderCartModal() {
      const body = document.getElementById('cartModalBody');
      const footer = document.getElementById('cartModalFooter');
      if (cart.length === 0) {
        body.innerHTML = '<p style="text-align:center;padding:32px;color:var(--text-muted);">Your shopping cart is empty.</p>';
        footer.innerHTML = '<button class="btn btn-primary" onclick="closeModal(\'cartModal\')">Continue Shopping</button>';
        return;
      }

      let subtotal = 0;
      body.innerHTML = `
        <div class="table-wrap">
          <table>
            <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr></thead>
            <tbody>
              ${cart.map((item, idx) => {
                const sub = item.price * item.qty;
                subtotal += sub;
                return `
                  <tr>
                    <td><strong>${item.name}</strong></td>
                    <td>${formatPeso(item.price)}</td>
                    <td>
                      <div style="display:flex;align-items:center;gap:6px;">
                        <button class="btn btn-outline btn-sm" onclick="updateCartQty(${idx}, -1)">-</button>
                        <span style="min-width:24px;text-align:center;font-weight:700;">${item.qty}</span>
                        <button class="btn btn-outline btn-sm" onclick="updateCartQty(${idx}, 1)">+</button>
                      </div>
                    </td>
                    <td><strong>${formatPeso(sub)}</strong></td>
                    <td><button class="btn btn-danger btn-sm" onclick="removeCartItem(${idx})">Remove</button></td>
                  </tr>`;
              }).join('')}
            </tbody>
          </table>
        </div>
        <div style="margin-top:16px;text-align:right;font-size:17px;">
          Order Subtotal: <strong style="color:var(--maroon);">${formatPeso(subtotal)}</strong>
        </div>
      `;

      footer.innerHTML = `
        <button class="btn btn-outline" onclick="closeModal('cartModal')">Continue Shopping</button>
        <button class="btn btn-primary" onclick="proceedToCheckout()">Proceed to Checkout</button>
      `;
    }

    function updateCartQty(idx, delta) {
      const item = cart[idx];
      if (!item) return;
      const next = item.qty + delta;
      if (next <= 0) {
        cart.splice(idx, 1);
      } else if (next > item.max_stock) {
        showToast('Maximum available stock reached.', 'error');
        return;
      } else {
        item.qty = next;
      }
      saveCart();
      renderCartModal();
    }

    function removeCartItem(idx) {
      cart.splice(idx, 1);
      saveCart();
      renderCartModal();
    }

    function proceedToCheckout() {
      if (!CURRENT_USER) {
        showToast('Please sign in as a customer to place an order.', 'error');
        setTimeout(() => { window.location.href = 'login.php'; }, 900);
        return;
      }
      closeModal('cartModal');
      renderCheckoutSummary();
      openModal('checkoutModal');
    }

    function renderCheckoutSummary() {
      const type = document.getElementById('chkOrderType').value;
      const fee = type === 'Delivery' ? 150 : 0;
      const sub = cart.reduce((s, i) => s + i.price * i.qty, 0);
      const total = sub + fee;
      document.getElementById('checkoutSummaryBox').innerHTML = `
        <div style="font-weight:700;margin-bottom:8px;">Order Summary</div>
        ${cart.map(i => `<div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;"><span>${i.name} &times; ${i.qty}</span><span>${formatPeso(i.price * i.qty)}</span></div>`).join('')}
        <hr style="border:none;border-top:1px solid var(--border);margin:10px 0;">
        <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span>Subtotal</span><span>${formatPeso(sub)}</span></div>
        <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span>Delivery Fee</span><span>${formatPeso(fee)}</span></div>
        <div style="display:flex;justify-content:space-between;font-size:17px;font-weight:800;color:var(--maroon);margin-top:6px;"><span>Total Amount</span><span>${formatPeso(total)}</span></div>
      `;
    }

    let placingOrder = false;
    document.getElementById('checkoutForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      if (placingOrder) return;
      placingOrder = true;
      const btn = document.getElementById('placeOrderBtn');
      btn.disabled = true;

      try {
        const res = await fetch('api/orders.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            order_type: document.getElementById('chkOrderType').value,
            payment_method: document.getElementById('chkPayMethod').value,
            delivery_address: document.getElementById('chkAddress').value.trim(),
            contact_number: document.getElementById('chkPhone').value.trim(),
            items: cart.map(i => ({ product_id: i.product_id, quantity: i.qty }))
          })
        });
        const data = await res.json();
        if (!data.success) {
          showToast(data.message || 'Could not place order.', 'error');
        } else {
          cart = [];
          saveCart();
          closeModal('checkoutModal');
          showToast('Order ' + data.order_code + ' placed successfully!');
          initStore();
          showStoreSection('orders');
        }
      } finally {
        placingOrder = false;
        btn.disabled = false;
      }
    });

    async function loadMyOrders() {
      const box = document.getElementById('myOrdersBody');
      if (!CURRENT_USER) {
        box.innerHTML = '<p style="padding:20px;">Please <a href="login.php" style="color:var(--maroon);font-weight:700;">sign in</a> to view your orders.</p>';
        return;
      }
      const res = await fetch('api/orders.php');
      const data = await res.json();
      const orders = data.orders || [];
      if (orders.length === 0) {
        box.innerHTML = '<p style="padding:20px;color:var(--text-muted);">You have no orders yet.</p>';
        return;
      }
      box.innerHTML = `
        <div class="table-wrap">
          <table>
            <thead><tr><th>Order ID</th><th>Date</th><th>Items</th><th>Total Amount</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              ${orders.map(o => `
                <tr>
                  <td><strong>${o.order_code}</strong></td>
                  <td>${o.created_at}</td>
                  <td>${o.total_qty} item(s)</td>
                  <td><strong>${formatPeso(o.total_amount)}</strong></td>
                  <td><span class="badge ${o.payment_status === 'Paid' ? 'badge-green' : 'badge-yellow'}">${o.payment_status}</span></td>
                  <td><span class="badge ${o.order_status === 'Completed' ? 'badge-green' : (o.order_status === 'Cancelled' ? 'badge-red' : 'badge-blue')}">${o.order_status}</span></td>
                  <td><button class="btn btn-outline btn-sm" onclick="viewMyOrder(${o.id})">View Details</button></td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      `;
    }

    async function viewMyOrder(id) {
      const res = await fetch('api/orders.php?id=' + id);
      const data = await res.json();
      if (!data.success) return;
      const o = data.order;
      const steps = ['Pending', 'Confirmed', 'Preparing', o.order_type === 'Store Pickup' ? 'Ready for Pickup' : 'Out for Delivery', 'Completed'];
      const curIdx = steps.indexOf(o.order_status);
      document.getElementById('orderDetailBody').innerHTML = `
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
          <div><strong>Order ID:</strong> ${o.order_code}<br><strong>Date:</strong> ${o.created_at}</div>
          <div><strong>Type:</strong> ${o.order_type}<br><strong>Address:</strong> ${o.delivery_address}</div>
        </div>
        <div class="timeline">
          ${o.order_status === 'Cancelled'
            ? '<div class="timeline-step" style="background:var(--red-bg);color:var(--red-text);">Order Cancelled</div>'
            : steps.map((s, i) => `<div class="timeline-step ${i < curIdx ? 'done' : (i === curIdx ? 'current' : '')}">${s}</div>`).join('')}
        </div>
        <table>
          <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Line Total</th></tr></thead>
          <tbody>${o.items.map(it => `<tr><td>${it.product_name}</td><td>${it.quantity}</td><td>${formatPeso(it.unit_price)}</td><td>${formatPeso(it.line_total)}</td></tr>`).join('')}</tbody>
        </table>
        <div style="text-align:right;margin-top:12px;font-size:16px;">Total: <strong style="color:var(--maroon);">${formatPeso(o.total_amount)}</strong></div>
      `;
      openModal('orderDetailModal');
    }

    initStore();
  </script>
</body>
</html>
