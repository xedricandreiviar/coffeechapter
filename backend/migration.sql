-- Migration script for new features
-- Run this after the initial setup
-- Compatible with InfinityFree MariaDB

-- Add is_verified column to users table
ALTER TABLE users ADD COLUMN is_verified TINYINT(1) DEFAULT 0;

-- Create email_verifications table
CREATE TABLE IF NOT EXISTS email_verifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    token      VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add tax and discount fields to orders (ignore errors if columns already exist)
ALTER TABLE orders ADD COLUMN tax_rate DECIMAL(5,2) DEFAULT 0.12;
ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00;
ALTER TABLE orders ADD COLUMN delivery_fee DECIMAL(10,2) DEFAULT 0.00;
ALTER TABLE orders ADD COLUMN delivery_area VARCHAR(100) DEFAULT 'Metro Manila / NCR';
ALTER TABLE orders ADD COLUMN is_different_address TINYINT(1) DEFAULT 0;

-- Add critical threshold to inventory
ALTER TABLE inventory ADD COLUMN critical_threshold DECIMAL(10,2) DEFAULT 2;

-- Update existing inventory with critical thresholds
UPDATE inventory SET critical_threshold = low_threshold * 0.5;

INSERT INTO menu_categories (id, name, sort_order) VALUES
(1,'Iced Coffee',1),(2,'Hot Coffee',2),(3,'Frappe Beverages',3),(4,'Fruit Teas',4),
(5,'Meals',5),(6,'Pasta',6),(7,'Pastries',7),(8,'Holiday Flavors',8)
ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order);

-- Create analytics table for monthly reports
CREATE TABLE IF NOT EXISTS monthly_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `year` INT NOT NULL,
    `month` INT NOT NULL,
    total_orders INT DEFAULT 0,
    total_revenue DECIMAL(10,2) DEFAULT 0,
    total_tax DECIMAL(10,2) DEFAULT 0,
    total_discounts DECIMAL(10,2) DEFAULT 0,
    total_delivery_fees DECIMAL(10,2) DEFAULT 0,
    average_order_value DECIMAL(10,2) DEFAULT 0,
    top_product VARCHAR(200),
    top_product_orders INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `year_month` (`year`, `month`)
);

-- Insert sample menu descriptions
UPDATE menu_items SET description = 'Classic espresso with steamed milk and a light layer of foam' WHERE name LIKE '%Latte%' AND description = '';
UPDATE menu_items SET description = 'Rich espresso shot with hot water' WHERE name LIKE '%Americano%' AND description = '';
UPDATE menu_items SET description = 'Bold espresso shot' WHERE name LIKE '%Espresso%' AND description = '';
UPDATE menu_items SET description = 'Espresso with steamed milk and thick foam' WHERE name LIKE '%Cappuccino%' AND description = '';
UPDATE menu_items SET description = 'Cold brewed coffee served over ice' WHERE name LIKE '%Cold Brew%' AND description = '';
UPDATE menu_items SET description = 'Smooth blend of coffee and ice' WHERE name LIKE '%Frappuccino%' AND description = '';
UPDATE menu_items SET description = 'Refreshing fruit-infused tea' WHERE name LIKE '%Tea%' AND description = '';
UPDATE menu_items SET description = 'Freshly baked pastry' WHERE name LIKE '%Croissant%' AND description = '';
UPDATE menu_items SET description = 'Creamy pasta dish' WHERE name LIKE '%Pasta%' AND description = '';
UPDATE menu_items SET description = 'Hearty meal option' WHERE name LIKE '%Meal%' AND description = '';
UPDATE menu_items SET description = 'Chocolatey pastry square with a soft, fudgy center' WHERE name LIKE '%Brownies%' AND (description IS NULL OR description = '');
UPDATE menu_items SET description = 'Savory sausage tucked into a soft baked bun' WHERE name LIKE '%Sausage Bun%' AND (description IS NULL OR description = '');
UPDATE menu_items SET description = 'Creamy cheesecake topped with blueberry compote' WHERE name LIKE '%Blueberry Cheesecake%' AND (description IS NULL OR description = '');
UPDATE menu_items SET description = 'Moist spiced carrot cake with a smooth cream finish' WHERE name LIKE '%Carrot Cake%' AND (description IS NULL OR description = '');
