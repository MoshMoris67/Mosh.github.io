<?php
/**
 * Debt Reminder System - Installation Script
 * Run this file to set up the database and initial configuration
 */

// Check if already installed
if (file_exists('config/config.php') && !isset($_GET['force'])) {
    die('System appears to be already installed. Add ?force=1 to force reinstallation.');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 1) {
        // Database configuration
        $dbHost = $_POST['db_host'] ?? '';
        $dbName = $_POST['db_name'] ?? '';
        $dbUser = $_POST['db_user'] ?? '';
        $dbPass = $_POST['db_pass'] ?? '';
        
        if (empty($dbHost) || empty($dbName) || empty($dbUser)) {
            $error = 'Please fill in all database fields';
        } else {
            // Test database connection
            try {
                $dsn = "mysql:host={$dbHost};charset=utf8mb4";
                $pdo = new PDO($dsn, $dbUser, $dbPass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Create database if it doesn't exist
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}`");
                $pdo->exec("USE `{$dbName}`");
                
                // Import schema
                $schema = file_get_contents('database/schema.sql');
                $pdo->exec($schema);
                
                // Create config file
                $configContent = "<?php
/**
 * Configuration file for Debt Reminder System
 */

// Database Configuration
define('DB_HOST', '{$dbHost}');
define('DB_NAME', '{$dbName}');
define('DB_USER', '{$dbUser}');
define('DB_PASS', '{$dbPass}');

// Application Configuration
define('APP_NAME', 'Debt Reminder System');
define('APP_URL', 'http://' . \$_SERVER['HTTP_HOST'] . dirname(\$_SERVER['REQUEST_URI']));
define('APP_VERSION', '1.0.0');

// Session Configuration
define('SESSION_NAME', 'debt_reminder_session');
define('SESSION_LIFETIME', 3600); // 1 hour

// SMS Configuration (Twilio) - Update with your credentials
define('TWILIO_ACCOUNT_SID', 'your_twilio_account_sid');
define('TWILIO_AUTH_TOKEN', 'your_twilio_auth_token');
define('TWILIO_PHONE_NUMBER', 'your_twilio_phone_number');

// SMS Message Template
define('SMS_TEMPLATE', 'Hello {debtor_name}, this is a reminder that you took a loan on {debt_date} with a maturity date of {maturity_date}. Your outstanding balance is \${balance}. Kindly clear it as soon as possible.');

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
";
                
                file_put_contents('config/config.php', $configContent);
                
                $success = 'Database configured successfully!';
                $step = 2;
                
            } catch (Exception $e) {
                $error = 'Database connection failed: ' . $e->getMessage();
            }
        }
    } elseif ($step == 2) {
        // Admin user creation
        $adminName = $_POST['admin_name'] ?? '';
        $adminEmail = $_POST['admin_email'] ?? '';
        $adminPassword = $_POST['admin_password'] ?? '';
        
        if (empty($adminName) || empty($adminEmail) || empty($adminPassword)) {
            $error = 'Please fill in all admin fields';
        } elseif (strlen($adminPassword) < 8) {
            $error = 'Password must be at least 8 characters long';
        } else {
            try {
                require_once 'config/config.php';
                require_once 'includes/Database.php';
                require_once 'includes/Auth.php';
                
                $auth = new Auth();
                $result = $auth->register($adminName, $adminEmail, $adminPassword);
                
                if ($result['success']) {
                    $success = 'Admin user created successfully! Installation complete.';
                    $step = 3;
                } else {
                    $error = $result['message'];
                }
                
            } catch (Exception $e) {
                $error = 'Failed to create admin user: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Debt Reminder System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-handshake"></i>
                    <h1>Debt Reminder System</h1>
                </div>
                <p>Installation Wizard - Step <?php echo $step; ?> of 3</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if ($step == 1): ?>
                <!-- Database Configuration -->
                <form method="POST" class="login-form">
                    <h3>Database Configuration</h3>
                    <p>Please provide your MySQL database credentials:</p>
                    
                    <div class="form-group">
                        <label for="db_host">Database Host</label>
                        <input type="text" id="db_host" name="db_host" value="localhost" required>
                    </div>

                    <div class="form-group">
                        <label for="db_name">Database Name</label>
                        <input type="text" id="db_name" name="db_name" value="debt_reminder_system" required>
                    </div>

                    <div class="form-group">
                        <label for="db_user">Database Username</label>
                        <input type="text" id="db_user" name="db_user" value="root" required>
                    </div>

                    <div class="form-group">
                        <label for="db_pass">Database Password</label>
                        <input type="password" id="db_pass" name="db_pass">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-database"></i>
                        Configure Database
                    </button>
                </form>

            <?php elseif ($step == 2): ?>
                <!-- Admin User Creation -->
                <form method="POST" class="login-form">
                    <h3>Admin User Setup</h3>
                    <p>Create your administrator account:</p>
                    
                    <div class="form-group">
                        <label for="admin_name">Full Name</label>
                        <input type="text" id="admin_name" name="admin_name" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Email Address</label>
                        <input type="email" id="admin_email" name="admin_email" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_password">Password</label>
                        <input type="password" id="admin_password" name="admin_password" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-user-plus"></i>
                        Create Admin User
                    </button>
                </form>

            <?php elseif ($step == 3): ?>
                <!-- Installation Complete -->
                <div class="installation-complete">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>Installation Complete!</h3>
                    <p>Your Debt Reminder System has been successfully installed.</p>
                    
                    <div class="login-info">
                        <h4>Login Information:</h4>
                        <p><strong>URL:</strong> <a href="index.php"><?php echo 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']); ?></a></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_POST['admin_email'] ?? ''); ?></p>
                        <p><strong>Password:</strong> [The password you just created]</p>
                    </div>
                    
                    <div class="next-steps">
                        <h4>Next Steps:</h4>
                        <ul>
                            <li>Configure your Twilio SMS credentials in <code>config/config.php</code></li>
                            <li>Add your first debtors through the dashboard</li>
                            <li>Test the SMS functionality</li>
                            <li>Review and customize the SMS message template</li>
                        </ul>
                    </div>
                    
                    <a href="index.php" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i>
                        Go to Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .installation-complete {
            text-align: center;
        }
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        .login-info, .next-steps {
            text-align: left;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .login-info h4, .next-steps h4 {
            margin-bottom: 10px;
            color: #333;
        }
        .next-steps ul {
            margin: 0;
            padding-left: 20px;
        }
        .next-steps li {
            margin-bottom: 5px;
        }
        code {
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
    </style>
</body>
</html>