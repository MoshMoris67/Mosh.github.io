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
$action = $_GET['action'] ?? 'list';
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($auth->verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        try {
            if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
                $data = [
                    'full_name' => trim($_POST['full_name']),
                    'phone' => trim($_POST['phone']),
                    'debt_date' => $_POST['debt_date'],
                    'maturity_date' => $_POST['maturity_date'],
                    'balance' => floatval($_POST['balance'])
                ];

                if ($_POST['action'] === 'add') {
                    $debtorId = $debtor->add($data);
                    $message = 'Debtor added successfully!';
                    $messageType = 'success';
                    $action = 'list';
                } else {
                    $debtor->update($_POST['id'], $data);
                    $message = 'Debtor updated successfully!';
                    $messageType = 'success';
                    $action = 'list';
                }
            } elseif ($_POST['action'] === 'delete') {
                $debtor->delete($_POST['id']);
                $message = 'Debtor deleted successfully!';
                $messageType = 'success';
            } elseif ($_POST['action'] === 'clear_debt') {
                $debtor->markAsCleared($_POST['id']);
                $message = 'Debt marked as cleared!';
                $messageType = 'success';
            } elseif ($_POST['action'] === 'send_sms') {
                $result = $sms->sendToDebtor($_POST['id']);
                $message = $result['success'] ? 'SMS sent successfully!' : 'Failed to send SMS: ' . $result['message'];
                $messageType = $result['success'] ? 'success' : 'error';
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

// Get search parameters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

// Get debtors list
try {
    $debtors = $debtor->getAll($search, $status);
} catch (Exception $e) {
    $error = $e->getMessage();
    $debtors = [];
}

// Get debtor for editing
$editDebtor = null;
if ($action === 'edit' && isset($_GET['id'])) {
    try {
        $editDebtor = $debtor->getById($_GET['id']);
        if (!$editDebtor) {
            $message = 'Debtor not found';
            $messageType = 'error';
            $action = 'list';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
        $action = 'list';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debtors - <?php echo APP_NAME; ?></title>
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
                <a href="debtors.php" class="nav-link active">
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
                <h1>Debtors Management</h1>
                <a href="debtors.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add New Debtor
                </a>
            </div>

            <!-- Alerts -->
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($action === 'add' || $action === 'edit'): ?>
                <!-- Add/Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h2><?php echo $action === 'add' ? 'Add New Debtor' : 'Edit Debtor'; ?></h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="form">
                            <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="<?php echo $action; ?>">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="id" value="<?php echo $editDebtor['id']; ?>">
                            <?php endif; ?>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="full_name">Full Name *</label>
                                    <input type="text" id="full_name" name="full_name" required
                                           value="<?php echo htmlspecialchars($editDebtor['full_name'] ?? ''); ?>"
                                           placeholder="Enter full name">
                                </div>

                                <div class="form-group">
                                    <label for="phone">Phone Number *</label>
                                    <input type="tel" id="phone" name="phone" required
                                           value="<?php echo htmlspecialchars($editDebtor['phone'] ?? ''); ?>"
                                           placeholder="Enter phone number">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="debt_date">Debt Date *</label>
                                    <input type="date" id="debt_date" name="debt_date" required
                                           value="<?php echo $editDebtor['debt_date'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="maturity_date">Maturity Date *</label>
                                    <input type="date" id="maturity_date" name="maturity_date" required
                                           value="<?php echo $editDebtor['maturity_date'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="balance">Outstanding Balance *</label>
                                    <input type="number" id="balance" name="balance" step="0.01" min="0" required
                                           value="<?php echo $editDebtor['balance'] ?? ''; ?>"
                                           placeholder="Enter amount">
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo $action === 'add' ? 'Add Debtor' : 'Update Debtor'; ?>
                                </button>
                                <a href="debtors.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i>
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <!-- Search and Filter -->
                <div class="card">
                    <div class="card-body">
                        <form method="GET" class="search-form">
                            <div class="search-row">
                                <div class="search-group">
                                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                                           placeholder="Search by name or phone..." class="search-input">
                                    <button type="submit" class="search-btn">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>

                                <div class="filter-group">
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="overdue" <?php echo $status === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                                        <option value="cleared" <?php echo $status === 'cleared' ? 'selected' : ''; ?>>Cleared</option>
                                    </select>
                                    <button type="submit" class="btn btn-secondary">Filter</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Debtors Table -->
                <div class="card">
                    <div class="card-header">
                        <h2>Debtors (<?php echo count($debtors); ?>)</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($debtors)): ?>
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <h3>No debtors found</h3>
                                <p><?php echo $search || $status ? 'Try adjusting your search criteria.' : 'Add your first debtor to get started.'; ?></p>
                                <?php if (!$search && !$status): ?>
                                    <a href="debtors.php?action=add" class="btn btn-primary">
                                        <i class="fas fa-plus"></i>
                                        Add First Debtor
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Phone</th>
                                            <th>Debt Date</th>
                                            <th>Maturity Date</th>
                                            <th>Balance</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($debtors as $d): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($d['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($d['phone']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($d['debt_date'])); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($d['maturity_date'])); ?></td>
                                            <td>$<?php echo number_format($d['balance'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $d['status']; ?>">
                                                    <?php echo ucfirst($d['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <?php if ($d['status'] !== 'cleared'): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                                                            <input type="hidden" name="action" value="send_sms">
                                                            <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-primary" title="Send SMS">
                                                                <i class="fas fa-sms"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <a href="debtors.php?action=edit&id=<?php echo $d['id']; ?>" 
                                                       class="btn btn-sm btn-secondary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>

                                                    <?php if ($d['status'] !== 'cleared'): ?>
                                                        <form method="POST" style="display: inline;" 
                                                              onsubmit="return confirm('Mark this debt as cleared?')">
                                                            <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                                                            <input type="hidden" name="action" value="clear_debt">
                                                            <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-success" title="Mark as Cleared">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Are you sure you want to delete this debtor?')">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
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

        // Live search functionality
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.form.submit();
                }, 500);
            });
        }
    </script>
</body>
</html>