<?php
/**
 * Leave Requests Management
 * CRUD for leave request workflow
 */

function handleLeaves($method, $action, $id) {
    requireAuth();
    
    $db = getDBConnection();
    
    switch ($method) {
        // ====================================================================
        // GET LEAVE REQUESTS (List or Single)
        // ====================================================================
        case 'GET':
            if ($id) {
                // Fetch single leave request
                $stmt = $db->prepare("
                    SELECT * FROM leave_requests WHERE id = ?
                ");
                $stmt->execute([$id]);
                $request = $stmt->fetch();
                
                if (!$request) {
                    return sendError('Leave request not found', 404);
                }
                
                return sendSuccess($request, 'Leave request fetched');
            } else {
                // Fetch leave requests list with filtering
                $status = $_GET['status'] ?? null;
                $department = $_GET['department'] ?? null;
                $limit = intval($_GET['limit'] ?? 50);
                $offset = intval($_GET['offset'] ?? 0);
                
                $query = "SELECT * FROM leave_requests WHERE 1=1";
                $params = [];
                
                if ($status) {
                    $query .= " AND status = ?";
                    $params[] = $status;
                }
                
                if ($department) {
                    $query .= " AND department = ?";
                    $params[] = $department;
                }
                
                $query .= " ORDER BY submitted_at DESC LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $requests = $stmt->fetchAll();
                
                // Get total count
                $countQuery = "SELECT COUNT(*) as total FROM leave_requests WHERE 1=1";
                if ($status) {
                    $countQuery .= " AND status = ?";
                }
                if ($department) {
                    $countQuery .= " AND department = ?";
                }
                
                $countStmt = $db->prepare($countQuery);
                $countParams = [];
                if ($status) $countParams[] = $status;
                if ($department) $countParams[] = $department;
                $countStmt->execute($countParams);
                $total = $countStmt->fetch()['total'];
                
                return sendSuccess([
                    'requests' => $requests,
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ], 'Leave requests fetched');
            }
            break;
        
        // ====================================================================
        // POST - SUBMIT NEW LEAVE REQUEST
        // ====================================================================
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            $memberId = sanitizeInput($data['member_id'] ?? '');
            $leaveType = sanitizeInput($data['leave_type'] ?? '');
            $startDate = $data['start_date'] ?? '';
            $endDate = $data['end_date'] ?? '';
            $reason = sanitizeInput($data['reason'] ?? '');
            
            if (!$memberId || !$leaveType || !$startDate || !$endDate) {
                return sendError('Member ID, leave type, start date, and end date required', 400);
            }
            
            // Get member info
            $memberStmt = $db->prepare("
                SELECT full_name, department FROM members WHERE id = ?
            ");
            $memberStmt->execute([$memberId]);
            $member = $memberStmt->fetch();
            
            if (!$member) {
                return sendError('Member not found', 404);
            }
            
            try {
                // Calculate number of days
                $start = new DateTime($startDate);
                $end = new DateTime($endDate);
                $interval = $start->diff($end);
                $numDays = $interval->days + 1;
                
                $requestId = generateID('LR-');
                
                $stmt = $db->prepare("
                    INSERT INTO leave_requests (
                        id, member_id, member_name, department, leave_type,
                        start_date, end_date, num_days, reason, submitted_by, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $requestId,
                    $memberId,
                    $member['full_name'],
                    $member['department'],
                    $leaveType,
                    $startDate,
                    $endDate,
                    $numDays,
                    $reason,
                    getCurrentUser(),
                    'PENDING'
                ]);
                
                logAudit('LEAVE_REQUEST_SUBMITTED', "Leave request $requestId submitted by $memberId for $leaveType ($numDays days)");
                
                return sendSuccess(['id' => $requestId], 'Leave request submitted', 201);
            } catch (Exception $e) {
                return sendError('Error submitting leave request: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // PUT - REVIEW/APPROVE/REJECT LEAVE REQUEST
        // ====================================================================
        case 'PUT':
            if (!$id) {
                return sendError('Request ID required', 400);
            }
            
            if (!isAdmin() && !hasPermissionLeaves('leaves.review')) {
                return sendError('Permission denied: Cannot review leave requests', 403);
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $newStatus = strtoupper($data['status'] ?? '');
            
            if (!in_array($newStatus, ['APPROVED', 'REJECTED'])) {
                return sendError('Status must be APPROVED or REJECTED', 400);
            }
            
            try {
                $stmt = $db->prepare("
                    UPDATE leave_requests 
                    SET status = ?, reviewed_by = ?, reviewed_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$newStatus, getCurrentUser(), $id]);
                
                if ($newStatus === 'APPROVED') {
                    logAudit('LEAVE_APPROVED', "Approved leave request $id");
                } else {
                    logAudit('LEAVE_REJECTED', "Rejected leave request $id");
                }
                
                return sendSuccess(['id' => $id], "Leave request $newStatus successfully");
            } catch (Exception $e) {
                return sendError('Error updating request: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // DELETE - CANCEL PENDING LEAVE REQUEST
        // ====================================================================
        case 'DELETE':
            if (!$id) {
                return sendError('Request ID required', 400);
            }
            
            try {
                $stmt = $db->prepare("
                    SELECT status FROM leave_requests WHERE id = ?
                ");
                $stmt->execute([$id]);
                $request = $stmt->fetch();
                
                if (!$request) {
                    return sendError('Request not found', 404);
                }
                
                if ($request['status'] !== 'PENDING') {
                    return sendError('Can only delete pending requests', 400);
                }
                
                $deleteStmt = $db->prepare("DELETE FROM leave_requests WHERE id = ?");
                $deleteStmt->execute([$id]);
                
                logAudit('LEAVE_REQUEST_CANCELLED', "Cancelled leave request $id");
                
                return sendSuccess([], 'Leave request cancelled');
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
function hasPermissionLeaves($permissionKey) {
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
