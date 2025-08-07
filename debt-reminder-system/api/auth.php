<?php
/**
 * Authentication API Endpoint
 * Handles login, registration, and logout requests
 */

require_once '../config/config.php';

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    jsonResponse(['success' => false, 'message' => 'Invalid JSON input'], 400);
}

$action = $input['action'] ?? '';

try {
    $user = new User();
    
    switch ($action) {
        case 'login':
            // Validate CSRF token
            if (!isset($input['csrf_token']) || !validateCSRFToken($input['csrf_token'])) {
                jsonResponse(['success' => false, 'message' => 'Invalid security token'], 403);
            }
            
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            
            $result = $user->login($email, $password);
            
            if ($result['success']) {
                jsonResponse($result, 200);
            } else {
                jsonResponse($result, 401);
            }
            break;
            
        case 'register':
            // Validate CSRF token
            if (!isset($input['csrf_token']) || !validateCSRFToken($input['csrf_token'])) {
                jsonResponse(['success' => false, 'message' => 'Invalid security token'], 403);
            }
            
            $name = $input['name'] ?? '';
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            $confirmPassword = $input['confirmPassword'] ?? '';
            
            // Validate password confirmation
            if ($password !== $confirmPassword) {
                jsonResponse(['success' => false, 'message' => 'Passwords do not match'], 400);
            }
            
            $result = $user->register($name, $email, $password);
            
            if ($result['success']) {
                jsonResponse($result, 201);
            } else {
                jsonResponse($result, 400);
            }
            break;
            
        case 'logout':
            $result = $user->logout();
            jsonResponse($result, 200);
            break;
            
        case 'check_session':
            if (isLoggedIn() && checkSessionTimeout()) {
                $currentUser = getCurrentUser();
                jsonResponse([
                    'success' => true,
                    'authenticated' => true,
                    'user' => $currentUser
                ]);
            } else {
                jsonResponse([
                    'success' => true,
                    'authenticated' => false
                ]);
            }
            break;
            
        case 'update_profile':
            requireAuth();
            
            // Validate CSRF token
            if (!isset($input['csrf_token']) || !validateCSRFToken($input['csrf_token'])) {
                jsonResponse(['success' => false, 'message' => 'Invalid security token'], 403);
            }
            
            $currentUser = getCurrentUser();
            $name = $input['name'] ?? '';
            $email = $input['email'] ?? '';
            $currentPassword = $input['currentPassword'] ?? null;
            $newPassword = $input['newPassword'] ?? null;
            
            $result = $user->updateProfile($currentUser['id'], $name, $email, $currentPassword, $newPassword);
            
            if ($result['success']) {
                jsonResponse($result, 200);
            } else {
                jsonResponse($result, 400);
            }
            break;
            
        case 'get_csrf_token':
            jsonResponse([
                'success' => true,
                'csrf_token' => generateCSRFToken()
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
            break;
    }
    
} catch (Exception $e) {
    logActivity("API Error: " . $e->getMessage(), 'ERROR', [
        'action' => $action,
        'input' => $input
    ]);
    
    jsonResponse([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ], 500);
}
?>