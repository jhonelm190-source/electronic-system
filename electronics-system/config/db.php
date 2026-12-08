<?php
// ElectroHub — Database Connection & Auto-Initialization (Local XAMPP & TiDB Cloud / Vercel)

/**
 * Load key=value pairs from project root .env if present (for local testing without committing secrets).
 */
function load_local_env(string $envPath): void {
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

load_local_env(__DIR__ . '/../.env');

function env_or_default(string $key, string $default): string {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    return $default;
}

define('DB_HOST', env_or_default('DB_HOST', 'localhost'));
define('DB_PORT', env_or_default('DB_PORT', '3306'));
define('DB_USER', env_or_default('DB_USER', 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : (string)($_ENV['DB_PASS'] ?? ''));
define('DB_NAME', env_or_default('DB_NAME', 'electronics_db'));

/**
 * Database-backed PHP session handler for stateless serverless environments (Vercel).
 */
class DbSessionHandler implements SessionHandlerInterface {
    private static bool $tableEnsured = false;

    private function ensureTable(PDO $pdo): void {
        if (self::$tableEnsured) {
            return;
        }
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `php_sessions` (
                `id` VARCHAR(128) NOT NULL PRIMARY KEY,
                `data` MEDIUMTEXT NOT NULL,
                `updated_at` INT UNSIGNED NOT NULL
            ) ENGINE=InnoDB"
        );
        self::$tableEnsured = true;
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        try {
            $pdo = get_db_connection();
            $this->ensureTable($pdo);
            $stmt = $pdo->prepare("SELECT `data` FROM `php_sessions` WHERE `id` = ? AND `updated_at` >= ?");
            $stmt->execute([$id, time() - (int)ini_get('session.gc_maxlifetime')]);
            $row = $stmt->fetch();
            return $row ? (string)$row['data'] : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool {
        try {
            $pdo = get_db_connection();
            $this->ensureTable($pdo);
            $stmt = $pdo->prepare(
                "INSERT INTO `php_sessions` (`id`, `data`, `updated_at`) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `updated_at` = VALUES(`updated_at`)"
            );
            return $stmt->execute([$id, $data, time()]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool {
        try {
            $pdo = get_db_connection();
            $this->ensureTable($pdo);
            $stmt = $pdo->prepare("DELETE FROM `php_sessions` WHERE `id` = ?");
            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false {
        try {
            $pdo = get_db_connection();
            $this->ensureTable($pdo);
            $stmt = $pdo->prepare("DELETE FROM `php_sessions` WHERE `updated_at` < ?");
            $stmt->execute([time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    if (getenv('VERCEL') || !in_array(strtolower(DB_HOST), ['localhost', '127.0.0.1'], true)) {
        session_set_save_handler(new DbSessionHandler(), true);
        session_set_cookie_params([
            'lifetime' => 86400,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_start();
}

function get_db_connection(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $isLocal = in_array(strtolower(DB_HOST), ['localhost', '127.0.0.1'], true);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $caPath = __DIR__ . '/ca.pem';
        if (!$isLocal && is_file($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }

        if ($isLocal) {
            // Connect without DB first on local XAMPP so we can auto-create electronics_db if missing
            $serverPdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                $options
            );
            $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            $options
        );

        initialize_schema_and_seed($pdo);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed. Please check database configuration.'
        ]);
        exit;
    }
}

function initialize_schema_and_seed(PDO $pdo): void {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
    if (!$tableCheck) {
        $schemaPath = __DIR__ . '/../database/electronics_db.sql';
        if (file_exists($schemaPath)) {
            $sql = file_get_contents($schemaPath);
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            $sql = preg_replace('/CREATE DATABASE.*?;/is', '', $sql);
            $sql = preg_replace('/USE\s+`?electronics_db`?;/is', '', $sql);
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $stmt) {
                if ($stmt !== '') {
                    $pdo->exec($stmt);
                }
            }
        }
    }

    // Seed initial data if users table is empty
    $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount > 0) {
        return;
    }

    // 1. Seed Users (Admin, Staff, Customers)
    $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $staffPass = password_hash('staff123', PASSWORD_DEFAULT);
    $custPass  = password_hash('customer123', PASSWORD_DEFAULT);

    $userStmt = $pdo->prepare("INSERT INTO users (user_code, full_name, username, email, password_hash, contact_number, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $seedUsers = [
        ['USR-001', 'Elena Reyes', 'admin', 'admin@electrohub.ph', $adminPass, '0917-555-0101', '128 Ayala Ave, Makati City', 'admin', 'Active'],
        ['USR-002', 'Marco Santos', 'staff', 'staff@electrohub.ph', $staffPass, '0918-555-0102', '45 Ortigas Center, Pasig City', 'staff', 'Active'],
        ['USR-003', 'Clarisse Mendoza', 'cmendoza', 'clarisse@electrohub.ph', $staffPass, '0919-555-0103', '78 Bonifacio High St, Taguig', 'staff', 'Active'],
        ['USR-004', 'Derrick Lim', 'dlim_tech', 'derrick@electrohub.ph', $staffPass, '0920-555-0104', '12 Shaw Blvd, Mandaluyong', 'staff', 'Inactive'],
        ['CUST-001', 'Juan Dela Cruz', 'customer', 'customer@electrohub.ph', $custPass, '0917-801-2233', '24 Katipunan Ave, Quezon City', 'customer', 'Active'],
        ['CUST-002', 'Sofia Villanueva', 'svillanueva', 'sofia.v@gmail.com', $custPass, '0918-802-3344', '88 Taft Ave, Manila', 'customer', 'Active'],
        ['CUST-003', 'Rafael Bautista', 'rbautista', 'rafael.b@gmail.com', $custPass, '0919-803-4455', '310 Alabang-Zapote Rd, Muntinlupa', 'customer', 'Active'],
        ['CUST-004', 'Bea Navarro', 'bnavarro', 'bea.n@gmail.com', $custPass, '0921-804-5566', '15 Commonwealth Ave, Quezon City', 'customer', 'Inactive'],
    ];
    foreach ($seedUsers as $u) {
        $userStmt->execute($u);
    }

    // 2. Seed Categories
    $catStmt = $pdo->prepare("INSERT INTO categories (name, description, status) VALUES (?, ?, ?)");
    $seedCategories = [
        ['Computing & Laptops', 'Laptops, desktop computers, monitors, and workstation hardware.', 'Active'],
        ['Mobile & Audio', 'Smartphones, wireless headphones, speakers, and portable audio gear.', 'Active'],
        ['Peripherals & Accessories', 'Keyboards, computer mice, printers, chargers, and essential accessories.', 'Active'],
    ];
    foreach ($seedCategories as $c) {
        $catStmt->execute($c);
    }

    // 3. Seed Suppliers
    $supStmt = $pdo->prepare("INSERT INTO suppliers (supplier_code, company_name, contact_person, email, contact_number, address, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $seedSuppliers = [
        ['SUP-001', 'TechDistro Philippines Inc.', 'Arthur Tan', 'orders@techdistro.ph', '(02) 8555-1200', 'BGC Corporate Center, Taguig City', 'Active'],
        ['SUP-002', 'NexGen Peripherals Corp.', 'Marisol Ong', 'sales@nexgen.ph', '(02) 8555-2400', 'Greenhills Tech Hub, San Juan', 'Active'],
        ['SUP-003', 'Apex Mobile & Audio Supply', 'Kevin Chua', 'supply@apexmobile.ph', '(02) 8555-3600', 'Binondo Commercial District, Manila', 'Active'],
        ['SUP-004', 'GlobalPrint & Power Systems', 'Lorna Garcia', 'b2b@globalprint.ph', '(02) 8555-4800', 'Eastwood Cyberpark, Quezon City', 'Active'],
    ];
    foreach ($seedSuppliers as $s) {
        $supStmt->execute($s);
    }

    // 4. Seed 40 Realistic Electronics Products
    $prodStmt = $pdo->prepare("INSERT INTO products (product_code, name, category_id, supplier_id, description, unit, price, stock_qty, reorder_level, warranty_months, serial_batch, image_key, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $seedProducts = [
        ['EL-001', 'ProBook 15 Ultrabook Laptop', 1, 1, '15.6-inch FHD IPS, Intel Core i7, 16GB RAM, 512GB NVMe SSD, aluminum chassis.', 'unit', 42990.00, 14, 5, 24, 'BATCH-LP2601', 'laptop', 'Active'],
        ['EL-002', 'NovaStation X7 Desktop Computer', 1, 1, 'Mid-tower workstation PC with Ryzen 7 processor, 16GB DDR5, 1TB SSD.', 'unit', 38500.00, 8, 3, 24, 'BATCH-DT2602', 'desktop', 'Active'],
        ['EL-003', 'UltraView 27" IPS Monitor', 1, 1, '27-inch QHD 144Hz frameless IPS display with USB-C and height-adjustable stand.', 'unit', 11490.00, 16, 5, 36, 'BATCH-MN2603', 'monitor', 'Active'],
        ['EL-004', 'ZenPhone 15 Pro 5G Smartphone', 2, 3, '6.7-inch AMOLED 120Hz display, 256GB storage, triple 50MP camera system.', 'unit', 34990.00, 18, 5, 12, 'BATCH-SP2604', 'smartphone', 'Active'],
        ['EL-005', 'AeroSound ANC Wireless Headphones', 2, 3, 'Active Noise Cancelling over-ear Bluetooth 5.3 headphones, 40-hour battery.', 'pcs', 4290.00, 25, 6, 12, 'BATCH-HP2605', 'headphones', 'Active'],
        ['EL-006', 'PulseBeat 360 Bluetooth Speaker', 2, 3, 'Water-resistant IPX7 portable stereo speaker with deep bass and 18h playtime.', 'pcs', 2890.00, 4, 5, 12, 'BATCH-SK2606', 'speaker', 'Active'],
        ['EL-007', 'MechaType RGB Mechanical Keyboard', 3, 2, 'Hot-swappable 87-key TKL mechanical keyboard with tactile switches and RGB.', 'pcs', 2450.00, 22, 6, 12, 'BATCH-KB2607', 'keyboard', 'Active'],
        ['EL-008', 'SwiftGlide Wireless Ergonomic Mouse', 3, 2, 'Dual-mode 2.4GHz + Bluetooth optical mouse with silent clicks and 4000 DPI.', 'pcs', 1190.00, 30, 8, 12, 'BATCH-MS2608', 'mouse', 'Active'],
        ['EL-009', 'EcoJet Wi-Fi All-in-One Printer', 3, 4, 'Wireless ink-tank color printer, scanner, and copier with duplex printing.', 'unit', 8950.00, 3, 4, 12, 'BATCH-PR2609', 'printer', 'Active'],
        ['EL-010', 'VoltFast 65W GaN USB-C Charger', 3, 4, 'Compact 3-port GaN fast charger supporting PD 3.0 for laptops and phones.', 'pcs', 1350.00, 40, 10, 12, 'BATCH-CH2610', 'charger', 'Active'],
        ['EL-011', 'HubLink 7-in-1 USB-C Docking Accessory', 3, 2, 'Aluminum USB-C hub with 4K HDMI, 100W PD pass-through, SD card & USB 3.0.', 'pcs', 1690.00, 19, 5, 12, 'BATCH-AC2611', 'accessory', 'Active'],
        ['EL-012', 'Precision 24" FHD Office Monitor', 1, 1, '24-inch Full HD anti-glare office monitor with low blue-light mode.', 'unit', 7850.00, 0, 4, 24, 'BATCH-MN2612', 'el-012', 'Active'],
        ['EL-013', 'AeroBook Air 14 Student Laptop', 1, 1, '14-inch FHD IPS, Intel Core i5, 8GB RAM, 512GB SSD, lightweight 1.3kg.', 'unit', 31990.00, 15, 5, 24, 'BATCH-LP2613', 'el-013', 'Active'],
        ['EL-014', 'TitanBlade 16 Gaming Laptop', 1, 1, '16-inch 165Hz QHD, Core i9, RTX 4060 8GB, 32GB DDR5, 1TB NVMe SSD.', 'unit', 74990.00, 6, 3, 24, 'BATCH-LP2614', 'gaming-laptop', 'Active'],
        ['EL-015', 'ThinkCore Business Mini Desktop', 1, 1, 'Compact SFF desktop PC, Intel Core i5, 16GB RAM, 512GB SSD, Wi-Fi 6.', 'unit', 26500.00, 11, 4, 24, 'BATCH-DT2615', 'el-015', 'Active'],
        ['EL-016', 'CreatorPro i9 Studio Desktop', 1, 1, 'High-performance editing desktop with 64GB RAM, 2TB SSD, liquid cooling.', 'unit', 89900.00, 4, 2, 36, 'BATCH-DT2616', 'el-016', 'Active'],
        ['EL-017', 'CurveMax 34" Ultrawide Monitor', 1, 1, '34-inch UWQHD 1500R curved VA monitor, 165Hz, HDR400, DisplayPort & HDMI.', 'unit', 21990.00, 7, 3, 36, 'BATCH-MN2617', 'el-017', 'Active'],
        ['EL-018', 'ViewLite 22" Compact LED Monitor', 1, 1, '21.5-inch Full HD 75Hz budget office monitor with VESA mount support.', 'unit', 5490.00, 20, 5, 24, 'BATCH-MN2618', 'el-018', 'Active'],
        ['EL-019', 'NovaPhone Lite 5G Smartphone', 2, 3, '6.5-inch 90Hz display, 128GB storage, 5000mAh battery, dual 48MP camera.', 'unit', 14990.00, 24, 6, 12, 'BATCH-SP2619', 'el-019', 'Active'],
        ['EL-020', 'GalaxyEdge S25 Ultra Smartphone', 2, 3, '6.8-inch Dynamic AMOLED 2X, 512GB, stylus support, 200MP quad camera.', 'unit', 58990.00, 9, 4, 12, 'BATCH-SP2620', 'el-020', 'Active'],
        ['EL-021', 'PixelWave 9A Camera Smartphone', 2, 3, '6.3-inch OLED 120Hz, 256GB, computational AI photography, IP68.', 'unit', 24990.00, 13, 5, 12, 'BATCH-SP2621', 'el-021', 'Active'],
        ['EL-022', 'StudioBeat Pro Wired Headphones', 2, 3, 'Closed-back studio monitoring headphones with 50mm neodymium drivers.', 'pcs', 3490.00, 17, 5, 12, 'BATCH-HP2622', 'el-022', 'Active'],
        ['EL-023', 'SportPods True Wireless Earbuds', 2, 3, 'IPX5 sweatproof Bluetooth 5.3 earbuds with wireless charging case.', 'pcs', 1990.00, 32, 8, 12, 'BATCH-HP2623', 'earbuds', 'Active'],
        ['EL-024', 'ClearCast USB Gaming Headset', 2, 3, '7.1 virtual surround sound headset with detachable noise-cancelling mic.', 'pcs', 2650.00, 14, 5, 12, 'BATCH-HP2624', 'el-024', 'Active'],
        ['EL-025', 'BoomBox Mini Portable Speaker', 2, 3, 'Pocket-sized 10W Bluetooth speaker with lanyard and USB-C fast charging.', 'pcs', 1290.00, 28, 6, 12, 'BATCH-SK2625', 'el-025', 'Active'],
        ['EL-026', 'CinemaBar 2.1 Soundbar Speaker', 2, 3, '120W desktop & TV soundbar with wireless subwoofer and optical/HDMI ARC.', 'set', 6490.00, 9, 3, 12, 'BATCH-SK2626', 'soundbar', 'Active'],
        ['EL-027', 'AcousticDuo 2.0 Desk Speakers', 2, 3, 'Compact USB-powered stereo desktop speakers with volume dial and AUX.', 'set', 950.00, 22, 6, 12, 'BATCH-SK2627', 'el-027', 'Active'],
        ['EL-028', 'KeyMaster Low-Profile Wireless Keyboard', 3, 2, 'Ultra-slim rechargeable Bluetooth multi-device scissor-switch keyboard.', 'pcs', 1890.00, 18, 5, 12, 'BATCH-KB2628', 'el-028', 'Active'],
        ['EL-029', 'ProClick Silent Office Keyboard & Mouse', 3, 2, 'Full-size 2.4GHz wireless keyboard and mouse combo with spill resistance.', 'set', 1450.00, 26, 6, 12, 'BATCH-KB2629', 'el-029', 'Active'],
        ['EL-030', 'TactilePro 60% Compact Mechanical Keyboard', 3, 2, '61-key PBT keycap mechanical keyboard with detachable braided USB-C cable.', 'pcs', 2190.00, 12, 4, 12, 'BATCH-KB2630', 'el-030', 'Active'],
        ['EL-031', 'HyperSpeed Ultralight Gaming Mouse', 3, 2, '58g wireless esports mouse, 26,000 DPI optical sensor, 80h battery.', 'pcs', 2790.00, 15, 5, 12, 'BATCH-MS2631', 'el-031', 'Active'],
        ['EL-032', 'TrackPro Vertical Ergonomic Mouse', 3, 2, '57-degree vertical wrist-comfort wireless mouse with 6 programmable buttons.', 'pcs', 1550.00, 11, 4, 12, 'BATCH-MS2632', 'el-032', 'Active'],
        ['EL-033', 'LaserJet Pro M15w Monochrome Printer', 3, 4, 'Compact wireless laser printer for fast crisp black-and-white documents.', 'unit', 7490.00, 7, 3, 12, 'BATCH-PR2633', 'laser-printer', 'Active'],
        ['EL-034', 'ColorTank L3250 Multifunction Printer', 3, 4, 'High-yield refillable ink-tank printer with mobile app Wi-Fi Direct.', 'unit', 9850.00, 5, 3, 12, 'BATCH-PR2634', 'el-034', 'Active'],
        ['EL-035', 'PocketPrint Thermal Receipt Printer', 3, 4, '80mm USB + Bluetooth POS thermal receipt printer with auto-cutter.', 'unit', 3250.00, 10, 4, 12, 'BATCH-PR2635', 'receipt-printer', 'Active'],
        ['EL-036', 'PowerMax 100W 4-Port GaN Charger', 3, 4, 'Desktop 100W USB-C PD + USB-A charging station for two laptops at once.', 'pcs', 2290.00, 16, 5, 12, 'BATCH-CH2636', 'el-036', 'Active'],
        ['EL-037', 'MagSnap 15W Wireless Charging Pad', 3, 4, 'Magnetic Qi2 fast wireless charger stand for smartphones and earbuds.', 'pcs', 1150.00, 24, 6, 12, 'BATCH-CH2637', 'wireless-charger', 'Active'],
        ['EL-038', 'PowerBank 20000mAh 65W PD', 3, 4, 'Airline-safe 20,000mAh portable power bank capable of charging laptops.', 'pcs', 2490.00, 19, 5, 12, 'BATCH-CH2638', 'powerbank', 'Active'],
        ['EL-039', 'StreamCam 1080p 60fps Webcam', 3, 2, 'Full HD autofocus USB webcam with dual stereo mics and privacy shutter.', 'pcs', 2350.00, 14, 5, 12, 'BATCH-AC2639', 'webcam', 'Active'],
        ['EL-040', 'NVMe Enclosure USB 3.2 Gen 2', 3, 2, 'Tool-free aluminum M.2 NVMe SSD external enclosure, 10Gbps USB-C.', 'pcs', 990.00, 27, 6, 12, 'BATCH-AC2640', 'nvme', 'Active'],
    ];
    foreach ($seedProducts as $p) {
        $prodStmt->execute($p);
    }

    // 5. Seed Orders & Order Items & Transactions
    $orderStmt = $pdo->prepare("INSERT INTO orders (order_code, customer_id, order_type, delivery_address, contact_number, payment_method, payment_status, order_status, stock_deducted, subtotal, delivery_fee, total_amount, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $itemStmt  = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?)");
    $txStmt    = $pdo->prepare("INSERT INTO transactions (transaction_code, order_id, customer_id, recorded_by, payment_method, subtotal, total_amount, payment_status, transaction_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $now = time();
    $ordersData = [
        [
            'code' => 'ORD-2026-1001', 'cust' => 5, 'type' => 'Delivery', 'addr' => '24 Katipunan Ave, Quezon City',
            'phone' => '0917-801-2233', 'pm' => 'GCash', 'ps' => 'Paid', 'os' => 'Completed', 'deducted' => 1,
            'fee' => 150.00, 'date' => date('Y-m-d H:i:s', $now - 86400 * 5),
            'items' => [[1, 'ProBook 15 Ultrabook Laptop', 1, 42990.00], [8, 'SwiftGlide Wireless Ergonomic Mouse', 1, 1190.00]]
        ],
        [
            'code' => 'ORD-2026-1002', 'cust' => 6, 'type' => 'Store Pickup', 'addr' => 'Store Pickup — ElectroHub Main Branch',
            'phone' => '0918-802-3344', 'pm' => 'Maya', 'ps' => 'Paid', 'os' => 'Completed', 'deducted' => 1,
            'fee' => 0.00, 'date' => date('Y-m-d H:i:s', $now - 86400 * 3),
            'items' => [[4, 'ZenPhone 15 Pro 5G Smartphone', 1, 34990.00], [10, 'VoltFast 65W GaN USB-C Charger', 2, 1350.00]]
        ],
        [
            'code' => 'ORD-2026-1003', 'cust' => 7, 'type' => 'Delivery', 'addr' => '310 Alabang-Zapote Rd, Muntinlupa',
            'phone' => '0919-803-4455', 'pm' => 'Bank Transfer', 'ps' => 'Paid', 'os' => 'Out for Delivery', 'deducted' => 1,
            'fee' => 150.00, 'date' => date('Y-m-d H:i:s', $now - 86400 * 1),
            'items' => [[3, 'UltraView 27" IPS Monitor', 2, 11490.00], [7, 'MechaType RGB Mechanical Keyboard', 1, 2450.00]]
        ],
        [
            'code' => 'ORD-2026-1004', 'cust' => 5, 'type' => 'Delivery', 'addr' => '24 Katipunan Ave, Quezon City',
            'phone' => '0917-801-2233', 'pm' => 'Cash on Delivery', 'ps' => 'Unpaid', 'os' => 'Confirmed', 'deducted' => 1,
            'fee' => 150.00, 'date' => date('Y-m-d H:i:s', $now - 3600 * 6),
            'items' => [[5, 'AeroSound ANC Wireless Headphones', 1, 4290.00], [11, 'HubLink 7-in-1 USB-C Docking Accessory', 1, 1690.00]]
        ],
        [
            'code' => 'ORD-2026-1005', 'cust' => 6, 'type' => 'Store Pickup', 'addr' => 'Store Pickup — ElectroHub Main Branch',
            'phone' => '0918-802-3344', 'pm' => 'Cash on Pickup', 'ps' => 'Unpaid', 'os' => 'Pending', 'deducted' => 0,
            'fee' => 0.00, 'date' => date('Y-m-d H:i:s', $now - 3600 * 2),
            'items' => [[9, 'EcoJet Wi-Fi All-in-One Printer', 1, 8950.00]]
        ],
    ];

    foreach ($ordersData as $idx => $o) {
        $sub = 0;
        foreach ($o['items'] as $it) {
            $sub += $it[2] * $it[3];
        }
        $total = $sub + $o['fee'];
        $orderStmt->execute([
            $o['code'], $o['cust'], $o['type'], $o['addr'], $o['phone'],
            $o['pm'], $o['ps'], $o['os'], $o['deducted'], $sub, $o['fee'], $total,
            'Sample electronics order', $o['date']
        ]);
        $orderId = (int)$pdo->lastInsertId();

        foreach ($o['items'] as $it) {
            $itemStmt->execute([$orderId, $it[0], $it[1], $it[2], $it[3], $it[2] * $it[3]]);
        }

        $txCode = 'TXN-2026-' . (2001 + $idx);
        $txStmt->execute([$txCode, $orderId, $o['cust'], 2, $o['pm'], $sub, $total, $o['ps'], $o['date']]);
    }

    // 6. Seed Purchases
    $purStmt = $pdo->prepare("INSERT INTO purchases (purchase_code, supplier_id, product_id, quantity, unit_cost, total_cost, purchase_status, notes, purchase_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $purStmt->execute(['PO-2026-001', 1, 1, 10, 36000.00, 360000.00, 'Received', 'Q4 Ultrabook restock', date('Y-m-d H:i:s', $now - 86400 * 10)]);
    $purStmt->execute(['PO-2026-002', 3, 4, 15, 29500.00, 442500.00, 'Received', 'Smartphone flagship batch', date('Y-m-d H:i:s', $now - 86400 * 7)]);
    $purStmt->execute(['PO-2026-003', 4, 9, 6, 7200.00, 43200.00, 'Pending', 'Incoming EcoJet printers', date('Y-m-d H:i:s', $now - 86400 * 1)]);

    // 7. Seed Stock Movements
    $movStmt = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_qty, new_qty, reference_code, notes, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $movStmt->execute([1, 'Purchase Received', 10, 5, 15, 'PO-2026-001', 'Supplier restock received', 1, date('Y-m-d H:i:s', $now - 86400 * 10)]);
    $movStmt->execute([1, 'Order Deduction', 1, 15, 14, 'ORD-2026-1001', 'Customer order fulfillment', 2, date('Y-m-d H:i:s', $now - 86400 * 5)]);
    $movStmt->execute([4, 'Purchase Received', 15, 4, 19, 'PO-2026-002', 'Supplier restock received', 1, date('Y-m-d H:i:s', $now - 86400 * 7)]);
    $movStmt->execute([4, 'Order Deduction', 1, 19, 18, 'ORD-2026-1002', 'Store pickup order', 2, date('Y-m-d H:i:s', $now - 86400 * 3)]);

    // 8. Seed Business Settings
    $setStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
    $defaultSettings = [
        'business_name' => 'ElectroHub',
        'business_tagline' => 'ELECTRONICS BUSINESS MANAGEMENT SYSTEM',
        'business_description' => 'Modern retail and online electronics shop offering laptops, smartphones, desktops, peripherals, and accessories.',
        'contact_number' => '(02) 8888-7400 / 0917-555-0101',
        'email_address' => 'support@electrohub.ph',
        'business_address' => '128 Ayala Ave, Makati City, Metro Manila, Philippines',
        'default_reorder_level' => '5',
        'delivery_fee' => '150',
        'low_stock_notifications' => '1',
        'warranty_alerts' => '1',
        'payment_methods' => 'Cash on Delivery,Cash on Pickup,GCash,Maya,Bank Transfer',
        'order_options' => 'Delivery,Store Pickup',
    ];
    foreach ($defaultSettings as $k => $v) {
        $setStmt->execute([$k, $v]);
    }
}
