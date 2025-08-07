<?php
/**
 * SMS messaging class using Twilio API
 */
class SMS {
    private $db;
    private $accountSid;
    private $authToken;
    private $fromNumber;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->accountSid = TWILIO_ACCOUNT_SID;
        $this->authToken = TWILIO_AUTH_TOKEN;
        $this->fromNumber = TWILIO_PHONE_NUMBER;
    }

    /**
     * Send SMS to a single debtor
     */
    public function sendToDebtor($debtorId) {
        try {
            // Get debtor information
            $sql = "SELECT * FROM debtors WHERE id = ?";
            $debtor = $this->db->fetchOne($sql, [$debtorId]);

            if (!$debtor) {
                throw new Exception("Debtor not found");
            }

            // Generate message
            $message = $this->generateMessage($debtor);

            // Send SMS
            $result = $this->sendSMS($debtor['phone'], $message);

            // Log the SMS
            $this->logSMS($debtorId, $message, $result['success'] ? 'sent' : 'failed', $result['error'] ?? null);

            return $result;
        } catch (Exception $e) {
            // Log the error
            $this->logSMS($debtorId, '', 'failed', $e->getMessage());
            throw new Exception("Failed to send SMS: " . $e->getMessage());
        }
    }

    /**
     * Send SMS to multiple debtors
     */
    public function sendBulkSMS($debtorIds) {
        $results = [];
        $successCount = 0;
        $failureCount = 0;

        foreach ($debtorIds as $debtorId) {
            try {
                $result = $this->sendToDebtor($debtorId);
                $results[] = [
                    'debtor_id' => $debtorId,
                    'success' => $result['success'],
                    'message' => $result['message']
                ];

                if ($result['success']) {
                    $successCount++;
                } else {
                    $failureCount++;
                }
            } catch (Exception $e) {
                $results[] = [
                    'debtor_id' => $debtorId,
                    'success' => false,
                    'message' => $e->getMessage()
                ];
                $failureCount++;
            }
        }

        return [
            'success' => true,
            'results' => $results,
            'summary' => [
                'total' => count($debtorIds),
                'success' => $successCount,
                'failure' => $failureCount
            ]
        ];
    }

    /**
     * Send SMS to all due or overdue debtors
     */
    public function sendToDueDebtors() {
        try {
            $sql = "SELECT id FROM debtors 
                    WHERE maturity_date <= CURDATE() 
                    AND status IN ('active', 'overdue')";
            
            $debtors = $this->db->fetchAll($sql);
            $debtorIds = array_column($debtors, 'id');

            if (empty($debtorIds)) {
                return [
                    'success' => true,
                    'message' => 'No debtors due for reminders',
                    'summary' => [
                        'total' => 0,
                        'success' => 0,
                        'failure' => 0
                    ]
                ];
            }

            return $this->sendBulkSMS($debtorIds);
        } catch (Exception $e) {
            throw new Exception("Failed to send bulk SMS: " . $e->getMessage());
        }
    }

    /**
     * Generate SMS message from template
     */
    private function generateMessage($debtor) {
        $template = SMS_TEMPLATE;
        
        $replacements = [
            '{debtor_name}' => $debtor['full_name'],
            '{debt_date}' => date('M j, Y', strtotime($debtor['debt_date'])),
            '{maturity_date}' => date('M j, Y', strtotime($debtor['maturity_date'])),
            '{balance}' => number_format($debtor['balance'], 2)
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Send SMS using Twilio API
     */
    private function sendSMS($to, $message) {
        // Check if Twilio credentials are configured
        if ($this->accountSid === 'your_twilio_account_sid' || 
            $this->authToken === 'your_twilio_auth_token' ||
            $this->fromNumber === 'your_twilio_phone_number') {
            
            // For demo purposes, simulate SMS sending
            return $this->simulateSMS($to, $message);
        }

        try {
            // Prepare Twilio API request
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json";
            
            $data = [
                'From' => $this->fromNumber,
                'To' => $to,
                'Body' => $message
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "{$this->accountSid}:{$this->authToken}");
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded'
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 201) {
                $result = json_decode($response, true);
                return [
                    'success' => true,
                    'message' => 'SMS sent successfully',
                    'sid' => $result['sid'] ?? null
                ];
            } else {
                $error = json_decode($response, true);
                return [
                    'success' => false,
                    'message' => 'Failed to send SMS',
                    'error' => $error['message'] ?? 'Unknown error'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'SMS sending failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Simulate SMS sending for demo purposes
     */
    private function simulateSMS($to, $message) {
        // Simulate API delay
        usleep(500000); // 0.5 seconds

        // Simulate success/failure (90% success rate)
        $success = (rand(1, 100) <= 90);

        if ($success) {
            return [
                'success' => true,
                'message' => 'SMS sent successfully (simulated)',
                'sid' => 'SM' . strtoupper(uniqid())
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Failed to send SMS (simulated)',
                'error' => 'Simulated network error'
            ];
        }
    }

    /**
     * Log SMS in database
     */
    private function logSMS($debtorId, $message, $status, $errorMessage = null) {
        try {
            $sql = "INSERT INTO sms_logs (debtor_id, message, status, error_message) 
                    VALUES (?, ?, ?, ?)";
            
            $this->db->insert($sql, [$debtorId, $message, $status, $errorMessage]);
        } catch (Exception $e) {
            // Log error but don't throw exception to avoid breaking SMS flow
            error_log("Failed to log SMS: " . $e->getMessage());
        }
    }

    /**
     * Get SMS logs
     */
    public function getLogs($debtorId = null, $status = null, $limit = 50, $offset = 0) {
        try {
            $sql = "SELECT sl.*, d.full_name, d.phone 
                    FROM sms_logs sl 
                    JOIN debtors d ON sl.debtor_id = d.id 
                    WHERE 1=1";
            $params = [];

            if ($debtorId) {
                $sql .= " AND sl.debtor_id = ?";
                $params[] = $debtorId;
            }

            if ($status) {
                $sql .= " AND sl.status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY sl.sent_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;

            return $this->db->fetchAll($sql, $params);
        } catch (Exception $e) {
            throw new Exception("Failed to fetch SMS logs: " . $e->getMessage());
        }
    }

    /**
     * Get SMS statistics
     */
    public function getStats() {
        try {
            $stats = [];

            // Total SMS sent
            $sql = "SELECT COUNT(*) as total FROM sms_logs";
            $result = $this->db->fetchOne($sql);
            $stats['total'] = $result['total'];

            // Successful SMS
            $sql = "SELECT COUNT(*) as sent FROM sms_logs WHERE status = 'sent'";
            $result = $this->db->fetchOne($sql);
            $stats['sent'] = $result['sent'];

            // Failed SMS
            $sql = "SELECT COUNT(*) as failed FROM sms_logs WHERE status = 'failed'";
            $result = $this->db->fetchOne($sql);
            $stats['failed'] = $result['failed'];

            // SMS sent today
            $sql = "SELECT COUNT(*) as today FROM sms_logs WHERE DATE(sent_at) = CURDATE()";
            $result = $this->db->fetchOne($sql);
            $stats['today'] = $result['today'];

            return $stats;
        } catch (Exception $e) {
            throw new Exception("Failed to fetch SMS statistics: " . $e->getMessage());
        }
    }

    /**
     * Validate phone number format
     */
    public function validatePhone($phone) {
        // Remove all non-digit characters
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Basic validation for international format
        if (preg_match('/^\+[1-9]\d{1,14}$/', $phone)) {
            return true;
        }
        
        // Basic validation for local format (10-15 digits)
        if (preg_match('/^[0-9]{10,15}$/', $phone)) {
            return true;
        }
        
        return false;
    }
}