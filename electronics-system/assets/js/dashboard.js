// ElectroHub — Admin & Staff Management Portal Logic

document.getElementById('sidebarLogo').innerHTML = ELECTRO_ICONS.logo(36, false);

let currentPage = 'dashboard';
let dashRange = 'month';
let productViewMode = 'grid'; // grid | table
let cachedProducts = [];
let cachedCategories = [];
let cachedSuppliers = [];
let cachedOrders = [];
let cachedCustomers = [];
let cachedUsers = [];
let cachedPurchases = [];
let cachedTransactions = [];
let inventoryFilterStatus = '';

// Navigation
document.querySelectorAll('#sidebarNav .nav-item[data-page]').forEach(btn => {
  btn.addEventListener('click', () => navigateTo(btn.dataset.page));
});

function navigateTo(page, opts = {}) {
  currentPage = page;
  if (opts.inventoryStatus !== undefined) {
    inventoryFilterStatus = opts.inventoryStatus;
  } else if (page !== 'inventory') {
    inventoryFilterStatus = '';
  }

  document.querySelectorAll('#sidebarNav .nav-item[data-page]').forEach(b => {
    b.classList.toggle('active', b.dataset.page === page);
  });

  const titles = {
    dashboard: 'Dashboard',
    products: 'Product Management',
    categories: 'Category Management',
    inventory: 'Inventory Management',
    suppliers: 'Supplier Management',
    purchases: 'Purchase Management',
    orders: 'Order Management',
    transactions: 'Sales & Transactions',
    customers: 'Customer Management',
    reports: 'Reports & Analytics',
    users: 'User & Staff Management',
    settings: 'System Settings'
  };
  document.getElementById('pageTitle').textContent = titles[page] || 'ElectroHub';
  renderPage(page, opts);
}

function openAppModal(title, bodyHtml, footerHtml = '', size = '') {
  const dlg = document.getElementById('appModalDialog');
  dlg.className = 'modal' + (size ? ' ' + size : '');
  document.getElementById('appModalTitle').textContent = title;
  document.getElementById('appModalBody').innerHTML = bodyHtml;
  document.getElementById('appModalFooter').innerHTML = footerHtml;
  document.getElementById('appModal').classList.add('open');
}

function closeAppModal() {
  document.getElementById('appModal').classList.remove('open');
}

function openLogoutModal() {
  document.getElementById('logoutModal').classList.add('open');
}

async function confirmLogout() {
  await fetch('api/auth.php?action=logout');
  window.location.href = 'login.php';
}

async function apiFetch(url, options = {}) {
  const res = await fetch(url, options);
  return await res.json();
}

function statusBadge(status) {
  const map = {
    'In Stock': 'badge-green', 'Active': 'badge-green', 'Completed': 'badge-green', 'Paid': 'badge-green', 'Received': 'badge-green',
    'Low Stock': 'badge-yellow', 'Pending': 'badge-yellow', 'Preparing': 'badge-yellow', 'Unpaid': 'badge-yellow', 'Partially Paid': 'badge-yellow',
    'Out of Stock': 'badge-red', 'Inactive': 'badge-red', 'Cancelled': 'badge-red', 'Refunded': 'badge-red',
    'Confirmed': 'badge-blue', 'Ready for Pickup': 'badge-blue', 'Out for Delivery': 'badge-blue'
  };
  return `<span class="badge ${map[status] || 'badge-gray'}">${status}</span>`;
}

async function renderPage(page, opts = {}) {
  const container = document.getElementById('pageContent');
  container.innerHTML = '<div class="card">Loading...</div>';

  if (page === 'dashboard') return renderDashboard();
  if (page === 'products') return renderProducts(opts.categoryId || '');
  if (page === 'categories') return renderCategories();
  if (page === 'inventory') return renderInventory();
  if (page === 'suppliers') return renderSuppliers();
  if (page === 'purchases') return renderPurchases();
  if (page === 'orders') return renderOrders();
  if (page === 'transactions') return renderTransactions();
  if (page === 'customers') return renderCustomers();
  if (page === 'reports') return renderReports();
  if (page === 'users') return renderUsers();
  if (page === 'settings') return renderSettings();
}

