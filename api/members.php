<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Management API
 * 
 * Handles member CRUD operations, search, filtering, and management
 */

require_once __DIR__ . '/../app/config/bootstrap.php';

use App\Config\Database;
use App\Middleware\Auth;
use App\Helpers\ResponseHelper;

header('Content-Type: application/json; charset=utf-8');

// Require authentication
$user = Auth::requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Visitors may only read member list/search metadata needed by attendance.php
if (($user['user_role'] ?? '') === 'VISITOR') {
    $canView = !empty($_SESSION['visitor_permissions']['attendance.view']);
    if ($method !== 'GET' || !in_array($action, ['list', 'search'], true) || !$canView) {
        ResponseHelper::forbidden('Visitors only have read-only access to attendance data.');
    }
}

try {
    switch ($method) {
        case 'GET':
            handleGet($action, $id);
            break;
        
        case 'POST':
            handlePost($action, $id);
            break;
        
        case 'PUT':
            handlePut($action, $id);
            break;
        
        case 'DELETE':
            handleDelete($action, $id);
            break;
        
        default:
            ResponseHelper::error('Method not allowed', 405);
    }
} catch (Exception $e) {
    error_log("Members API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred', 500);
}

/**
 * GET requests
 */
function handleGet($action, $id)
{
    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'list':
            handleListMembers($db);
            break;
        
        case 'search':
            handleSearchMembers($db);
            break;
        
        case 'single':
            handleGetMember($db, $id);
            break;
        
        case 'by-department':
            handleGetByDepartment($db);
            break;
        
        case 'by-class':
            handleGetByClass($db);
            break;
        
        case 'statistics':
            handleGetStatistics($db);
            break;
        
        case 'check-duplicate':
            handleCheckDuplicate($db);
            break;

        case 'duplicates':
            handleGetDuplicates();
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * List all members with pagination
 */
function handleListMembers($db)
{
    $page = (int)($_GET['page'] ?? 1);
    $perPage = (int)($_GET['per_page'] ?? 20);
    $status = $_GET['status'] ?? 'all';
    
    $offset = ($page - 1) * $perPage;
    
    // Get total count
    if ($status === 'all') {
        $sql = "SELECT COUNT(*) as count FROM members WHERE status != 'Archived' AND status != 'Deceased'";
        $stmt = $db->query($sql);
        $countResult = $stmt->fetch();
        $total = $countResult['count'];
        
        $sql = "SELECT * 
                FROM members 
                WHERE status != 'Archived' AND status != 'Deceased'
                ORDER BY registered_date DESC 
                LIMIT ? OFFSET ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$perPage, $offset]);
        $members = $stmt->fetchAll();
    } else {
        $sql = "SELECT COUNT(*) as count FROM members WHERE status = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$status]);
        $countResult = $stmt->fetch();
        $total = $countResult['count'];
        
        // Get members
        $sql = "SELECT * 
                FROM members 
                WHERE status = ? 
                ORDER BY registered_date DESC 
                LIMIT ? OFFSET ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$status, $perPage, $offset]);
        $members = $stmt->fetchAll();
    }
    
    ResponseHelper::success([
        'members' => $members,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'pages' => ceil($total / $perPage)
        ]
    ], 'Members retrieved', 200);
}

/**
 * Search members by name, phone, or ID
 */
function handleSearchMembers($db)
{
    $query = trim($_GET['q'] ?? '');
    
    if (!$query || strlen($query) < 2) {
        ResponseHelper::error('Search query must be at least 2 characters', 400);
    }
    
    $search = "%$query%";
    
    $sql = "SELECT id, full_name, phone, department, current_class, status, email 
            FROM members 
            WHERE (full_name LIKE ? OR phone LIKE ? OR id LIKE ? OR email LIKE ?) 
            AND status != 'Archived'
            LIMIT 50";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$search, $search, $search, $search]);
    $members = $stmt->fetchAll();
    
    ResponseHelper::success([
        'query' => $query,
        'results' => $members,
        'count' => count($members)
    ], 'Search results', 200);
}

/**
 * Get single member details
 */
function handleGetMember($db, $id)
{
    if (!$id) {
        ResponseHelper::error('Member ID is required', 400);
    }

    $sql = "SELECT * FROM members WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $member = $stmt->fetch();
    
    if (!$member) {
        ResponseHelper::notFound('Member not found');
    }
    
    ResponseHelper::success(['member' => $member], 'Member retrieved', 200);
}

/**
 * Get members by department
 */
function handleGetByDepartment($db)
{
    $department = $_GET['dept'] ?? null;
    
    if (!$department) {
        // Return count of members by all departments
        $sql = "SELECT department, COUNT(*) as count 
                FROM members 
                WHERE status = 'Active' 
                GROUP BY department 
                ORDER BY count DESC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $departments = $stmt->fetchAll();
        
        ResponseHelper::success(['by_department' => $departments], 'Department statistics', 200);
    } else {
        // Return members in specific department
        $sql = "SELECT id, full_name, phone, current_class, status 
                FROM members 
                WHERE department = ? AND status = 'Active' 
                ORDER BY full_name";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$department]);
        $members = $stmt->fetchAll();
        
        ResponseHelper::success([
            'department' => $department,
            'members' => $members,
            'count' => count($members)
        ], 'Members retrieved', 200);
    }
}

/**
 * Get members by class level
 */
function handleGetByClass($db)
{
    $class = $_GET['class'] ?? null;
    
    if (!$class) {
        // Return count of members by all classes
        $sql = "SELECT current_class, COUNT(*) as count 
                FROM members 
                WHERE status = 'Active' 
                GROUP BY current_class 
                ORDER BY current_class";
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $classes = $stmt->fetchAll();
        
        ResponseHelper::success(['by_class' => $classes], 'Class statistics', 200);
    } else {
        // Return members in specific class
        $sql = "SELECT id, full_name, phone, department, status 
                FROM members 
                WHERE current_class = ? AND status = 'Active' 
                ORDER BY full_name";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$class]);
        $members = $stmt->fetchAll();
        
        ResponseHelper::success([
            'class' => $class,
            'members' => $members,
            'count' => count($members)
        ], 'Members retrieved', 200);
    }
}

/**
 * Get member statistics
 */
function handleGetStatistics($db)
{
    // Total members
    $sql = "SELECT COUNT(*) as count FROM members";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $total = $stmt->fetch()['count'];
    
    // Active members
    $sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Active'";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $active = $stmt->fetch()['count'];
    
    // Inactive members
    $sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Inactive'";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $inactive = $stmt->fetch()['count'];
    
    // Archived members
    $sql = "SELECT COUNT(*) as count FROM members WHERE status = 'Archived'";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $archived = $stmt->fetch()['count'];
    
    // Gender breakdown
    $sql = "SELECT gender, COUNT(*) as count FROM members WHERE status = 'Active' GROUP BY gender";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $byGender = [];
    foreach ($stmt->fetchAll() as $row) {
        $byGender[$row['gender']] = $row['count'];
    }
    
    // Members registered this month
    $sql = "SELECT COUNT(*) as count FROM members WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $thisMonth = $stmt->fetch()['count'];
    
    ResponseHelper::success([
        'total_members' => $total,
        'active_members' => $active,
        'inactive_members' => $inactive,
        'archived_members' => $archived,
        'by_gender' => $byGender,
        'registered_this_month' => $thisMonth
    ], 'Statistics retrieved', 200);
}

/**
 * POST requests
 */
