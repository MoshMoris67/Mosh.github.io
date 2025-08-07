-- Debt Reminder System Database Schema
-- Created for secure debt collection management

-- Drop existing database if exists and create new one
DROP DATABASE IF EXISTS debt_reminder_system;
CREATE DATABASE debt_reminder_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE debt_reminder_system;

-- Users table for admin authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- Debtors table for managing debt records
CREATE TABLE debtors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    debt_date DATE NOT NULL,
    maturity_date DATE NOT NULL,
    balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    notes TEXT NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_phone (phone),
    INDEX idx_maturity_date (maturity_date),
    INDEX idx_debt_date (debt_date),
    INDEX idx_balance (balance),
    INDEX idx_active (is_active),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB;

-- SMS logs table for tracking message history
CREATE TABLE sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    debtor_id INT NOT NULL,
    message TEXT NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    status ENUM('pending', 'sent', 'failed', 'delivered', 'undelivered') DEFAULT 'pending',
    api_response TEXT NULL,
    sent_by INT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    delivery_status VARCHAR(50) NULL,
    error_message TEXT NULL,
    cost DECIMAL(10, 4) NULL DEFAULT 0.0000,
    FOREIGN KEY (debtor_id) REFERENCES debtors(id) ON DELETE CASCADE,
    FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_debtor_id (debtor_id),
    INDEX idx_status (status),
    INDEX idx_sent_at (sent_at),
    INDEX idx_phone_number (phone_number),
    INDEX idx_sent_by (sent_by)
) ENGINE=InnoDB;

-- SMS templates table for predefined messages
CREATE TABLE sms_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_is_default (is_default),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- System settings table for configuration
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB;

-- Insert default admin user (password: admin123)
INSERT INTO users (name, email, password) VALUES 
('System Administrator', 'admin@debtreminder.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert default SMS template
INSERT INTO sms_templates (name, message, is_default, created_by) VALUES 
('Default Reminder', 'Hello [DEBTOR_NAME], this is a reminder that you took a loan on [DEBT_DATE] with a maturity date of [MATURITY_DATE]. Your outstanding balance is $[BALANCE]. Kindly clear it as soon as possible. Thank you.', TRUE, 1);

-- Insert system settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES 
('sms_api_provider', 'twilio', 'SMS API provider (twilio, africas_talking, etc.)'),
('sms_api_key', '', 'SMS API key/token'),
('sms_api_secret', '', 'SMS API secret'),
('sms_sender_id', 'DEBT_REMINDER', 'SMS sender ID'),
('company_name', 'Debt Collection Agency', 'Company name for branding'),
('company_phone', '+1234567890', 'Company contact phone'),
('reminder_days_before', '7,3,1', 'Days before maturity to send reminders'),
('max_sms_per_day', '100', 'Maximum SMS messages per day'),
('timezone', 'UTC', 'System timezone');

-- Create views for common queries
CREATE VIEW debtor_summary AS
SELECT 
    d.id,
    d.full_name,
    d.phone,
    d.debt_date,
    d.maturity_date,
    d.balance,
    d.created_at,
    u.name as created_by_name,
    CASE 
        WHEN d.maturity_date < CURDATE() THEN 'overdue'
        WHEN d.maturity_date = CURDATE() THEN 'due_today'
        WHEN d.maturity_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'due_soon'
        ELSE 'upcoming'
    END as status,
    DATEDIFF(CURDATE(), d.maturity_date) as days_overdue,
    (SELECT COUNT(*) FROM sms_logs WHERE debtor_id = d.id AND status = 'sent') as sms_sent_count,
    (SELECT MAX(sent_at) FROM sms_logs WHERE debtor_id = d.id AND status = 'sent') as last_sms_sent
FROM debtors d
LEFT JOIN users u ON d.created_by = u.id
WHERE d.is_active = TRUE;

-- Create stored procedures for common operations
DELIMITER //

-- Procedure to get dashboard statistics
CREATE PROCEDURE GetDashboardStats()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM debtors WHERE is_active = TRUE) as total_debtors,
        (SELECT COUNT(*) FROM debtors WHERE maturity_date < CURDATE() AND is_active = TRUE) as overdue_count,
        (SELECT COUNT(*) FROM debtors WHERE maturity_date = CURDATE() AND is_active = TRUE) as due_today_count,
        (SELECT SUM(balance) FROM debtors WHERE is_active = TRUE) as total_outstanding,
        (SELECT COUNT(*) FROM sms_logs WHERE DATE(sent_at) = CURDATE()) as sms_sent_today,
        (SELECT COUNT(*) FROM sms_logs WHERE status = 'failed' AND DATE(sent_at) = CURDATE()) as sms_failed_today;
END //

-- Procedure to get overdue debtors
CREATE PROCEDURE GetOverdueDebtors()
BEGIN
    SELECT * FROM debtor_summary 
    WHERE status = 'overdue' 
    ORDER BY days_overdue DESC, balance DESC;
END //

-- Procedure to get debtors due today
CREATE PROCEDURE GetDebtorsDueToday()
BEGIN
    SELECT * FROM debtor_summary 
    WHERE status = 'due_today' 
    ORDER BY balance DESC;
END //

DELIMITER ;

-- Create triggers for audit logging
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    operation ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    record_id INT NOT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    user_id INT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_table_operation (table_name, operation),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB;

DELIMITER //

-- Trigger for debtors table updates
CREATE TRIGGER debtors_audit_update
AFTER UPDATE ON debtors
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (table_name, operation, record_id, old_values, new_values)
    VALUES (
        'debtors', 
        'UPDATE', 
        NEW.id,
        JSON_OBJECT('full_name', OLD.full_name, 'phone', OLD.phone, 'balance', OLD.balance, 'maturity_date', OLD.maturity_date),
        JSON_OBJECT('full_name', NEW.full_name, 'phone', NEW.phone, 'balance', NEW.balance, 'maturity_date', NEW.maturity_date)
    );
END //

-- Trigger for debtors table deletes
CREATE TRIGGER debtors_audit_delete
BEFORE DELETE ON debtors
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (table_name, operation, record_id, old_values)
    VALUES (
        'debtors', 
        'DELETE', 
        OLD.id,
        JSON_OBJECT('full_name', OLD.full_name, 'phone', OLD.phone, 'balance', OLD.balance, 'maturity_date', OLD.maturity_date)
    );
END //

DELIMITER ;

-- Grant privileges (adjust as needed for your environment)
-- CREATE USER 'debt_user'@'localhost' IDENTIFIED BY 'secure_password_123';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON debt_reminder_system.* TO 'debt_user'@'localhost';
-- FLUSH PRIVILEGES;