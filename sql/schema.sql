-- =========================================================
--  Brew & Bite Cafe — Database Schema
--  Import this file in phpMyAdmin / mysql CLI before use.
-- ========================================================

-- ---------------------------------------------------------
-- Admin users
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin -> username: admin | password: admin123
-- (hash generated with PHP password_hash, change it after first login!)
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2y$12$810jK8tpjJwnO7vOv8I13Of7vKDPu8QPxvfNZateWiwPuWZPSI47q')
ON DUPLICATE KEY UPDATE username = username;

-- ---------------------------------------------------------
-- Categories
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO categories (name, slug, sort_order) VALUES
('Coffee & Beverages', 'coffee-beverages', 1),
('Breakfast', 'breakfast', 2),
('Main Course', 'main-course', 3),
('Snacks & Sides', 'snacks-sides', 4),
('Desserts', 'desserts', 5)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ---------------------------------------------------------
-- Menu items
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255) DEFAULT '',
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

INSERT INTO menu_items (category_id, name, description, price, image_url) VALUES
(1, 'Cappuccino', 'Espresso with steamed milk foam', 180.00, ''),
(1, 'Masala Tea', 'Classic Nepali spiced milk tea', 60.00, ''),
(2, 'Sel Roti & Honey', 'Traditional rice doughnut with wild honey', 150.00, ''),
(3, 'Chicken Momo', 'Steamed dumplings with house chutney', 220.00, ''),
(4, 'French Fries', 'Crispy salted fries', 140.00, ''),
(5, 'Chocolate Brownie', 'Warm brownie with vanilla scoop', 190.00, '');

-- ---------------------------------------------------------
-- Orders / Bookings
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(120) DEFAULT '',
    booking_time DATETIME NOT NULL,
    note VARCHAR(255) DEFAULT '',
    payment_method ENUM('esewa','cash') NOT NULL,
    payment_status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    order_status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    total_amount DECIMAL(10,2) NOT NULL,
    esewa_transaction_uuid VARCHAR(100) DEFAULT NULL,
    esewa_ref_id VARCHAR(100) DEFAULT NULL,
    admin_seen TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- Order items
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Settings (eSewa API credentials, cafe info)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
);

INSERT INTO settings (setting_key, setting_value) VALUES
('esewa_mode', 'sandbox'),
('esewa_merchant_code', 'EPAYTEST'),
('esewa_secret_key', '8gBm/:&EnhH.1/q'),
('cafe_name', 'Brew & Bite Cafe'),
('cafe_phone', '+977-9800000000'),
('cafe_address', 'Thamel, Kathmandu')
ON DUPLICATE KEY UPDATE setting_value = setting_value;
