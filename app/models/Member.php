<?php
/**
 * Wuludebrihan Sunday School Management System
 * Member Model
 * 
 * Handles member business logic and database operations
 */

namespace App\Models;

use App\Config\Database;

class Member
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all members with optional filters
     */
    public function getAll($filters = [], $page = 1, $perPage = 20)
    {
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT * FROM members WHERE 1=1";
        $params = [];

        // Apply filters
        if (isset($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }

        if (isset($filters['department'])) {
            $sql .= " AND department = ?";
            $params[] = $filters['department'];
        }

        if (isset($filters['class'])) {
            $sql .= " AND current_class = ?";
            $params[] = $filters['class'];
        }

        if (isset($filters['gender'])) {
            $sql .= " AND gender = ?";
            $params[] = $filters['gender'];
        }

        // Count total
        $countSql = str_replace('SELECT *', 'SELECT COUNT(*) as count', $sql);
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = $stmt->fetch()['count'];

        // Get paginated results
        $sql .= " ORDER BY registered_date DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'members' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Search members
     */
    public function search($query, $limit = 50)
    {
        $search = "%$query%";
        
        $sql = "SELECT * FROM members 
                WHERE (full_name LIKE ? OR phone LIKE ? OR id LIKE ? OR email LIKE ?) 
                AND status != 'Archived'
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$search, $search, $search, $search, $limit]);
        
        return $stmt->fetchAll();
    }

    /**
     * Get member by ID
     */
    public function getById($id)
    {
        $sql = "SELECT * FROM members WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Create member
     */
    public function create($data)
    {
        // Enforce 1 member only rule (duplicate prevention)
        if (!empty($data['full_name']) && $this->nameExists($data['full_name'])) {
            throw new \InvalidArgumentException("አባል '{$data['full_name']}' አስቀድሞ ተመዝግቧል (Member is already registered; each member can only register once)");
        }
        if (!empty($data['phone']) && $this->phoneExists($data['phone'])) {
            throw new \InvalidArgumentException("ስልክ '{$data['phone']}' አስቀድሞ ተመዝግቧል (Phone number is already registered)");
        }
        if (!empty($data['fayda_id']) && $this->faydaExists($data['fayda_id'])) {
            throw new \InvalidArgumentException("የፋይዳ ቁጥር አስቀድሞ ተመዝግቧል (Fayda ID is already registered)");
        }

        // Generate member ID
        $sql = "SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) as maxId FROM members WHERE id LIKE 'WB-%'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        $nextNum = ($result['maxId'] ?? 0) + 1;
        $memberId = 'WB-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);

        $data['id'] = $memberId;
        $data['status'] = $data['status'] ?? 'Active';
        $data['created_at'] = date('Y-m-d H:i:s');

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = "INSERT INTO members (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));

        return $memberId;
    }

    /**
     * Update member
     */
    public function update($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $updates = [];
        $params = [];

        foreach ($data as $key => $value) {
            $updates[] = "$key = ?";
            $params[] = $value;
        }

        $params[] = $id;

        $sql = "UPDATE members SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Archive member (soft delete)
     */
    public function archive($id)
    {
        $sql = "UPDATE members SET status = 'Archived', updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }

    /**
     * Get members by department
     */
    public function getByDepartment($department)
    {
        $sql = "SELECT * FROM members WHERE department = ? AND status = 'Active' ORDER BY full_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$department]);
        return $stmt->fetchAll();
    }

    /**
     * Get members by class
     */
    public function getByClass($class)
    {
        $sql = "SELECT * FROM members WHERE current_class = ? AND status = 'Active' ORDER BY full_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$class]);
        return $stmt->fetchAll();
    }

    /**
     * Get statistics
     */
    public function getStatistics()
    {
        $stats = [];

        // Total members
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM members");
        $stmt->execute();
        $stats['total'] = $stmt->fetch()['count'];

        // By status
        $stmt = $this->db->prepare("SELECT status, COUNT(*) as count FROM members GROUP BY status");
        $stmt->execute();
        $stats['by_status'] = [];
        foreach ($stmt->fetchAll() as $row) {
            $stats['by_status'][$row['status']] = $row['count'];
        }

        // By gender
        $stmt = $this->db->prepare("SELECT gender, COUNT(*) as count FROM members WHERE status = 'Active' GROUP BY gender");
        $stmt->execute();
        $stats['by_gender'] = [];
        foreach ($stmt->fetchAll() as $row) {
            $stats['by_gender'][$row['gender']] = $row['count'];
        }

        // By department
        $stmt = $this->db->prepare("SELECT department, COUNT(*) as count FROM members WHERE status = 'Active' GROUP BY department ORDER BY count DESC");
        $stmt->execute();
        $stats['by_department'] = [];
        foreach ($stmt->fetchAll() as $row) {
            $stats['by_department'][$row['department']] = $row['count'];
        }

        // By class
        $stmt = $this->db->prepare("SELECT current_class, COUNT(*) as count FROM members WHERE status = 'Active' GROUP BY current_class ORDER BY current_class");
        $stmt->execute();
        $stats['by_class'] = [];
        foreach ($stmt->fetchAll() as $row) {
            $stats['by_class'][$row['current_class']] = $row['count'];
        }

        return $stats;
    }

    /**
     * Generate next member ID
     */
    public function getNextMemberId()
    {
        $sql = "SELECT MAX(CAST(SUBSTRING(id, 4) AS UNSIGNED)) as maxId FROM members WHERE id LIKE 'WB-%'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        $nextNum = ($result['maxId'] ?? 0) + 1;
        return 'WB-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Check if member full name exists (case-insensitive & trimmed)
     */
    public function nameExists($fullName, $excludeId = null)
    {
        $clean = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string)$fullName)), 'UTF-8');
        $sql = "SELECT COUNT(*) as count FROM members WHERE LOWER(TRIM(full_name)) = ?";
        $params = [$clean];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Check if Fayda ID exists
     */
    public function faydaExists($faydaId, $excludeId = null)
    {
        $clean = trim((string)$faydaId);
        if ($clean === '') return false;

        $sql = "SELECT COUNT(*) as count FROM members WHERE fayda_id = ?";
        $params = [$clean];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Check if phone number exists
     */
    public function phoneExists($phone, $excludeId = null)
    {
        $rawPhone = trim((string)$phone);
        $normPhone = preg_replace('/\D/', '', $rawPhone);
        if (strlen($normPhone) >= 9) {
            $normPhone = substr($normPhone, -9);
        }

        $sql = "SELECT COUNT(*) as count FROM members 
                WHERE phone = ? 
                   OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ?";
        $params = [$rawPhone, "%$normPhone"];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null)
    {
        $sql = "SELECT COUNT(*) as count FROM members WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }
}
