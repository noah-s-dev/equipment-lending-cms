-- Equipment Lending CMS Database Setup
-- This file contains the basic database structure for the Equipment Lending CMS

-- Create database (if it doesn't exist)
CREATE DATABASE IF NOT EXISTS equipment_lending_cms;
USE equipment_lending_cms;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Equipment table
CREATE TABLE IF NOT EXISTS equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    category_id INT,
    description TEXT,
    serial_number VARCHAR(100),
    status ENUM('available', 'borrowed', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Lending records table
CREATE TABLE IF NOT EXISTS lending_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    equipment_id INT NOT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expected_return_date DATE,
    status ENUM('pending', 'approved', 'rejected', 'borrowed', 'returned') DEFAULT 'pending',
    user_notes TEXT,
    admin_notes TEXT,
    approved_by INT,
    approved_date TIMESTAMP NULL,
    borrowed_date TIMESTAMP NULL,
    actual_return_date TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user
-- Username: admin, Password: admin123
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');

-- Insert some sample categories
INSERT INTO categories (name, description) VALUES
('Electronics', 'Electronic devices and gadgets'),
('Tools', 'Hand tools and power tools'),
('Office Equipment', 'Office supplies and equipment'),
('Sports Equipment', 'Sports and recreational items'),
('Laboratory Equipment', 'Scientific and laboratory tools');

-- Insert some sample equipment
INSERT INTO equipment (name, category_id, description, status) VALUES
('Laptop Dell XPS 13', 1, 'High-performance laptop for development work', 'available'),
('Drill Set', 2, 'Complete set of power drills and bits', 'available'),
('Projector Epson', 3, 'HD projector for presentations', 'available'),
('Basketball', 4, 'Official size basketball', 'available'),
('Microscope', 5, 'Digital microscope for lab work', 'available');

-- Create indexes for better performance
CREATE INDEX idx_equipment_status ON equipment(status);
CREATE INDEX idx_equipment_category ON equipment(category_id);
CREATE INDEX idx_lending_user ON lending_records(user_id);
CREATE INDEX idx_lending_equipment ON lending_records(equipment_id);
CREATE INDEX idx_lending_status ON lending_records(status);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_active ON users(is_active);
