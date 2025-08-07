<?php
/**
 * Debtors API Endpoint
 * Handles CRUD operations for debtor records
 */

require_once '../config/config.php';
requireAuth();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? '';

try {
    $debtor = new Debtor();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'list':
                    $page = intval($_GET['page'] ?? 1);
                    $limit = intval($_GET['limit'] ?? RECORDS_PER_PAGE);
                    $search = $_GET['search'] ?? '';
                    $status = $_GET['status'] ?? 'all';
                    $sortBy = $_GET['sort_by'] ?? 'created_at';
                    $sortOrder = $_GET['sort_order'] ?? 'DESC';
                    
                    $result = $debtor->getAll($page, $limit, $search, $status, $sortBy, $sortOrder);
                    jsonResponse($result);
                    break;
                    
                case 'get':
                    $id = intval($_GET['id'] ?? 0);
                    if (!$id) {
                        jsonResponse(['success' => false, 'message' => 'ID is required'], 400);
                    }
                    
                    $result = $debtor->getById($id);
                    jsonResponse($result);
                    break;
                    
                case 'overdue':
                    $limit = intval($_GET['limit'] ?? 10);
                    $result = $debtor->getOverdueDebtors($limit);
                    jsonResponse($result);
                    break;
                    
                case 'due_today':
                    $result = $debtor->getDebtorsDueToday();
                    jsonResponse($result);
                    break;
                    
                case 'for_sms':
                    $status = $_GET['status'] ?? 'all';
                    $result = $debtor->getForSMS($status);
                    jsonResponse($result);
                    break;
                    
                default:
                    jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
            }
            break;
            
        case 'POST':
            if (!validateCSRFToken($input['csrf_token'] ?? '')) {
                jsonResponse(['success' => false, 'message' => 'Invalid security token'], 403);
            }
            
            switch ($action) {
                case 'create':
                    $result = $debtor->create(
                        $input['fullName'] ?? '',
                        $input['phone'] ?? '',
                        $input['debtDate'] ?? '',
                        $input['maturityDate'] ?? '',
                        $input['balance'] ?? 0,
                        $input['notes'] ?? null
                    );
                    jsonResponse($result, $result['success'] ? 201 : 400);
                    break;
                    
                case 'update':
                    $id = intval($input['id'] ?? 0);
                    if (!$id) {
                        jsonResponse(['success' => false, 'message' => 'ID is required'], 400);
                    }
                    
                    $result = $debtor->update(
                        $id,
                        $input['fullName'] ?? '',
                        $input['phone'] ?? '',
                        $input['debtDate'] ?? '',
                        $input['maturityDate'] ?? '',
                        $input['balance'] ?? 0,
                        $input['notes'] ?? null
                    );
                    jsonResponse($result);
                    break;
                    
                case 'update_balance':
                    $id = intval($input['id'] ?? 0);
                    if (!$id) {
                        jsonResponse(['success' => false, 'message' => 'ID is required'], 400);
                    }
                    
                    $result = $debtor->updateBalance(
                        $id,
                        $input['balance'] ?? 0,
                        $input['notes'] ?? null
                    );
                    jsonResponse($result);
                    break;
                    
                case 'delete':
                    $id = intval($input['id'] ?? 0);
                    if (!$id) {
                        jsonResponse(['success' => false, 'message' => 'ID is required'], 400);
                    }
                    
                    $result = $debtor->delete($id);
                    jsonResponse($result);
                    break;
                    
                default:
                    jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
            }
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    
} catch (Exception $e) {
    logActivity("Debtors API Error: " . $e->getMessage(), 'ERROR', [
        'method' => $method,
        'action' => $action,
        'input' => $input
    ]);
    
    jsonResponse([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ], 500);
}
?>