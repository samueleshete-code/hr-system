<?php
/**
 * Sensitive Change Requests & Approvals Workflow
 * CRUD operations for approval workflow
 */

function handleApprovals($method, $action, $id) {
    requireAuth();
    
    $db = getDBConnection();
    
    switch ($method) {
        // ====================================================================
        // GET APPROVAL REQUESTS (List or Single)
        // ====================================================================
        case 'GET':
            if ($id) {
                // Fetch single approval request
                $stmt = $db->prepare("
                    SELECT scr.*, m.full_name, m.id as member_id 
                    FROM sensitive_change_requests scr
                    LEFT JOIN members m ON scr.member_id = m.id
                    WHERE scr.id = ?
                ");
                $stmt->execute([$id]);
                $request = $stmt->fetch();
                
                if (!$request) {
                    return sendError('Approval request not found', 404);
                }
                
                return sendSuccess($request, 'Approval request fetched');
            } else {
                // Fetch approval requests list with filtering
                $status = $_GET['status'] ?? 'PENDING';
                $limit = intval($_GET['limit'] ?? 50);
                $offset = intval($_GET['offset'] ?? 0);
                
                $query = "
                    SELECT scr.*, m.full_name, m.id as member_id 
                    FROM sensitive_change_requests scr
                    LEFT JOIN members m ON scr.member_id = m.id
                    WHERE 1=1
                ";
                $params = [];
                
                if ($status) {
                    $query .= " AND scr.status = ?";
                    $params[] = $status;
                }
                
                $query .= " ORDER BY scr.requested_at DESC LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $requests = $stmt->fetchAll();
                
                // Get total count
                $countQuery = "SELECT COUNT(*) as total FROM sensitive_change_requests WHERE 1=1";
                if ($status) {
                    $countQuery .= " AND status = ?";
                }
                
                $countStmt = $db->prepare($countQuery);
                $countParams = [];
                if ($status) $countParams[] = $status;
                $countStmt->execute($countParams);
                $total = $countStmt->fetch()['total'];
                
                return sendSuccess([
                    'requests' => $requests,
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ], 'Approval requests fetched');
            }
            break;
        
        // ====================================================================
        // POST - REQUEST A SENSITIVE CHANGE (Submit for Approval)
        // ====================================================================
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            $memberId = sanitizeInput($data['member_id'] ?? '');
            $fieldKey = sanitizeInput($data['field_key'] ?? '');
            $oldValue = $data['old_value'] ?? '';
            $newValue = $data['new_value'] ?? '';
            $reason = sanitizeInput($data['reason'] ?? '');
            
            if (!$memberId || !$fieldKey || !$newValue) {
                return sendError('Member ID, field key, and new value required', 400);
            }
            
            // Get field label
            $fieldStmt = $db->prepare("
                SELECT label_am, label_en FROM form_fields WHERE field_key = ?
            ");
            $fieldStmt->execute([$fieldKey]);
            $field = $fieldStmt->fetch();
            
            if (!$field) {
                return sendError('Field not found', 404);
            }
            
            try {
                $requestId = generateID('SCR-');
                
                $stmt = $db->prepare("
                    INSERT INTO sensitive_change_requests (
                        id, member_id, field_key, field_label_am, field_label_en,
                        old_value, new_value, reason, requested_by, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $requestId,
                    $memberId,
                    $fieldKey,
                    $field['label_am'],
                    $field['label_en'],
                    $oldValue,
                    $newValue,
                    $reason,
                    getCurrentUser(),
                    'PENDING'
                ]);
                
                logAudit('CHANGE_REQUEST_SUBMITTED', "Change request $requestId submitted for member $memberId (Field: $fieldKey)");
                
                return sendSuccess(['id' => $requestId], 'Change request submitted for approval', 201);
            } catch (Exception $e) {
                return sendError('Error submitting change request: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // PUT - APPROVE/REJECT A CHANGE REQUEST
        // ====================================================================
        case 'PUT':
            if (!$id) {
                return sendError('Request ID required', 400);
            }
            
            if (!isAdmin() && !hasPermissionApprovals('approvals.review')) {
                return sendError('Permission denied: Cannot review approvals', 403);
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $newStatus = strtoupper($data['status'] ?? '');
            
            if (!in_array($newStatus, ['APPROVED', 'REJECTED'])) {
                return sendError('Status must be APPROVED or REJECTED', 400);
            }
            
            try {
                $stmt = $db->prepare("
                    SELECT member_id, field_key, new_value FROM sensitive_change_requests WHERE id = ?
                ");
                $stmt->execute([$id]);
                $request = $stmt->fetch();
                
                if (!$request) {
                    return sendError('Request not found', 404);
                }
                
                // Update request status
                $updateStmt = $db->prepare("
                    UPDATE sensitive_change_requests 
                    SET status = ?, reviewed_by = ?, reviewed_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([$newStatus, getCurrentUser(), $id]);
                
                // If approved, update member record
                if ($newStatus === 'APPROVED') {
                    $fieldKey = $request['field_key'];
                    $fieldMap = [
                        'fullName' => 'full_name',
                        'christianName' => 'christian_name',
                        'gender' => 'gender',
                        'phone' => 'phone',
                        'email' => 'email',
                        'marital' => 'marital_status',
                        'bloodType' => 'blood_type',
                        'currentClass' => 'current_class'
                    ];
                    
                    if (isset($fieldMap[$fieldKey])) {
                        $dbColumn = $fieldMap[$fieldKey];
                        $memberStmt = $db->prepare("UPDATE members SET $dbColumn = ? WHERE id = ?");
                        $memberStmt->execute([$request['new_value'], $request['member_id']]);
                    }
                    
                    logAudit('CHANGE_APPROVED', "Approved change request $id for member " . $request['member_id']);
                } else {
                    logAudit('CHANGE_REJECTED', "Rejected change request $id for member " . $request['member_id']);
                }
                
                return sendSuccess(['id' => $id], "Change request $newStatus successfully");
            } catch (Exception $e) {
                return sendError('Error updating request: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // DELETE - CANCEL A PENDING REQUEST
        // ====================================================================
        case 'DELETE':
            if (!$id) {
                return sendError('Request ID required', 400);
            }
            
            try {
                $stmt = $db->prepare("
                    SELECT status FROM sensitive_change_requests WHERE id = ?
                ");
                $stmt->execute([$id]);
                $request = $stmt->fetch();
                
                if (!$request) {
                    return sendError('Request not found', 404);
                }
                
                if ($request['status'] !== 'PENDING') {
                    return sendError('Can only delete pending requests', 400);
                }
                
                $deleteStmt = $db->prepare("DELETE FROM sensitive_change_requests WHERE id = ?");
                $deleteStmt->execute([$id]);
                
                logAudit('CHANGE_REQUEST_CANCELLED', "Cancelled change request $id");
                
                return sendSuccess([], 'Change request cancelled');
            } catch (Exception $e) {
                return sendError('Error cancelling request: ' . $e->getMessage(), 400);
            }
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
function hasPermissionApprovals($permissionKey) {
    $db = getDBConnection();
    $user = getCurrentUser();
    
    if (isAdmin()) {
        return true;
    }
    
    $stmt = $db->prepare("
        SELECT enabled FROM hr_permissions 
        WHERE hr_officer_id = ? AND permission_key = ?
    ");
    $stmt->execute([$user, $permissionKey]);
    $result = $stmt->fetch();
    
    return $result && $result['enabled'];
}
