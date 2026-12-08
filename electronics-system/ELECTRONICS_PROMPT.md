DESIGN A FULLY INTERACTIVE DESKTOP WEB APPLICATION FOR ELECTRONICS
==================================================
IMPORTANT — READ FIRST
==================================================
Create a realistic, fully interactive prototype for ElectroHub, an electronics-selling and online electronics ordering management system.
The system must focus ONLY on ELECTRONICS.
DO NOT include other businesses, non-electronics organizations, rental spaces, or multi-organization management features.
DO NOT CREATE A STATIC UI MOCKUP.
DO NOT place the interface inside a laptop, phone, monitor, or device frame.
The web application must fill the viewport directly.
Use a desktop layout such as 1440 × 900 or 1920 × 1080.
The final result must look and behave like a real ELECTRONICS business management web application.
==================================================
1. ELECTRONICS BUSINESS OVERVIEW
==================================================
An electronics-selling business that manages electronics products, suppliers, purchases, customers, inventory, sales transactions, orders, and staff.
The system is used by the ElectroHub Administrator, Staff, and Customers.

Main system users:
ADMIN
- Manage products and categories.
- Manage suppliers and purchase orders.
- Monitor inventory and stock levels.
- Manage customer accounts.
- View and process orders.
- Monitor sales transactions.
- Manage staff and user accounts.
- Generate sales and inventory reports.
- Monitor business performance.

STAFF
- View available electronics products.
- Process customer orders.
- Update order statuses.
- Record POS sales transactions.
- Monitor product inventory and record stock in/out.
- Check stock availability.

CUSTOMER
- Browse electronics products.
- View product prices, warranty, and availability.
- Add products to the cart.
- Place orders (Delivery or Store Pickup).
- View order details and status timeline.
- View order history.

The system must have role-based access so each user sees only the features appropriate to their role.
==================================================
2. DESIGN STYLE AND BRANDING
==================================================
Create a modern, clean, professional electronics-selling management system.
Visual style:
- Professional and modern design.
- White or light cream background.
- Maroon as the primary brand color.
- Dark charcoal text.
- Light gray secondary backgrounds.
- Green for available or in-stock products.
- Yellow or orange for low-stock warnings.
- Red for out-of-stock or cancelled statuses.
- Rounded cards and clean tables.
- Clean, recognizable electronics product illustrations/images (Smartphones, Laptops, Desktop Computers, Keyboards, Computer Mice, Monitors, Printers, Headphones, Speakers, Chargers, Computer Accessories).
- Clear typography and consistent spacing.
- Professional charts and dashboard cards.

Branding:
- Business name: ElectroHub
- Tagline: ELECTRONICS BUSINESS MANAGEMENT SYSTEM

Reusable components:
- Sidebar and header.
- Navigation items.
- Product cards and product illustrations.
- Buttons and forms.
- Tables and filters.
- Modals and dropdowns.
- Search fields.
- Status badges.
- Toast notifications.
- Charts and summary cards.
==================================================
3. LOGIN PAGE
==================================================
Create a standalone desktop login page.
Left section:
- ElectroHub logo.
- Badge: ELECTRONICS BUSINESS MANAGEMENT SYSTEM.
- Heading: "Smarter Business."
- Description: "Manage your electronics products, inventory, suppliers, customer orders, and sales in one convenient workspace."
- Three category indicators:
  - Computing & Laptops
  - Mobile & Audio
  - Peripherals & Accessories
- Bottom text: "Quality Electronics Products · Reliable Inventory · Easy Ordering"

Right section:
- Heading: "Welcome Back"
- Description: "Sign in to access your ElectroHub account."
- Fields: Username or Email, Password (with Show/Hide toggle).
- Role selector: Admin, Staff, Customer.
- Primary button: LOGIN
- Interactions: Role-based redirect, empty field validation, invalid credential error message, password visibility toggle, customer registration modal.
==================================================
4. ADMIN SIDEBAR AND NAVIGATION
==================================================
Fixed left sidebar with the ElectroHub logo and ADMIN PANEL / STAFF PANEL label.
Navigation items:
1. Dashboard
2. Products
3. Categories
4. Inventory
5. Suppliers
6. Purchases
7. Orders
8. Sales & Transactions
9. Customers
10. Reports
11. User Management
12. Settings
13. Logout

Every navigation item opens its corresponding module, with a visible maroon highlight on the active item.
==================================================
5. ADMIN DASHBOARD
==================================================
Summary cards (all clickable):
- Total Products -> Products page.
- Total Customers -> Customers page.
- Total Orders -> Orders page.
- Total Sales (in Philippine pesos ₱) -> Sales & Transactions page.
- Total Inventory -> Inventory page.
- Low Stock Alerts -> Inventory filtered to low-stock items.

