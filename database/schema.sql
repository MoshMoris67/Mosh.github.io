-- Debt Reminder System Database Schema
-- Created for debt collection management

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS debt_reminder_system;
USE debt_reminder_system;

-- Users table for admin authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Debtors table for storing debtor information
CREATE TABLE debtors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    debt_date DATE NOT NULL,
    maturity_date DATE NOT NULL,
    balance DECIMAL(10,2) NOT NULL,
    status ENUM('active', 'cleared', 'overdue') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phone (phone),
    INDEX idx_maturity_date (maturity_date),
    INDEX idx_status (status)
);

-- SMS logs table for tracking message history
CREATE TABLE sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    debtor_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    error_message TEXT NULL,
    FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE,
    INDEX idx_debtor_id (debtor_id),
    INDEX idx_status (status),
    INDEX idx_sent_at (sent_at)
);

-- Insert default admin user
-- Password: admin123 (hashed with password_hash)
INSERT INTO users (name, email, password) VALUES 
('Admin User', 'admin@debtreminder.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert sample debtors for testing
INSERT INTO debtors (full_name, phone, debt_date, maturity_date, balance) VALUES 
('John Doe', '+1234567890', '2024-01-15', '2024-02-15', 1500.00),
('Jane Smith', '+1234567891', '2024-01-20', '2024-02-20', 2500.00),
('Mike Johnson', '+1234567892', '2024-01-10', '2024-02-10', 800.00),
('Sarah Wilson', '+1234567893', '2024-01-25', '2024-02-25', 3200.00),
('David Brown', '+1234567894', '2024-01-05', '2024-02-05', 1200.00);

-- Create indexes for better performance
CREATE INDEX idx_debtors_balance ON debtors(balance);
CREATE INDEX idx_debtors_debt_date ON debtors(debt_date);
CREATE INDEX idx_sms_logs_debtor_status ON sms_logs(debtor_id, status);