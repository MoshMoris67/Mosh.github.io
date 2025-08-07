<?php
/**
 * SMS Class
 * Handles SMS sending functionality and integration with SMS providers
 */

class SMS {
    private $db;
    private $provider;
    private $apiKey;
    private $apiSecret;
    private $senderId;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->loadSettings();
    }
    
    /**
     * Load SMS settings from database
     */
    private function loadSettings() {
        try {
            $sql = "SELECT setting_key, setting_value FROM system_settings 
                    WHERE setting_key IN ('sms_api_provider', 'sms_api_key', 'sms_api_secret', 'sms_sender_id')";
            
            $settings = $this->db->fetchAll($sql);
            
            foreach ($settings as $setting) {
                switch ($setting['setting_key']) {
                    case 'sms_api_provider':
                        $this->provider = $setting['setting_value'];
                        break;
                    case 'sms_api_key':
                        $this->apiKey = $setting['setting_value'];
                        break;
                    case 'sms_api_secret':
                        $this->apiSecret = $setting['setting_value'];
                        break;
                    case 'sms_sender_id':
                        $this->senderId = $setting['setting_value'];
                        break;
                }
            }
        } catch (Exception $e) {
            logActivity("Failed to load SMS settings: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Send SMS to a single recipient
     */
    public function sendSMS($debtorId, $phoneNumber, $message, $templateId = null) {
        try {
            // Validate input
            if (empty($phoneNumber) || empty($message)) {
                throw new Exception("Phone number and message are required.");
            }
            
            if (!validatePhone($phoneNumber)) {
                throw new Exception("Invalid phone number format.");
            }
            
            // Check daily limits
            if (!$this->checkDailyLimits()) {
                throw new Exception("Daily SMS limit exceeded.");
            }
            
            // Log SMS attempt
            $logId = $this->logSMS($debtorId, $phoneNumber, $message, 'pending');
            
            // Send SMS based on provider
            $result = $this->sendViProvider($phoneNumber, $message);
            
            // Update log with result
            $this->updateSMSLog($logId, $result);
            
            return [
                'success' => $result['success'],
                'message' => $result['message'],
                'log_id' => $logId
            ];
            
        } catch (Exception $e) {
            logActivity("SMS send failed: " . $e->getMessage(), 'ERROR', [
                'debtor_id' => $debtorId,
                'phone' => $phoneNumber
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send bulk SMS to multiple debtors
     */
    public function sendBulkSMS($debtorIds, $templateId = null, $customMessage = null) {
        try {
            $results = [];
            $successCount = 0;
            $failureCount = 0;
            
            // Get debtors data
            $debtors = $this->getDebtorsForSMS($debtorIds);
            
            if (empty($debtors)) {
                throw new Exception("No valid debtors found for SMS sending.");
            }
            
            // Get or use message template
            $template = $customMessage ?: $this->getTemplate($templateId);
            
            foreach ($debtors as $debtor) {
                // Personalize message
                $message = $this->personalizeMessage($template, $debtor);
                
                // Send SMS
                $result = $this->sendSMS($debtor['id'], $debtor['phone'], $message, $templateId);
                
                $results[] = [
                    'debtor_id' => $debtor['id'],
                    'debtor_name' => $debtor['full_name'],
                    'phone' => $debtor['phone'],
                    'success' => $result['success'],
                    'message' => $result['message']
                ];
                
                if ($result['success']) {
                    $successCount++;
                } else {
                    $failureCount++;
                }
                
                // Rate limiting - small delay between messages
                usleep(100000); // 0.1 second delay
            }
            
            logActivity("Bulk SMS completed", 'INFO', [
                'total_sent' => count($debtors),
                'successful' => $successCount,
                'failed' => $failureCount
            ]);
            
            return [
                'success' => true,
                'message' => "Bulk SMS completed. Sent: $successCount, Failed: $failureCount",
                'results' => $results,
                'summary' => [
                    'total' => count($debtors),
                    'successful' => $successCount,
                    'failed' => $failureCount
                ]
            ];
            
        } catch (Exception $e) {
            logActivity("Bulk SMS failed: " . $e->getMessage(), 'ERROR');
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send SMS via configured provider
     */
    private function sendViProvider($phoneNumber, $message) {
        switch (strtolower($this->provider)) {
            case 'twilio':
                return $this->sendViaTwilio($phoneNumber, $message);
            case 'africas_talking':
                return $this->sendViaAfricasTalking($phoneNumber, $message);
            default:
                // For demo purposes, simulate SMS sending
                return $this->simulateSMS($phoneNumber, $message);
        }
    }
    
    /**
     * Send SMS via Twilio (placeholder implementation)
     */
    private function sendViaTwilio($phoneNumber, $message) {
        // This would integrate with Twilio's API
        // For now, return a simulated response
        return [
            'success' => true,
            'message' => 'SMS sent successfully via Twilio',
            'provider_response' => json_encode(['status' => 'sent', 'sid' => 'SM' . uniqid()])
        ];
    }
    
    /**
     * Send SMS via Africa's Talking (placeholder implementation)
     */
    private function sendViaAfricasTalking($phoneNumber, $message) {
        // This would integrate with Africa's Talking API
        // For now, return a simulated response
        return [
            'success' => true,
            'message' => 'SMS sent successfully via Africa\'s Talking',
            'provider_response' => json_encode(['status' => 'Success', 'messageId' => uniqid()])
        ];
    }
    
    /**
     * Simulate SMS sending for demo purposes
     */
    private function simulateSMS($phoneNumber, $message) {
        // Simulate random success/failure for demo
        $success = (rand(1, 100) <= 95); // 95% success rate
        
        return [
            'success' => $success,
            'message' => $success ? 'SMS sent successfully (simulated)' : 'SMS failed to send (simulated)',
            'provider_response' => json_encode([
                'status' => $success ? 'sent' : 'failed',
                'message_id' => uniqid(),
                'timestamp' => date('Y-m-d H:i:s')
            ])
        ];
    }
    
    /**
     * Log SMS attempt
     */
    private function logSMS($debtorId, $phoneNumber, $message, $status = 'pending') {
        try {
            $sql = "INSERT INTO sms_logs (debtor_id, phone_number, message, status, sent_by) 
                    VALUES (:debtor_id, :phone_number, :message, :status, :sent_by)";
            
            $params = [
                ':debtor_id' => $debtorId,
                ':phone_number' => sanitizePhone($phoneNumber),
                ':message' => sanitizeInput($message),
                ':status' => $status,
                ':sent_by' => getCurrentUser()['id']
            ];
            
            $this->db->query($sql, $params);
            return $this->db->lastInsertId();
            
        } catch (Exception $e) {
            logActivity("Failed to log SMS: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Update SMS log with result
     */
    private function updateSMSLog($logId, $result) {
        if (!$logId) return;
        
        try {
            $sql = "UPDATE sms_logs 
                    SET status = :status, api_response = :api_response, 
                        error_message = :error_message 
                    WHERE id = :id";
            
            $params = [
                ':id' => $logId,
                ':status' => $result['success'] ? 'sent' : 'failed',
                ':api_response' => $result['provider_response'] ?? null,
                ':error_message' => !$result['success'] ? $result['message'] : null
            ];
            
            $this->db->query($sql, $params);
            
        } catch (Exception $e) {
            logActivity("Failed to update SMS log: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Get debtors for SMS sending
     */
    private function getDebtorsForSMS($debtorIds) {
        try {
            $placeholders = str_repeat('?,', count($debtorIds) - 1) . '?';
            
            $sql = "SELECT id, full_name, phone, debt_date, maturity_date, balance,
                           DATEDIFF(CURDATE(), maturity_date) as days_overdue
                    FROM debtors 
                    WHERE id IN ($placeholders) AND is_active = 1 
                    AND phone IS NOT NULL AND phone != ''";
            
            return $this->db->fetchAll($sql, $debtorIds);
            
        } catch (Exception $e) {
            logActivity("Failed to get debtors for SMS: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Get SMS template
     */
    private function getTemplate($templateId = null) {
        try {
            if ($templateId) {
                $sql = "SELECT message FROM sms_templates WHERE id = :id AND is_active = 1";
                $template = $this->db->fetch($sql, [':id' => $templateId]);
                
                if ($template) {
                    return $template['message'];
                }
            }
            
            // Get default template
            $sql = "SELECT message FROM sms_templates WHERE is_default = 1 AND is_active = 1 LIMIT 1";
            $template = $this->db->fetch($sql);
            
            return $template ? $template['message'] : 
                'Hello [DEBTOR_NAME], this is a reminder about your outstanding debt of $[BALANCE]. Please contact us to arrange payment.';
            
        } catch (Exception $e) {
            logActivity("Failed to get SMS template: " . $e->getMessage(), 'ERROR');
            return 'Hello [DEBTOR_NAME], this is a reminder about your outstanding debt of $[BALANCE]. Please contact us to arrange payment.';
        }
    }
    
    /**
     * Personalize message with debtor data
     */
    private function personalizeMessage($template, $debtor) {
        $replacements = [
            '[DEBTOR_NAME]' => $debtor['full_name'],
            '[DEBT_DATE]' => formatDate($debtor['debt_date']),
            '[MATURITY_DATE]' => formatDate($debtor['maturity_date']),
            '[BALANCE]' => formatCurrency($debtor['balance']),
            '[DAYS_OVERDUE]' => max(0, $debtor['days_overdue'])
        ];
        
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
    
    /**
     * Check daily SMS limits
     */
    private function checkDailyLimits() {
        try {
            $sql = "SELECT COUNT(*) as sent_today FROM sms_logs 
                    WHERE DATE(sent_at) = CURDATE() AND status = 'sent'";
            
            $result = $this->db->fetch($sql);
            $sentToday = $result['sent_today'] ?? 0;
            
            return $sentToday < SMS_DAILY_LIMIT;
            
        } catch (Exception $e) {
            logActivity("Failed to check SMS limits: " . $e->getMessage(), 'ERROR');
            return true; // Allow sending if check fails
        }
    }
    
    /**
     * Get SMS statistics
     */
    public function getStatistics($days = 30) {
        try {
            $sql = "SELECT 
                        DATE(sent_at) as date,
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as successful,
                        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                    FROM sms_logs 
                    WHERE sent_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                    GROUP BY DATE(sent_at)
                    ORDER BY date DESC";
            
            $stats = $this->db->fetchAll($sql, [':days' => $days]);
            
            return [
                'success' => true,
                'statistics' => $stats
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get SMS logs with pagination
     */
    public function getLogs($page = 1, $limit = RECORDS_PER_PAGE, $debtorId = null) {
        try {
            $offset = ($page - 1) * $limit;
            $whereClause = '';
            $params = [];
            
            if ($debtorId) {
                $whereClause = 'WHERE sl.debtor_id = :debtor_id';
                $params[':debtor_id'] = $debtorId;
            }
            
            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM sms_logs sl $whereClause";
            $totalResult = $this->db->fetch($countSql, $params);
            $total = $totalResult['total'];
            
            // Get logs
            $sql = "SELECT sl.*, d.full_name as debtor_name, u.name as sent_by_name
                    FROM sms_logs sl
                    LEFT JOIN debtors d ON sl.debtor_id = d.id
                    LEFT JOIN users u ON sl.sent_by = u.id
                    $whereClause
                    ORDER BY sl.sent_at DESC
                    LIMIT :limit OFFSET :offset";
            
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
            
            $logs = $this->db->fetchAll($sql, $params);
            
            return [
                'success' => true,
                'logs' => $logs,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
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