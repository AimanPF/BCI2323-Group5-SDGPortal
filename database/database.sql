-- BCI2323 Web Development Final Assessment - Group 5
-- Community Food & Essential Goods Donation Portal (SDG 2: Zero Hunger)

CREATE DATABASE IF NOT EXISTS bci2323_group5_sdg;
USE bci2323_group5_sdg;

-- 1. Users Table (Member 1)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    phone VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Donation Items Table (Member 2)
CREATE TABLE IF NOT EXISTS donation_items (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NULL DEFAULT NULL,
    item_name VARCHAR(120) NOT NULL,
    category ENUM('Food', 'Hygiene', 'Clothing', 'Medical', 'Other') NOT NULL,
    quantity INT(11) NOT NULL DEFAULT 1,
    unit VARCHAR(50) NOT NULL DEFAULT 'unit',
    location VARCHAR(150) NOT NULL,
    status ENUM('Available', 'Reserved', 'Distributed') NOT NULL DEFAULT 'Available',
    donor_name VARCHAR(120) NULL DEFAULT NULL,
    pickup_location VARCHAR(150) NULL DEFAULT NULL,
    notes TEXT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- 3. Assistance Requests Table (Member 3)
CREATE TABLE IF NOT EXISTS assistance_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity_requested INT NOT NULL DEFAULT 1,
    urgency ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    status ENUM('Pending', 'Approved', 'Collected', 'Rejected') NOT NULL DEFAULT 'Pending',
    notes TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES donation_items(id) ON DELETE CASCADE
);

-- Default Demo Accounts (Password for both: Password123!)
INSERT INTO users (full_name, email, password, role, phone) VALUES
('System Admin', 'admin@sdgportal.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '012-3456789'),
('Ali Bin Ahmad', 'user@sdgportal.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '019-8765432');