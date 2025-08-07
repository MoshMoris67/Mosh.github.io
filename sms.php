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

// Handle actions
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($auth->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        try {
            if ($_POST['action'] === 'send_sms') {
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
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    } else {
        $message = 'Invalid request token';
        $messageType = 'error';
    }
}

// Get SMS logs
try {
    $logs = $sms->getLogs();
    $smsStats = $sms->getStats();
    $dueDebtors = $debtor->getDueOrOverdue();
} catch (Exception $e) {
    $error = $e->getMessage();
    $logs = [];
    $smsStats = [];
    $dueDebtors = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Management - <?php echo APP_NAME; ?></title>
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
                <a href="sms.php" class="nav-link active">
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
                <h1>SMS Management</h1>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="send_sms">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Send SMS to all due debtors?')">
                        <i class="fas fa-paper-plane"></i>
                        Send Bulk SMS
                    </button>
                </form>
            </div>

            <!-- Alerts -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- SMS Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon sms">
                        <i class="fas fa-sms"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $smsStats['total'] ?? 0; ?></h3>
                        <p>Total SMS</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $smsStats['sent'] ?? 0; ?></h3>
                        <p>Sent Successfully</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon error">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $smsStats['failed'] ?? 0; ?></h3>
                        <p>Failed</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon today">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $smsStats['today'] ?? 0; ?></h3>
                        <p>Sent Today</p>
                    </div>
                </div>
            </div>

            <!-- Due Debtors for SMS -->
            <?php if (!empty($dueDebtors)): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Due Debtors - Send Individual SMS</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Maturity Date</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dueDebtors as $d): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($d['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($d['phone']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($d['maturity_date'])); ?></td>
                                    <td>$<?php echo number_format($d['balance'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $d['status']; ?>">
                                            <?php echo ucfirst($d['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="send_sms">
                                            <input type="hidden" name="debtor_id" value="<?php echo $d['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-primary" title="Send SMS">
                                                <i class="fas fa-sms"></i>
                                                Send SMS
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- SMS Logs -->
            <div class="card">
                <div class="card-header">
                    <h2>SMS History</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($logs)): ?>
                        <div class="empty-state">
                            <i class="fas fa-sms"></i>
                            <h3>No SMS logs found</h3>
                            <p>Send your first SMS to see the history here.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Debtor</th>
                                        <th>Phone</th>
                                        <th>Message</th>
                                        <th>Status</th>
                                        <th>Sent At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($log['phone']); ?></td>
                                        <td>
                                            <div class="message-preview">
                                                <?php echo htmlspecialchars(substr($log['message'], 0, 100)); ?>
                                                <?php if (strlen($log['message']) > 100): ?>
                                                    <span class="message-more">...</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (strlen($log['message']) > 100): ?>
                                                <div class="message-full" style="display: none;">
                                                    <?php echo nl2br(htmlspecialchars($log['message'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $log['status']; ?>">
                                                <?php echo ucfirst($log['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($log['sent_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SMS Template Preview -->
            <div class="card">
                <div class="card-header">
                    <h2>SMS Message Template</h2>
                </div>
                <div class="card-body">
                    <div class="sms-template">
                        <h4>Current Template:</h4>
                        <div class="template-preview">
                            <?php 
                            $sampleDebtor = [
                                'full_name' => 'John Doe',
                                'debt_date' => '2024-01-15',
                                'maturity_date' => '2024-02-15',
                                'balance' => 1500.00
                            ];
                            $sampleMessage = str_replace(
                                ['{debtor_name}', '{debt_date}', '{maturity_date}', '{balance}'],
                                [
                                    $sampleDebtor['full_name'],
                                    date('M j, Y', strtotime($sampleDebtor['debt_date'])),
                                    date('M j, Y', strtotime($sampleDebtor['maturity_date'])),
                                    number_format($sampleDebtor['balance'], 2)
                                ],
                                SMS_TEMPLATE
                            );
                            ?>
                            <p><?php echo nl2br(htmlspecialchars($sampleMessage)); ?></p>
                        </div>
                        <div class="template-info">
                            <p><strong>Template Variables:</strong></p>
                            <ul>
                                <li><code>{debtor_name}</code> - Debtor's full name</li>
                                <li><code>{debt_date}</code> - Date when debt was taken</li>
                                <li><code>{maturity_date}</code> - Due date for payment</li>
                                <li><code>{balance}</code> - Outstanding balance amount</li>
                            </ul>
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

        // Toggle message preview
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('message-preview')) {
                const messageFull = e.target.nextElementSibling;
                if (messageFull && messageFull.classList.contains('message-full')) {
                    messageFull.style.display = messageFull.style.display === 'none' ? 'block' : 'none';
                }
            }
        });
    </script>
</body>
</html>