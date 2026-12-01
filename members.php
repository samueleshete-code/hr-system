<?php
/**
 * Members Management Endpoints
 * GET, POST, PUT, DELETE members
 */

function handleMembers($method, $action, $id) {
    requireAuth();
    
    $db = getDBConnection();
    
    switch ($method) {
        // ====================================================================
        // GET MEMBERS (Fetch List or Single Member)
        // ====================================================================
        case 'GET':
            if ($id) {
                // Fetch single member by ID
                $stmt = $db->prepare("
                    SELECT * FROM members WHERE id = ?
                ");
                $stmt->execute([$id]);
                $member = $stmt->fetch();
                
                if (!$member) {
                    return sendError('Member not found', 404);
                }
                
                return sendSuccess($member, 'Member fetched successfully');
            } else {
                // Fetch members list with filtering
                $dept = $_GET['department'] ?? null;
                $status = $_GET['status'] ?? null;
                $search = $_GET['search'] ?? null;
                $limit = intval($_GET['limit'] ?? 50);
                $offset = intval($_GET['offset'] ?? 0);
                
                $query = "SELECT * FROM members WHERE 1=1";
                $params = [];
                
                if ($dept) {
                    $query .= " AND department = ?";
                    $params[] = $dept;
                }
                
                if ($status) {
                    $query .= " AND status = ?";
                    $params[] = $status;
                }
                
                if ($search) {
                    $query .= " AND (full_name LIKE ? OR id LIKE ? OR phone LIKE ? OR christian_name LIKE ?)";
                    $search = "%$search%";
                    $params = array_merge($params, [$search, $search, $search, $search]);
                }
                
                $query .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $members = $stmt->fetchAll();
                
                // Get total count
                $countQuery = "SELECT COUNT(*) as total FROM members WHERE 1=1";
                if ($dept) {
                    $countQuery .= " AND department = ?";
                }
                if ($status) {
                    $countQuery .= " AND status = ?";
                }
                if ($search) {
                    $countQuery .= " AND (full_name LIKE ? OR id LIKE ? OR phone LIKE ? OR christian_name LIKE ?)";
                }
                
                $countStmt = $db->prepare($countQuery);
                $countParams = [];
                if ($dept) $countParams[] = $dept;
                if ($status) $countParams[] = $status;
                if ($search) {
                    $countParams = array_merge($countParams, [$search, $search, $search, $search]);
                }
                $countStmt->execute($countParams);
                $total = $countStmt->fetch()['total'];
                
                return sendSuccess([
                    'members' => $members,
                    'total' => $total,
                    'limit' => $limit,
                    'offset' => $offset
                ], 'Members fetched successfully');
            }
            break;
        
        // ====================================================================
        // POST MEMBER (Register New Member)
        // ====================================================================
        case 'POST':
            if (!isAdmin() && !hasPermission('members.create')) {
                return sendError('Permission denied: Cannot create members', 403);
            }
            
            $data = json_decode(file_get_contents('php://input'), true);

            $fullName = sanitizeInput($data['fullName'] ?? $data['full_name'] ?? '');
            $phone = sanitizeInput($data['phone'] ?? '');

            // Enforce 1 member only rule (duplicate prevention)
            if (!empty($fullName)) {
                $chkName = $db->prepare("SELECT id FROM members WHERE LOWER(TRIM(full_name)) = LOWER(TRIM(?)) LIMIT 1");
                $chkName->execute([$fullName]);
                $existM = $chkName->fetch();
                if ($existM) {
                    return sendError("ይህ አባል አስቀድሞ በመለያ ቁጥር {$existM['id']} ተመዝግቧል (Member already registered under ID {$existM['id']}. Each member can only register once)", 409);
                }
            }

            if (!empty($phone)) {
                $chkP = $db->prepare("SELECT id, full_name FROM members WHERE phone = ? LIMIT 1");
                $chkP->execute([$phone]);
                $existP = $chkP->fetch();
                if ($existP) {
                    return sendError("ስልክ ቁጥር አስቀድሞ ለ {$existP['full_name']} ({$existP['id']}) ተመዝግቧል (Phone number already registered)", 409);
                }
            }
            
            // Generate next member ID
            $lastMember = $db->query("SELECT id FROM members ORDER BY id DESC LIMIT 1")->fetch();
            $idPrefix = 'WB-';
            if ($lastMember) {
                $lastNum = intval(substr($lastMember['id'], strlen($idPrefix)));
                $newNum = $lastNum + 1;
                $newId = $idPrefix . str_pad($newNum, 6, '0', STR_PAD_LEFT);
            } else {
                $newId = 'WB-000001';
            }
            
            // Get registration date in Ethiopian calendar
            $ethDate = gregorianToEthiopic(date('Y'), date('m'), date('d'));
            $regDate = $ethDate['monthAm'] . ' ' . $ethDate['day'] . ' ቀን ' . $ethDate['year'] . ' ዓ.ም';
            
            try {
                $stmt = $db->prepare("
                    INSERT INTO members (
                        id, full_name, christian_name, gender, dob_eth, phone, email,
                        city, sub_city, woreda, house_no, kebele,
                        emerg_contact_name, emerg_contact_relation, emerg_contact_phone,
                        education_level, profession, workplace,
                        join_year, current_class, department, member_position,
                        status, registered_by, registered_date, fayda_id, marital_status,
                        clergy_rank, confessor_name, confessor_phone, languages,
                        music_skills, art_skills, field_of_study, blood_type
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?, ?,
                        ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?, ?
                    )
                ");
                
                $result = $stmt->execute([
                    $newId,
                    sanitizeInput($data['fullName'] ?? ''),
                    sanitizeInput($data['christianName'] ?? ''),
                    $data['gender'] ?? 'Male',
                    $data['dobEth'] ?? '',
                    $data['phone'] ?? '',
                    $data['email'] ?? '',
                    $data['city'] ?? '',
                    $data['subcity'] ?? '',
                    $data['woreda'] ?? '',
                    $data['houseNo'] ?? '',
                    $data['kebele'] ?? '',
                    $data['emergName'] ?? '',
                    $data['emergRel'] ?? '',
                    $data['emergPhone'] ?? '',
                    $data['eduLevel'] ?? '',
                    $data['profession'] ?? '',
                    $data['workplace'] ?? '',
                    $data['joinYear'] ?? date('Y'),
                    $data['currentClass'] ?? '',
                    $data['department'] ?? '',
                    $data['position'] ?? 'መደበኛ',
                    'Active',
                    getCurrentUser(),
                    $regDate,
                    $data['faydaId'] ?? '',
                    $data['marital'] ?? '',
                    $data['clergy'] ?? '',
                    $data['confessor'] ?? '',
                    $data['confessorPhone'] ?? '',
                    $data['languages'] ?? '',
                    $data['musicSkills'] ?? '',
                    $data['artSkills'] ?? '',
                    $data['fieldOfStudy'] ?? '',
                    $data['bloodType'] ?? ''
                ]);
                
                if ($result) {
                    logAudit('MEMBER_REGISTERED', "Registered new member $newId (" . ($data['fullName'] ?? 'Unknown') . ")");
                    return sendSuccess(['id' => $newId], 'Member registered successfully', 201);
                } else {
                    return sendError('Failed to register member', 400);
                }
            } catch (Exception $e) {
                return sendError('Error registering member: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // PUT MEMBER (Update Member Info)
        // ====================================================================
        case 'PUT':
            if (!$id) {
                return sendError('Member ID required', 400);
            }
            
            if (!isAdmin() && !hasPermission('members.edit')) {
                return sendError('Permission denied: Cannot edit members', 403);
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            
            try {
                $updates = [];
                $params = [];
                
                $fieldMap = [
                    'fullName' => 'full_name',
                    'christianName' => 'christian_name',
                    'gender' => 'gender',
                    'phone' => 'phone',
                    'email' => 'email',
                    'city' => 'city',
                    'department' => 'department',
                    'currentClass' => 'current_class',
                    'position' => 'member_position',
                    'status' => 'status',
                    'bloodType' => 'blood_type',
                    'profession' => 'profession',
                    'workplace' => 'workplace',
                    'emergName' => 'emerg_contact_name',
                    'emergPhone' => 'emerg_contact_phone'
                ];
                
                foreach ($fieldMap as $jsonKey => $dbCol) {
                    if (isset($data[$jsonKey])) {
                        $updates[] = "$dbCol = ?";
                        $params[] = sanitizeInput($data[$jsonKey]);
                    }
                }
                
                if (empty($updates)) {
                    return sendError('No fields to update', 400);
                }
                
                $params[] = $id;
                $query = "UPDATE members SET " . implode(', ', $updates) . " WHERE id = ?";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                
                logAudit('MEMBER_PROFILE_UPDATED', "Updated member $id");
                return sendSuccess(['id' => $id], 'Member updated successfully');
            } catch (Exception $e) {
                return sendError('Error updating member: ' . $e->getMessage(), 400);
            }
            break;
        
        // ====================================================================
        // DELETE MEMBER (Archive/Soft Delete)
        // ====================================================================
        case 'DELETE':
            if (!$id) {
                return sendError('Member ID required', 400);
            }
            
            if (!isAdmin() && !hasPermission('members.delete')) {
                return sendError('Permission denied: Cannot delete members', 403);
            }
            
            try {
                $stmt = $db->prepare("UPDATE members SET status = 'Archived' WHERE id = ?");
                $stmt->execute([$id]);
                
                logAudit('MEMBER_ARCHIVED', "Archived member $id");
                return sendSuccess([], 'Member archived successfully');
            } catch (Exception $e) {
                return sendError('Error archiving member: ' . $e->getMessage(), 400);
            }
            break;
        
        default:
            return sendError('Method not allowed', 405);
    }
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================
function hasPermission($permissionKey) {
    // Check if current HR officer has permission
    $user = getCurrentUser();
    $db = getDBConnection();
    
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
