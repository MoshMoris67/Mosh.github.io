<?php
/**
 * User Class
 * Handles user authentication, registration, and user management
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Register a new user
     */
    public function register($name, $email, $password) {
        try {
            // Validate input
            if (empty($name) || empty($email) || empty($password)) {
                throw new Exception("All fields are required.");
            }
            
            if (!validateEmail($email)) {
                throw new Exception("Invalid email format.");
            }
            
            if (strlen($password) < 6) {
                throw new Exception("Password must be at least 6 characters long.");
            }
            
            // Check if user already exists
            if ($this->emailExists($email)) {
                throw new Exception("Email already registered.");
            }
            
            // Hash password
            $hashedPassword = password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
            
            // Insert user
            $sql = "INSERT INTO users (name, email, password) VALUES (:name, :email, :password)";
            $params = [
                ':name' => sanitizeInput($name),
                ':email' => sanitizeEmail($email),
                ':password' => $hashedPassword
            ];
            
            $this->db->query($sql, $params);
            $userId = $this->db->lastInsertId();
            
            logActivity("New user registered: $email", 'INFO', ['user_id' => $userId]);
            
            return [
                'success' => true,
                'message' => 'Registration successful! You can now login.',
                'user_id' => $userId
            ];
            
        } catch (Exception $e) {
            logActivity("Registration failed: " . $e->getMessage(), 'ERROR', ['email' => $email]);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Login user
     */
    public function login($email, $password, $rememberMe = false) {
        try {
            // Validate input
            if (empty($email) || empty($password)) {
                throw new Exception("Email and password are required.");
            }
            
            // Check login attempts
            if ($this->isAccountLocked($email)) {
                throw new Exception("Account temporarily locked due to too many failed attempts. Please try again later.");
            }
            
            // Get user by email
            $user = $this->getUserByEmail($email);
            
            if (!$user) {
                $this->recordFailedAttempt($email);
                throw new Exception("Invalid email or password.");
            }
            
            // Verify password
            if (!password_verify($password, $user['password'])) {
                $this->recordFailedAttempt($email);
                throw new Exception("Invalid email or password.");
            }
            
            // Check if user is active
            if (!$user['is_active']) {
                throw new Exception("Account is deactivated. Please contact administrator.");
            }
            
            // Clear failed attempts
            $this->clearFailedAttempts($email);
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Set session
            $this->setUserSession($user);
            
            logActivity("User logged in: $email", 'INFO', ['user_id' => $user['id']]);
            
            return [
                'success' => true,
                'message' => 'Login successful!',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email']
                ]
            ];
            
        } catch (Exception $e) {
            logActivity("Login failed: " . $e->getMessage(), 'ERROR', ['email' => $email]);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        $user = getCurrentUser();
        if ($user) {
            logActivity("User logged out: " . $user['email'], 'INFO', ['user_id' => $user['id']]);
        }
        
        session_unset();
        session_destroy();
        
        return [
            'success' => true,
            'message' => 'Logged out successfully!'
        ];
    }
    
    /**
     * Get user by email
     */
    public function getUserByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = :email";
        return $this->db->fetch($sql, [':email' => $email]);
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($id) {
        $sql = "SELECT * FROM users WHERE id = :id";
        return $this->db->fetch($sql, [':id' => $id]);
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email) {
        $sql = "SELECT COUNT(*) as count FROM users WHERE email = :email";
        $result = $this->db->fetch($sql, [':email' => $email]);
        return $result['count'] > 0;
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $name, $email, $currentPassword = null, $newPassword = null) {
        try {
            $user = $this->getUserById($userId);
            if (!$user) {
                throw new Exception("User not found.");
            }
            
            // Validate input
            if (empty($name) || empty($email)) {
                throw new Exception("Name and email are required.");
            }
            
            if (!validateEmail($email)) {
                throw new Exception("Invalid email format.");
            }
            
            // Check if email is taken by another user
            $existingUser = $this->getUserByEmail($email);
            if ($existingUser && $existingUser['id'] != $userId) {
                throw new Exception("Email already in use by another account.");
            }
            
            $updateFields = ['name' => $name, 'email' => $email];
            $params = [':id' => $userId, ':name' => sanitizeInput($name), ':email' => sanitizeEmail($email)];
            
            // Handle password change
            if (!empty($newPassword)) {
                if (empty($currentPassword)) {
                    throw new Exception("Current password is required to change password.");
                }
                
                if (!password_verify($currentPassword, $user['password'])) {
                    throw new Exception("Current password is incorrect.");
                }
                
                if (strlen($newPassword) < 6) {
                    throw new Exception("New password must be at least 6 characters long.");
                }
                
                $updateFields['password'] = password_hash($newPassword, HASH_ALGO, ['cost' => HASH_COST]);
                $params[':password'] = $updateFields['password'];
            }
            
            // Build SQL
            $setClause = [];
            foreach ($updateFields as $field => $value) {
                if ($field === 'password') {
                    $setClause[] = "$field = :password";
                } else {
                    $setClause[] = "$field = :$field";
                }
            }
            
            $sql = "UPDATE users SET " . implode(', ', $setClause) . " WHERE id = :id";
            $this->db->query($sql, $params);
            
            // Update session if email changed
            if ($_SESSION['user_email'] !== $email) {
                $_SESSION['user_email'] = $email;
                $_SESSION['user_name'] = $name;
            }
            
            logActivity("Profile updated", 'INFO', ['user_id' => $userId]);
            
            return [
                'success' => true,
                'message' => 'Profile updated successfully!'
            ];
            
        } catch (Exception $e) {
            logActivity("Profile update failed: " . $e->getMessage(), 'ERROR', ['user_id' => $userId]);
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Set user session
     */
    private function setUserSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['last_activity'] = time();
        
        // Regenerate session ID for security
        session_regenerate_id(true);
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin($userId) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = :id";
        $this->db->query($sql, [':id' => $userId]);
    }
    
    /**
     * Record failed login attempt
     */
    private function recordFailedAttempt($email) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "failed_attempts_" . md5($email . $ip);
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }
        
        $_SESSION[$key][] = time();
        
        // Keep only attempts from the last hour
        $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) {
            return (time() - $timestamp) <= 3600;
        });
    }
    
    /**
     * Check if account is locked
     */
    private function isAccountLocked($email) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "failed_attempts_" . md5($email . $ip);
        
        if (!isset($_SESSION[$key])) {
            return false;
        }
        
        // Clean old attempts
        $_SESSION[$key] = array_filter($_SESSION[$key], function($timestamp) {
            return (time() - $timestamp) <= LOGIN_LOCKOUT_TIME;
        });
        
        return count($_SESSION[$key]) >= MAX_LOGIN_ATTEMPTS;
    }
    
    /**
     * Clear failed attempts
     */
    private function clearFailedAttempts($email) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "failed_attempts_" . md5($email . $ip);
        unset($_SESSION[$key]);
    }
    
    /**
     * Get all users (admin function)
     */
    public function getAllUsers($page = 1, $limit = RECORDS_PER_PAGE) {
        try {
            $offset = ($page - 1) * $limit;
            
            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM users";
            $totalResult = $this->db->fetch($countSql);
            $total = $totalResult['total'];
            
            // Get users
            $sql = "SELECT id, name, email, created_at, last_login, is_active 
                    FROM users 
                    ORDER BY created_at DESC 
                    LIMIT :limit OFFSET :offset";
            
            $users = $this->db->fetchAll($sql, [
                ':limit' => $limit,
                ':offset' => $offset
            ]);
            
            return [
                'success' => true,
                'users' => $users,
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
    
    /**
     * Toggle user active status
     */
    public function toggleUserStatus($userId) {
        try {
            $user = $this->getUserById($userId);
            if (!$user) {
                throw new Exception("User not found.");
            }
            
            $newStatus = !$user['is_active'];
            $sql = "UPDATE users SET is_active = :status WHERE id = :id";
            $this->db->query($sql, [':status' => $newStatus, ':id' => $userId]);
            
            $status = $newStatus ? 'activated' : 'deactivated';
            logActivity("User $status: " . $user['email'], 'INFO', ['target_user_id' => $userId]);
            
            return [
                'success' => true,
                'message' => "User $status successfully!",
                'new_status' => $newStatus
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