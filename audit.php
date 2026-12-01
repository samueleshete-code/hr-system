<?php
/**
 * Audit Log Retrieval
 * Read-only access to immutable audit logs
 */

function handleAudit($method, $action, $id) {
    requireAuth();
    
    // Only admins can view audit logs
    requireAdmin();
    
    $db = getDBConnection();
    
    switch ($method) {
        // ====================================================================
        // GET AUDIT LOGS (List or Single)
        // ====================================================================
        case 'GET':
            if ($id) {
                // Fetch single audit log entry
                $stmt = $db->prepare("
                    SELECT * FROM audit_logs WHERE id = ?
                ");
                $stmt->execute([$id]);
                $log = $stmt->fetch();
                
                if (!$log) {
                    return sendError('Audit log not found', 404);
                }
                
                return sendSuccess($log, 'Audit log entry fetched');
            } else {
                // Fetch audit logs with filtering
                $actionType = $_GET['action_type'] ?? null;
                $actor = $_GET['actor'] ?? null;
                $startDate = $_GET['start_date'] ?? null;
                $endDate = $_GET['end_date'] ?? null;
                $limit = intval($_GET['limit'] ?? 100);
                $offset = intval($_GET['offset'] ?? 0);
                
                $query = "SELECT * FROM audit_logs WHERE 1=1";
                $params = [];
                
                if ($actionType) {
                    $query .= " AND action_type = ?";
                    $params[] = $actionType;
                }
                
                if ($actor) {
                    $query .= " AND actor_name LIKE ?";
                    $params[] = "%$actor%";
                }
                
                if ($startDate) {
                    $query .= " AND DATE(created_at) >= ?";
                    $params[] = $startDate;
                }
                
                if ($endDate) {
                    $query .= " AND DATE(created_at) <= ?";
                    $params[] = $endDate;
                }
                
                $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $logs = $stmt->fetchAll();
                
                // Get total count
                $countQuery = "SELECT COUNT(*) as total FROM audit_logs WHERE 1=1";
                if ($actionType) {
                    $countQuery .= " AND action_type = ?";
                }
                if ($actor) {
                    $countQuery .= " AND actor_name LIKE ?";
                }
                if ($startDate) {
                    $countQuery .= " AND DATE(created_at) >= ?";
                }
                if ($endDate) {
                    $countQuery .= " AND DATE(created_at) <= ?";
                }
                
                $countStmt = $db->prepare($countQuery);
                $countParams = [];
                if ($actionType) $countParams[] = $actionType;
                if ($actor) $countParams[] = "%$actor%";
                if ($startDate) $countParams[] = $startDate;
                if ($endDate) $countParams[] = $endDate;
                $countStmt->execute($countParams);
                $total = $countStmt->fetch()['total'];
                
                return sendSuccess([
                    'logs' => $logs,
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ], 'Audit logs fetched');
            }
            break;
        
        // ====================================================================
        // AUDIT LOGS ARE IMMUTABLE - NO POST, PUT, DELETE ALLOWED
        // ====================================================================
        case 'POST':
        case 'PUT':
        case 'DELETE':
            return sendError('Audit logs are immutable and cannot be modified', 403);
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}
