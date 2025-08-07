<?php
/**
 * Debtor management class
 */
class Debtor {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all debtors with optional filtering
     */
    public function getAll($search = '', $status = '', $limit = null, $offset = 0) {
        try {
            $sql = "SELECT * FROM debtors WHERE 1=1";
            $params = [];

            // Add search filter
            if (!empty($search)) {
                $sql .= " AND (full_name LIKE ? OR phone LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }

            // Add status filter
            if (!empty($status)) {
                $sql .= " AND status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY created_at DESC";

            // Add limit and offset
            if ($limit !== null) {
                $sql .= " LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
            }

            return $this->db->fetchAll($sql, $params);
        } catch (Exception $e) {
            throw new Exception("Failed to fetch debtors: " . $e->getMessage());
        }
    }

    /**
     * Get debtor by ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT * FROM debtors WHERE id = ?";
            return $this->db->fetchOne($sql, [$id]);
        } catch (Exception $e) {
            throw new Exception("Failed to fetch debtor: " . $e->getMessage());
        }
    }

    /**
     * Add new debtor
     */
    public function add($data) {
        try {
            // Validate required fields
            $required = ['full_name', 'phone', 'debt_date', 'maturity_date', 'balance'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Field '{$field}' is required");
                }
            }

            // Validate dates
            if (strtotime($data['debt_date']) === false) {
                throw new Exception("Invalid debt date");
            }
            if (strtotime($data['maturity_date']) === false) {
                throw new Exception("Invalid maturity date");
            }

            // Validate balance
            if (!is_numeric($data['balance']) || $data['balance'] <= 0) {
                throw new Exception("Balance must be a positive number");
            }

            // Determine status based on maturity date
            $status = 'active';
            if (strtotime($data['maturity_date']) < time()) {
                $status = 'overdue';
            }

            $sql = "INSERT INTO debtors (full_name, phone, debt_date, maturity_date, balance, status) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $debtorId = $this->db->insert($sql, [
                $data['full_name'],
                $data['phone'],
                $data['debt_date'],
                $data['maturity_date'],
                $data['balance'],
                $status
            ]);

            return $debtorId;
        } catch (Exception $e) {
            throw new Exception("Failed to add debtor: " . $e->getMessage());
        }
    }

    /**
     * Update debtor
     */
    public function update($id, $data) {
        try {
            // Check if debtor exists
            $existing = $this->getById($id);
            if (!$existing) {
                throw new Exception("Debtor not found");
            }

            // Validate required fields
            $required = ['full_name', 'phone', 'debt_date', 'maturity_date', 'balance'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Field '{$field}' is required");
                }
            }

            // Validate dates
            if (strtotime($data['debt_date']) === false) {
                throw new Exception("Invalid debt date");
            }
            if (strtotime($data['maturity_date']) === false) {
                throw new Exception("Invalid maturity date");
            }

            // Validate balance
            if (!is_numeric($data['balance']) || $data['balance'] <= 0) {
                throw new Exception("Balance must be a positive number");
            }

            // Determine status based on maturity date
            $status = 'active';
            if (strtotime($data['maturity_date']) < time()) {
                $status = 'overdue';
            }

            $sql = "UPDATE debtors SET full_name = ?, phone = ?, debt_date = ?, 
                    maturity_date = ?, balance = ?, status = ? WHERE id = ?";
            
            $this->db->update($sql, [
                $data['full_name'],
                $data['phone'],
                $data['debt_date'],
                $data['maturity_date'],
                $data['balance'],
                $status,
                $id
            ]);

            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to update debtor: " . $e->getMessage());
        }
    }

    /**
     * Delete debtor
     */
    public function delete($id) {
        try {
            // Check if debtor exists
            $existing = $this->getById($id);
            if (!$existing) {
                throw new Exception("Debtor not found");
            }

            $sql = "DELETE FROM debtors WHERE id = ?";
            $this->db->delete($sql, [$id]);

            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to delete debtor: " . $e->getMessage());
        }
    }

    /**
     * Get debtors due today or overdue
     */
    public function getDueOrOverdue() {
        try {
            $sql = "SELECT * FROM debtors 
                    WHERE maturity_date <= CURDATE() 
                    AND status IN ('active', 'overdue')
                    ORDER BY maturity_date ASC";
            
            return $this->db->fetchAll($sql);
        } catch (Exception $e) {
            throw new Exception("Failed to fetch due debtors: " . $e->getMessage());
        }
    }

    /**
     * Get debtors due today
     */
    public function getDueToday() {
        try {
            $sql = "SELECT * FROM debtors 
                    WHERE maturity_date = CURDATE() 
                    AND status = 'active'
                    ORDER BY created_at ASC";
            
            return $this->db->fetchAll($sql);
        } catch (Exception $e) {
            throw new Exception("Failed to fetch today's debtors: " . $e->getMessage());
        }
    }

    /**
     * Get statistics
     */
    public function getStats() {
        try {
            $stats = [];

            // Total debtors
            $sql = "SELECT COUNT(*) as total FROM debtors";
            $result = $this->db->fetchOne($sql);
            $stats['total'] = $result['total'];

            // Active debtors
            $sql = "SELECT COUNT(*) as active FROM debtors WHERE status = 'active'";
            $result = $this->db->fetchOne($sql);
            $stats['active'] = $result['active'];

            // Overdue debtors
            $sql = "SELECT COUNT(*) as overdue FROM debtors WHERE status = 'overdue'";
            $result = $this->db->fetchOne($sql);
            $stats['overdue'] = $result['overdue'];

            // Cleared debtors
            $sql = "SELECT COUNT(*) as cleared FROM debtors WHERE status = 'cleared'";
            $result = $this->db->fetchOne($sql);
            $stats['cleared'] = $result['cleared'];

            // Due today
            $sql = "SELECT COUNT(*) as due_today FROM debtors WHERE maturity_date = CURDATE() AND status = 'active'";
            $result = $this->db->fetchOne($sql);
            $stats['due_today'] = $result['due_today'];

            // Total outstanding balance
            $sql = "SELECT SUM(balance) as total_balance FROM debtors WHERE status IN ('active', 'overdue')";
            $result = $this->db->fetchOne($sql);
            $stats['total_balance'] = $result['total_balance'] ?? 0;

            return $stats;
        } catch (Exception $e) {
            throw new Exception("Failed to fetch statistics: " . $e->getMessage());
        }
    }

    /**
     * Mark debt as cleared
     */
    public function markAsCleared($id) {
        try {
            $sql = "UPDATE debtors SET status = 'cleared', balance = 0 WHERE id = ?";
            $this->db->update($sql, [$id]);
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to mark debt as cleared: " . $e->getMessage());
        }
    }

    /**
     * Update overdue status for all debtors
     */
    public function updateOverdueStatus() {
        try {
            $sql = "UPDATE debtors SET status = 'overdue' 
                    WHERE maturity_date < CURDATE() AND status = 'active'";
            $this->db->update($sql);
            return true;
        } catch (Exception $e) {
            throw new Exception("Failed to update overdue status: " . $e->getMessage());
        }
    }
}