Sales overview:
- Daily sales trend chart.
- Inventory distribution by category.
- Best-selling electronics products.
- Recent orders.
- Low-stock alerts.
- Date filters: Today, This Week, This Month, All Time.
==================================================
6. PRODUCT MANAGEMENT — ELECTRONICS CATALOG
==================================================
Organize electronics products into three core categories:
- Computing & Laptops (Laptops, Desktop Computers, Monitors)
- Mobile & Audio (Smartphones, Headphones, Speakers)
- Peripherals & Accessories (Keyboards, Computer Mice, Printers, Chargers, Computer Accessories)

Product display:
- Grid view of product cards + Table view toggle.
- Each card shows product illustration, name, product ID, category, price in ₱, unit, available stock, stock status badge, View Details, Edit, and Delete buttons.

Product management functions:
- Search by name or ID, filter by category, filter by stock status, sort by name/price/stock.
- Full CRUD: Add Product, View Product, Edit Product, Delete Product (with confirmation modal).
- Fields: Product Name, Product ID, Category, Supplier, Description, Unit of Measurement, Unit Price (₱), Quantity on Hand, Reorder Level, Warranty (Months), Serial/Batch Number, Icon, Product Status.
==================================================
7. CATEGORY MANAGEMENT
==================================================
Default categories:
- Computing & Laptops — Laptops, desktop computers, monitors, and workstation hardware.
- Mobile & Audio — Smartphones, wireless headphones, speakers, and portable audio gear.
- Peripherals & Accessories — Keyboards, computer mice, printers, chargers, and essential accessories.

Functions: Add Category, Edit Category, View Products (opens filtered product list), Search Categories, Delete Category (prevented if category still contains products).
==================================================
8. SUPPLIER & PURCHASE MANAGEMENT
==================================================
Supplier Management:
- Supplier ID, Company Name, Contact Person, Email, Phone, Address, Product Count, Status, Actions (Add, Edit, Delete, Search).

Purchase Management:
- Purchase Order Code, Supplier, Electronics Product, Quantity, Unit Cost (₱), Total Cost (₱), Status (Pending, Received, Cancelled), Date.
- Marking a purchase order as Received automatically increments product stock and records a stock movement entry.
==================================================
9. CUSTOMER MANAGEMENT
==================================================
Display: Customer ID, Full Name, Contact Number, Email, Total Orders, Total Purchases (₱), Account Status, Actions.
Functions: Search customers, filter by status, View Customer Details (including order history), Add/Edit Customer, Activate/Deactivate with confirmation modal.
==================================================
10. ORDER & TRANSACTION MANAGEMENT
==================================================
Order Management:
- Order ID, Customer Name, Order Date, Items, Total Amount (₱), Payment Method (Cash, Cash on Delivery, Cash on Pickup, GCash, Maya, Bank Transfer), Payment Status (Unpaid, Paid, Partially Paid, Refunded), Order Status (Pending, Confirmed, Preparing, Ready for Pickup, Out for Delivery, Completed, Cancelled).
- Update status immediately, deduct stock once without double-deduction, cancel with confirmation modal and stock restoration.

Sales & Transactions:
- Transaction ID, Order ID, Customer, Date, Payment Method, Subtotal, Total Amount (₱), Payment Status, View/Print Receipt, and `+ Record POS Sale`.
==================================================
11. INVENTORY MANAGEMENT
==================================================
Display: Product Code, Product Name, Category, Quantity on Hand, Unit, Reorder Level, Warranty (Months), Batch Number, Stock Status (Green: In Stock, Yellow: Low Stock, Red: Out of Stock), Actions.
Functions: Search, Filter by Stock Status, Record Stock In, Record Stock Out, View Stock Movement History.
==================================================
12. USER MANAGEMENT, REPORTS, SETTINGS & LOGOUT
==================================================
User Management:
- Staff & Admin accounts with Add, Edit, Activate/Deactivate (confirmation modal showing only the opposite action).

Reports & Analytics:
- Sales Report, Product Sales Report, Inventory Valuation Report, Low Stock Report, Customer Report, Order Report, Transaction Report.
- Filters: Report Type, Category, Date From, Date To.
- Actions: Generate Report, Export CSV, Print Report.

Settings:
- Business Profile (ElectroHub), Contact Number, Email, Business Address, Description, Default Reorder Level, Delivery Fee (₱).

Logout:
- Confirmation modal: "Confirm Logout" — "Are you sure you want to log out of your ElectroHub account?"
==================================================
13. CUSTOMER SHOPPING PAGE & CHECKOUT
==================================================
Header: ElectroHub logo, Home, Shop Products, My Orders, Cart (live count), User/Login, Logout.
Homepage: "Quality Electronics for Every Workspace." + Shop Now button + 3 Category Banners + Electronics Product Cards with stock-capped quantity selector and Add to Cart.
Shopping Cart & Checkout: +/- quantity, remove item, Delivery (₱150) or Store Pickup (Free), Payment options, stock validation, unique order ID generation, duplicate submission prevention, and My Orders timeline.
