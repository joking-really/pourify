-- Pourify Water Delivery Management System
-- Complete Database Schema with PROPER Demo Data

-- Create database
DROP DATABASE IF EXISTS pourify_db;
CREATE DATABASE pourify_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pourify_db;

-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Users table with role-based access
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    phone VARCHAR(15) UNIQUE NOT NULL,
    user_type ENUM('customer', 'delivery_boy', 'admin') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Customer profiles
DROP TABLE IF EXISTS customer_profiles;
CREATE TABLE customer_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    colony VARCHAR(100) NOT NULL,
    expected_consumption ENUM('5-10', '11-20', '20+'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_id (user_id)
);

-- Delivery boy profiles
DROP TABLE IF EXISTS delivery_boy_profiles;
CREATE TABLE delivery_boy_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    colonies JSON,
    filter_plant VARCHAR(100),
    capacity INT DEFAULT 50,
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_id (user_id)
);

-- Filter plants
DROP TABLE IF EXISTS filter_plants;
CREATE TABLE filter_plants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    colonies_covered JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Colonies table
DROP TABLE IF EXISTS colonies;
CREATE TABLE colonies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    delivery_boy_id INT NULL,
    quantity INT NOT NULL,
    filter_plant VARCHAR(100),
    colony VARCHAR(100),
    status ENUM('pending', 'accepted', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    accepted_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (delivery_boy_id) REFERENCES users(id)
);

-- Notifications table
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    order_id INT NULL,
    type VARCHAR(50),
    title VARCHAR(255),
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Insert sample colonies
INSERT INTO colonies (name, description) VALUES
('Downtown', 'Central business district area'),
('City Center', 'Main city center locations'),
('Business District', 'Commercial and business areas'),
('Northside', 'Northern residential areas'),
('Green Valley', 'Green Valley residential colony'),
('Hillside', 'Hillside residential areas'),
('East End', 'Eastern part of the city'),
('Riverside', 'Areas near the river'),
('Lakeview', 'Areas with lake views');

-- Insert sample filter plants
INSERT INTO filter_plants (name, address, colonies_covered) VALUES
('Pure Water Plant - Downtown', '123 Main Street, Downtown', '["Downtown", "City Center", "Business District"]'),
('Aqua Fresh - Northside', '456 North Avenue, Northside', '["Northside", "Green Valley", "Hillside"]'),
('Crystal Clear - East End', '789 East Road, East End', '["East End", "Riverside", "Lakeview"]');

-- Insert sample users with PROPER password hashes (password: 123456 for all)
INSERT INTO users (phone, user_type, password_hash, is_active) VALUES
('+1234567890', 'customer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('+1234567891', 'delivery_boy', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('+1234567892', 'customer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('+1234567893', 'customer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('+1234567899', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- Insert sample customer profiles
INSERT INTO customer_profiles (user_id, full_name, address, colony, expected_consumption) VALUES
(1, 'John Smith', '123 Main Street, Apt 4B', 'Downtown', '11-20'),
(3, 'Sarah Johnson', '456 Oak Avenue', 'Northside', '5-10'),
(4, 'Michael Brown', '789 Pine Road, Suite 12', 'City Center', '20+');

-- Insert sample delivery boy profiles
INSERT INTO delivery_boy_profiles (user_id, full_name, colonies, filter_plant, capacity) VALUES
(2, 'Mike Delivery', '["Downtown", "City Center", "Business District"]', 'Pure Water Plant - Downtown', 50);

-- Insert sample orders
INSERT INTO orders (customer_id, delivery_boy_id, quantity, filter_plant, colony, status, created_at, completed_at) VALUES
(1, 2, 5, 'Pure Water Plant - Downtown', 'Downtown', 'completed', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY),
(3, NULL, 2, 'Aqua Fresh - Northside', 'Northside', 'pending', NOW() - INTERVAL 1 HOUR, NULL),
(1, 2, 3, 'Pure Water Plant - Downtown', 'Downtown', 'accepted', NOW() - INTERVAL 30 MINUTE, NULL),
(4, NULL, 10, 'Crystal Clear - East End', 'City Center', 'pending', NOW() - INTERVAL 15 MINUTE, NULL);

-- Insert sample notifications
INSERT INTO notifications (user_id, order_id, type, title, message) VALUES
(1, 1, 'order_completed', 'Order Delivered', 'Your order #1 has been delivered successfully.'),
(1, 3, 'order_accepted', 'Order Accepted', 'Your order #3 has been accepted and is on its way.'),
(2, 1, 'delivery_success', 'Delivery Completed', 'You have successfully delivered order #1.'),
(3, 2, 'order_placed', 'Order Placed', 'Your order #2 has been placed successfully.');
-- Update filter_plants table structure
ALTER TABLE filter_plants 
ADD COLUMN is_active BOOLEAN DEFAULT TRUE,
ADD COLUMN contact_phone VARCHAR(15),
ADD COLUMN manager_name VARCHAR(100);

-- Update delivery_boy_profiles to reference filter_plants properly
ALTER TABLE delivery_boy_profiles 
MODIFY filter_plant VARCHAR(100);

-- Update orders table to reference filter_plants properly  
ALTER TABLE orders 
MODIFY filter_plant VARCHAR(100);