-- Order Management Dashboard Database
-- Student: DOUALA CHANYON GILVANO | Assignment #15

CREATE DATABASE IF NOT EXISTS order_management;
USE order_management;

-- Users / Admins table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','manager','staff') DEFAULT 'staff',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    payment_status ENUM('unpaid','paid','refunded') DEFAULT 'unpaid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Status logs
CREATE TABLE IF NOT EXISTS status_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    changed_by INT NOT NULL,
    note TEXT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id)
);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin user (password: Admin@123)
INSERT INTO users (full_name, email, password, role) VALUES
('Douala Chanyon Gilvano', 'admin@orderdash.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Jane Manager', 'manager@orderdash.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager');

-- Customers
INSERT INTO customers (name, email, phone, address) VALUES
('Alice Johnson', 'alice@email.com', '+1-555-0101', '123 Oak Street, New York, NY 10001'),
('Bob Martinez', 'bob@email.com', '+1-555-0102', '456 Pine Ave, Los Angeles, CA 90001'),
('Carol White', 'carol@email.com', '+1-555-0103', '789 Maple Rd, Chicago, IL 60601'),
('David Brown', 'david@email.com', '+1-555-0104', '321 Cedar Lane, Houston, TX 77001'),
('Eva Chen', 'eva@email.com', '+1-555-0105', '654 Birch Blvd, Phoenix, AZ 85001'),
('Frank Davis', 'frank@email.com', '+1-555-0106', '987 Elm St, Philadelphia, PA 19101'),
('Grace Lee', 'grace@email.com', '+1-555-0107', '147 Walnut Dr, San Antonio, TX 78201'),
('Henry Wilson', 'henry@email.com', '+1-555-0108', '258 Spruce Ct, San Diego, CA 92101');

-- Products
INSERT INTO products (name, description, price, stock, category) VALUES
('Laptop Pro 15"', 'High-performance laptop with 16GB RAM', 1299.99, 45, 'Electronics'),
('Wireless Mouse', 'Ergonomic wireless mouse with 2.4GHz', 29.99, 200, 'Accessories'),
('USB-C Hub', '7-in-1 USB-C hub with HDMI', 49.99, 150, 'Accessories'),
('Mechanical Keyboard', 'TKL mechanical keyboard with RGB', 89.99, 80, 'Accessories'),
('Monitor 27"', '4K IPS display 144Hz', 449.99, 30, 'Electronics'),
('Webcam HD', '1080p webcam with noise-cancelling mic', 79.99, 100, 'Electronics'),
('Desk Lamp LED', 'Smart LED desk lamp with USB charging', 39.99, 120, 'Furniture'),
('Chair Ergonomic', 'Lumbar support office chair', 299.99, 20, 'Furniture');

-- Orders
INSERT INTO orders (order_number, customer_id, total_amount, status, payment_status, notes, created_at) VALUES
('ORD-2026-001', 1, 1379.97, 'delivered', 'paid', 'Please leave at door', '2026-01-05 09:00:00'),
('ORD-2026-002', 2, 139.97, 'shipped', 'paid', NULL, '2026-01-10 11:30:00'),
('ORD-2026-003', 3, 449.99, 'processing', 'paid', 'Gift wrap please', '2026-02-01 14:00:00'),
('ORD-2026-004', 4, 299.99, 'pending', 'unpaid', NULL, '2026-02-15 08:45:00'),
('ORD-2026-005', 5, 869.97, 'delivered', 'paid', NULL, '2026-02-20 10:00:00'),
('ORD-2026-006', 6, 119.98, 'cancelled', 'refunded', 'Customer changed mind', '2026-03-01 16:00:00'),
('ORD-2026-007', 7, 1749.97, 'shipped', 'paid', NULL, '2026-03-15 12:00:00'),
('ORD-2026-008', 8, 79.99, 'pending', 'unpaid', NULL, '2026-04-01 09:30:00'),
('ORD-2026-009', 1, 529.98, 'processing', 'paid', NULL, '2026-04-10 15:00:00'),
('ORD-2026-010', 3, 89.99, 'pending', 'unpaid', NULL, '2026-04-20 11:00:00');

-- Order items
INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 1299.99),(1, 2, 1, 29.99),(1, 3, 1, 49.99),
(2, 4, 1, 89.99),(2, 2, 1, 29.99),(2, 7, 1, 39.99),
(3, 5, 1, 449.99),
(4, 8, 1, 299.99),
(5, 1, 1, 1299.99),(5, 6, 1, 79.99),(5, 3, 1, 49.99),(5, 7, 1, 39.99),
(6, 4, 1, 89.99),(6, 2, 1, 29.99),
(7, 1, 1, 1299.99),(7, 5, 1, 449.99),
(8, 6, 1, 79.99),
(9, 5, 1, 449.99),(9, 4, 1, 89.99),
(10, 4, 1, 89.99);

-- Status logs
INSERT INTO status_logs (order_id, old_status, new_status, changed_by, note, changed_at) VALUES
(1, 'pending', 'processing', 1, 'Order confirmed and started processing', '2026-01-05 10:00:00'),
(1, 'processing', 'shipped', 1, 'Handed to courier', '2026-01-06 14:00:00'),
(1, 'shipped', 'delivered', 1, 'Delivered successfully', '2026-01-08 16:00:00'),
(2, 'pending', 'processing', 1, 'Processing', '2026-01-10 13:00:00'),
(2, 'processing', 'shipped', 1, 'Shipped via FedEx', '2026-01-12 09:00:00'),
(6, 'pending', 'cancelled', 1, 'Customer cancelled', '2026-03-02 10:00:00');
