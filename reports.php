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
    
    // Get recent debtors
    $recentDebtors = $debtor->getAll('', '', 10, 0);
    
    // Get overdue debtors
    $overdueDebtors = $debtor->getAll('', 'overdue', 10, 0);
    
    // Get SMS logs
    $recentSMS = $sms->getLogs(null, null, 10, 0);
    
    // Calculate additional metrics
    $totalOutstanding = $stats['total_balance'] ?? 0;
    $avgDebt = $stats['total'] > 0 ? $totalOutstanding / $stats['total'] : 0;
    $successRate = $smsStats['total'] > 0 ? ($smsStats['sent'] / $smsStats['total']) * 100 : 0;
    
} catch (Exception $e) {
    $error = $e->getMessage();
    $stats = [];
    $smsStats = [];
    $recentDebtors = [];
    $overdueDebtors = [];
    $recentSMS = [];
    $totalOutstanding = 0;
    $avgDebt = 0;
    $successRate = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
                <a href="dashboard.php" class="nav-link">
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
                <a href="reports.php" class="nav-link active">
                    <i class="fas fa-chart-bar"></i>
                    Reports
                </a>
            </div>

            <div class="nav-user">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($currentUser['name']); ?></span>
                </div>
                <a href="dashboard.php?logout=1" class="nav-link" title="Logout">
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
                <h1>Reports & Analytics</h1>
                <p>Comprehensive insights into your debt collection operations</p>
            </div>

            <!-- Key Metrics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-content">
                        <h3>$<?php echo number_format($totalOutstanding, 2); ?></h3>
                        <p>Total Outstanding</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="stat-content">
                        <h3>$<?php echo number_format($avgDebt, 2); ?></h3>
                        <p>Average Debt</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($successRate, 1); ?>%</h3>
                        <p>SMS Success Rate</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['cleared'] ?? 0; ?></h3>
                        <p>Cleared Debts</p>
                    </div>
                </div>
            </div>

            <!-- Detailed Statistics -->
            <div class="reports-grid">
                <!-- Debtor Statistics -->
                <div class="card">
                    <div class="card-header">
                        <h2>Debtor Statistics</h2>
                    </div>
                    <div class="card-body">
                        <div class="stats-list">
                            <div class="stat-item">
                                <span class="stat-label">Total Debtors:</span>
                                <span class="stat-value"><?php echo $stats['total'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Active Debts:</span>
                                <span class="stat-value"><?php echo $stats['active'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Overdue Debts:</span>
                                <span class="stat-value"><?php echo $stats['overdue'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Cleared Debts:</span>
                                <span class="stat-value"><?php echo $stats['cleared'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Due Today:</span>
                                <span class="stat-value"><?php echo $stats['due_today'] ?? 0; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SMS Statistics -->
                <div class="card">
                    <div class="card-header">
                        <h2>SMS Statistics</h2>
                    </div>
                    <div class="card-body">
                        <div class="stats-list">
                            <div class="stat-item">
                                <span class="stat-label">Total SMS Sent:</span>
                                <span class="stat-value"><?php echo $smsStats['total'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Successful:</span>
                                <span class="stat-value success"><?php echo $smsStats['sent'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Failed:</span>
                                <span class="stat-value error"><?php echo $smsStats['failed'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Sent Today:</span>
                                <span class="stat-value"><?php echo $smsStats['today'] ?? 0; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Success Rate:</span>
                                <span class="stat-value"><?php echo number_format($successRate, 1); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="reports-grid">
                <!-- Recent Debtors -->
                <div class="card">
                    <div class="card-header">
                        <h2>Recent Debtors</h2>
                        <a href="debtors.php" class="btn btn-sm btn-secondary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentDebtors)): ?>
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <p>No debtors found</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-compact">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Balance</th>
                                            <th>Status</th>
                                            <th>Added</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentDebtors as $d): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($d['full_name']); ?></td>
                                            <td>$<?php echo number_format($d['balance'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $d['status']; ?>">
                                                    <?php echo ucfirst($d['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j', strtotime($d['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Overdue Debtors -->
                <div class="card">
                    <div class="card-header">
                        <h2>Overdue Debtors</h2>
                        <a href="debtors.php?status=overdue" class="btn btn-sm btn-secondary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($overdueDebtors)): ?>
                            <div class="empty-state">
                                <i class="fas fa-check-circle"></i>
                                <p>No overdue debts</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-compact">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Balance</th>
                                            <th>Due Date</th>
                                            <th>Days Overdue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($overdueDebtors as $d): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($d['full_name']); ?></td>
                                            <td>$<?php echo number_format($d['balance'], 2); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($d['maturity_date'])); ?></td>
                                            <td>
                                                <?php 
                                                $daysOverdue = floor((time() - strtotime($d['maturity_date'])) / (60 * 60 * 24));
                                                echo $daysOverdue . ' days';
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent SMS Activity -->
            <div class="card">
                <div class="card-header">
                    <h2>Recent SMS Activity</h2>
                    <a href="sms.php" class="btn btn-sm btn-secondary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentSMS)): ?>
                        <div class="empty-state">
                            <i class="fas fa-sms"></i>
                            <p>No SMS activity found</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Debtor</th>
                                        <th>Status</th>
                                        <th>Sent At</th>
                                        <th>Message Preview</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentSMS as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['full_name']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $log['status']; ?>">
                                                <?php echo ucfirst($log['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($log['sent_at'])); ?></td>
                                        <td>
                                            <div class="message-preview">
                                                <?php echo htmlspecialchars(substr($log['message'], 0, 80)); ?>
                                                <?php if (strlen($log['message']) > 80): ?>
                                                    <span class="message-more">...</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Performance Insights -->
            <div class="card">
                <div class="card-header">
                    <h2>Performance Insights</h2>
                </div>
                <div class="card-body">
                    <div class="insights-grid">
                        <div class="insight-item">
                            <div class="insight-icon">
                                <i class="fas fa-trending-up"></i>
                            </div>
                            <div class="insight-content">
                                <h4>Collection Rate</h4>
                                <p>
                                    <?php 
                                    $collectionRate = $stats['total'] > 0 ? 
                                        (($stats['cleared'] / $stats['total']) * 100) : 0;
                                    echo number_format($collectionRate, 1) . '% of debts have been cleared';
                                    ?>
                                </p>
                            </div>
                        </div>

                        <div class="insight-item">
                            <div class="insight-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="insight-content">
                                <h4>Overdue Risk</h4>
                                <p>
                                    <?php 
                                    $overdueRate = $stats['total'] > 0 ? 
                                        (($stats['overdue'] / $stats['total']) * 100) : 0;
                                    echo number_format($overdueRate, 1) . '% of debts are overdue';
                                    ?>
                                </p>
                            </div>
                        </div>

                        <div class="insight-item">
                            <div class="insight-icon">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <div class="insight-content">
                                <h4>Communication Effectiveness</h4>
                                <p>
                                    SMS delivery success rate is <?php echo number_format($successRate, 1); ?>%
                                </p>
                            </div>
                        </div>

                        <div class="insight-item">
                            <div class="insight-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="insight-content">
                                <h4>Today's Priority</h4>
                                <p>
                                    <?php echo $stats['due_today'] ?? 0; ?> debts are due today and require immediate attention
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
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