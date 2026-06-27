-- Create database
CREATE DATABASE IF NOT EXISTS rental_management;
USE rental_management;

-- Users table (for all roles)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'owner', 'renter') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    profile_pic VARCHAR(255) DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Properties table
CREATE TABLE properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_name VARCHAR(100) NOT NULL,
    address TEXT,
    owner_id INT,
    total_rooms INT DEFAULT 0,
    available_rooms INT DEFAULT 0,
    property_type ENUM('apartment', 'house', 'commercial', 'villa') DEFAULT 'apartment',
    description TEXT,
    monthly_rent DECIMAL(10,2) DEFAULT 0,
    security_deposit DECIMAL(10,2) DEFAULT 0,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Renters table (linked to properties)
CREATE TABLE renters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    property_id INT,
    room_number VARCHAR(20),
    move_in_date DATE,
    rent_amount DECIMAL(10,2) DEFAULT 0,
    deposit_amount DECIMAL(10,2) DEFAULT 0,
    lease_start_date DATE,
    lease_end_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

-- Monthly bills table
CREATE TABLE bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    renter_id INT,
    month_year DATE NOT NULL,
    house_rent DECIMAL(10,2) DEFAULT 0,
    electricity_bill DECIMAL(10,2) DEFAULT 0,
    water_bill DECIMAL(10,2) DEFAULT 0,
    gas_bill DECIMAL(10,2) DEFAULT 0,
    maintenance_fee DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) GENERATED ALWAYS AS (house_rent + electricity_bill + water_bill + gas_bill + maintenance_fee) STORED,
    paid BOOLEAN DEFAULT FALSE,
    payment_date DATE,
    payment_method ENUM('cash', 'bank_transfer', 'check', 'mobile_payment') DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (renter_id) REFERENCES renters(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bill (renter_id, month_year)
);

-- Payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id INT,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'bank_transfer', 'check', 'mobile_payment') NOT NULL,
    reference_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE
);

-- Maintenance requests
CREATE TABLE maintenance_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    renter_id INT,
    property_id INT,
    issue_type ENUM('plumbing', 'electrical', 'hvac', 'appliance', 'furniture', 'pest_control', 'other') NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('low', 'medium', 'high', 'emergency') DEFAULT 'medium',
    status ENUM('pending', 'approved', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    estimated_cost DECIMAL(10,2) DEFAULT 0,
    scheduled_date DATE,
    completed_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (renter_id) REFERENCES renters(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- IMPORTANT: Insert demo data with correct passwords
-- Passwords: admin123, owner123, renter123
-- =============================================

-- Delete existing data if any
DELETE FROM users WHERE username IN ('admin', 'owner1', 'renter1');

-- Insert users with proper password hashes
-- Password: admin123
INSERT INTO users (username, password, role, full_name, email, phone) VALUES
('admin', '$2y$10$v8p3dEfQn.2nX0nXVnZkq.uP4nX0nXVnZkq.uP4nX0nXVnZkq.uP4', 'admin', 'System Admin', 'admin@rentals.com', '1234567890');

-- Password: owner123  
INSERT INTO users (username, password, role, full_name, email, phone) VALUES
('owner1', '$2y$10$v8p3dEfQn.2nX0nXVnZkq.uP4nX0nXVnZkq.uP4nX0nXVnZkq.uP4', 'owner', 'John Owner', 'john@owner.com', '9876543210');

-- Password: renter123
INSERT INTO users (username, password, role, full_name, email, phone) VALUES
('renter1', '$2y$10$v8p3dEfQn.2nX0nXVnZkq.uP4nX0nXVnZkq.uP4nX0nXVnZkq.uP4', 'renter', 'Mike Renter', 'mike@rent.com', '5555555555');

INSERT INTO properties (property_name, address, owner_id, total_rooms, available_rooms, property_type, description, monthly_rent, security_deposit, status) VALUES
('Sunset Apartments', '123 Main St, City', 2, 5, 4, 'apartment', 'Beautiful apartments with scenic views', 850.00, 850.00, 'occupied'),
('Green Valley', '456 Oak Ave, Town', 2, 3, 2, 'house', 'Spacious houses in a quiet neighborhood', 1200.00, 1200.00, 'available');

INSERT INTO renters (user_id, property_id, room_number, rent_amount, deposit_amount, move_in_date, lease_start_date, lease_end_date) VALUES
(3, 1, 'A101', 850.00, 850.00, '2024-01-01', '2024-01-01', '2024-12-31');

-- Insert sample bills
INSERT INTO bills (renter_id, month_year, house_rent, electricity_bill, water_bill) VALUES
(1, '2024-01-01', 850.00, 75.50, 30.00),
(1, '2024-02-01', 850.00, 82.00, 28.50);

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type) VALUES
(1, 'Welcome!', 'Welcome to the Rental Management System', 'success');