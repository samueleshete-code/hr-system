<?php
/**
 * HR Staff Management
 * CRUD for HR officers and their permissions
 */

function handleHrStaff($method, $action, $id) {
    requireAuth();
    $db = getDBConnection();
    
    // Must be admin to manage HR staff
    if ($action !== 'list') {
        requireAdmin();
    }
    
    switch ($method) {
        // ====================================================================
        // GET HR OFFICERS (List or Single)
        // ====================================================================
        case 'GET':
            if ($id) {
                // Fetch single HR officer with permissions
                $stmt = $db->prepare("
                    SELECT id, full_name, phone, department, email, status, created_at
                    FROM hr_officers WHERE id = ?
                ");
                $stmt->execute([$id]);
                $officer = $stmt->fetch();
                
                if (!$officer) {
                    return sendError('HR officer not found', 404);
                }
                
                // Get officer's permissions
                $permStmt = $db->prepare("
                    SELECT permission_key, permission_label_am, permission_label_en, enabled
                    FROM hr_permissions WHERE hr_officer_id = ?
                ");
                $permStmt->execute([$id]);
                $officer['permissions'] = $permStmt->fetchAll();
                
                return sendSuccess($officer, 'HR officer fetched');
            } else {
                // Fetch all HR officers
                $status = $_GET['status'] ?? null;
                $limit = intval($_GET['limit'] ?? 50);
                $offset = intval($_GET['offset'] ?? 0);
                
                $query = "
                    SELECT id, full_name, phone, department, email, status, created_at
                    FROM hr_officers WHERE 1=1
                ";
                $params = [];
                
                if ($status) {
                    $query .= " AND status = ?";
                    $params[] = $status;
                }
                
                $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $officers = $stmt->fetchAll();
                
                // Get total count
                $countQuery = "SELECT COUNT(*) as total FROM hr_officers WHERE 1=1";
                if ($status) {
                    $countQuery .= " AND status = ?";
                }
                
                $countStmt = $db->prepare($countQuery);
                $countParams = [];
                if ($status) $countParams[] = $status;
                $countStmt->execute($countParams);
                $total = $countStmt->fetch()['total'];
                
                return sendSuccess([
                    'officers' => $officers,
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ], 'HR officers fetched');
            }
            break;
        
        // ====================================================================
        // POST - CREATE NEW HR OFFICER
        // ====================================================================
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            $fullName = sanitizeInput($data['full_name'] ?? '');
            $phone = sanitizeInput($data['phone'] ?? '');
            $department = sanitizeInput($data['department'] ?? '');
            $email = sanitizeInput($data['email'] ?? '');
            $password = $data['password'] ?? '';
            
            if (!$fullName || !$email || !$password) {
                return sendError('Full name, email, and password required', 400);
            }
            
            if (strlen($password) < 6) {
                return sendError('Password must be at least 6 characters', 400);
            }
            
            try {
                $officerId = generateID('HR-');
                $passwordHash = hash('sha256', $password);
                
                $stmt = $db->prepare("
                    INSERT INTO hr_officers (
                        id, full_name, phone, department, email, password_hash,
                        status, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $officerId,
                    $fullName,
                    $phone,
                    $department,
                    $email,
                    $passwordHash,
                    'Active',
                    getCurrentUser()
                ]);
                
                // Initialize empty permissions for new officer
                $permStmt = $db->prepare("
                    INSERT INTO hr_permissions (hr_officer_id, permission_key, enabled)
                    VALUES (?, ?, 0)
                ");
                
                $permissions = [
                    'members.view', 'members.create', 'members.edit', 'members.delete',
                    'approvals.view', 'approvals.review',
                    'leaves.view', 'leaves.review',
                    'reports.view', 'reports.export'
                ];
                
                foreach ($permissions as $perm) {
                    $permStmt->execute([$officerId, $perm]);
                }
                
                logAudit('HR_OFFICER_CREATED', "Created HR officer $officerId ($fullName)");
                
                return sendSuccess(['id' => $officerId], 'HR officer created', 201);
            } catch (Exception $e) {
                return sendError('Error creating HR officer: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // PUT - UPDATE HR OFFICER
        // ====================================================================
        case 'PUT':
            if (!$id) {
                return sendError('Officer ID required', 400);
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            try {
                $updates = [];
                $params = [];
                
                if (isset($data['full_name'])) {
                    $updates[] = "full_name = ?";
                    $params[] = sanitizeInput($data['full_name']);
                }
                if (isset($data['phone'])) {
                    $updates[] = "phone = ?";
                    $params[] = sanitizeInput($data['phone']);
                }
                if (isset($data['department'])) {
                    $updates[] = "department = ?";
                    $params[] = sanitizeInput($data['department']);
                }
                if (isset($data['email'])) {
                    $updates[] = "email = ?";
                    $params[] = sanitizeInput($data['email']);
                }
                if (isset($data['status'])) {
                    $updates[] = "status = ?";
                    $params[] = $data['status'];
                }
                
                if (empty($updates)) {
                    return sendError('No fields to update', 400);
                }
                
                $params[] = $id;
                $query = "UPDATE hr_officers SET " . implode(', ', $updates) . " WHERE id = ?";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                
                // Update permissions if provided
                if (isset($data['permissions']) && is_array($data['permissions'])) {
                    foreach ($data['permissions'] as $permKey => $enabled) {
                        $permStmt = $db->prepare("
                            UPDATE hr_permissions SET enabled = ?
                            WHERE hr_officer_id = ? AND permission_key = ?
                        ");
                        $permStmt->execute([$enabled ? 1 : 0, $id, $permKey]);
                    }
                }
                
                logAudit('HR_OFFICER_UPDATED', "Updated HR officer $id");
                
                return sendSuccess(['id' => $id], 'HR officer updated');
            } catch (Exception $e) {
                return sendError('Error updating HR officer: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // DELETE - DEACTIVATE HR OFFICER
        // ====================================================================
        case 'DELETE':
            if (!$id) {
                return sendError('Officer ID required', 400);
            }
            
            try {
                $stmt = $db->prepare("UPDATE hr_officers SET status = 'Inactive' WHERE id = ?");
                $stmt->execute([$id]);
                
                logAudit('HR_OFFICER_DEACTIVATED', "Deactivated HR officer $id");
                
                return sendSuccess([], 'HR officer deactivated');
            } catch (Exception $e) {
                return sendError('Error deactivating HR officer: ' . $e->getMessage(), 400);
            }
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}
