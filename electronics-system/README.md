# ElectroHub — Electronics Shop Management System (XAMPP + VS Code)

A complete, full-stack **Electronics Shop Management System** built with **HTML/CSS/JavaScript**, **PHP 8+**, and **MySQL (XAMPP / phpMyAdmin)**.

## Demo Accounts

| Role | Email / Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@electrohub.ph` / `admin` | `admin123` |
| **Staff** | `staff@electrohub.ph` / `staff` | `staff123` |
| **Customer** | `customer@electrohub.ph` / `customer` | `customer123` |

## Modules Included
1. **Login & Registration (`login.php`)** — Role-based login (Admin, Staff, Customer), password toggle, demo quick-fill, and customer self-registration.
2. **Customer Online Store (`index.php`)** — Browse electronics catalog (Smartphones, Laptops, Desktops, Monitors, Keyboards, Mice, Printers, Headphones, Speakers, Chargers, Accessories), live shopping cart, checkout (Delivery / Store Pickup, GCash / Maya / COD / Bank Transfer), and My Orders with status timeline.
3. **Admin & Staff Management Portal (`dashboard.php`)**:
   - **Dashboard** — Clickable summary KPIs, date range filter, daily sales chart, inventory distribution, best-selling products, low-stock alerts, recent orders.
   - **Product Management** — Grid & Table views, full CRUD, search/category/stock filters, sorting.
   - **Category Management** — Add, edit, view products, delete protection if category contains products.
   - **Inventory Management** — Stock In, Stock Out, stock movement history, In Stock / Low Stock / Out of Stock rules.
   - **Supplier Management** — Full CRUD for electronics suppliers.
   - **Purchase Management** — Create supplier purchase orders and mark as Received to auto-increment inventory.
   - **Order Management** — View order details, update order/payment status, cancel with automatic stock restoration.
   - **Sales & Transactions** — Transaction table, official receipt printing, and `+ Record POS Sale`.
   - **Customer Management** — View customer profiles & order history, edit, activate/deactivate.
   - **Reports & Analytics** — Sales, Product Sales, Inventory Valuation, Low Stock, Customer, Order, and Transaction reports with CSV Export and Print.
   - **User & Staff Management** — Add/edit staff & admin accounts, activate/deactivate with confirmation modal.
   - **Settings** — Business profile, default reorder level, and delivery fee configuration.

## How to Run in XAMPP & Visual Studio Code
1. Copy the `electronics-system` folder into `C:\xampp\htdocs\` (so the path is `C:\xampp\htdocs\electronics-system`).
2. Open **XAMPP Control Panel** and click **Start** on both **Apache** and **MySQL**.
3. *(Optional)* Import `database/electronics_db.sql` in `http://localhost/phpmyadmin`, **or** simply open the app — `config/db.php` automatically creates the `electronics_db` database, all tables, and realistic electronics seed data on first load.
4. Open `http://localhost/electronics-system/login.php` (or `http://localhost/electronics-system/index.php`) in your browser.
5. Open the `electronics-system` folder in **Visual Studio Code** to view or customize any frontend or backend file.