// ==========================================
// 1. DASHBOARD
// ==========================================
async function renderDashboard() {
  const data = await apiFetch('api/dashboard.php?range=' + dashRange);
  if (!data.success) return;
  const s = data.summary;
  const maxRev = Math.max(1, ...data.sales_trend.map(t => Number(t.revenue)));
  const totalInv = Math.max(1, data.inv_by_category.reduce((a, c) => a + Number(c.total_units), 0));

  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div><strong>ElectroHub Operations Overview</strong> <span style="color:var(--text-muted);font-size:13px;">(Live MySQL Data)</span></div>
      <div class="toolbar-filters">
        <select class="form-control" style="width:auto;" onchange="dashRange=this.value;renderDashboard();">
          <option value="today" ${dashRange==='today'?'selected':''}>Today</option>
          <option value="week" ${dashRange==='week'?'selected':''}>This Week</option>
          <option value="month" ${dashRange==='month'?'selected':''}>This Month</option>
          <option value="all" ${dashRange==='all'?'selected':''}>All Time</option>
        </select>
      </div>
    </div>

    <div class="kpi-grid">
      <div class="kpi-card" onclick="navigateTo('products')">
        <div class="kpi-label">Total Products</div>
        <div class="kpi-value">${s.total_products}</div>
        <div class="kpi-sub">View Products &rarr;</div>
      </div>
      <div class="kpi-card" onclick="navigateTo('customers')">
        <div class="kpi-label">Total Customers</div>
        <div class="kpi-value">${s.total_customers}</div>
        <div class="kpi-sub">View Customers &rarr;</div>
      </div>
      <div class="kpi-card" onclick="navigateTo('orders')">
        <div class="kpi-label">Total Orders</div>
        <div class="kpi-value">${s.total_orders}</div>
        <div class="kpi-sub">View Orders &rarr;</div>
      </div>
      <div class="kpi-card" onclick="navigateTo('transactions')">
        <div class="kpi-label">Total Sales</div>
        <div class="kpi-value">${formatPeso(s.total_sales)}</div>
        <div class="kpi-sub">View Transactions &rarr;</div>
      </div>
      <div class="kpi-card" onclick="navigateTo('inventory')">
        <div class="kpi-label">Total Inventory</div>
        <div class="kpi-value">${s.total_inventory} units</div>
        <div class="kpi-sub">View Inventory &rarr;</div>
      </div>
      <div class="kpi-card" onclick="navigateTo('inventory',{inventoryStatus:'Low Stock'})">
        <div class="kpi-label">Low Stock Alerts</div>
        <div class="kpi-value" style="color:${s.low_stock_count>0?'var(--yellow-text)':'var(--green-text)'};">${s.low_stock_count}</div>
        <div class="kpi-sub">Filter Low Stock &rarr;</div>
      </div>
    </div>

    <div class="dash-grid-2">
      <div class="card">
        <div class="card-header"><span class="card-title">Daily Sales Trend</span></div>
        ${data.sales_trend.length === 0 ? '<p style="color:var(--text-muted);">No sales in selected period.</p>' : `
          <div class="bar-chart">
            ${data.sales_trend.map(t => {
              const pct = Math.max(8, Math.round((Number(t.revenue) / maxRev) * 100));
              return `
                <div class="bar-col" title="${t.day}: ${formatPeso(t.revenue)} (${t.orders_count} orders)">
                  <div class="bar-val">${formatPeso(t.revenue).replace('.00','')}</div>
                  <div class="bar-fill" style="height:${pct}%;"></div>
                  <div class="bar-label">${t.day.slice(5)}</div>
                </div>`;
            }).join('')}
          </div>`}
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">Inventory Distribution by Category</span></div>
        ${data.inv_by_category.map(c => {
          const pct = Math.round((Number(c.total_units) / totalInv) * 100);
          return `
            <div style="margin-bottom:14px;">
              <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:600;margin-bottom:4px;">
                <span>${c.category_name} (${c.product_count} products)</span>
                <span>${c.total_units} units (${pct}%)</span>
              </div>
              <div style="height:10px;background:var(--bg-gray);border-radius:999px;overflow:hidden;">
                <div style="width:${pct}%;height:100%;background:var(--maroon);"></div>
              </div>
            </div>`;
        }).join('')}
      </div>
    </div>

    <div class="dash-grid-equal">
      <div class="card">
        <div class="card-header"><span class="card-title">Best-Selling Electronics</span></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Product</th><th>Units Sold</th><th>Revenue</th></tr></thead>
            <tbody>
              ${data.best_selling.map(b => `<tr><td><strong>${b.product_name}</strong></td><td>${b.total_sold}</td><td>${formatPeso(b.total_revenue)}</td></tr>`).join('')}
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">Low Stock &amp; Out of Stock Alerts</span></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Code</th><th>Product</th><th>Stock</th><th>Reorder</th></tr></thead>
            <tbody>
              ${data.low_stock_items.length === 0 ? '<tr><td colspan="4">All products are well-stocked.</td></tr>' :
                data.low_stock_items.map(l => `
                  <tr>
                    <td><strong>${l.product_code}</strong></td>
                    <td>${l.name}</td>
                    <td>${statusBadge(Number(l.stock_qty) <= 0 ? 'Out of Stock' : 'Low Stock')} ${l.stock_qty} ${l.unit}</td>
                    <td>${l.reorder_level}</td>
                  </tr>`).join('')}
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="card-title">Recent Customer Orders</span>
        <button class="btn btn-outline btn-sm" onclick="navigateTo('orders')">View All Orders</button>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Order ID</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            ${data.recent_orders.map(o => `
              <tr>
                <td><strong>${o.order_code}</strong></td>
                <td>${o.customer_name}</td>
                <td><strong>${formatPeso(o.total_amount)}</strong></td>
                <td>${statusBadge(o.payment_status)}</td>
                <td>${statusBadge(o.order_status)}</td>
                <td>${o.created_at}</td>
              </tr>`).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

// ==========================================
// 2. PRODUCT MANAGEMENT
// ==========================================
async function renderProducts(presetCategory = '') {
  const [pRes, cRes, sRes] = await Promise.all([
    apiFetch('api/products.php'),
    apiFetch('api/categories.php'),
    apiFetch('api/suppliers.php')
  ]);
  cachedProducts = pRes.products || [];
  cachedCategories = cRes.categories || [];
  cachedSuppliers = sRes.suppliers || [];

  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div class="toolbar-filters">
        <input type="text" id="prodSearch" class="form-control search-input" placeholder="Search by name or product ID...">
        <select id="prodCatFilter" class="form-control" style="width:auto;">
          <option value="">All Categories</option>
          ${cachedCategories.map(c => `<option value="${c.id}" ${String(presetCategory)===String(c.id)?'selected':''}>${c.name}</option>`).join('')}
        </select>
        <select id="prodStockFilter" class="form-control" style="width:auto;">
          <option value="">All Stock Status</option>
          <option value="In Stock">In Stock</option>
          <option value="Low Stock">Low Stock</option>
          <option value="Out of Stock">Out of Stock</option>
        </select>
        <select id="prodSort" class="form-control" style="width:auto;">
          <option value="id">Sort: Default</option>
          <option value="name">Sort: Name</option>
          <option value="price_asc">Price: Low to High</option>
          <option value="price_desc">Price: High to Low</option>
          <option value="stock_asc">Stock: Low to High</option>
        </select>
      </div>
      <div style="display:flex;gap:8px;">
        <button class="btn btn-outline btn-sm" onclick="productViewMode='grid';drawProductList();">Grid View</button>
        <button class="btn btn-outline btn-sm" onclick="productViewMode='table';drawProductList();">Table View</button>
        <button class="btn btn-primary btn-sm" onclick="openProductForm()">+ Add Product</button>
      </div>
    </div>
    <div id="productListArea"></div>
  `;

  ['prodSearch', 'prodCatFilter', 'prodStockFilter', 'prodSort'].forEach(id => {
    document.getElementById(id).addEventListener('input', drawProductList);
    document.getElementById(id).addEventListener('change', drawProductList);
  });
  drawProductList();
}

function drawProductList() {
  const q = document.getElementById('prodSearch').value.toLowerCase();
  const cat = document.getElementById('prodCatFilter').value;
  const stk = document.getElementById('prodStockFilter').value;
  const sort = document.getElementById('prodSort').value;

  let list = cachedProducts.filter(p => {
    if (cat && String(p.category_id) !== String(cat)) return false;
    if (stk && p.stock_status !== stk) return false;
    if (q && !p.name.toLowerCase().includes(q) && !p.product_code.toLowerCase().includes(q)) return false;
    return true;
  });

  if (sort === 'name') list.sort((a, b) => a.name.localeCompare(b.name));
  if (sort === 'price_asc') list.sort((a, b) => Number(a.price) - Number(b.price));
  if (sort === 'price_desc') list.sort((a, b) => Number(b.price) - Number(a.price));
  if (sort === 'stock_asc') list.sort((a, b) => Number(a.stock_qty) - Number(b.stock_qty));

  const area = document.getElementById('productListArea');
  if (list.length === 0) {
    area.innerHTML = '<div class="card" style="text-align:center;padding:36px;">No electronics products found.</div>';
    return;
  }

  if (productViewMode === 'table') {
    area.innerHTML = `
      <div class="card"><div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Product Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          ${list.map(p => `
            <tr>
              <td><strong>${p.product_code}</strong></td>
              <td>${p.name}</td>
              <td>${p.category_name}</td>
              <td><strong>${formatPeso(p.price)}</strong> / ${p.unit}</td>
              <td>${p.stock_qty} ${p.unit}</td>
              <td>${statusBadge(p.stock_status)}</td>
              <td class="actions-cell">
                <button class="btn btn-outline btn-sm" onclick="viewProduct(${p.id})">View</button>
                <button class="btn btn-outline btn-sm" onclick="openProductForm(${p.id})">Edit</button>
                ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="confirmDeleteProduct(${p.id},'${p.name.replace(/'/g,"\\'")}')">Delete</button>` : ''}
              </td>
            </tr>`).join('')}
        </tbody>
      </table></div></div>`;
    return;
  }

  area.innerHTML = `<div class="product-grid">${list.map(p => `
    <div class="product-card">
      <div class="product-thumb">
        <span class="product-thumb-code">${p.product_code}</span>
        <span class="product-thumb-badge">${statusBadge(p.stock_status)}</span>
        ${getProductSvg(p.image_key)}
      </div>
      <div class="product-body">
        <div class="product-cat">${p.category_name}</div>
        <div class="product-title">${p.name}</div>
        <div class="product-desc">${p.description || ''}</div>
        <div class="product-meta">
          <span class="product-price">${formatPeso(p.price)}<small style="font-size:11px;color:var(--text-muted);">/${p.unit}</small></span>
          <span class="product-stock">${p.stock_qty} ${p.unit}</span>
        </div>
        <div class="product-actions">
          <button class="btn btn-outline btn-sm" style="flex:1;" onclick="viewProduct(${p.id})">View Details</button>
          <button class="btn btn-primary btn-sm" onclick="openProductForm(${p.id})">Edit</button>
          ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="confirmDeleteProduct(${p.id},'${p.name.replace(/'/g,"\\'")}')">Del</button>` : ''}
        </div>
      </div>
    </div>`).join('')}</div>`;
}

function viewProduct(id) {
  const p = cachedProducts.find(x => Number(x.id) === Number(id));
  if (!p) return;
  openAppModal('Product Details — ' + p.product_code, `
    <div style="display:flex;gap:18px;align-items:center;margin-bottom:16px;">
      <div style="background:var(--maroon-light);padding:8px;border-radius:12px;width:120px;height:120px;flex-shrink:0;overflow:hidden;">${getProductSvg(p.image_key)}</div>
      <div>
        <div class="product-cat">${p.category_name}</div>
        <h3 style="font-size:20px;margin:4px 0;">${p.name}</h3>
        ${statusBadge(p.stock_status)} &nbsp; ${statusBadge(p.status)}
      </div>
    </div>
    <p style="margin-bottom:14px;color:var(--text-muted);">${p.description || 'No description.'}</p>
    <div class="form-grid-2" style="font-size:13.5px;">
      <div><strong>Price:</strong> ${formatPeso(p.price)} / ${p.unit}</div>
      <div><strong>Quantity on Hand:</strong> ${p.stock_qty} ${p.unit}</div>
      <div><strong>Reorder Level:</strong> ${p.reorder_level}</div>
      <div><strong>Warranty:</strong> ${p.warranty_months} months</div>
      <div><strong>Batch / Serial:</strong> ${p.serial_batch || 'N/A'}</div>
      <div><strong>Supplier:</strong> ${p.supplier_name || 'N/A'}</div>
    </div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Close</button><button class="btn btn-primary" onclick="closeAppModal();openProductForm(${p.id})">Edit Product</button>`);
}

function openProductForm(id = null) {
  const p = id ? cachedProducts.find(x => Number(x.id) === Number(id)) : null;
  const icons = ['laptop', 'gaming-laptop', 'desktop', 'monitor', 'smartphone', 'headphones', 'earbuds', 'speaker', 'soundbar', 'keyboard', 'mouse', 'printer', 'laser-printer', 'receipt-printer', 'charger', 'wireless-charger', 'powerbank', 'accessory', 'webcam', 'nvme'];
  openAppModal(p ? 'Edit Electronics Product' : 'Add Electronics Product', `
    <form id="prodForm">
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Product Name *</label>
          <input type="text" id="pfName" class="form-control" value="${p ? p.name : ''}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Product ID / Code</label>
          <input type="text" id="pfCode" class="form-control" value="${p ? p.product_code : ''}" placeholder="Auto-generated if blank">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Category *</label>
          <select id="pfCat" class="form-control" required>
            ${cachedCategories.map(c => `<option value="${c.id}" ${p && Number(p.category_id)===Number(c.id)?'selected':''}>${c.name}</option>`).join('')}
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Supplier</label>
          <select id="pfSup" class="form-control">
            <option value="">-- Select Supplier --</option>
            ${cachedSuppliers.map(s => `<option value="${s.id}" ${p && Number(p.supplier_id)===Number(s.id)?'selected':''}>${s.company_name}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea id="pfDesc" class="form-control" rows="2">${p ? (p.description || '') : ''}</textarea>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Unit Price (₱) *</label>
          <input type="number" step="0.01" id="pfPrice" class="form-control" value="${p ? p.price : ''}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Unit of Measurement</label>
          <select id="pfUnit" class="form-control">
            ${['unit','pcs','set','box'].map(u => `<option value="${u}" ${p && p.unit===u?'selected':''}>${u}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Quantity on Hand *</label>
          <input type="number" id="pfQty" class="form-control" value="${p ? p.stock_qty : 10}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Reorder Level</label>
          <input type="number" id="pfReorder" class="form-control" value="${p ? p.reorder_level : 5}">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Warranty (Months)</label>
          <input type="number" id="pfWarranty" class="form-control" value="${p ? p.warranty_months : 12}">
        </div>
        <div class="form-group">
          <label class="form-label">Serial / Batch Number</label>
          <input type="text" id="pfBatch" class="form-control" value="${p ? (p.serial_batch || '') : ''}">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Product Icon</label>
          <select id="pfIcon" class="form-control">
            ${icons.map(ic => `<option value="${ic}" ${p && p.image_key===ic?'selected':''}>${ic}</option>`).join('')}
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select id="pfStatus" class="form-control">
            <option value="Active" ${!p || p.status==='Active'?'selected':''}>Active</option>
            <option value="Inactive" ${p && p.status==='Inactive'?'selected':''}>Inactive</option>
          </select>
        </div>
      </div>
    </form>
  `, `
    <button class="btn btn-outline" onclick="closeAppModal()">Cancel</button>
    <button class="btn btn-primary" onclick="saveProduct(${p ? p.id : 'null'})">Save Product</button>
  `, 'modal-lg');
}

async function saveProduct(id) {
  const payload = {
    id,
    name: document.getElementById('pfName').value.trim(),
    product_code: document.getElementById('pfCode').value.trim(),
    category_id: document.getElementById('pfCat').value,
    supplier_id: document.getElementById('pfSup').value,
    description: document.getElementById('pfDesc').value.trim(),
    price: document.getElementById('pfPrice').value,
    unit: document.getElementById('pfUnit').value,
    stock_qty: document.getElementById('pfQty').value,
    reorder_level: document.getElementById('pfReorder').value,
    warranty_months: document.getElementById('pfWarranty').value,
    serial_batch: document.getElementById('pfBatch').value.trim(),
    image_key: document.getElementById('pfIcon').value,
    status: document.getElementById('pfStatus').value
  };
  const res = await apiFetch('api/products.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  renderProducts();
}

function confirmDeleteProduct(id, name) {
  openAppModal('Confirm Delete Product', `<p>Are you sure you want to delete <strong>${name}</strong>?</p>`, `
    <button class="btn btn-outline" onclick="closeAppModal()">Cancel</button>
    <button class="btn btn-danger" onclick="deleteProduct(${id})">Delete Product</button>
  `, 'modal-sm');
}

async function deleteProduct(id) {
  const res = await apiFetch('api/products.php?id=' + id, { method: 'DELETE' });
  closeAppModal();
  if (!res.success) return showToast(res.message, 'error');
  showToast(res.message);
  renderProducts();
}

// ==========================================
// 3. CATEGORIES
// ==========================================
async function renderCategories() {
  const data = await apiFetch('api/categories.php');
  cachedCategories = data.categories || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <input type="text" id="catSearch" class="form-control search-input" placeholder="Search categories..." oninput="filterCategories()">
      ${IS_ADMIN ? '<button class="btn btn-primary btn-sm" onclick="openCategoryForm()">+ Add Category</button>' : ''}
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Category Name</th><th>Description</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="catTableBody"></tbody>
    </table></div></div>
  `;
  filterCategories();
}

function filterCategories() {
  const q = (document.getElementById('catSearch')?.value || '').toLowerCase();
  const list = cachedCategories.filter(c => c.name.toLowerCase().includes(q) || (c.description || '').toLowerCase().includes(q));
  document.getElementById('catTableBody').innerHTML = list.map(c => `
    <tr>
      <td><strong>${c.name}</strong></td>
      <td>${c.description || ''}</td>
      <td><span class="badge badge-maroon">${c.product_count} products</span></td>
      <td>${statusBadge(c.status)}</td>
      <td class="actions-cell">
        <button class="btn btn-outline btn-sm" onclick="navigateTo('products',{categoryId:${c.id}})">View Products</button>
        ${IS_ADMIN ? `<button class="btn btn-outline btn-sm" onclick="openCategoryForm(${c.id})">Edit</button>` : ''}
        ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="deleteCategory(${c.id})">Delete</button>` : ''}
      </td>
    </tr>
  `).join('');
}

function openCategoryForm(id = null) {
  const c = id ? cachedCategories.find(x => Number(x.id) === Number(id)) : null;
  openAppModal(c ? 'Edit Category' : 'Add Category', `
    <div class="form-group"><label class="form-label">Category Name *</label><input id="cfName" class="form-control" value="${c?c.name:''}"></div>
    <div class="form-group"><label class="form-label">Description</label><textarea id="cfDesc" class="form-control" rows="2">${c?(c.description||''):''}</textarea></div>
    <div class="form-group"><label class="form-label">Status</label>
      <select id="cfStatus" class="form-control">
        <option value="Active" ${!c||c.status==='Active'?'selected':''}>Active</option>
        <option value="Inactive" ${c&&c.status==='Inactive'?'selected':''}>Inactive</option>
      </select>
    </div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Cancel</button><button class="btn btn-primary" onclick="saveCategory(${c?c.id:'null'})">Save</button>`, 'modal-sm');
}

async function saveCategory(id) {
  const res = await apiFetch('api/categories.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      id,
      name: document.getElementById('cfName').value.trim(),
      description: document.getElementById('cfDesc').value.trim(),
      status: document.getElementById('cfStatus').value
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  renderCategories();
}

async function deleteCategory(id) {
  const res = await apiFetch('api/categories.php?id=' + id, { method: 'DELETE' });
  if (!res.success) return showToast(res.message, 'error');
  showToast(res.message);
  renderCategories();
}

// ==========================================
// 4. INVENTORY MANAGEMENT
// ==========================================
async function renderInventory() {
  const [invRes, movRes] = await Promise.all([
    apiFetch('api/inventory.php'),
    apiFetch('api/inventory.php?action=movements')
  ]);
  const items = invRes.inventory || [];
  const movements = movRes.movements || [];

  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div class="toolbar-filters">
        <input type="text" id="invSearch" class="form-control search-input" placeholder="Search inventory..." oninput="drawInvTable()">
        <select id="invStatusFilter" class="form-control" style="width:auto;" onchange="drawInvTable()">
          <option value="">All Stock Status</option>
          <option value="In Stock" ${inventoryFilterStatus==='In Stock'?'selected':''}>In Stock</option>
          <option value="Low Stock" ${inventoryFilterStatus==='Low Stock'?'selected':''}>Low Stock</option>
          <option value="Out of Stock" ${inventoryFilterStatus==='Out of Stock'?'selected':''}>Out of Stock</option>
        </select>
      </div>
      <div style="display:flex;gap:8px;">
        <button class="btn btn-success btn-sm" onclick="openStockModal('Stock In')">+ Record Stock In</button>
        <button class="btn btn-outline btn-sm" onclick="openStockModal('Stock Out')">- Record Stock Out</button>
      </div>
    </div>
    <div class="card" style="margin-bottom:20px;"><div class="table-wrap"><table>
      <thead><tr><th>Code</th><th>Product</th><th>Category</th><th>Qty on Hand</th><th>Reorder</th><th>Warranty</th><th>Batch</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="invTableBody"></tbody>
    </table></div></div>

    <div class="card">
      <div class="card-header"><span class="card-title">Recent Stock Movement History</span></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>Prev &rarr; New</th><th>Ref</th><th>Notes</th></tr></thead>
        <tbody>
          ${movements.slice(0, 12).map(m => `
            <tr>
              <td>${m.created_at}</td>
              <td><strong>${m.product_name}</strong></td>
              <td>${statusBadge(m.movement_type==='Stock In'||m.movement_type==='Purchase Received'?'Received':'Pending')} ${m.movement_type}</td>
              <td><strong>${m.quantity}</strong></td>
              <td>${m.previous_qty} &rarr; ${m.new_qty}</td>
              <td>${m.reference_code}</td>
              <td>${m.notes}</td>
            </tr>`).join('')}
        </tbody>
      </table></div>
    </div>
  `;
  window._invItems = items;
  drawInvTable();
}

function drawInvTable() {
  const q = (document.getElementById('invSearch')?.value || '').toLowerCase();
  const st = document.getElementById('invStatusFilter')?.value || '';
  const list = (window._invItems || []).filter(i => {
    if (st && i.stock_status !== st) return false;
    if (q && !i.name.toLowerCase().includes(q) && !i.product_code.toLowerCase().includes(q)) return false;
    return true;
  });
  document.getElementById('invTableBody').innerHTML = list.map(i => `
    <tr>
      <td><strong>${i.product_code}</strong></td>
      <td>${i.name}</td>
      <td>${i.category_name}</td>
      <td><strong>${i.stock_qty}</strong> ${i.unit}</td>
      <td>${i.reorder_level}</td>
      <td>${i.warranty_months} mos</td>
      <td>${i.serial_batch || '-'}</td>
      <td>${statusBadge(i.stock_status)}</td>
      <td class="actions-cell">
        <button class="btn btn-success btn-sm" onclick="openStockModal('Stock In', ${i.id})">+ In</button>
        <button class="btn btn-outline btn-sm" onclick="openStockModal('Stock Out', ${i.id})">- Out</button>
      </td>
    </tr>`).join('');
}

function openStockModal(type, productId = '') {
  const items = window._invItems || [];
  openAppModal(type + ' — Inventory Adjustment', `
    <div class="form-group">
      <label class="form-label">Product *</label>
      <select id="smProd" class="form-control">
        ${items.map(i => `<option value="${i.id}" ${Number(productId)===Number(i.id)?'selected':''}>${i.product_code} — ${i.name} (Stock: ${i.stock_qty})</option>`).join('')}
      </select>
    </div>
    <div class="form-group"><label class="form-label">Quantity *</label><input type="number" id="smQty" class="form-control" min="1" value="1"></div>
    <div class="form-group"><label class="form-label">Notes</label><input type="text" id="smNotes" class="form-control" placeholder="Reason for ${type}"></div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Cancel</button><button class="btn btn-primary" onclick="submitStockMove('${type}')">Save ${type}</button>`, 'modal-sm');
}

async function submitStockMove(type) {
  const res = await apiFetch('api/inventory.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      product_id: document.getElementById('smProd').value,
      movement_type: type,
      quantity: document.getElementById('smQty').value,
      notes: document.getElementById('smNotes').value.trim()
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  renderInventory();
}

// ==========================================
// 5. SUPPLIER MANAGEMENT
// ==========================================
async function renderSuppliers() {
  const data = await apiFetch('api/suppliers.php');
  cachedSuppliers = data.suppliers || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <input type="text" id="supSearch" class="form-control search-input" placeholder="Search suppliers..." oninput="drawSuppliers()">
      <button class="btn btn-primary btn-sm" onclick="openSupplierForm()">+ Add Supplier</button>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Code</th><th>Company Name</th><th>Contact Person</th><th>Email</th><th>Phone</th><th>Products</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="supTableBody"></tbody>
    </table></div></div>
  `;
  drawSuppliers();
}

function drawSuppliers() {
  const q = (document.getElementById('supSearch')?.value || '').toLowerCase();
  const list = cachedSuppliers.filter(s => s.company_name.toLowerCase().includes(q) || s.contact_person.toLowerCase().includes(q));
  document.getElementById('supTableBody').innerHTML = list.map(s => `
    <tr>
      <td><strong>${s.supplier_code}</strong></td>
      <td>${s.company_name}</td>
      <td>${s.contact_person}</td>
      <td>${s.email}</td>
      <td>${s.contact_number}</td>
      <td>${s.product_count}</td>
      <td>${statusBadge(s.status)}</td>
      <td class="actions-cell">
        <button class="btn btn-outline btn-sm" onclick="openSupplierForm(${s.id})">Edit</button>
        ${IS_ADMIN ? `<button class="btn btn-danger btn-sm" onclick="deleteSupplier(${s.id})">Delete</button>` : ''}
      </td>
    </tr>`).join('');
}

function openSupplierForm(id = null) {
  const s = id ? cachedSuppliers.find(x => Number(x.id) === Number(id)) : null;
  openAppModal(s ? 'Edit Supplier' : 'Add Supplier', `
    <div class="form-group"><label class="form-label">Company Name *</label><input id="sfComp" class="form-control" value="${s?s.company_name:''}"></div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Contact Person *</label><input id="sfPerson" class="form-control" value="${s?s.contact_person:''}"></div>
      <div class="form-group"><label class="form-label">Phone</label><input id="sfPhone" class="form-control" value="${s?(s.contact_number||''):''}"></div>
    </div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Email</label><input id="sfEmail" class="form-control" value="${s?(s.email||''):''}"></div>
      <div class="form-group"><label class="form-label">Status</label>
        <select id="sfStatus" class="form-control"><option value="Active" ${!s||s.status==='Active'?'selected':''}>Active</option><option value="Inactive" ${s&&s.status==='Inactive'?'selected':''}>Inactive</option></select>
      </div>
    </div>
    <div class="form-group"><label class="form-label">Address</label><input id="sfAddr" class="form-control" value="${s?(s.address||''):''}"></div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Cancel</button><button class="btn btn-primary" onclick="saveSupplier(${s?s.id:'null'})">Save Supplier</button>`);
}

async function saveSupplier(id) {
  const res = await apiFetch('api/suppliers.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      id,
      company_name: document.getElementById('sfComp').value.trim(),
      contact_person: document.getElementById('sfPerson').value.trim(),
      contact_number: document.getElementById('sfPhone').value.trim(),
      email: document.getElementById('sfEmail').value.trim(),
      address: document.getElementById('sfAddr').value.trim(),
      status: document.getElementById('sfStatus').value
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  renderSuppliers();
}

async function deleteSupplier(id) {
  const res = await apiFetch('api/suppliers.php?id=' + id, { method: 'DELETE' });
  if (!res.success) return showToast(res.message, 'error');
  showToast(res.message);
  renderSuppliers();
}

// ==========================================
// 6. PURCHASE MANAGEMENT
// ==========================================
async function renderPurchases() {
  const [puRes, supRes, prodRes] = await Promise.all([
    apiFetch('api/purchases.php'),
    apiFetch('api/suppliers.php'),
    apiFetch('api/products.php')
  ]);
  cachedPurchases = puRes.purchases || [];
  cachedSuppliers = supRes.suppliers || [];
  cachedProducts = prodRes.products || [];

  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div><strong>Supplier Purchase Orders</strong></div>
      <button class="btn btn-primary btn-sm" onclick="openPurchaseForm()">+ New Purchase Order</button>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>PO Code</th><th>Supplier</th><th>Product</th><th>Qty</th><th>Unit Cost</th><th>Total Cost</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
        ${cachedPurchases.map(p => `
          <tr>
            <td><strong>${p.purchase_code}</strong></td>
            <td>${p.supplier_name}</td>
            <td>${p.product_name}</td>
            <td>${p.quantity}</td>
            <td>${formatPeso(p.unit_cost)}</td>
            <td><strong>${formatPeso(p.total_cost)}</strong></td>
            <td>${statusBadge(p.purchase_status)}</td>
            <td>${p.purchase_date}</td>
            <td class="actions-cell">
              ${p.purchase_status === 'Pending' ? `<button class="btn btn-success btn-sm" onclick="updatePurchaseStatus(${p.id},'Received')">Mark Received</button>` : ''}
              ${p.purchase_status === 'Pending' ? `<button class="btn btn-danger btn-sm" onclick="updatePurchaseStatus(${p.id},'Cancelled')">Cancel</button>` : ''}
            </td>
          </tr>`).join('')}
      </tbody>
    </table></div></div>
  `;
}

function openPurchaseForm() {
  openAppModal('New Supplier Purchase Order', `
    <div class="form-group"><label class="form-label">Supplier *</label>
      <select id="poSup" class="form-control">${cachedSuppliers.map(s => `<option value="${s.id}">${s.company_name}</option>`).join('')}</select>
    </div>
    <div class="form-group"><label class="form-label">Electronics Product *</label>
      <select id="poProd" class="form-control">${cachedProducts.map(p => `<option value="${p.id}">${p.product_code} — ${p.name}</option>`).join('')}</select>
    </div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Quantity *</label><input type="number" id="poQty" class="form-control" min="1" value="5"></div>
      <div class="form-group"><label class="form-label">Unit Cost (₱) *</label><input type="number" step="0.01" id="poCost" class="form-control" value="1000"></div>
    </div>
    <div class="form-group"><label class="form-label">Initial Status</label>
      <select id="poStatus" class="form-control"><option value="Pending">Pending</option><option value="Received">Received (Adds Stock Immediately)</option></select>
    </div>
    <div class="form-group"><label class="form-label">Notes</label><input id="poNotes" class="form-control" placeholder="Purchase remarks"></div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Cancel</button><button class="btn btn-primary" onclick="savePurchase()">Create Purchase Order</button>`);
}

async function savePurchase() {
  const res = await apiFetch('api/purchases.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      supplier_id: document.getElementById('poSup').value,
      product_id: document.getElementById('poProd').value,
      quantity: document.getElementById('poQty').value,
      unit_cost: document.getElementById('poCost').value,
      purchase_status: document.getElementById('poStatus').value,
      notes: document.getElementById('poNotes').value.trim()
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  renderPurchases();
}

async function updatePurchaseStatus(id, status) {
  const res = await apiFetch('api/purchases.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, purchase_status: status })
  });
  if (!res.success) return showToast(res.message, 'error');
  showToast(res.message);
  renderPurchases();
}

// ==========================================
// 7. ORDER MANAGEMENT
// ==========================================
async function renderOrders() {
  const data = await apiFetch('api/orders.php');
  cachedOrders = data.orders || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div class="toolbar-filters">
        <input type="text" id="ordSearch" class="form-control search-input" placeholder="Search order ID or customer..." oninput="drawOrders()">
        <select id="ordStatusFilter" class="form-control" style="width:auto;" onchange="drawOrders()">
          <option value="">All Order Statuses</option>
          ${['Pending','Confirmed','Preparing','Ready for Pickup','Out for Delivery','Completed','Cancelled'].map(s => `<option value="${s}">${s}</option>`).join('')}
        </select>
        <select id="ordPayFilter" class="form-control" style="width:auto;" onchange="drawOrders()">
          <option value="">All Payment Statuses</option>
          ${['Unpaid','Paid','Partially Paid','Refunded'].map(s => `<option value="${s}">${s}</option>`).join('')}
        </select>
      </div>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Method</th><th>Payment</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="ordTableBody"></tbody>
    </table></div></div>
  `;
  drawOrders();
}

function drawOrders() {
  const q = (document.getElementById('ordSearch')?.value || '').toLowerCase();
  const os = document.getElementById('ordStatusFilter')?.value || '';
  const ps = document.getElementById('ordPayFilter')?.value || '';
  const list = cachedOrders.filter(o => {
    if (os && o.order_status !== os) return false;
    if (ps && o.payment_status !== ps) return false;
    if (q && !o.order_code.toLowerCase().includes(q) && !o.customer_name.toLowerCase().includes(q)) return false;
    return true;
  });
  document.getElementById('ordTableBody').innerHTML = list.map(o => `
    <tr>
      <td><strong>${o.order_code}</strong></td>
      <td>${o.customer_name}</td>
      <td>${o.created_at}</td>
      <td>${o.total_qty}</td>
      <td><strong>${formatPeso(o.total_amount)}</strong></td>
      <td>${o.payment_method}</td>
      <td>${statusBadge(o.payment_status)}</td>
      <td>${statusBadge(o.order_status)}</td>
      <td class="actions-cell">
        <button class="btn btn-outline btn-sm" onclick="viewAdminOrder(${o.id})">View / Update</button>
        ${o.order_status !== 'Cancelled' ? `<button class="btn btn-danger btn-sm" onclick="confirmCancelOrder(${o.id},'${o.order_code}')">Cancel</button>` : ''}
      </td>
    </tr>`).join('');
}

async function viewAdminOrder(id) {
  const data = await apiFetch('api/orders.php?id=' + id);
  if (!data.success) return;
  const o = data.order;
  const statuses = ['Pending','Confirmed','Preparing','Ready for Pickup','Out for Delivery','Completed','Cancelled'];
  const payStatuses = ['Unpaid','Paid','Partially Paid','Refunded'];

  openAppModal('Order Details — ' + o.order_code, `
    <div class="form-grid-2" style="font-size:13.5px;margin-bottom:14px;">
      <div><strong>Customer:</strong> ${o.customer_name}<br><strong>Phone:</strong> ${o.contact_number}</div>
      <div><strong>Type:</strong> ${o.order_type}<br><strong>Address:</strong> ${o.delivery_address}</div>
    </div>
    <table style="margin-bottom:14px;">
      <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Line Total</th></tr></thead>
      <tbody>${o.items.map(it => `<tr><td>${it.product_name}</td><td>${it.quantity}</td><td>${formatPeso(it.unit_price)}</td><td>${formatPeso(it.line_total)}</td></tr>`).join('')}</tbody>
    </table>
    <div style="text-align:right;margin-bottom:16px;">Subtotal: ${formatPeso(o.subtotal)} | Delivery: ${formatPeso(o.delivery_fee)} | <strong style="color:var(--maroon);">Total: ${formatPeso(o.total_amount)}</strong></div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Order Status</label>
        <select id="updOrdStatus" class="form-control">${statuses.map(s => `<option value="${s}" ${o.order_status===s?'selected':''}>${s}</option>`).join('')}</select>
      </div>
      <div class="form-group"><label class="form-label">Payment Status</label>
        <select id="updPayStatus" class="form-control">${payStatuses.map(s => `<option value="${s}" ${o.payment_status===s?'selected':''}>${s}</option>`).join('')}</select>
      </div>
    </div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Close</button><button class="btn btn-primary" onclick="updateOrderStatus(${o.id})">Update Order</button>`, 'modal-lg');
}

async function updateOrderStatus(id) {
  const res = await apiFetch('api/orders.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      id,
      order_status: document.getElementById('updOrdStatus').value,
      payment_status: document.getElementById('updPayStatus').value
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  renderOrders();
}

function confirmCancelOrder(id, code) {
  openAppModal('Confirm Cancel Order', `<p>Are you sure you want to cancel order <strong>${code}</strong>? Any deducted stock will be restored.</p>`, `
    <button class="btn btn-outline" onclick="closeAppModal()">Keep Order</button>
    <button class="btn btn-danger" onclick="cancelOrderNow(${id})">Cancel Order</button>
  `, 'modal-sm');
}

async function cancelOrderNow(id) {
  const res = await apiFetch('api/orders.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, order_status: 'Cancelled' })
  });
  closeAppModal();
  if (!res.success) return showToast(res.message, 'error');
  showToast('Order cancelled.');
  renderOrders();
}

// ==========================================
// 8. SALES & TRANSACTIONS + POS SALE
// ==========================================
async function renderTransactions() {
  const data = await apiFetch('api/transactions.php');
  cachedTransactions = data.transactions || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div class="toolbar-filters">
        <input type="text" id="txSearch" class="form-control search-input" placeholder="Search TXN ID, Order ID, or customer..." oninput="drawTransactions()">
        <select id="txMethodFilter" class="form-control" style="width:auto;" onchange="drawTransactions()">
          <option value="">All Payment Methods</option>
          ${['Cash','Cash on Delivery','Cash on Pickup','GCash','Maya','Bank Transfer'].map(m => `<option value="${m}">${m}</option>`).join('')}
        </select>
      </div>
      <button class="btn btn-primary btn-sm" onclick="openPosModal()">+ Record POS Sale</button>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>Transaction ID</th><th>Order ID</th><th>Customer</th><th>Date</th><th>Method</th><th>Subtotal</th><th>Total Amount</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="txTableBody"></tbody>
    </table></div></div>
  `;
  drawTransactions();
}

function drawTransactions() {
  const q = (document.getElementById('txSearch')?.value || '').toLowerCase();
  const pm = document.getElementById('txMethodFilter')?.value || '';
  const list = cachedTransactions.filter(t => {
    if (pm && t.payment_method !== pm) return false;
    if (q && !t.transaction_code.toLowerCase().includes(q) && !t.order_code.toLowerCase().includes(q) && !t.customer_name.toLowerCase().includes(q)) return false;
    return true;
  });
  document.getElementById('txTableBody').innerHTML = list.map(t => `
    <tr>
      <td><strong>${t.transaction_code}</strong></td>
      <td>${t.order_code}</td>
      <td>${t.customer_name}</td>
      <td>${t.transaction_date}</td>
      <td>${t.payment_method}</td>
      <td>${formatPeso(t.subtotal)}</td>
      <td><strong>${formatPeso(t.total_amount)}</strong></td>
      <td>${statusBadge(t.payment_status)}</td>
      <td><button class="btn btn-outline btn-sm" onclick="viewReceipt(${t.id})">View / Print Receipt</button></td>
    </tr>`).join('');
}

async function viewReceipt(id) {
  const data = await apiFetch('api/transactions.php?id=' + id);
  if (!data.success) return;
  const t = data.transaction;
  openAppModal('Official Receipt — ' + t.transaction_code, `
    <div style="text-align:center;margin-bottom:14px;">
      <strong style="font-size:18px;color:var(--maroon);">ElectroHub Electronics</strong><br>
      <span style="font-size:12px;color:var(--text-muted);">128 Ayala Ave, Makati City &middot; ${t.transaction_date}</span>
    </div>
    <div style="font-size:13px;margin-bottom:12px;">
      <strong>Transaction:</strong> ${t.transaction_code} &nbsp;|&nbsp; <strong>Order:</strong> ${t.order_code}<br>
      <strong>Customer:</strong> ${t.customer_name} &nbsp;|&nbsp; <strong>Method:</strong> ${t.payment_method} (${t.payment_status})
    </div>
    <table>
      <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
      <tbody>${t.items.map(i => `<tr><td>${i.product_name}</td><td>${i.quantity}</td><td>${formatPeso(i.unit_price)}</td><td>${formatPeso(i.line_total)}</td></tr>`).join('')}</tbody>
    </table>
    <div style="text-align:right;margin-top:14px;font-size:16px;">Grand Total: <strong style="color:var(--maroon);">${formatPeso(t.total_amount)}</strong></div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Close</button><button class="btn btn-primary" onclick="window.print()">Print Receipt</button>`);
}

async function openPosModal() {
  const [pRes, cRes] = await Promise.all([apiFetch('api/products.php'), apiFetch('api/users.php?type=customers')]);
  const prods = (pRes.products || []).filter(p => Number(p.stock_qty) > 0);
  const custs = cRes.users || [];

  openAppModal('Record Walk-In / POS Sale', `
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Customer *</label>
        <select id="posCust" class="form-control">${custs.map(c => `<option value="${c.id}">${c.full_name} (${c.user_code})</option>`).join('')}</select>
      </div>
      <div class="form-group"><label class="form-label">Payment Method *</label>
        <select id="posPay" class="form-control"><option value="Cash">Cash</option><option value="GCash">GCash</option><option value="Maya">Maya</option><option value="Bank Transfer">Bank Transfer</option></select>
      </div>
    </div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Electronics Product *</label>
        <select id="posProd" class="form-control">${prods.map(p => `<option value="${p.id}">${p.name} — ${formatPeso(p.price)} (${p.stock_qty} left)</option>`).join('')}</select>
      </div>
      <div class="form-group"><label class="form-label">Quantity *</label>
        <input type="number" id="posQty" class="form-control" min="1" value="1">
      </div>
    </div>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Cancel</button><button class="btn btn-primary" onclick="submitPosSale()">Complete POS Sale</button>`);
}

async function submitPosSale() {
  const res = await apiFetch('api/orders.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      is_pos: true,
      customer_id: document.getElementById('posCust').value,
      order_type: 'Store Pickup',
      payment_method: document.getElementById('posPay').value,
      items: [{ product_id: document.getElementById('posProd').value, quantity: document.getElementById('posQty').value }]
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast('POS Sale recorded (' + res.order_code + ')!');
  renderPage(currentPage);
}

// ==========================================
// 9. CUSTOMER MANAGEMENT
// ==========================================
async function renderCustomers() {
  const data = await apiFetch('api/users.php?type=customers');
  cachedCustomers = data.users || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <div class="toolbar-filters">
        <input type="text" id="custSearch" class="form-control search-input" placeholder="Search customers..." oninput="drawCustomers()">
        <select id="custStatusFilter" class="form-control" style="width:auto;" onchange="drawCustomers()">
          <option value="">All Statuses</option>
          <option value="Active">Active</option>
          <option value="Inactive">Inactive</option>
        </select>
      </div>
      ${IS_ADMIN ? `<button class="btn btn-primary btn-sm" onclick="openUserForm(null,'customer')">+ Add Customer</button>` : ''}
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>ID</th><th>Full Name</th><th>Phone</th><th>Email</th><th>Orders</th><th>Total Purchases</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="custTableBody"></tbody>
    </table></div></div>
  `;
  drawCustomers();
}

function drawCustomers() {
  const q = (document.getElementById('custSearch')?.value || '').toLowerCase();
  const st = document.getElementById('custStatusFilter')?.value || '';
  const list = cachedCustomers.filter(c => {
    if (st && c.status !== st) return false;
    if (q && !c.full_name.toLowerCase().includes(q) && !c.email.toLowerCase().includes(q)) return false;
    return true;
  });
  document.getElementById('custTableBody').innerHTML = list.map(c => `
    <tr>
      <td><strong>${c.user_code}</strong></td>
      <td>${c.full_name}</td>
      <td>${c.contact_number || '-'}</td>
      <td>${c.email}</td>
      <td>${c.total_orders}</td>
      <td><strong>${formatPeso(c.total_purchases)}</strong></td>
      <td>${statusBadge(c.status)}</td>
      <td class="actions-cell">
        <button class="btn btn-outline btn-sm" onclick="viewCustomer(${c.id})">View</button>
        <button class="btn btn-outline btn-sm" onclick="openUserForm(${c.id},'customer')">Edit</button>
        <button class="btn ${c.status==='Active'?'btn-danger':'btn-success'} btn-sm" onclick="confirmToggleUserStatus(${c.id},'${c.full_name.replace(/'/g,"\\'")}','${c.status}','customers')">
          ${c.status === 'Active' ? 'Deactivate' : 'Activate'}
        </button>
      </td>
    </tr>`).join('');
}

async function viewCustomer(id) {
  const data = await apiFetch('api/users.php?id=' + id);
  if (!data.success) return;
  const u = data.user;
  openAppModal('Customer Profile — ' + u.full_name, `
    <div style="font-size:13.5px;margin-bottom:14px;">
      <strong>ID:</strong> ${u.user_code} &nbsp;|&nbsp; <strong>Status:</strong> ${statusBadge(u.status)}<br>
      <strong>Email:</strong> ${u.email} &nbsp;|&nbsp; <strong>Phone:</strong> ${u.contact_number || '-'}<br>
      <strong>Address:</strong> ${u.address || '-'}
    </div>
    <h4 style="margin-bottom:8px;">Order History</h4>
    <table>
      <thead><tr><th>Order ID</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
      <tbody>${u.orders.length === 0 ? '<tr><td colspan="4">No orders yet.</td></tr>' :
        u.orders.map(o => `<tr><td><strong>${o.order_code}</strong></td><td>${o.created_at}</td><td>${formatPeso(o.total_amount)}</td><td>${statusBadge(o.order_status)}</td></tr>`).join('')}</tbody>
    </table>
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Close</button>`, 'modal-lg');
}

// ==========================================
// 10. REPORTS & ANALYTICS
// ==========================================
async function renderReports() {
  const cRes = await apiFetch('api/categories.php');
  cachedCategories = cRes.categories || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="card no-print" style="margin-bottom:20px;">
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Report Type</label>
          <select id="repType" class="form-control">
            <option value="sales">Sales Report</option>
            <option value="product_sales">Product Sales Report</option>
            <option value="inventory">Inventory Valuation Report</option>
            <option value="low_stock">Low Stock Report</option>
            <option value="customers">Customer Report</option>
            <option value="orders">Order Report</option>
            <option value="transactions">Transaction Report</option>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Category (Optional)</label>
          <select id="repCat" class="form-control">
            <option value="">All Categories</option>
            ${cachedCategories.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Date From</label><input type="date" id="repFrom" class="form-control"></div>
        <div class="form-group"><label class="form-label">Date To</label><input type="date" id="repTo" class="form-control"></div>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="btn btn-primary" onclick="generateReport()">Generate Report</button>
        <button class="btn btn-outline" onclick="exportReportCsv()">Export CSV</button>
        <button class="btn btn-outline" onclick="window.print()">Print Report</button>
      </div>
    </div>
    <div id="reportOutput"></div>
  `;
  generateReport();
}

async function generateReport() {
  const type = document.getElementById('repType').value;
  const cat  = document.getElementById('repCat').value;
  const from = document.getElementById('repFrom').value;
  const to   = document.getElementById('repTo').value;
  const data = await apiFetch(`api/reports.php?type=${type}&category_id=${cat}&date_from=${from}&date_to=${to}`);
  if (!data.success) return;
  window._lastReport = data;
  const rows = data.rows || [];
  const cols = rows.length > 0 ? Object.keys(rows[0]) : [];

  document.getElementById('reportOutput').innerHTML = `
    <div class="card">
      <div class="card-header">
        <span class="card-title">${data.title}</span>
        <span class="badge badge-maroon">${data.summary.total_records} Records ${data.summary.total_sales !== undefined ? ' | Total: ' + formatPeso(data.summary.total_sales) : (data.summary.total_valuation !== undefined ? ' | Valuation: ' + formatPeso(data.summary.total_valuation) : '')}</span>
      </div>
      ${rows.length === 0 ? '<p>No records match the selected filters.</p>' : `
        <div class="table-wrap"><table>
          <thead><tr>${cols.map(c => `<th>${c.replace(/_/g,' ')}</th>`).join('')}</tr></thead>
          <tbody>${rows.map(r => `<tr>${cols.map(c => `<td>${r[c] ?? ''}</td>`).join('')}</tr>`).join('')}</tbody>
        </table></div>`}
    </div>
  `;
}

function exportReportCsv() {
  const rep = window._lastReport;
  if (!rep || !rep.rows || rep.rows.length === 0) return showToast('No report data to export.', 'error');
  const cols = Object.keys(rep.rows[0]);
  const csv = [cols.join(','), ...rep.rows.map(r => cols.map(c => `"${String(r[c] ?? '').replace(/"/g,'""')}"`).join(','))].join('\n');
  const blob = new Blob([csv], { type: 'text/csv' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = rep.title.toLowerCase().replace(/\s+/g, '_') + '.csv';
  a.click();
}

// ==========================================
// 11. USER & STAFF MANAGEMENT
// ==========================================
async function renderUsers() {
  const data = await apiFetch('api/users.php?type=staff');
  cachedUsers = data.users || [];
  document.getElementById('pageContent').innerHTML = `
    <div class="toolbar">
      <input type="text" id="usrSearch" class="form-control search-input" placeholder="Search staff or admin..." oninput="drawUsers()">
      <button class="btn btn-primary btn-sm" onclick="openUserForm(null,'staff')">+ Add Staff / Admin</button>
    </div>
    <div class="card"><div class="table-wrap"><table>
      <thead><tr><th>ID</th><th>Full Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="usrTableBody"></tbody>
    </table></div></div>
  `;
  drawUsers();
}

function drawUsers() {
  const q = (document.getElementById('usrSearch')?.value || '').toLowerCase();
  const list = cachedUsers.filter(u => u.full_name.toLowerCase().includes(q) || u.username.toLowerCase().includes(q) || u.email.toLowerCase().includes(q));
  document.getElementById('usrTableBody').innerHTML = list.map(u => `
    <tr>
      <td><strong>${u.user_code}</strong></td>
      <td>${u.full_name}</td>
      <td>${u.username}</td>
      <td>${u.email}</td>
      <td>${u.contact_number || '-'}</td>
      <td><span class="badge badge-maroon">${u.role.toUpperCase()}</span></td>
      <td>${statusBadge(u.status)}</td>
      <td class="actions-cell">
        <button class="btn btn-outline btn-sm" onclick="openUserForm(${u.id},'staff')">Edit</button>
        <button class="btn ${u.status==='Active'?'btn-danger':'btn-success'} btn-sm" onclick="confirmToggleUserStatus(${u.id},'${u.full_name.replace(/'/g,"\\'")}','${u.status}','users')">
          ${u.status === 'Active' ? 'Deactivate' : 'Activate'}
        </button>
      </td>
    </tr>`).join('');
}

function openUserForm(id = null, context = 'staff') {
  const pool = context === 'customer' ? cachedCustomers : cachedUsers;
  const u = id ? pool.find(x => Number(x.id) === Number(id)) : null;
  openAppModal(u ? 'Edit Account' : 'Add Account', `
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Full Name *</label><input id="ufName" class="form-control" value="${u?u.full_name:''}"></div>
      <div class="form-group"><label class="form-label">Username *</label><input id="ufUser" class="form-control" value="${u?u.username:''}"></div>
    </div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Email *</label><input id="ufEmail" class="form-control" value="${u?u.email:''}"></div>
      <div class="form-group"><label class="form-label">Phone</label><input id="ufPhone" class="form-control" value="${u?(u.contact_number||''):''}"></div>
    </div>
    <div class="form-group"><label class="form-label">Address</label><input id="ufAddr" class="form-control" value="${u?(u.address||''):''}"></div>
    <div class="form-grid-2">
      <div class="form-group"><label class="form-label">Role</label>
        <select id="ufRole" class="form-control" ${!IS_ADMIN?'disabled':''}>
          ${context==='customer'
            ? `<option value="customer" selected>Customer</option>`
            : `<option value="staff" ${!u||u.role==='staff'?'selected':''}>Staff</option><option value="admin" ${u&&u.role==='admin'?'selected':''}>Admin</option>`}
        </select>
      </div>
      <div class="form-group"><label class="form-label">Status</label>
        <select id="ufStatus" class="form-control"><option value="Active" ${!u||u.status==='Active'?'selected':''}>Active</option><option value="Inactive" ${u&&u.status==='Inactive'?'selected':''}>Inactive</option></select>
      </div>
    </div>
    ${!u ? `<div class="form-group"><label class="form-label">Initial Password</label><input type="password" id="ufPass" class="form-control" value="staff123"></div>` : ''}
  `, `<button class="btn btn-outline" onclick="closeAppModal()">Cancel</button><button class="btn btn-primary" onclick="saveUser(${u?u.id:'null'},'${context}')">Save Account</button>`);
}

async function saveUser(id, context) {
  const payload = {
    id,
    full_name: document.getElementById('ufName').value.trim(),
    username: document.getElementById('ufUser').value.trim(),
    email: document.getElementById('ufEmail').value.trim(),
    contact_number: document.getElementById('ufPhone').value.trim(),
    address: document.getElementById('ufAddr').value.trim(),
    role: document.getElementById('ufRole').value,
    status: document.getElementById('ufStatus').value
  };
  if (!id) payload.password = document.getElementById('ufPass').value;
  const res = await apiFetch('api/users.php', {
    method: id ? 'PUT' : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (!res.success) return showToast(res.message, 'error');
  closeAppModal();
  showToast(res.message);
  context === 'customer' ? renderCustomers() : renderUsers();
}

function confirmToggleUserStatus(id, name, currentStatus, pageBack) {
  const nextStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
  const actionWord = currentStatus === 'Active' ? 'Deactivate' : 'Activate';
  openAppModal(`Confirm ${actionWord} Account`, `<p>Are you sure you want to ${actionWord.toLowerCase()} <strong>${name}</strong>?</p>`, `
    <button class="btn btn-outline" onclick="closeAppModal()">Cancel</button>
    <button class="btn ${currentStatus==='Active'?'btn-danger':'btn-success'}" onclick="toggleUserStatus(${id},'${nextStatus}','${pageBack}')">${actionWord}</button>
  `, 'modal-sm');
}

async function toggleUserStatus(id, nextStatus, pageBack) {
  const res = await apiFetch('api/users.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, status: nextStatus })
  });
  closeAppModal();
  if (!res.success) return showToast(res.message, 'error');
  showToast('Account status updated to ' + nextStatus + '.');
  pageBack === 'customers' ? renderCustomers() : renderUsers();
}

// ==========================================
// 12. SETTINGS
// ==========================================
async function renderSettings() {
  const data = await apiFetch('api/settings.php');
  const s = data.settings || {};
  document.getElementById('pageContent').innerHTML = `
    <div class="card">
      <div class="card-header"><span class="card-title">ElectroHub Business &amp; System Settings</span></div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Business Name</label><input id="setBizName" class="form-control" value="${s.business_name||'ElectroHub'}"></div>
        <div class="form-group"><label class="form-label">Contact Number</label><input id="setPhone" class="form-control" value="${s.contact_number||''}"></div>
      </div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Email Address</label><input id="setEmail" class="form-control" value="${s.email_address||''}"></div>
        <div class="form-group"><label class="form-label">Business Address</label><input id="setAddr" class="form-control" value="${s.business_address||''}"></div>
      </div>
      <div class="form-group"><label class="form-label">Business Description</label><textarea id="setDesc" class="form-control" rows="2">${s.business_description||''}</textarea></div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Default Reorder Level</label><input type="number" id="setReorder" class="form-control" value="${s.default_reorder_level||5}"></div>
        <div class="form-group"><label class="form-label">Standard Delivery Fee (₱)</label><input type="number" id="setDelFee" class="form-control" value="${s.delivery_fee||150}"></div>
      </div>
      <div style="display:flex;gap:10px;margin-top:10px;">
        <button class="btn btn-primary" onclick="saveSettings()">Save Changes</button>
      </div>
    </div>
  `;
}

async function saveSettings() {
  const res = await apiFetch('api/settings.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      business_name: document.getElementById('setBizName').value.trim(),
      contact_number: document.getElementById('setPhone').value.trim(),
      email_address: document.getElementById('setEmail').value.trim(),
      business_address: document.getElementById('setAddr').value.trim(),
      business_description: document.getElementById('setDesc').value.trim(),
      default_reorder_level: document.getElementById('setReorder').value,
      delivery_fee: document.getElementById('setDelFee').value
    })
  });
  if (!res.success) return showToast(res.message, 'error');
  showToast('Settings saved successfully.');
}

// Initial Load
navigateTo('dashboard');
