<?php
/**
 * Dashboard API Endpoint
 * Provides dashboard statistics and data
 */

require_once '../config/config.php';
requireAuth();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    $debtor = new Debtor();
    
    switch ($action) {
        case 'stats':
            $result = $debtor->getDashboardStats();
            jsonResponse($result);
            break;
            
        case 'overdue_debtors':
            $limit = intval($_GET['limit'] ?? 5);
            $result = $debtor->getOverdueDebtors($limit);
            jsonResponse($result);
            break;
            
        case 'due_today':
            $result = $debtor->getDebtorsDueToday();
            jsonResponse($result);
            break;
            
        case 'recent_activity':
            // Get recent SMS logs and debtor activities
            $db = Database::getInstance();
            
            $sql = "SELECT 'sms' as type, sl.id, sl.debtor_id, d.full_name as debtor_name, 
                           sl.status, sl.sent_at as activity_date, 'SMS sent' as activity
                    FROM sms_logs sl
                    JOIN debtors d ON sl.debtor_id = d.id
                    WHERE DATE(sl.sent_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    
                    UNION ALL
                    
                    SELECT 'debtor' as type, d.id, d.id as debtor_id, d.full_name as debtor_name,
                           'created' as status, d.created_at as activity_date, 'Debtor created' as activity
                    FROM debtors d
                    WHERE DATE(d.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    
                    ORDER BY activity_date DESC
                    LIMIT 10";
            
            $activities = $db->fetchAll($sql);
            
            jsonResponse([
                'success' => true,
                'activities' => $activities
            ]);
            break;
            
        case 'sms_stats':
            $db = Database::getInstance();
            
            // Get SMS statistics for today
            $sql = "SELECT 
                        COUNT(*) as total_sent,
                        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as successful,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                    FROM sms_logs 
                    WHERE DATE(sent_at) = CURDATE()";
            
            $smsStats = $db->fetch($sql);
            
            // Get monthly SMS statistics
            $sql = "SELECT 
                        DATE(sent_at) as date,
                        COUNT(*) as count,
                        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as successful
                    FROM sms_logs 
                    WHERE sent_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY DATE(sent_at)
                    ORDER BY date DESC";
            
            $monthlyStats = $db->fetchAll($sql);
            
            jsonResponse([
                'success' => true,
                'today' => $smsStats,
                'monthly' => $monthlyStats
            ]);
            break;
            
        case 'debt_overview':
            $db = Database::getInstance();
            
            // Get debt overview by status
            $sql = "SELECT 
                        CASE 
                            WHEN maturity_date < CURDATE() THEN 'overdue'
                            WHEN maturity_date = CURDATE() THEN 'due_today'
                            WHEN maturity_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'due_soon'
                            ELSE 'upcoming'
                        END as status,
                        COUNT(*) as count,
                        SUM(balance) as total_amount
                    FROM debtors 
                    WHERE is_active = 1
                    GROUP BY status";
            
            $overview = $db->fetchAll($sql);
            
            // Get top debtors by amount
            $sql = "SELECT full_name, phone, balance, maturity_date,
                           DATEDIFF(CURDATE(), maturity_date) as days_overdue
                    FROM debtors 
                    WHERE is_active = 1 
                    ORDER BY balance DESC 
                    LIMIT 10";
            
            $topDebtors = $db->fetchAll($sql);
            
            jsonResponse([
                'success' => true,
                'overview' => $overview,
                'top_debtors' => $topDebtors
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
    
} catch (Exception $e) {
    logActivity("Dashboard API Error: " . $e->getMessage(), 'ERROR', [
        'action' => $action
    ]);
    
    jsonResponse([
        'success' => false,
        'message' => 'An error occurred while fetching dashboard data.'
    ], 500);
}
?>