function handlePost($action, $id = null)
{
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $targetId = $id ?: ($input['id'] ?? $input['member_id'] ?? null);
    
    switch ($action) {
        case 'create':
            handleCreateMember($input);
            break;

        case 'bulk-import':
            handleBulkImportMembers($input);
            break;

        case 'remove-duplicates':
            handleRemoveDuplicates();
            break;

        case 'upgrade-class':
            handleUpgradeClass($targetId, $input);
            break;

        case 'change-department':
            handleChangeDepartment($targetId, $input);
            break;

        case 'change-status':
            handleChangeStatus($targetId, $input);
            break;

        case 'mark-deceased':
            $input['status'] = 'Deceased';
            handleChangeStatus($targetId, $input);
            break;

        case 'bulk-delete':
            handleBulkDeleteMembers($input);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Create new member — handles all 31 form fields from the JSON schema
 * Field key mapping: JSON camelCase → DB snake_case column names
 */
function handleCreateMember($input)
{
    $db = Database::getInstance()->getConnection();

    // ── Validate required fields ──────────────────────────────────────────────
    $fullName     = trim($input['fullName']     ?? $input['full_name']     ?? '');
    $phone        = trim($input['phone']        ?? '');
    $gender       = trim($input['gender']       ?? '');
    $currentClass = trim($input['currentClass'] ?? $input['current_class'] ?? '');
    $department   = trim($input['department']   ?? '');
    $emergName    = trim($input['emergName']    ?? $input['emerg_contact_name'] ?? '');
    $emergPhone   = trim($input['emergPhone']   ?? $input['emerg_contact_phone'] ?? '');
    $christianName= trim($input['christianName']?? $input['christian_name']?? '');
    $dobEth       = trim($input['dobEth']       ?? $input['dob_eth'] ?? '');
    $position     = trim($input['position']     ?? $input['member_position'] ?? 'መደበኛ');

    $errors = [];
    if (!$fullName)     $errors['fullName']     = 'ሙሉ ስም ያስፈልጋል (Full name is required)';
    if (!$phone)        $errors['phone']        = 'ስልክ ያስፈልጋል (Phone is required)';
    if (!$gender)       $errors['gender']       = 'ጾታ ያስፈልጋል (Gender is required)';
    if (!$currentClass) $errors['currentClass'] = 'ክፍል ያስፈልጋል (Class is required)';
    if (!$department)   $errors['department']   = 'ክፍለ-አገልግሎት ያስፈልጋል (Department is required)';
    if (!$christianName)$errors['christianName']= 'የክርስትና ስም ያስፈልጋል (Christian name is required)';
    if (!$dobEth)       $errors['dobEth']       = 'የትውልድ ቀን ያስፈልጋል (Date of birth is required)';
    if (!$emergName)    $errors['emergName']    = 'ተጠሪ ስም ያስፈልጋል (Emergency contact required)';
    if (!$emergPhone)   $errors['emergPhone']   = 'ተጠሪ ስልክ ያስፈልጋል (Emergency phone required)';

    // Check member duplication — strict 1 member only rule (አንድ አባል አንድ ጊዜ ብቻ ይመዘገባል)
    $dedupeService = new \App\Services\MemberDeduplicationService();
    $faydaId = trim($input['faydaId'] ?? $input['fayda_id'] ?? '');
    $dupeCheck = $dedupeService->checkDuplicate($fullName, $phone, $faydaId ?: null);
    if ($dupeCheck) {
        $fieldKey = $dupeCheck['field'];
        $errors[$fieldKey] = $dupeCheck['message_am'] . ' (' . $dupeCheck['message_en'] . ')';
    }

    // Check email uniqueness if email provided
    $email = trim($input['email'] ?? '');
    if ($email !== '') {
        $chkEmail = $db->prepare("SELECT id, full_name FROM members WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $chkEmail->execute([$email]);
        $existingEmail = $chkEmail->fetch(\PDO::FETCH_ASSOC);
        if ($existingEmail) {
            $errors['email'] = "ይህ ኢሜይል አስቀድሞ ለ {$existingEmail['full_name']} ({$existingEmail['id']}) ተመዝግቧል (Email already registered)";
        }
    }

    if (!empty($errors)) {
        ResponseHelper::validationError($errors, 'Validation failed: Member already exists or required fields missing');
    }

    // ── Generate member ID (atomic) using configured ID prefix ───────────────
    $db->beginTransaction();
    try {
        $prefixStmt = $db->query("SELECT id_prefix FROM system_settings LIMIT 1");
        $idPrefix = $prefixStmt->fetchColumn() ?: 'WB-';
        $prefixLen = strlen($idPrefix) + 1;
        $stmt = $db->prepare("SELECT MAX(CAST(SUBSTRING(id, ?) AS UNSIGNED)) AS mx FROM members WHERE id LIKE ? FOR UPDATE");
        $stmt->execute([$prefixLen, $idPrefix . '%']);
        $nextNum  = ((int)($stmt->fetch()['mx'] ?? 0)) + 1;
        $memberId = $idPrefix . str_pad($nextNum, 6, '0', STR_PAD_LEFT);

        $ethiopianDate = \App\Services\AuthService::getEthiopianDateStatic();

        // ── Map all 31 JSON field keys to DB columns ──────────────────────────
        // Format: 'json_key|fallback_key' => 'db_column'
        $fieldMap = [
            'faydaId'          => 'fayda_id',
            'fullName'         => 'full_name',
            'christianName'    => 'christian_name',
            'gender'           => 'gender',
            'dobEth'           => 'dob_eth',
            'marital'          => 'marital_status',
            'clergy'           => 'clergy_rank',
            'confessor'        => 'confessor_name',
            'confessorPhone'   => 'confessor_phone',
            'phone'            => 'phone',
            'email'            => 'email',
            'city'             => 'city',
            'subcity'          => 'sub_city',
            'woreda'           => 'woreda',
            'houseNo'          => 'house_no',
            'kebele'           => 'kebele',
            'emergName'        => 'emerg_contact_name',
            'emergRel'         => 'emerg_contact_relation',
            'emergPhone'       => 'emerg_contact_phone',
            'eduLevel'         => 'education_level',
            'fieldOfStudy'     => 'field_of_study',
            'profession'       => 'profession',
            'workplace'        => 'workplace',
            'languages'        => 'languages',
            'musicSkills'      => 'music_skills',
            'artSkills'        => 'art_skills',
            'joinYear'              => 'join_year',
            'currentClass'          => 'current_class',
            'classChangeDate'       => 'class_change_date',
            'classChangeDateGc'     => 'class_change_date_gc',
            'graduationDate'        => 'graduation_date',
            'graduationDateGc'      => 'graduation_date_gc',
            'department'            => 'department',
            'departmentChangeDate'  => 'department_change_date',
            'departmentChangeDateGc'=> 'department_change_date_gc',
            'position'              => 'member_position',
        ];

        $status = trim($input['status'] ?? 'Active');
        if (!in_array($status, ['Active', 'Inactive', 'Archived', 'Deceased'])) {
            $status = 'Active';
        }

        $deceasedDateEth = trim($input['deceased_date_eth'] ?? $input['deceasedDateEth'] ?? '');
        $deceasedNotes   = trim($input['deceased_notes'] ?? $input['deceasedNotes'] ?? '');

        $data = [
            'id'              => $memberId,
            'status'          => $status,
            'registered_date' => $ethiopianDate,
            'registered_by'   => $_SESSION['user_id'] ?? 'SYSTEM',
        ];

        if ($status === 'Deceased') {
            if ($deceasedDateEth !== '') {
                $data['deceased_date_eth'] = $deceasedDateEth;
            }
            if ($deceasedNotes !== '') {
                $data['deceased_notes'] = $deceasedNotes;
            }
        }

        foreach ($fieldMap as $jsonKey => $dbCol) {
            // Also accept snake_case keys from register-member.php native form
            $snakeKey = $dbCol; // e.g. 'fayda_id'
            $val = $input[$jsonKey] ?? $input[$snakeKey] ?? null;
            if ($val !== null && trim((string)$val) !== '') {
                $data[$dbCol] = trim((string)$val);
            }
        }

        $todayGc = date('Y-m-d');
        if (!empty($data['current_class']) && empty($data['class_change_date'])) {
            $data['class_change_date'] = $ethiopianDate;
            $data['class_change_date_gc'] = $data['class_change_date_gc'] ?? $todayGc;
        }
        if (!empty($data['department']) && empty($data['department_change_date'])) {
            $data['department_change_date'] = $ethiopianDate;
            $data['department_change_date_gc'] = $data['department_change_date_gc'] ?? $todayGc;
        }
        if (!empty($data['current_class']) && isGraduatedClass($data['current_class']) && empty($data['graduation_date'])) {
            $data['graduation_date'] = $data['class_change_date'] ?? $ethiopianDate;
            $data['graduation_date_gc'] = $data['graduation_date_gc'] ?? $todayGc;
        }

        // Build INSERT
        $cols  = array_keys($data);
        $placeholders = array_fill(0, count($cols), '?');
        $db->prepare("INSERT INTO members (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")")
           ->execute(array_values($data));

        // Seed service history entry
        if (!empty($data['department'])) {
            $db->prepare("INSERT INTO service_history (member_id,department,position,start_date_eth,is_current,recorded_by) VALUES (?,?,?,?,1,?)")
               ->execute([$memberId, $data['department'], $data['member_position'] ?? 'መደበኛ', $data['department_change_date'] ?? $ethiopianDate, $_SESSION['user_id'] ?? 'SYSTEM']);
        }

        // Seed initial class history entry
        if (!empty($data['current_class'])) {
            try {
                recordClassChange(
                    $db,
                    $memberId,
                    null,
                    $data['current_class'],
                    $data['class_change_date'] ?? $ethiopianDate,
                    $data['class_change_date_gc'] ?? $todayGc,
                    'Initial registration class',
                    $_SESSION['user_id'] ?? 'SYSTEM'
                );
            } catch (\Exception $chEx) {}
        }

        $db->commit();

        // Audit log
        (new \App\Services\AuthService())->logAudit(
            'MEMBER_REGISTER',
            $_SESSION['user_id'] ?? 'SYSTEM',
            $_SESSION['user_role'] ?? 'UNKNOWN',
            "አዲስ አባል ተመዘገበ: {$fullName} ({$memberId})",
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $memberId
        );

        ResponseHelper::success([
            'id'   => $memberId,
            'name' => $fullName,
        ], 'Member registered successfully', 201);

    } catch (\Exception $e) {
        $db->rollBack();
        error_log("Member create error: " . $e->getMessage());
        ResponseHelper::error('Registration failed: ' . $e->getMessage(), 500);
    }
}

/**
 * Helper to extract Full Name from any Excel/JSON row
 */
function extractBulkFullName($row)
{
    if (!is_array($row)) return '';

    // Direct common keys
    $directKeys = [
        'fullName', 'full_name', 'Full Name', 'FULL NAME', 'ሙሉ ስም', 'ስም', 'የአባል ስም',
        'የተማሪ ስም', 'የአባሉ ስም', 'የተማሪው ስም', 'የተማሪ ሙሉ ስም', 'የአባሉ ሙሉ ስም',
        'Name', 'name', 'NAME', 'Member Name', 'Student Name', 'student_name', 'member_name'
    ];
    foreach ($directKeys as $k) {
        if (!empty($row[$k]) && trim((string)$row[$k]) !== '') {
            return trim((string)$row[$k]);
        }
    }

    // Normalized key search
    foreach ($row as $k => $v) {
        $val = trim((string)$v);
        if ($val === '') continue;
        $cleanK = mb_strtolower(trim($k), 'UTF-8');
        $cleanK = preg_replace('/[\s_\-\.\(\)]+/u', '', $cleanK);
        if (in_array($cleanK, [
            'fullname', 'name', 'membername', 'studentname', 'personname',
            'ሙሉስም', 'ስም', 'የአባልስም', 'የአባሉስም', 'የተማሪስም', 'የተማሪውስም', 'የተማሪሙሉስም', 'የአባሉሙሉስም',
            'ስምከነአያት', 'የአባልስምከነአያት', 'የተማሪስምከነአያት'
        ])) {
            return $val;
        }
    }

    // Positional / Value-based fallback: look for first text string (>= 3 chars)
    foreach ($row as $k => $v) {
        $val = trim((string)$v);
        if ($val === '') continue;
        if (is_numeric($val)) continue;
        if (preg_match('/^(\+251|09|07|\d{8,})/', $val)) continue;
        if (preg_match('/@(gmail|yahoo|hotmail|example|\w+\.)/i', $val)) continue;
        if (in_array(mb_strtolower($val), ['male', 'female', 'active', 'inactive', 'archived', 'ወንድ', 'ሴት'])) continue;
        if (mb_strlen($val, 'UTF-8') >= 3 && !preg_match('/^(wb\-|id|no|\d)/i', $val)) {
            return $val;
        }
    }

    return '';
}

/**
 * Helper to extract and normalize all optional bulk member fields
 */
function extractBulkFields($row)
{
    $mapped = [];

    $find = function($aliases) use ($row) {
        foreach ($row as $k => $v) {
            $val = trim((string)$v);
            if ($val === '') continue;
            $cleanK = mb_strtolower(trim($k), 'UTF-8');
            $cleanK = preg_replace('/[\s_\-\.\(\)]+/u', '', $cleanK);
            foreach ($aliases as $a) {
                $cleanA = mb_strtolower(trim($a), 'UTF-8');
                $cleanA = preg_replace('/[\s_\-\.\(\)]+/u', '', $cleanA);
                if ($cleanK === $cleanA || str_contains($cleanK, $cleanA) || str_contains($cleanA, $cleanK)) {
                    return $val;
                }
            }
        }
        return null;
    };

    // Christian Name
    $cn = $find(['christianName', 'christian_name', 'Christian Name', 'የክርስትና ስም', 'ክርስትና ስም', 'ክርስትና', 'Baptismal Name']);
    if ($cn) $mapped['christian_name'] = $cn;

    // Gender
    $g = $find(['gender', 'Gender', 'Sex', 'ጾታ']);
    if ($g) {
        if (stripos($g, 'fem') !== false || $g === 'ሴት' || stripos($g, 'f') === 0) {
            $mapped['gender'] = 'Female';
        } else if (stripos($g, 'mal') !== false || $g === 'ወንድ' || stripos($g, 'm') === 0) {
            $mapped['gender'] = 'Male';
        } else {
            $mapped['gender'] = $g;
        }
    }

    // Phone (only set if valid non-empty)
    $ph = $find(['phone', 'phone_number', 'Phone Number', 'Phone', 'ስልክ ቁጥር', 'ስልክ', 'ሞባይል', 'Tel', 'Mobile']);
    if ($ph) {
        $cleanPhone = preg_replace('/[^\d\+]/', '', $ph);
        if ($cleanPhone !== '') {
            $mapped['phone'] = $ph;
        }
    }

    // Current Class
    $cls = $find(['currentClass', 'current_class', 'Current Class', 'Class', 'ክፍል', 'የትምህርት ክፍል', 'የት/ክፍል', 'ደረጃ', 'Grade']);
    if ($cls) $mapped['current_class'] = $cls;

    // Department
    $dept = $find(['department', 'Department', 'የአገልግሎት ክፍል', 'ክፍለ አገልግሎት', 'ክፍለ-አገልግሎት', 'አገልግሎት ክፍል', 'Dept']);
    if ($dept) $mapped['department'] = $dept;

    // Date of Birth
    $dob = $find(['dobEth', 'dob_eth', 'Date of Birth (Ethiopian)', 'Date of Birth', 'የትውልድ ቀን', 'የትውልድ ዘመን', 'የትውልድ ዓ.ም']);
    if ($dob) $mapped['dob_eth'] = $dob;

    // Fayda ID
    $fayda = $find(['faydaId', 'fayda_id', 'Fayda ID', 'የፋይዳ ቁጥር', 'ፋይዳ']);
    if ($fayda) $mapped['fayda_id'] = $fayda;

    // Position
    $pos = $find(['position', 'member_position', 'Position', 'የአገልግሎት ደረጃ', 'ደረጃ', 'ኃላፊነት']) ?: 'መደበኛ';
    $mapped['member_position'] = $pos;

    // Clergy Rank
    $cl = $find(['clergy', 'clergy_rank', 'Clergy Rank', 'የክህነት ማዕረግ', 'ማዕረግ']);
    if ($cl) $mapped['clergy_rank'] = $cl;

    // Marital Status
    $ms = $find(['marital', 'marital_status', 'Marital Status', 'የጋብቻ ሁኔታ']);
    if ($ms) $mapped['marital_status'] = $ms;

    // Confessor
    $cf = $find(['confessor', 'confessor_name', 'Confessor Name', 'የንስሐ አባት', 'የንስሐ አባት ስም']);
    if ($cf) $mapped['confessor_name'] = $cf;

    $cfp = $find(['confessorPhone', 'confessor_phone', 'Confessor Phone', 'የንስሐ አባት ስልክ']);
    if ($cfp) $mapped['confessor_phone'] = $cfp;

    // Emergency Contact
    $emN = $find(['emergName', 'emerg_contact_name', 'Emergency Contact Name', 'Emergency Contact', 'ተጠሪ', 'የአደጋ ጊዜ ተጠሪ', 'ተጠሪ ስም']);
    if ($emN) $mapped['emerg_contact_name'] = $emN;

    $emR = $find(['emergRel', 'emerg_contact_relation', 'Relationship', 'ዝምድና']);
    if ($emR) $mapped['emerg_contact_relation'] = $emR;

    $emP = $find(['emergPhone', 'emerg_contact_phone', 'Emergency Phone', 'የተጠሪ ስልክ', 'ተጠሪ ስልክ']);
    if ($emP) $mapped['emerg_contact_phone'] = $emP;

    // City, Sub-city, Woreda, Kebele, House No
    $city = $find(['city', 'City', 'ከተማ']);
    if ($city) $mapped['city'] = $city;

    $sc = $find(['subcity', 'sub_city', 'Sub-city', 'Sub city', 'ክፍለ ከተማ', 'ክ/ከተማ']);
    if ($sc) $mapped['sub_city'] = $sc;

    $w = $find(['woreda', 'Woreda', 'ወረዳ']);
    if ($w) $mapped['woreda'] = $w;

    $k = $find(['kebele', 'Kebele', 'ቀበሌ']);
    if ($k) $mapped['kebele'] = $k;

    $h = $find(['houseNo', 'house_no', 'House No', 'የቤት ቁጥር']);
    if ($h) $mapped['house_no'] = $h;

    // Education & Profession
    $el = $find(['eduLevel', 'education_level', 'Education Level', 'የትምህርት ደረጃ']);
    if ($el) $mapped['education_level'] = $el;

    $fs = $find(['fieldOfStudy', 'field_of_study', 'Field of Study', 'የትምህርት መስክ']);
    if ($fs) $mapped['field_of_study'] = $fs;

    $pr = $find(['profession', 'Profession', 'ሙያ']);
    if ($pr) $mapped['profession'] = $pr;

    $wp = $find(['workplace', 'Workplace', 'የመሥሪያ ቤት ስም', 'መሥሪያ ቤት']);
    if ($wp) $mapped['workplace'] = $wp;

    return $mapped;
}

/**
 * Bulk Import Members from Excel / JSON
 * Accepts any number of members (e.g. 200+).
 * Requires only fullName; all other fields are optional.
 * Automatically generates atomic member IDs (WB-000001, etc.).
 */
function handleBulkImportMembers($input)
{
    $db = Database::getInstance()->getConnection();
    $rows = $input['members'] ?? $input['rows'] ?? [];

    if (!is_array($rows) || empty($rows)) {
        ResponseHelper::error('ምንም የተማሪዎች መረጃ አልተላከም (No member records provided)', 400);
    }

    // Dynamically retrieve existing table columns to guarantee zero SQL column mismatch errors
    $colStmt = $db->query("SHOW COLUMNS FROM members");
    $existingCols = $colStmt->fetchAll(\PDO::FETCH_COLUMN, 0);
    $existingColsSet = array_flip($existingCols);

    $db->beginTransaction();
    try {
        $prefixStmt = $db->query("SELECT id_prefix FROM system_settings LIMIT 1");
        $idPrefix = $prefixStmt->fetchColumn() ?: 'WB-';
        $prefixLen = strlen($idPrefix) + 1;

        $stmtMax = $db->prepare("SELECT MAX(CAST(SUBSTRING(id, ?) AS UNSIGNED)) AS mx FROM members WHERE id LIKE ? FOR UPDATE");
        $stmtMax->execute([$prefixLen, $idPrefix . '%']);
        $nextNum = (int)($stmtMax->fetch()['mx'] ?? 0);

        $ethiopianDate = \App\Services\AuthService::getEthiopianDateStatic();
        $imported = [];
        $skipped = [];

        // Duplicate prevention prepared statements & tracking sets
        $chkDbName = $db->prepare("SELECT id, full_name FROM members WHERE LOWER(TRIM(full_name)) = ? LIMIT 1");
        $chkDbPhone = $db->prepare("SELECT id, full_name, phone FROM members WHERE phone = ? OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ? LIMIT 1");
        $seenNamesInBatch = [];
        $seenPhonesInBatch = [];

        foreach ($rows as $idx => $row) {
            $fullName = extractBulkFullName($row);
            if (!$fullName) {
                $skipped[] = ['row' => $idx + 1, 'reason' => 'ስም አልተገኘም (Missing full name)'];
                continue;
            }

            $normName = \App\Services\MemberDeduplicationService::normalizeName($fullName);

            // 1. Check duplicate within the uploaded batch itself
            if (isset($seenNamesInBatch[$normName])) {
                $skipped[] = [
                    'row'    => $idx + 1,
                    'name'   => $fullName,
                    'reason' => 'በዚሁ ፋይል ውስጥ የተደገመ ስም ነው (Duplicate name inside import file)'
                ];
                continue;
            }

            // 2. Check duplicate against existing database members (1 member only rule)
            $chkDbName->execute([$normName]);
            $existingMember = $chkDbName->fetch(\PDO::FETCH_ASSOC);
            if ($existingMember) {
                $skipped[] = [
                    'row'    => $idx + 1,
                    'name'   => $fullName,
                    'reason' => "አስቀድሞ በመለያ ቁጥር {$existingMember['id']} ተመዝግቧል (Already registered)"
                ];
                continue;
            }

            // Extract all mapped fields
            $extracted = extractBulkFields($row);

            // 3. Check phone duplication
            if (!empty($extracted['phone'])) {
                $rawPhone = trim((string)$extracted['phone']);
                $normPhone = \App\Services\MemberDeduplicationService::normalizePhone($rawPhone);
                if ($normPhone !== '' && strlen($normPhone) >= 9) {
                    if (isset($seenPhonesInBatch[$normPhone])) {
                        $skipped[] = [
                            'row'    => $idx + 1,
                            'name'   => $fullName,
                            'reason' => "ስልክ ቁጥር ({$rawPhone}) በዚሁ ፋይል ውስጥ ተደግሟል (Duplicate phone inside import file)"
                        ];
                        continue;
                    }
                    $chkDbPhone->execute([$rawPhone, "%$normPhone"]);
                    $existPhone = $chkDbPhone->fetch(\PDO::FETCH_ASSOC);
                    if ($existPhone) {
                        $skipped[] = [
                            'row'    => $idx + 1,
                            'name'   => $fullName,
                            'reason' => "ስልክ ቁጥር አስቀድሞ ለ '{$existPhone['full_name']}' ({$existPhone['id']}) ተመዝግቧል (Phone already registered)"
                        ];
                        continue;
                    }
                    $seenPhonesInBatch[$normPhone] = true;
                }
            }

            $seenNamesInBatch[$normName] = true;

            $nextNum++;
            $memberId = $idPrefix . str_pad($nextNum, 6, '0', STR_PAD_LEFT);

            $data = [
                'id'              => $memberId,
                'full_name'       => $fullName,
                'status'          => 'Active',
                'registered_date' => $ethiopianDate,
                'registered_by'   => $_SESSION['user_id'] ?? 'SYSTEM',
            ];

            foreach ($extracted as $col => $val) {
                if (isset($existingColsSet[$col])) {
                    $data[$col] = $val;
                }
            }

            // Fallback default gender if still missing
            if (empty($data['gender']) && isset($existingColsSet['gender'])) {
                $data['gender'] = 'Male';
            }

            try {
                // Filter to only columns that actually exist in members table
                $finalData = [];
                foreach ($data as $col => $val) {
                    if (isset($existingColsSet[$col])) {
                        $finalData[$col] = $val;
                    }
                }

                $cols = array_keys($finalData);
                $placeholders = array_fill(0, count($cols), '?');
                $sql = "INSERT INTO members (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
                $insertStmt = $db->prepare($sql);
                $insertStmt->execute(array_values($finalData));

                // Service history
                if (!empty($finalData['department'])) {
                    try {
                        $db->prepare("INSERT INTO service_history (member_id,department,position,start_date_eth,is_current,recorded_by) VALUES (?,?,?,?,1,?)")
                           ->execute([$memberId, $finalData['department'], $finalData['member_position'] ?? 'መደበኛ', $ethiopianDate, $_SESSION['user_id'] ?? 'SYSTEM']);
                    } catch (\Exception $shEx) {
                        // Optional service history table
                    }
                }

                $imported[] = [
                    'id'    => $memberId,
                    'name'  => $fullName,
                    'phone' => $finalData['phone'] ?? '',
                    'class' => $finalData['current_class'] ?? ''
                ];

            } catch (\PDOException $ex) {
                // If it fails due to duplicate phone or email, retry without phone
                if (str_contains($ex->getMessage(), 'Duplicate entry') && isset($finalData['phone'])) {
                    unset($finalData['phone']);
                    try {
                        $cols = array_keys($finalData);
                        $placeholders = array_fill(0, count($cols), '?');
                        $sql = "INSERT INTO members (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
                        $insertStmt = $db->prepare($sql);
                        $insertStmt->execute(array_values($finalData));

                        $imported[] = [
                            'id'    => $memberId,
                            'name'  => $fullName,
                            'phone' => '',
                            'class' => $finalData['current_class'] ?? ''
                        ];
                        continue;
                    } catch (\PDOException $ex2) {
                        $skipped[] = ['row' => $idx + 1, 'name' => $fullName, 'reason' => $ex2->getMessage()];
                        continue;
                    }
                }

                $skipped[] = ['row' => $idx + 1, 'name' => $fullName, 'reason' => $ex->getMessage()];
            }
        }

        $db->commit();

        (new \App\Services\AuthService())->logAudit(
            'BULK_MEMBER_IMPORT',
            $_SESSION['user_id'] ?? 'SYSTEM',
            $_SESSION['user_role'] ?? 'UNKNOWN',
            "በጅምላ የተመዘገቡ አባላት: " . count($imported) . " አባላት",
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        );

        ResponseHelper::success([
            'imported_count' => count($imported),
            'skipped_count'  => count($skipped),
            'imported'       => array_slice($imported, 0, 50),
            'skipped'        => $skipped
        ], 'Members imported successfully', 201);

    } catch (\Exception $e) {
        $db->rollBack();
        error_log("Bulk member import error: " . $e->getMessage());
        ResponseHelper::error('Bulk import failed: ' . $e->getMessage(), 500);
    }
}

/**
 * PUT requests
 */
function handlePut($action, $id)
{
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    switch ($action) {
        case 'update':
            handleUpdateMember($id, $input);
            break;
        
        case 'change-status':
            handleChangeStatus($id, $input);
            break;

        case 'mark-deceased':
            $input['status'] = 'Deceased';
            handleChangeStatus($id, $input);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Update member — maps all 31 field keys (camelCase and snake_case)
 */
function handleUpdateMember($id, $input)
{
    if (!$id) {
        ResponseHelper::error('Member ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();

    // Verify member exists and fetch current state for progression/history tracking
    $stmt = $db->prepare('SELECT id, current_class, department, member_position, graduation_date, class_change_date, department_change_date FROM members WHERE id=?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch(\PDO::FETCH_ASSOC);
    if (!$existing) ResponseHelper::notFound('Member not found');

    // Complete field map (camelCase & snake_case → db_column)
    $fieldMap = [
        'fullName'               => 'full_name',
        'full_name'              => 'full_name',
        'christianName'          => 'christian_name',
        'christian_name'         => 'christian_name',
        'gender'                 => 'gender',
        'dobEth'                 => 'dob_eth',
        'dob_eth'                => 'dob_eth',
        'dobGregorian'           => 'dob_gregorian',
        'dob_gregorian'          => 'dob_gregorian',
        'faydaId'                => 'fayda_id',
        'fayda_id'               => 'fayda_id',
        'marital'                => 'marital_status',
        'marital_status'         => 'marital_status',
        'clergy'                 => 'clergy_rank',
        'clergy_rank'            => 'clergy_rank',
        'bloodType'              => 'blood_type',
        'blood_type'             => 'blood_type',
        'confessor'              => 'confessor_name',
        'confessor_name'         => 'confessor_name',
        'confession_father'      => 'confessor_name',
        'confessorPhone'         => 'confessor_phone',
        'confessor_phone'        => 'confessor_phone',
        'phone'                  => 'phone',
        'email'                  => 'email',
        'city'                   => 'city',
        'subcity'                => 'sub_city',
        'sub_city'               => 'sub_city',
        'woreda'                 => 'woreda',
        'kebele'                 => 'kebele',
        'houseNo'                => 'house_no',
        'house_no'               => 'house_no',
        'emergName'              => 'emerg_contact_name',
        'emerg_contact_name'     => 'emerg_contact_name',
        'emergRel'               => 'emerg_contact_relation',
        'emerg_contact_relation' => 'emerg_contact_relation',
        'emergPhone'             => 'emerg_contact_phone',
        'emerg_contact_phone'    => 'emerg_contact_phone',
        'eduLevel'               => 'education_level',
        'education_level'        => 'education_level',
        'fieldOfStudy'           => 'field_of_study',
        'field_of_study'         => 'field_of_study',
        'profession'             => 'profession',
        'workplace'              => 'workplace',
        'languages'              => 'languages',
        'musicSkills'            => 'music_skills',
        'music_skills'           => 'music_skills',
        'artSkills'              => 'art_skills',
        'art_skills'             => 'art_skills',
        'joinYear'               => 'join_year',
        'join_year'              => 'join_year',
        'currentClass'           => 'current_class',
        'current_class'          => 'current_class',
        'classChangeDate'        => 'class_change_date',
        'class_change_date'      => 'class_change_date',
        'classChangeDateGc'      => 'class_change_date_gc',
        'class_change_date_gc'   => 'class_change_date_gc',
        'graduationDate'         => 'graduation_date',
        'graduation_date'        => 'graduation_date',
        'graduationDateGc'       => 'graduation_date_gc',
        'graduation_date_gc'     => 'graduation_date_gc',
        'department'             => 'department',
        'departmentChangeDate'   => 'department_change_date',
        'department_change_date' => 'department_change_date',
        'departmentChangeDateGc' => 'department_change_date_gc',
        'department_change_date_gc' => 'department_change_date_gc',
        'position'               => 'member_position',
        'member_position'        => 'member_position',
        'status'                 => 'status',
        'deceasedDateEth'        => 'deceased_date_eth',
        'deceased_date_eth'      => 'deceased_date_eth',
        'deceasedDateGc'         => 'deceased_date_gc',
        'deceased_date_gc'       => 'deceased_date_gc',
        'deceasedNotes'          => 'deceased_notes',
        'deceased_notes'         => 'deceased_notes',
        'physical_card_issued'   => 'physical_card_issued',
        'physical_card_serial'   => 'physical_card_serial',
    ];

    $nullableCols = [
        'dob_gregorian', 'join_year', 'deceased_date_gc',
        'class_change_date_gc', 'graduation_date_gc', 'department_change_date_gc',
        'class_change_date', 'graduation_date', 'department_change_date'
    ];

    $sets     = [];
    $params   = [];
    $seenCols = [];
    $updatedValues = [];

    foreach ($fieldMap as $key => $col) {
        if (array_key_exists($key, $input) && !isset($seenCols[$col])) {
            $val = $input[$key] === null ? '' : trim((string)$input[$key]);
            if ($val === '' && in_array($col, $nullableCols, true)) {
                $val = null;
            }
            $sets[]   = "{$col} = ?";
            $params[] = $val;
            $seenCols[$col] = true;
            $updatedValues[$col] = $val;
        }
    }

    if (empty($sets)) {
        ResponseHelper::error('No fields to update', 400);
    }

    $ethDateNow = \App\Services\AuthService::getEthiopianDateStatic();
    $gcDateNow  = date('Y-m-d');
    $actorId    = $_SESSION['user_id'] ?? 'SYSTEM';

    // Handle automatic class upgrade history & dates if current_class changed
    $newClass = $updatedValues['current_class'] ?? null;
    $classChanged = ($newClass !== null && $newClass !== '' && $newClass !== ($existing['current_class'] ?? ''));
    if ($classChanged) {
        if (empty($updatedValues['class_change_date'])) {
            $sets[]   = 'class_change_date = ?';
            $params[] = $ethDateNow;
            $updatedValues['class_change_date'] = $ethDateNow;
        }
        if (empty($updatedValues['class_change_date_gc'])) {
            $sets[]   = 'class_change_date_gc = ?';
            $params[] = $gcDateNow;
            $updatedValues['class_change_date_gc'] = $gcDateNow;
        }
        if (isGraduatedClass($newClass) && empty($updatedValues['graduation_date']) && empty($existing['graduation_date'])) {
            $sets[]   = 'graduation_date = ?';
            $params[] = $updatedValues['class_change_date'];
            $sets[]   = 'graduation_date_gc = ?';
            $params[] = $updatedValues['class_change_date_gc'];
        }
    }

    // Handle automatic 3-year department change history & dates if department changed
    $newDept = $updatedValues['department'] ?? null;
    $deptChanged = ($newDept !== null && $newDept !== '' && $newDept !== ($existing['department'] ?? ''));
    if ($deptChanged) {
        if (empty($updatedValues['department_change_date'])) {
            $sets[]   = 'department_change_date = ?';
            $params[] = $ethDateNow;
            $updatedValues['department_change_date'] = $ethDateNow;
        }
        if (empty($updatedValues['department_change_date_gc'])) {
            $sets[]   = 'department_change_date_gc = ?';
            $params[] = $gcDateNow;
            $updatedValues['department_change_date_gc'] = $gcDateNow;
        }
    }

    $sets[]   = 'updated_at = NOW()';
    $params[] = $id;

    $db->prepare('UPDATE members SET ' . implode(', ', $sets) . ' WHERE id=?')
       ->execute($params);

    if ($classChanged) {
        try {
            recordClassChange(
                $db,
                $id,
                $existing['current_class'] ?? null,
                $newClass,
                $updatedValues['class_change_date'] ?? $ethDateNow,
                $updatedValues['class_change_date_gc'] ?? $gcDateNow,
                'Updated from member profile',
                $actorId
            );
        } catch (\Exception $chEx) {}
    }

    if ($deptChanged) {
        try {
            $pos = $updatedValues['member_position'] ?? $existing['member_position'] ?? 'መደበኛ';
            recordDepartmentChange(
                $db,
                $id,
                $newDept,
                $pos,
                $updatedValues['department_change_date'] ?? $ethDateNow,
                'Department changed / updated from member profile',
                $actorId
            );
        } catch (\Exception $shEx) {}
    }

    // Audit
    (new \App\Services\AuthService())->logAudit(
        'MEMBER_EDIT', $actorId, $_SESSION['user_role'] ?? 'UNKNOWN',
        "Member updated: {$id}", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $id
    );

    ResponseHelper::success(null, 'Member updated successfully', 200);
}

/**
 * Change member status
 */
function handleChangeStatus($id, $input)
{
    if (!$id) {
        ResponseHelper::error('Member ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();
    $newStatus = $input['status'] ?? null;

    if (!in_array($newStatus, ['Active', 'Inactive', 'Archived', 'Deceased'])) {
        ResponseHelper::error('Invalid status', 400);
    }

    $stmtCheck = $db->prepare("SELECT id, full_name, status FROM members WHERE id = ?");
    $stmtCheck->execute([$id]);
    $existingMember = $stmtCheck->fetch(\PDO::FETCH_ASSOC);
    if (!$existingMember) {
        ResponseHelper::notFound('Member not found');
    }

    $decEth   = !empty($input['deceased_date_eth']) ? trim($input['deceased_date_eth']) : null;
    $decGc    = !empty($input['deceased_date_gc']) ? trim($input['deceased_date_gc']) : null;
    $decNotes = !empty($input['deceased_notes']) ? trim($input['deceased_notes']) : null;

    if ($newStatus === 'Deceased') {
        $sql = "UPDATE members SET status = ?, deceased_date_eth = ?, deceased_date_gc = ?, deceased_notes = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$newStatus, $decEth, $decGc, $decNotes, $id]);
    } else {
        $sql = "UPDATE members SET status = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$newStatus, $id]);
    }

    try {
        $actorId = $_SESSION['user_id'] ?? 'SYSTEM';
        $actionCode = ($newStatus === 'Deceased') ? 'MEMBER_DECEASED' : 'MEMBER_STATUS_CHANGE';
        $detail = ($newStatus === 'Deceased')
            ? "Deceased record saved for {$existingMember['full_name']} ({$id})" . ($decEth ? " [{$decEth}]" : '')
            : "Status changed for {$existingMember['full_name']} ({$id}): {$existingMember['status']} -> {$newStatus}";
        (new \App\Services\AuthService())->logAudit(
            $actionCode,
            $actorId,
            $_SESSION['user_role'] ?? 'UNKNOWN',
            $detail,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $id
        );
    } catch (\Exception $e) {}

    ResponseHelper::success(null, "Member status changed to $newStatus", 200);
}

/**
 * DELETE requests
 */
function handleDelete($action, $id)
{
    if (!$id) {
        ResponseHelper::error('Member ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'archive':
            handleArchiveMember($db, $id);
            break;
        
        default:
            ResponseHelper::notFound("Action not found: $action");
    }
}

/**
 * Archive member (soft delete) — sets status to Archived and logs audit
 */
function handleArchiveMember($db, $id)
{
    // Check member exists
    $stmt = $db->prepare('SELECT id, full_name FROM members WHERE id=?');
    $stmt->execute([$id]);
    $member = $stmt->fetch();
    if (!$member) ResponseHelper::notFound('Member not found');

    $db->prepare("UPDATE members SET status='Archived', updated_at=NOW() WHERE id=?")
       ->execute([$id]);

    (new \App\Services\AuthService())->logAudit(
        'MEMBER_ARCHIVE', $_SESSION['user_id'] ?? 'SYSTEM', $_SESSION['user_role'] ?? 'UNKNOWN',
        "Member archived: {$member['full_name']} ({$id})", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $id
    );

    ResponseHelper::success(null, 'Member archived successfully', 200);
}

/**
 * Get current Ethiopian date — delegates to AuthService
 */
function getEthiopianDate(): string
{
    return \App\Services\AuthService::getEthiopianDateStatic();
}

/**
 * Check if a member already exists (real-time duplicate check for UI)
 * Enforces "1 member only register one only"
 */
function handleCheckDuplicate($db)
{
    $name = trim($_GET['name'] ?? $_GET['fullName'] ?? $_GET['full_name'] ?? '');
    $phone = trim($_GET['phone'] ?? '');
    $fayda = trim($_GET['faydaId'] ?? $_GET['fayda_id'] ?? '');
    $excludeId = trim($_GET['exclude_id'] ?? $_GET['id'] ?? '');

    $service = new \App\Services\MemberDeduplicationService();
    $dupe = $service->checkDuplicate($name, $phone, $fayda ?: null, $excludeId ?: null);

    if ($dupe) {
        ResponseHelper::success([
            'is_duplicate' => true,
            'match'        => $dupe
        ], 'Duplicate member detected', 200);
    } else {
        ResponseHelper::success([
            'is_duplicate' => false
        ], 'No duplicate found', 200);
    }
}

/**
 * Get all current duplicates in the system (for admin inspection)
 */
function handleGetDuplicates()
{
    $service = new \App\Services\MemberDeduplicationService();
    $dupes = $service->findDuplicates();
    ResponseHelper::success($dupes, 'Duplicates retrieved', 200);
}

/**
 * Remove duplicate member records (admin action)
 */
function handleRemoveDuplicates()
{
    $user = \App\Middleware\Auth::requireLogin();
    if (($user['user_role'] ?? '') !== 'ADMIN') {
        ResponseHelper::error('Permission denied: Only administrators can clean duplicate records', 403);
    }

    $service = new \App\Services\MemberDeduplicationService();
    $res = $service->removeDuplicates($user['user_id'] ?? 'ADMIN');
    ResponseHelper::success($res, $res['message'], 200);
}

/**
 * Check if a class label represents graduation
 */
function isGraduatedClass(?string $cls): bool
{
    if (!$cls) return false;
    $c = mb_strtolower(trim($cls), 'UTF-8');
    return str_contains($c, 'ያጠናቀቀ')
        || str_contains($c, 'ያጠናቀቁ')
        || str_contains($c, 'ተመራቂ')
        || str_contains($c, 'graduat')
        || str_contains($c, 'ጨረሱ');
}

/**
 * Determine the next annual class level
 */
function getNextClassLevel(?string $currentClass): ?string
{
    if (!$currentClass) return '1ኛ ክፍል';
    $c = trim($currentClass);

    if (isGraduatedClass($c)) {
        return $c;
    }

    // Handle 1ኛ..12ኛ ክፍል (or 2ተኛ.. etc.)
    if (preg_match('/(\d+)/', $c, $m)) {
        $num = (int)$m[1];
        if ($num >= 1 && $num < 12) {
            return ($num + 1) . 'ኛ ክፍል';
        }
        if ($num >= 12) {
            return '12ተኛ ክፍል ያጠናቀቀ/ች';
        }
    }

    // Handle 1st..4th year Amharic
    $yearMap = [
        'አንደኛ ዓመት' => 'ሁለተኛ ዓመት',
        'ሁለተኛ ዓመት' => 'ሦስተኛ ዓመት',
        'ሦስተኛ ዓመት' => 'አራተኛ ዓመት',
        'አራተኛ ዓመት' => 'ተመራቂ (Graduate)',
    ];
    if (isset($yearMap[$c])) {
        return $yearMap[$c];
    }

    return null;
}

/**
 * Insert a class progression record into class_history
 */
function recordClassChange(\PDO $db, string $memberId, ?string $fromClass, string $toClass, string $dateEth, ?string $dateGc = null, ?string $notes = null, ?string $actorId = null): void
{
    $academicYear = null;
    if (preg_match('/(20\d{2})/', $dateEth, $m)) {
        $academicYear = $m[1] . ' ዓ.ም';
    }
    $stmt = $db->prepare("INSERT INTO class_history (member_id, from_class, to_class, academic_year_eth, change_date_eth, change_date_gc, notes, recorded_by) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$memberId, $fromClass, $toClass, $academicYear, $dateEth, $dateGc ?: null, $notes, $actorId]);
}

/**
 * Close previous active service_history and open a new one on department change
 */
function recordDepartmentChange(\PDO $db, string $memberId, string $newDept, string $position, string $dateEth, ?string $notes = null, ?string $actorId = null): void
{
    $db->prepare("UPDATE service_history SET is_current = 0, end_date_eth = COALESCE(NULLIF(end_date_eth, ''), ?) WHERE member_id = ? AND is_current = 1")
       ->execute([$dateEth, $memberId]);

    $db->prepare("INSERT INTO service_history (member_id, department, position, start_date_eth, end_date_eth, notes, is_current, recorded_by) VALUES (?,?,?,?,NULL,?,1,?)")
       ->execute([$memberId, $newDept, $position ?: 'መደበኛ', $dateEth, $notes, $actorId]);
}

/**
 * Annual class upgrade endpoint
 * POST ?action=upgrade-class&id=...
 */
function handleUpgradeClass($id, $input)
{
    if (!$id) {
        ResponseHelper::error('Member ID is required', 400);
    }

    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT id, full_name, current_class, graduation_date FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch(\PDO::FETCH_ASSOC);
    if (!$member) {
        ResponseHelper::notFound('Member not found');
    }

    $nextClass = trim($input['next_class'] ?? $input['current_class'] ?? '');
    if ($nextClass === '') {
        $nextClass = getNextClassLevel($member['current_class'] ?? null) ?? '';
    }
    if ($nextClass === '') {
        ResponseHelper::error('Next class level is required', 400);
    }

    $ethDateNow = \App\Services\AuthService::getEthiopianDateStatic();
    $changeDateEth = trim($input['class_change_date'] ?? '') ?: $ethDateNow;
    $changeDateGc  = trim($input['class_change_date_gc'] ?? '') ?: date('Y-m-d');
    $gradDateEth   = trim($input['graduation_date'] ?? '');
    $gradDateGc    = trim($input['graduation_date_gc'] ?? '') ?: null;
    $notes         = trim($input['notes'] ?? '') ?: 'Annual class upgrade';
    $actorId       = $_SESSION['user_id'] ?? 'SYSTEM';

    if (isGraduatedClass($nextClass) && $gradDateEth === '') {
        $gradDateEth = $changeDateEth;
        $gradDateGc  = $gradDateGc ?: $changeDateGc;
    }

    $db->beginTransaction();
    try {
        if ($gradDateEth !== '') {
            $db->prepare("UPDATE members SET current_class = ?, class_change_date = ?, class_change_date_gc = ?, graduation_date = ?, graduation_date_gc = ?, updated_at = NOW() WHERE id = ?")
               ->execute([$nextClass, $changeDateEth, $changeDateGc, $gradDateEth, $gradDateGc, $id]);
        } else {
            $db->prepare("UPDATE members SET current_class = ?, class_change_date = ?, class_change_date_gc = ?, updated_at = NOW() WHERE id = ?")
               ->execute([$nextClass, $changeDateEth, $changeDateGc, $id]);
        }

        recordClassChange($db, $id, $member['current_class'] ?? null, $nextClass, $changeDateEth, $changeDateGc, $notes, $actorId);
        $db->commit();

        (new \App\Services\AuthService())->logAudit(
            'MEMBER_CLASS_UPGRADE',
            $actorId,
            $_SESSION['user_role'] ?? 'UNKNOWN',
            "Class upgraded for {$member['full_name']} ({$id}): " . ($member['current_class'] ?: 'None') . " -> {$nextClass} ({$changeDateEth})",
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $id
        );

        ResponseHelper::success([
            'id'                => $id,
            'current_class'     => $nextClass,
            'class_change_date' => $changeDateEth,
            'graduation_date'   => $gradDateEth ?: ($member['graduation_date'] ?? null),
        ], 'Class upgraded successfully', 200);
    } catch (\Exception $e) {
        $db->rollBack();
        ResponseHelper::error('Failed to upgrade class: ' . $e->getMessage(), 500);
    }
}

/**
 * 3-Year Department rotation / change endpoint
 * POST ?action=change-department&id=...
 */
function handleChangeDepartment($id, $input)
{
    if (!$id) {
        ResponseHelper::error('Member ID is required', 400);
    }

    $newDept = trim($input['department'] ?? '');
    if ($newDept === '') {
        ResponseHelper::error('New department is required', 400);
    }

    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT id, full_name, department, member_position FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch(\PDO::FETCH_ASSOC);
    if (!$member) {
        ResponseHelper::notFound('Member not found');
    }

    $ethDateNow = \App\Services\AuthService::getEthiopianDateStatic();
    $changeDateEth = trim($input['department_change_date'] ?? '') ?: $ethDateNow;
    $changeDateGc  = trim($input['department_change_date_gc'] ?? '') ?: date('Y-m-d');
    $position      = trim($input['member_position'] ?? '') ?: ($member['member_position'] ?? 'መደበኛ');
    $notes         = trim($input['notes'] ?? '') ?: '3-year department rotation / transfer';
    $actorId       = $_SESSION['user_id'] ?? 'SYSTEM';

    $db->beginTransaction();
    try {
        $db->prepare("UPDATE members SET department = ?, department_change_date = ?, department_change_date_gc = ?, member_position = ?, updated_at = NOW() WHERE id = ?")
           ->execute([$newDept, $changeDateEth, $changeDateGc, $position, $id]);

        recordDepartmentChange($db, $id, $newDept, $position, $changeDateEth, $notes, $actorId);
        $db->commit();

        (new \App\Services\AuthService())->logAudit(
            'MEMBER_DEPARTMENT_CHANGE',
            $actorId,
            $_SESSION['user_role'] ?? 'UNKNOWN',
            "Department changed for {$member['full_name']} ({$id}): " . ($member['department'] ?: 'None') . " -> {$newDept} ({$changeDateEth})",
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $id
        );

        ResponseHelper::success([
            'id'                     => $id,
            'department'             => $newDept,
            'department_change_date' => $changeDateEth,
        ], 'Department changed successfully', 200);
    } catch (\Exception $e) {
        $db->rollBack();
        ResponseHelper::error('Failed to change department: ' . $e->getMessage(), 500);
    }
}

/**
 * Bulk delete selected members or all members (Admin only)
 * POST ?action=bulk-delete
 */
function handleBulkDeleteMembers($input)
{
    if (($_SESSION['user_role'] ?? '') !== 'ADMIN') {
        ResponseHelper::error('Admin access required to delete members', 403);
    }

    $deleteAll = !empty($input['delete_all']);
    $ids = $input['ids'] ?? [];
    if (!is_array($ids)) $ids = [];
    $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));

    if (!$deleteAll && empty($ids)) {
        ResponseHelper::error('No members selected for deletion', 400);
    }

    $db = Database::getInstance()->getConnection();
    $childTables = [
        'service_history',
        'class_history',
        'attendance_records',
        'absence_alerts',
        'attendance_summary',
        'leave_requests',
        'member_custom_field_values',
        'member_documents',
        'member_id_cards',
        'sensitive_change_requests',
    ];

    $db->beginTransaction();
    try {
        if ($deleteAll) {
            foreach ($childTables as $tbl) {
                try { $db->exec("DELETE FROM `{$tbl}`"); } catch (\Exception $e) {}
            }
            $deletedCount = $db->exec("DELETE FROM members");
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            foreach ($childTables as $tbl) {
                try {
                    $db->prepare("DELETE FROM `{$tbl}` WHERE member_id IN ({$placeholders})")->execute($ids);
                } catch (\Exception $e) {}
            }
            $stmt = $db->prepare("DELETE FROM members WHERE id IN ({$placeholders})");
            $stmt->execute($ids);
            $deletedCount = $stmt->rowCount();
        }

        $db->commit();

        $actorId = $_SESSION['user_id'] ?? 'SYSTEM';
        (new \App\Services\AuthService())->logAudit(
            'BULK_MEMBER_DELETE',
            $actorId,
            $_SESSION['user_role'] ?? 'UNKNOWN',
            $deleteAll ? "Deleted ALL members ({$deletedCount} records)" : "Bulk deleted {$deletedCount} selected members",
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            null
        );

        ResponseHelper::success(['deleted_count' => (int)$deletedCount], "Deleted {$deletedCount} member(s)", 200);
    } catch (\Exception $e) {
        $db->rollBack();
        ResponseHelper::error('Bulk delete failed: ' . $e->getMessage(), 500);
    }
}
