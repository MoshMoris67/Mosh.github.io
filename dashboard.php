<?php
require_once 'config/config.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';
require_once 'includes/Debtor.php';
require_once 'includes/SMS.php';

// Initialize classes
$auth = new Auth();
$debtor = new Debtor();
$sms = new SMS();

// Require authentication
$auth->requireAuth();

// Get current user
$currentUser = $auth->getCurrentUser();

// Get statistics
try {
    $stats = $debtor->getStats();
    $smsStats = $sms->getStats();
    $dueDebtors = $debtor->getDueOrOverdue();
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Handle logout
if (isset($_GET['logout'])) {
    $auth->logout();
    header('Location: login.php');
    exit();
}

// Handle SMS sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'send_sms' && $auth->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        try {
            if (isset($_POST['debtor_id'])) {
                // Send to specific debtor
                $result = $sms->sendToDebtor($_POST['debtor_id']);
                $message = $result['success'] ? 'SMS sent successfully!' : 'Failed to send SMS: ' . $result['message'];
                $messageType = $result['success'] ? 'success' : 'error';
            } else {
                // Send to all due debtors
                $result = $sms->sendToDueDebtors();
                $message = "Bulk SMS completed. {$result['summary']['success']} sent, {$result['summary']['failure']} failed.";
                $messageType = 'success';
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-handshake"></i>
                <span><?php echo APP_NAME; ?></span>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="debtors.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    Debtors
                </a>
                <a href="sms.php" class="nav-link">
                    <i class="fas fa-sms"></i>
                    SMS
                </a>
                <a href="reports.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    Reports
                </a>
            </div>

            <div class="nav-user">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($currentUser['name']); ?></span>
                </div>
                <a href="?logout=1" class="nav-link" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($currentUser['name']); ?>!</p>
            </div>

            <!-- Alerts -->
            <?php if (isset($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total'] ?? 0; ?></h3>
                        <p>Total Debtors</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon active">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['active'] ?? 0; ?></h3>
                        <p>Active Debts</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon overdue">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['overdue'] ?? 0; ?></h3>
                        <p>Overdue</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon due">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['due_today'] ?? 0; ?></h3>
                        <p>Due Today</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon balance">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-content">
                        <h3>$<?php echo number_format($stats['total_balance'] ?? 0, 2); ?></h3>
                        <p>Outstanding Balance</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon sms">
                        <i class="fas fa-sms"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $smsStats['sent'] ?? 0; ?></h3>
                        <p>SMS Sent</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="actions-grid">
                    <a href="debtors.php?action=add" class="action-card">
                        <i class="fas fa-user-plus"></i>
                        <h3>Add New Debtor</h3>
                        <p>Register a new debtor</p>
                    </a>

                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="send_sms">
                        <button type="submit" class="action-card" onclick="return confirm('Send SMS to all due debtors?')">
                            <i class="fas fa-paper-plane"></i>
                            <h3>Send Bulk SMS</h3>
                            <p>Send reminders to all due debtors</p>
                        </button>
                    </form>

                    <a href="debtors.php" class="action-card">
                        <i class="fas fa-list"></i>
                        <h3>View All Debtors</h3>
                        <p>Manage debtor records</p>
                    </a>

                    <a href="reports.php" class="action-card">
                        <i class="fas fa-chart-line"></i>
                        <h3>View Reports</h3>
                        <p>Analytics and insights</p>
                    </a>
                </div>
            </div>

            <!-- Due Debtors -->
            <?php if (!empty($dueDebtors)): ?>
            <div class="section">
                <div class="section-header">
                    <h2>Due or Overdue Debtors</h2>
                    <a href="debtors.php" class="btn btn-secondary">View All</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Maturity Date</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($dueDebtors, 0, 5) as $debtor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($debtor['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($debtor['phone']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($debtor['maturity_date'])); ?></td>
                                <td>$<?php echo number_format($debtor['balance'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $debtor['status']; ?>">
                                        <?php echo ucfirst($debtor['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                                        <input type="hidden" name="action" value="send_sms">
                                        <input type="hidden" name="debtor_id" value="<?php echo $debtor['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-primary" title="Send SMS">
                                            <i class="fas fa-sms"></i>
                                        </button>
                                    </form>
                                    <a href="debtors.php?action=edit&id=<?php echo $debtor['id']; ?>" 
                                       class="btn btn-sm btn-secondary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="assets/js/app.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>