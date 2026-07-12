CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone         VARCHAR(20)  DEFAULT '',
    address       TEXT,
    avatar_url    VARCHAR(255) DEFAULT '',
    bio           TEXT,
    is_verified   TINYINT(1) DEFAULT 0,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_verifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    token      VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    email         VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','cashier') DEFAULT 'cashier',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS auth_tokens (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    token      VARCHAR(64) NOT NULL UNIQUE,
    user_id    INT DEFAULT NULL,
    admin_id   INT DEFAULT NULL,
    role       VARCHAR(20) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS menu_categories (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    sort_order INT DEFAULT 0
);

INSERT INTO menu_categories (name, sort_order) VALUES
('Iced Coffee',1),('Hot Coffee',2),('Frappe Beverages',3),
('Fruit Teas',4),('Meals',5),('Pasta',6),('Pastries',7),('Holiday Flavors',8);

CREATE TABLE IF NOT EXISTS menu_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    category_id  INT NOT NULL,
    name         VARCHAR(200) NOT NULL,
    description  TEXT,
    base_price   DECIMAL(10,2) NOT NULL,
    image_url    VARCHAR(255) DEFAULT '',
    is_available TINYINT(1) DEFAULT 1,
    is_beverage  TINYINT(1) DEFAULT 1,
    sort_order   INT DEFAULT 0,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES menu_categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    order_code            VARCHAR(20) NOT NULL UNIQUE,
    user_id               INT DEFAULT NULL,
    customer_name         VARCHAR(200) NOT NULL,
    delivery_address      TEXT,
    is_different_address  TINYINT(1) DEFAULT 0,
    delivery_area         VARCHAR(100) DEFAULT 'Metro Manila / NCR',
    total_amount          DECIMAL(10,2) NOT NULL DEFAULT 0,
    delivery_fee          DECIMAL(10,2) DEFAULT 0,
    tax_rate              DECIMAL(5,2) DEFAULT 0,
    discount_amount       DECIMAL(10,2) DEFAULT 0,
    payment_method        ENUM('gcash','cash','card','maya') DEFAULT 'gcash',
    gcash_reference       VARCHAR(100) DEFAULT '',
    payment_proof         VARCHAR(255) DEFAULT '',
    status                ENUM('pending','preparing','completed','cancelled') DEFAULT 'pending',
    notes                 TEXT,
    created_at            DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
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
    subtotal   DECIMAL(10,2) GENERATED ALWAYS AS (unit_price * quantity) STORED,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS feedback (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL UNIQUE,
    user_id    INT DEFAULT NULL,
    rating     TINYINT NOT NULL,
    comment    TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inventory (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    item_name     VARCHAR(200) NOT NULL UNIQUE,
    category      VARCHAR(100) DEFAULT '',
    quantity      DECIMAL(10,2) NOT NULL DEFAULT 0,
    unit          VARCHAR(50) DEFAULT 'pcs',
    low_threshold DECIMAL(10,2) DEFAULT 10,
    critical_threshold DECIMAL(10,2) DEFAULT 2,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by    INT DEFAULT NULL
);

INSERT INTO inventory (item_name, category, quantity, unit, low_threshold, critical_threshold) VALUES
('Coffee Beans','Ingredients',50,'kg',5,2),
('Fresh Milk','Ingredients',30,'L',5,2),
('Sugar','Ingredients',20,'kg',3,2),
('Matcha Powder','Ingredients',10,'kg',2,1),
('Chocolate Powder','Ingredients',15,'kg',2,1),
('Paper Cups 12oz','Supplies',500,'pcs',50,20),
('Paper Cups 16oz','Supplies',500,'pcs',50,20),
('Straws','Supplies',1000,'pcs',100,30),
('Hazelnut Syrup','Ingredients',8,'btl',2,1),
('Vanilla Syrup','Ingredients',6,'btl',2,1);

CREATE TABLE IF NOT EXISTS monthly_analytics (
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
);
