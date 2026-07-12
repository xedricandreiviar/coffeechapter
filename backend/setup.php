<?php
// ============================================================
//  Coffee Chapters — Full Setup Script
//  Visit: http://localhost/coffechapters/backend/setup.php
//  This creates ALL tables and the admin account in one go.
//  DELETE this file after running it.
// ============================================================

// Auto-detect environment
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']) 
        || str_contains(($_SERVER['SERVER_NAME'] ?? ''), 'localhost');

if ($isLocal) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', 'Passwordhacked123.');
    $dbName = 'coffechapters';
} else {
    // InfinityFree settings
    define('DB_HOST', 'sql301.infinityfree.com');
    define('DB_USER', 'if0_42281132');
    define('DB_PASS', 'IronLog2026');
    $dbName = 'if0_42281132_coffechapters';
}

$errors = [];
$done   = [];

try {
    // Connect WITHOUT selecting a database first
    $pdo = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database (skipped on InfinityFree where DB already exists)
    if ($isLocal) {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $pdo->exec("USE `$dbName`");
    $done[] = "Database <b>$dbName</b> ready.";

    // Create all tables
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            first_name    VARCHAR(100) NOT NULL,
            last_name     VARCHAR(100) NOT NULL,
            email         VARCHAR(191) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            phone         VARCHAR(20)  DEFAULT '',
            address       TEXT,
            avatar_url    VARCHAR(255) DEFAULT '',
            bio           TEXT,
            created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS admins (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            name          VARCHAR(150) NOT NULL,
            email         VARCHAR(191) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role          ENUM('admin','cashier') DEFAULT 'cashier',
            created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS auth_tokens (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            token      VARCHAR(64) NOT NULL UNIQUE,
            user_id    INT DEFAULT NULL,
            admin_id   INT DEFAULT NULL,
            role       VARCHAR(20) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS menu_categories (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(100) NOT NULL,
            sort_order INT DEFAULT 0
        )",
        "CREATE TABLE IF NOT EXISTS menu_items (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            category_id  INT NOT NULL,
            name         VARCHAR(200) NOT NULL,
            description  TEXT,
            base_price   DECIMAL(10,2) NOT NULL,
            image_url    VARCHAR(255) DEFAULT '',
            is_available TINYINT(1) DEFAULT 1,
            is_beverage  TINYINT(1) DEFAULT 1,
            sort_order   INT DEFAULT 0,
            created_at   DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS orders (
            id                    INT AUTO_INCREMENT PRIMARY KEY,
            order_code            VARCHAR(20) NOT NULL UNIQUE,
            user_id               INT DEFAULT NULL,
            customer_name         VARCHAR(200) NOT NULL,
            delivery_address      TEXT,
            is_different_address  TINYINT(1) DEFAULT 0,
            delivery_area         VARCHAR(100) DEFAULT 'Metro Manila / NCR',
            total_amount          DECIMAL(10,2) NOT NULL DEFAULT 0,
            delivery_fee          DECIMAL(10,2) DEFAULT 0,
            tax_rate              DECIMAL(5,2) DEFAULT 0.12,
            discount_amount       DECIMAL(10,2) DEFAULT 0,
            payment_method        ENUM('gcash','cash','card','maya') DEFAULT 'gcash',
            gcash_reference       VARCHAR(100) DEFAULT '',
            payment_proof         VARCHAR(255) DEFAULT '',
            status                ENUM('pending','preparing','completed','cancelled') DEFAULT 'pending',
            notes                 TEXT,
            created_at            DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at            DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS order_items (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            order_id   INT NOT NULL,
            item_name  VARCHAR(255) NOT NULL,
            base_name  VARCHAR(200) DEFAULT '',
            unit_price DECIMAL(10,2) NOT NULL,
            quantity   INT NOT NULL DEFAULT 1,
            size       VARCHAR(50) DEFAULT '',
            shot       VARCHAR(50) DEFAULT '',
            sweetness  VARCHAR(50) DEFAULT '',
            milk       VARCHAR(50) DEFAULT '',
            subtotal   DECIMAL(10,2) GENERATED ALWAYS AS (unit_price * quantity) STORED
        )",
        "CREATE TABLE IF NOT EXISTS feedback (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            order_id   INT NOT NULL UNIQUE,
            user_id    INT DEFAULT NULL,
            rating     TINYINT NOT NULL,
            comment    TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS inventory (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            item_name     VARCHAR(200) NOT NULL,
            category      VARCHAR(100) DEFAULT '',
            quantity      DECIMAL(10,2) NOT NULL DEFAULT 0,
            unit          VARCHAR(50) DEFAULT 'pcs',
            low_threshold DECIMAL(10,2) DEFAULT 10,
            critical_threshold DECIMAL(10,2) DEFAULT 2,
            updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS monthly_analytics (
            id                   INT AUTO_INCREMENT PRIMARY KEY,
            year                 INT NOT NULL,
            month                INT NOT NULL,
            total_orders         INT DEFAULT 0,
            total_revenue        DECIMAL(10,2) DEFAULT 0,
            total_tax            DECIMAL(10,2) DEFAULT 0,
            total_discounts      DECIMAL(10,2) DEFAULT 0,
            total_delivery_fees  DECIMAL(10,2) DEFAULT 0,
            average_order_value  DECIMAL(10,2) DEFAULT 0,
            top_product          VARCHAR(200),
            top_product_orders   INT DEFAULT 0,
            created_at           DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `year_month` (`year`, `month`)
        )",
    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }
    $done[] = 'All tables created.';

    // Seed menu categories
    $pdo->exec("INSERT INTO menu_categories (id,name,sort_order) VALUES
        (1,'Iced Coffee',1),(2,'Hot Coffee',2),(3,'Frappe Beverages',3),
        (4,'Fruit Teas',4),(5,'Meals',5),(6,'Pasta',6),(7,'Pastries',7),(8,'Holiday Flavors',8)
        ON DUPLICATE KEY UPDATE name=VALUES(name), sort_order=VALUES(sort_order)");
    $done[] = 'Menu categories seeded.';

    // Seed inventory
    $pdo->exec("INSERT IGNORE INTO inventory (item_name,category,quantity,unit,low_threshold) VALUES
        ('Coffee Beans','Ingredients',50,'kg',5),
        ('Fresh Milk','Ingredients',30,'L',5),
        ('Sugar','Ingredients',20,'kg',3),
        ('Matcha Powder','Ingredients',10,'kg',2),
        ('Chocolate Powder','Ingredients',15,'kg',2),
        ('Paper Cups 12oz','Supplies',500,'pcs',50),
        ('Paper Cups 16oz','Supplies',500,'pcs',50),
        ('Straws','Supplies',1000,'pcs',100),
        ('Hazelnut Syrup','Ingredients',8,'btl',2),
        ('Vanilla Syrup','Ingredients',6,'btl',2)");
    $done[] = 'Inventory seeded.';

    // Create admin account
    $hash = password_hash('Admin@CC2025', PASSWORD_BCRYPT);
    $pdo->exec("DELETE FROM admins WHERE email='admin@coffechapters.com'");
    $pdo->prepare("INSERT INTO admins (name,email,password_hash,role) VALUES (?,?,?,?)")
        ->execute(['Admin','admin@coffechapters.com',$hash,'admin']);
    $done[] = 'Admin account created.';

} catch (PDOException $e) {
    $errors[] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Coffee Chapters Setup</title>
  <style>
    body{font-family:sans-serif;max-width:600px;margin:60px auto;padding:0 20px}
    h2{margin-bottom:20px}
    .ok{color:#27ae60;margin:6px 0;font-size:.95rem}
    .ok::before{content:'✅ '}
    .err{color:#e74c3c;margin:6px 0;font-size:.95rem}
    .err::before{content:'❌ '}
    .box{background:#f5f0eb;border-radius:10px;padding:20px;margin-top:20px}
    .box p{margin:5px 0}
    .warn{color:#e74c3c;font-weight:bold;margin-top:18px}
    a{color:#c49a6c}
  </style>
</head>
<body>
  <h2>Coffee Chapters — Setup</h2>

  <?php foreach($done as $d): ?>
    <p class="ok"><?= $d ?></p>
  <?php endforeach; ?>

  <?php foreach($errors as $e): ?>
    <p class="err"><?= htmlspecialchars($e) ?></p>
  <?php endforeach; ?>

  <?php if(empty($errors)): ?>
    <div class="box">
      <p><strong>Admin Login:</strong></p>
      <p>Email: <b>admin@coffechapters.com</b></p>
      <p>Password: <b>Admin@CC2025</b></p>
    </div>
    <p class="warn">⚠️ DELETE backend/setup.php now for security!</p>
    <br>
    <a href="../signin.html">→ Customer Sign In</a> &nbsp;|&nbsp;
    <a href="../admin-login.html">→ Admin Login</a>
  <?php else: ?>
    <div class="box">
      <p><strong>Troubleshooting:</strong></p>
      <p>• Make sure XAMPP MySQL is running (green in control panel)</p>
      <p>• Check DB_USER and DB_PASS in this file</p>
      <p>• Ensure MySQL allows connections from localhost</p>
    </div>
  <?php endif; ?>
</body>
</html>
