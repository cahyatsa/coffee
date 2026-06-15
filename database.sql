-- Create database
CREATE DATABASE IF NOT EXISTS coffee_pos;
USE coffee_pos;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kasir') DEFAULT 'kasir',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products (menu) table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category_id INT,
    price DECIMAL(10,2) NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Ingredients (bahan baku)
CREATE TABLE ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    stock_quantity DECIMAL(10,2) DEFAULT 0,
    min_stock DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Product-Ingredient recipe mapping
CREATE TABLE product_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    quantity_needed DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
);

-- Transactions table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_amount DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Transaction items
CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Ingredient usage log (for auditing)
CREATE TABLE ingredient_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    quantity_used DECIMAL(10,2) NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_id) REFERENCES ingredients(id)
);

-- Insert default admin & cashier (password: password123)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$YourHashForPassword123', 'Administrator', 'admin'),
('kasir', '$2y$10$YourHashForPassword123', 'Kasir Utama', 'kasir');

-- Insert sample categories
INSERT INTO categories (name) VALUES ('Kopi'), ('Non-Kopi'), ('Makanan Ringan');

-- Insert sample ingredients
INSERT INTO ingredients (name, unit, stock_quantity, min_stock) VALUES
('Biji Kopi', 'gram', 5000, 1000),
('Susu', 'ml', 10000, 2000),
('Gula', 'gram', 3000, 500),
('Air', 'ml', 20000, 5000),
('Tepung', 'gram', 2000, 500);

-- Insert sample products
INSERT INTO products (name, category_id, price) VALUES
('Espresso', 1, 18000),
('Cappuccino', 1, 25000),
('Latte', 1, 28000),
('Teh Tarik', 2, 15000),
('Croissant', 3, 12000);

-- Recipe for Espresso (needs 18g coffee, 50ml water)
INSERT INTO product_ingredients (product_id, ingredient_id, quantity_needed) VALUES
(1, 1, 18), (1, 4, 50);
-- Cappuccino: 18g coffee, 150ml milk, 10g sugar
INSERT INTO product_ingredients (product_id, ingredient_id, quantity_needed) VALUES
(2, 1, 18), (2, 2, 150), (2, 3, 10);
-- Latte: 18g coffee, 200ml milk
INSERT INTO product_ingredients (product_id, ingredient_id, quantity_needed) VALUES
(3, 1, 18), (3, 2, 200);
-- Teh Tarik: 5g sugar, 200ml water
INSERT INTO product_ingredients (product_id, ingredient_id, quantity_needed) VALUES
(4, 3, 5), (4, 4, 200);