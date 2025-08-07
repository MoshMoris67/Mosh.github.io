<?php
/**
 * Debtor Class
 * Handles CRUD operations for debtor records
 */

class Debtor {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new debtor record
     */
    public function create($fullName, $phone, $debtDate, $maturityDate, $balance, $notes = null, $createdBy = null) {
        try {
            // Validate input
            if (empty($fullName) || empty($phone) || empty($debtDate) || empty($maturityDate) || empty($balance)) {
                throw new Exception("All required fields must be provided.");
            }
            
            if (!validateDate($debtDate) || !validateDate($maturityDate)) {
                throw new Exception("Invalid date format.");
            }
            
            if (!validateAmount($balance)) {
                throw new Exception("Invalid balance amount.");
            }
            
            if (!validatePhone($phone)) {
                throw new Exception("Invalid phone number format.");
            }
            
            // Check if maturity date is after debt date
            if (strtotime($maturityDate) <= strtotime($debtDate)) {
                throw new Exception("Maturity date must be after debt date.");
            }
            
            $createdBy = $createdBy ?: getCurrentUser()['id'];
            
            $sql = "INSERT INTO debtors (full_name, phone, debt_date, maturity_date, balance, notes, created_by) 
                    VALUES (:full_name, :phone, :debt_date, :maturity_date, :balance, :notes, :created_by)";
            
            $params = [
                ':full_name' => sanitizeInput($fullName),
                ':phone' => sanitizePhone($phone),
                ':debt_date' => $debtDate,
                ':maturity_date' => $maturityDate,
                ':balance' => $balance,
                ':notes' => $notes ? sanitizeInput($notes) : null,
                ':created_by' => $createdBy
            ];
            
            $this->db->query($sql, $params);
            $debtorId = $this->db->lastInsertId();
            
            logActivity("New debtor created: $fullName", 'INFO', [
                'debtor_id' => $debtorId,
                'balance' => $balance
            ]);
            
            return [
                'success' => true,
                'message' => 'Debtor added successfully!',
                'debtor_id' => $debtorId
            ];
            
        } catch (Exception $e) {
            logActivity("Failed to create debtor: " . $e->getMessage(), 'ERROR', [
                'full_name' => $fullName,
                'phone' => $phone
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get debtor by ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT d.*, u.name as created_by_name 
                    FROM debtors d 
                    LEFT JOIN users u ON d.created_by = u.id 
                    WHERE d.id = :id AND d.is_active = 1";
            
            $debtor = $this->db->fetch($sql, [':id' => $id]);
            
            if (!$debtor) {
                throw new Exception("Debtor not found.");
            }
            
            return [
                'success' => true,
                'debtor' => $debtor
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update debtor record
     */
    public function update($id, $fullName, $phone, $debtDate, $maturityDate, $balance, $notes = null) {
        try {
            // Check if debtor exists
            $existing = $this->getById($id);
            if (!$existing['success']) {
                throw new Exception("Debtor not found.");
            }
            
            // Validate input
            if (empty($fullName) || empty($phone) || empty($debtDate) || empty($maturityDate) || empty($balance)) {
                throw new Exception("All required fields must be provided.");
            }
            
            if (!validateDate($debtDate) || !validateDate($maturityDate)) {
                throw new Exception("Invalid date format.");
            }
            
            if (!validateAmount($balance)) {
                throw new Exception("Invalid balance amount.");
            }
            
            if (!validatePhone($phone)) {
                throw new Exception("Invalid phone number format.");
            }
            
            // Check if maturity date is after debt date
            if (strtotime($maturityDate) <= strtotime($debtDate)) {
                throw new Exception("Maturity date must be after debt date.");
            }
            
            $sql = "UPDATE debtors 
                    SET full_name = :full_name, phone = :phone, debt_date = :debt_date, 
                        maturity_date = :maturity_date, balance = :balance, notes = :notes
                    WHERE id = :id";
            
            $params = [
                ':id' => $id,
                ':full_name' => sanitizeInput($fullName),
                ':phone' => sanitizePhone($phone),
                ':debt_date' => $debtDate,
                ':maturity_date' => $maturityDate,
                ':balance' => $balance,
                ':notes' => $notes ? sanitizeInput($notes) : null
            ];
            
            $this->db->query($sql, $params);
            
            logActivity("Debtor updated: $fullName", 'INFO', [
                'debtor_id' => $id,
                'balance' => $balance
            ]);
            
            return [
                'success' => true,
                'message' => 'Debtor updated successfully!'
            ];
            
        } catch (Exception $e) {
            logActivity("Failed to update debtor: " . $e->getMessage(), 'ERROR', ['debtor_id' => $id]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete debtor (soft delete)
     */
    public function delete($id) {
        try {
            $existing = $this->getById($id);
            if (!$existing['success']) {
                throw new Exception("Debtor not found.");
            }
            
            $sql = "UPDATE debtors SET is_active = 0 WHERE id = :id";
            $this->db->query($sql, [':id' => $id]);
            
            logActivity("Debtor deleted: " . $existing['debtor']['full_name'], 'INFO', ['debtor_id' => $id]);
            
            return [
                'success' => true,
                'message' => 'Debtor deleted successfully!'
            ];
            
        } catch (Exception $e) {
            logActivity("Failed to delete debtor: " . $e->getMessage(), 'ERROR', ['debtor_id' => $id]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get all debtors with pagination and filtering
     */
    public function getAll($page = 1, $limit = RECORDS_PER_PAGE, $search = '', $status = 'all', $sortBy = 'created_at', $sortOrder = 'DESC') {
        try {
            $offset = ($page - 1) * $limit;
            $whereConditions = ['d.is_active = 1'];
            $params = [];
            
            // Add search condition
            if (!empty($search)) {
                $whereConditions[] = "(d.full_name LIKE :search OR d.phone LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            // Add status filter
            switch ($status) {
                case 'overdue':
                    $whereConditions[] = "d.maturity_date < CURDATE()";
                    break;
                case 'due_today':
                    $whereConditions[] = "d.maturity_date = CURDATE()";
                    break;
                case 'due_soon':
                    $whereConditions[] = "d.maturity_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
                    break;
                case 'upcoming':
                    $whereConditions[] = "d.maturity_date > DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
                    break;
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // Validate sort parameters
            $allowedSortColumns = ['full_name', 'phone', 'debt_date', 'maturity_date', 'balance', 'created_at'];
            if (!in_array($sortBy, $allowedSortColumns)) {
                $sortBy = 'created_at';
            }
            
            $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
            
            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM debtors d WHERE $whereClause";
            $totalResult = $this->db->fetch($countSql, $params);
            $total = $totalResult['total'];
            
            // Get debtors
            $sql = "SELECT d.*, u.name as created_by_name,
                           CASE 
                               WHEN d.maturity_date < CURDATE() THEN 'overdue'
                               WHEN d.maturity_date = CURDATE() THEN 'due_today'
                               WHEN d.maturity_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'due_soon'
                               ELSE 'upcoming'
                           END as status,
                           DATEDIFF(CURDATE(), d.maturity_date) as days_overdue,
                           (SELECT COUNT(*) FROM sms_logs WHERE debtor_id = d.id AND status = 'sent') as sms_count
                    FROM debtors d 
                    LEFT JOIN users u ON d.created_by = u.id 
                    WHERE $whereClause 
                    ORDER BY d.$sortBy $sortOrder 
                    LIMIT :limit OFFSET :offset";
            
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
            
            $debtors = $this->db->fetchAll($sql, $params);
            
            return [
                'success' => true,
                'debtors' => $debtors,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ];
            
        } catch (Exception $e) {
            logActivity("Failed to fetch debtors: " . $e->getMessage(), 'ERROR');
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        try {
            $sql = "CALL GetDashboardStats()";
            $stats = $this->db->fetch($sql);
            
            return [
                'success' => true,
                'stats' => $stats
            ];
            
        } catch (Exception $e) {
            logActivity("Failed to get dashboard stats: " . $e->getMessage(), 'ERROR');
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get overdue debtors
     */
    public function getOverdueDebtors($limit = 10) {
        try {
            $sql = "SELECT * FROM debtor_summary 
                    WHERE status = 'overdue' 
                    ORDER BY days_overdue DESC, balance DESC 
                    LIMIT :limit";
            
            $debtors = $this->db->fetchAll($sql, [':limit' => $limit]);
            
            return [
                'success' => true,
                'debtors' => $debtors
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get debtors due today
     */
    public function getDebtorsDueToday() {
        try {
            $sql = "SELECT * FROM debtor_summary 
                    WHERE status = 'due_today' 
                    ORDER BY balance DESC";
            
            $debtors = $this->db->fetchAll($sql);
            
            return [
                'success' => true,
                'debtors' => $debtors
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Update debtor balance
     */
    public function updateBalance($id, $newBalance, $notes = null) {
        try {
            if (!validateAmount($newBalance)) {
                throw new Exception("Invalid balance amount.");
            }
            
            $existing = $this->getById($id);
            if (!$existing['success']) {
                throw new Exception("Debtor not found.");
            }
            
            $oldBalance = $existing['debtor']['balance'];
            
            $sql = "UPDATE debtors SET balance = :balance";
            $params = [':id' => $id, ':balance' => $newBalance];
            
            if ($notes) {
                $sql .= ", notes = CONCAT(COALESCE(notes, ''), '\n', :notes)";
                $params[':notes'] = date('Y-m-d H:i:s') . " - Balance updated from $" . number_format($oldBalance, 2) . " to $" . number_format($newBalance, 2) . ". " . sanitizeInput($notes);
            }
            
            $sql .= " WHERE id = :id";
            
            $this->db->query($sql, $params);
            
            logActivity("Balance updated for debtor: " . $existing['debtor']['full_name'], 'INFO', [
                'debtor_id' => $id,
                'old_balance' => $oldBalance,
                'new_balance' => $newBalance
            ]);
            
            return [
                'success' => true,
                'message' => 'Balance updated successfully!'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get debtors for SMS sending
     */
    public function getForSMS($status = 'all') {
        try {
            $whereConditions = ['d.is_active = 1', 'd.phone IS NOT NULL', 'd.phone != ""'];
            
            switch ($status) {
                case 'overdue':
                    $whereConditions[] = "d.maturity_date < CURDATE()";
                    break;
                case 'due_today':
                    $whereConditions[] = "d.maturity_date = CURDATE()";
                    break;
                case 'due_soon':
                    $whereConditions[] = "d.maturity_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
                    break;
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            $sql = "SELECT d.*, 
                           CASE 
                               WHEN d.maturity_date < CURDATE() THEN 'overdue'
                               WHEN d.maturity_date = CURDATE() THEN 'due_today'
                               WHEN d.maturity_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'due_soon'
                               ELSE 'upcoming'
                           END as status,
                           DATEDIFF(CURDATE(), d.maturity_date) as days_overdue
                    FROM debtors d 
                    WHERE $whereClause 
                    ORDER BY d.maturity_date ASC, d.balance DESC";
            
            $debtors = $this->db->fetchAll($sql);
            
            return [
                'success' => true,
                'debtors' => $debtors
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>