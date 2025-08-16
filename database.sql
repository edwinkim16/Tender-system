-- Database for Tender Evaluation Management System
-- Create database
CREATE DATABASE IF NOT EXISTS tender_system;
USE tender_system;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('vendor', 'admin', 'super_admin') NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tenders table
CREATE TABLE tenders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100),
    budget DECIMAL(15,2) NOT NULL,
    deadline DATE NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Bids table
CREATE TABLE bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tender_id INT NOT NULL,
    vendor_id INT NOT NULL,
    bid_amount DECIMAL(15,2) NOT NULL,
    proposal_file VARCHAR(255),
    status ENUM('submitted', 'evaluated', 'accepted', 'rejected') DEFAULT 'submitted',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tender_id) REFERENCES tenders(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Tender alerts table
CREATE TABLE tender_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    date_sent TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Vendor check-in table
CREATE TABLE vendor_checkin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    tender_id INT NOT NULL,
    status ENUM('pending', 'confirmed', 'rejected') DEFAULT 'pending',
    date_checked_in TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (tender_id) REFERENCES tenders(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample data
-- Super Admin (password: superadmin123)
INSERT INTO users (name, email, password, role, status) VALUES 
('Super Administrator', 'super@admin.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', 'approved');

-- Admin (password: admin123)
INSERT INTO users (name, email, password, role, status) VALUES 
('Procurement Officer', 'admin@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'approved');

-- Vendor (password: vendor123)
INSERT INTO users (name, email, password, role, status) VALUES 
('Sample Vendor', 'vendor@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendor', 'approved');

-- Sample tenders with categories
INSERT INTO tenders (title, description, category, budget, deadline, created_by) VALUES 
('IT Infrastructure Upgrade', 'Complete overhaul of IT infrastructure including servers, networking equipment, and software licenses', 'Information Technology', 50000.00, '2024-12-31', 2),
('Office Furniture Supply', 'Supply of modern office furniture for 50 workstations including desks, chairs, and storage units', 'Furniture & Supplies', 25000.00, '2024-11-30', 2),
('Security System Installation', 'Installation of comprehensive security system including CCTV cameras, access control, and alarm systems', 'Security & Safety', 35000.00, '2024-10-31', 2),
('Cleaning Services Contract', 'Professional cleaning services for office buildings including daily maintenance and deep cleaning', 'Services', 15000.00, '2024-09-30', 2),
('Vehicle Fleet Maintenance', 'Comprehensive maintenance and repair services for company vehicle fleet of 25 vehicles', 'Transportation', 40000.00, '2024-11-15', 2);

-- Sample bids
INSERT INTO bids (tender_id, vendor_id, bid_amount, proposal_file, status) VALUES 
(1, 3, 48000.00, 'proposal_it_upgrade.pdf', 'submitted'),
(2, 3, 24000.00, 'proposal_furniture.pdf', 'submitted'),
(3, 3, 33000.00, 'proposal_security.pdf', 'submitted');

-- Sample tender alerts
INSERT INTO tender_alerts (sender_id, message) VALUES 
(2, 'New tender posted: IT Infrastructure Upgrade. Deadline: December 31, 2024'),
(2, 'Reminder: Office Furniture Supply tender closes on November 30, 2024'),
(1, 'System maintenance scheduled for this weekend. Please plan accordingly.');

-- Sample vendor check-ins
INSERT INTO vendor_checkin (vendor_id, tender_id, status) VALUES 
(3, 1, 'pending'),
(3, 2, 'confirmed'),
(3, 3, 'pending');
