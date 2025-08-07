<?php
/**
 * Configuration file for Debt Reminder System
 * Copy this file to config.php and update the values
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'debt_reminder_system');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');

// Application Configuration
define('APP_NAME', 'Debt Reminder System');
define('APP_URL', 'http://localhost/debt-reminder-system');
define('APP_VERSION', '1.0.0');

// Session Configuration
define('SESSION_NAME', 'debt_reminder_session');
define('SESSION_LIFETIME', 3600); // 1 hour

// SMS Configuration (Twilio)
define('TWILIO_ACCOUNT_SID', 'your_twilio_account_sid');
define('TWILIO_AUTH_TOKEN', 'your_twilio_auth_token');
define('TWILIO_PHONE_NUMBER', 'your_twilio_phone_number');

// SMS Message Template
define('SMS_TEMPLATE', 'Hello {debtor_name}, this is a reminder that you took a loan on {debt_date} with a maturity date of {maturity_date}. Your outstanding balance is ${balance}. Kindly clear it as soon as possible.');

// Security Configuration
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);

// File Upload Configuration
define('UPLOAD_MAX_SIZE', 5242880); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// Error Reporting (set to false in production)
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}