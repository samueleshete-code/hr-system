<?php
/**
 * Wuludebrihan Sunday School Management System
 * Attendance Service
 * 
 * Core business logic for attendance management
 */

namespace App\Services;

use App\Config\Database;

class AttendanceService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Mark attendance for a member
     * 
     * @param string $memberId
     * @param string $date (YYYY-MM-DD)
     * @param string $programType
     * @param string $classLevel
     * @param string $status (Present, Absent, Leave)
     * @param string|null $notes
     * @param string $markedBy
     * @return bool
     */
    public function markAttendance($memberId, $date, $programType, $classLevel, $status, $notes = null, $markedBy = 'System', $dateEth = null)
    {
        try {
            $sql = "INSERT INTO attendance_records 
                    (member_id, attendance_date, attendance_date_eth, program_type, class_level, status, notes, marked_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                        attendance_date_eth = VALUES(attendance_date_eth),
                        status = VALUES(status),
                        notes = VALUES(notes),
                        marked_by = VALUES(marked_by),
                        updated_at = NOW()";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([$memberId, $date, $dateEth, $programType, $classLevel, $status, $notes, $markedBy]);

            if ($result) {
                // Update summary and check for alerts
                $this->updateAttendanceSummary($memberId);
                $this->checkAbsenceAlerts($memberId);
            }

            return $result;
        } catch (\Exception $e) {
            error_log("AttendanceService::markAttendance Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark attendance for multiple members at once
     * 
     * @param array $records Each item: [member_id, date, program_type, class_level, status, notes?]
     * @param string $markedBy
     * @return array [success => int, failed => int, errors => array]
     */
    public function markBulkAttendance($records, $markedBy = 'System')
    {
        $result = ['success' => 0, 'failed' => 0, 'errors' => []];

        $this->db->beginTransaction();

        try {
            foreach ($records as $index => $record) {
                $memberId = $record['member_id'] ?? null;
                $date = $record['date'] ?? null;
                $dateEth = $record['ethiopian_date'] ?? $record['date_eth'] ?? null;
                $programType = $record['program_type'] ?? null;
                $classLevel = $record['class_level'] ?? null;
                $status = $record['status'] ?? 'Absent';
                $notes = $record['notes'] ?? null;

                if (!$memberId || !$date || !$programType || !$classLevel) {
                    $result['errors'][] = "Record $index: Missing required fields";
                    $result['failed']++;
                    continue;
                }

                if ($this->markAttendance($memberId, $date, $programType, $classLevel, $status, $notes, $markedBy, $dateEth)) {
                    $result['success']++;
                } else {
                    $result['failed']++;
                    $result['errors'][] = "Record $index: Failed to mark attendance for $memberId";
                }
            }

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollback();
            $result['errors'][] = "Transaction failed: " . $e->getMessage();
            $result['failed'] = count($records);
            $result['success'] = 0;
        }

        return $result;
    }

    /**
     * Get attendance records for a date range with filters
     */
    public function getAttendanceRecords($startDate, $endDate, $filters = [])
    {
        $sql = "SELECT ar.*, m.full_name, m.id as member_id 
                FROM attendance_records ar
                JOIN members m ON ar.member_id = m.id
                WHERE ar.attendance_date BETWEEN ? AND ?";
        $params = [$startDate, $endDate];

        // Apply filters
        if (!empty($filters['program_type'])) {
            $sql .= " AND ar.program_type = ?";
            $params[] = $filters['program_type'];
        }

        if (!empty($filters['class_level'])) {
            $sql .= " AND ar.class_level = ?";
            $params[] = $filters['class_level'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND ar.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['member_id'])) {
            $sql .= " AND ar.member_id = ?";
            $params[] = $filters['member_id'];
        }

        $sql .= " ORDER BY ar.attendance_date DESC, m.full_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Get individual member's attendance history
     */
    public function getMemberAttendanceHistory($memberId, $startDate = null, $endDate = null, $programType = null)
    {
        $sql = "SELECT * FROM attendance_records 
                WHERE member_id = ?";
        $params = [$memberId];

        if ($startDate) {
            $sql .= " AND attendance_date >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $sql .= " AND attendance_date <= ?";
            $params[] = $endDate;
        }

        if ($programType) {
            $sql .= " AND program_type = ?";
            $params[] = $programType;
        }

        $sql .= " ORDER BY attendance_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Calculate attendance statistics for a member
     */
    public function calculateMemberStats($memberId, $fromDate = null, $toDate = null)
    {
        $sql = "SELECT 
                    COUNT(*) as total_marked,
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_count
                FROM attendance_records
                WHERE member_id = ?";
        $params = [$memberId];

        if ($fromDate) {
            $sql .= " AND attendance_date >= ?";
            $params[] = $fromDate;
        }

        if ($toDate) {
            $sql .= " AND attendance_date <= ?";
            $params[] = $toDate;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats = $stmt->fetch();

        // Calculate attendance rate
        $stats['attendance_rate'] = $stats['total_marked'] > 0 
            ? round(($stats['present_count'] / $stats['total_marked']) * 100, 2)
            : 0;

        // Determine engagement level
        if ($stats['attendance_rate'] >= 75) {
            $stats['engagement_level'] = 'High';
        } elseif ($stats['attendance_rate'] >= 50) {
            $stats['engagement_level'] = 'Medium';
        } else {
            $stats['engagement_level'] = 'Low';
        }

        return $stats;
    }

    /**
     * Update attendance summary table (called after each marking)
     */
    public function updateAttendanceSummary($memberId)
    {
        $stats = $this->calculateMemberStats($memberId);

        $sql = "INSERT INTO attendance_summary 
                (member_id, total_marked, total_present, total_absent, total_leave, attendance_rate, engagement_level, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                    total_marked = VALUES(total_marked),
                    total_present = VALUES(total_present),
                    total_absent = VALUES(total_absent),
                    total_leave = VALUES(total_leave),
                    attendance_rate = VALUES(attendance_rate),
                    engagement_level = VALUES(engagement_level),
                    updated_at = NOW()";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $memberId,
            $stats['total_marked'],
            $stats['present_count'],
            $stats['absent_count'],
            $stats['leave_count'],
            $stats['attendance_rate'],
            $stats['engagement_level']
        ]);
    }

    /**
     * Check for consecutive absences (10+ days) and create alerts
     */
    public function checkAbsenceAlerts($memberId)
    {
        // Get last 30 days of absence records
        $sql = "SELECT attendance_date, status 
                FROM attendance_records 
                WHERE member_id = ? 
                ORDER BY attendance_date DESC
                LIMIT 30";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$memberId]);
        $records = $stmt->fetchAll();

        // Count consecutive absences from most recent
        $consecutiveAbsences = 0;
        foreach ($records as $record) {
            if ($record['status'] === 'Absent') {
                $consecutiveAbsences++;
            } else {
                break;
            }
        }

        // Create alert if 10+ consecutive absences and no existing alert
        if ($consecutiveAbsences >= 10) {
            $existingAlert = $this->db->prepare(
                "SELECT id FROM absence_alerts 
                 WHERE member_id = ? AND alert_type = 'Consecutive_Absences' AND is_resolved = FALSE"
            );
            $existingAlert->execute([$memberId]);

            if (!$existingAlert->fetch()) {
                $sql = "INSERT INTO absence_alerts 
                        (member_id, alert_type, consecutive_days, alert_date, notes)
                        VALUES (?, 'Consecutive_Absences', ?, NOW(), ?)";

                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    $memberId,
                    $consecutiveAbsences,
                    "Member has $consecutiveAbsences consecutive absences"
                ]);
            }
        }
    }

    /**
     * Get active absence alerts
     */
    public function getActiveAlerts($classLevel = null)
    {
        $sql = "SELECT aa.*, m.full_name, m.id as member_id, m.phone 
                FROM absence_alerts aa
                JOIN members m ON aa.member_id = m.id
                JOIN attendance_summary asv ON m.id = asv.member_id
                WHERE aa.is_resolved = FALSE
                AND aa.alert_type = 'Consecutive_Absences'";
        $params = [];

        if ($classLevel) {
            // This would require class info in members table
            // For now, we'll filter from attendance records
        }

        $sql .= " ORDER BY aa.alert_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Resolve an absence alert
     */
    public function resolveAlert($alertId, $notes = null)
    {
        $sql = "UPDATE absence_alerts 
                SET is_resolved = TRUE, resolved_at = NOW(), notes = ? 
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$notes, $alertId]);
    }

    /**
     * Get engagement level report for date range
     * Returns members categorized by attendance rate
     */
    public function getEngagementReport($startDate, $endDate, $classLevel = null)
    {
        // Calculate stats for all active members
        $sql = "SELECT DISTINCT m.id, m.full_name, m.current_class 
                FROM members m
                WHERE m.status = 'Active'";
        $params = [];

        if ($classLevel) {
            $sql .= " AND m.current_class = ?";
            $params[] = $classLevel;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $members = $stmt->fetchAll();

        $report = [
            'High' => [],      // >= 75%
            'Medium' => [],    // 50-74%
            'Low' => []        // < 50%
        ];

        foreach ($members as $member) {
            $stats = $this->calculateMemberStats($member['id'], $startDate, $endDate);
            if ($stats['total_marked'] > 0) {
                $level = $stats['engagement_level'];
                $report[$level][] = array_merge($member, $stats);
            }
        }

        return $report;
    }

    /**
     * Get attendance summary statistics for dashboard
     */
    public function getDashboardStats($date = null, $classLevel = null)
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        $sql = "SELECT 
                    COUNT(DISTINCT member_id) as total_marked,
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) as leave_count
                FROM attendance_records
                WHERE attendance_date = ?";
        $params = [$date];

        if ($classLevel) {
            $sql .= " AND class_level = ?";
            $params[] = $classLevel;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch();
    }

    /**
     * Get list of program types (with intelligent Sunday school defaults)
     */
    public function getProgramTypes($onlyActive = true)
    {
        $types = [];
        try {
            $sql = "SELECT * FROM program_types";
            if ($onlyActive) {
                $sql .= " WHERE is_active = TRUE";
            }
            $sql .= " ORDER BY code";

            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $types = $stmt->fetchAll() ?: [];
        } catch (\Exception $e) {
            $types = [];
        }

        if (empty($types)) {
            $types = [
                ['code' => 'SUNDAY_REGULAR', 'name_amharic' => 'የእሑድ መደበኛ ትምህርት', 'name_english' => 'Sunday Regular Class', 'is_active' => 1],
                ['code' => 'SATURDAY_SERVICE', 'name_amharic' => 'የቅዳሜ የአገልግሎት መርሐ-ግብር', 'name_english' => 'Saturday Service', 'is_active' => 1],
                ['code' => 'GENERAL_ASSEMBLY', 'name_amharic' => 'አጠቃላይ ጉባኤ', 'name_english' => 'General Assembly', 'is_active' => 1],
                ['code' => 'CHOIR_REHEARSAL', 'name_amharic' => 'የመዘምራን ልምምድ', 'name_english' => 'Choir Rehearsal', 'is_active' => 1],
                ['code' => 'SPECIAL_HOLIDAY', 'name_amharic' => 'ልዩ የበዓላት መርሐ-ግብር', 'name_english' => 'Special Feast / Holiday', 'is_active' => 1]
            ];
        }

        return $types;
    }

    /**
     * Get list of departments (dynamically synced from form_fields and members)
     */
    public function getDepartments()
    {
        $departments = [];
        try {
            $ffStmt = $this->db->query("SELECT options_json FROM form_fields WHERE field_key = 'department' LIMIT 1");
            $ffRow  = $ffStmt ? $ffStmt->fetch() : null;
            if ($ffRow && !empty($ffRow['options_json'])) {
                $decoded = json_decode($ffRow['options_json'], true);
                if (is_array($decoded)) $departments = $decoded;
            }
        } catch (\Exception $e) {}

        if (empty($departments)) {
            try {
                $stmt = $this->db->query("SELECT DISTINCT department FROM members WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
                $departments = $stmt ? $stmt->fetchAll(\PDO::FETCH_COLUMN) : [];
            } catch (\Exception $e) {}
        }

        if (empty($departments)) {
            $departments = [
                'ትምህርት እና ስልጠና ክፍል',
                'መርሐ ግብር እና ጉባኤያት ክፍል',
                'መረጃ እና የውስጥ ግንኙነት ክፍል',
                'መዝሙር እና ሥነ ጥበባት ክፍል',
                'የሰው ሀብት አስተዳደር ክፍል',
                'ልማት እና በጎ አድራጎት ክፍል',
                'በጀት እና ንብረት አስተዳደር ክፍል'
            ];
        }

        return $departments;
    }

    /**
     * Get list of class levels (dynamically synced with members & form_fields)
     */
    public function getClassLevels($onlyActive = true)
    {
        $levels = [];
        try {
            $sql = "SELECT * FROM class_levels";
            if ($onlyActive) {
                $sql .= " WHERE is_active = TRUE";
            }
            $sql .= " ORDER BY sort_order";

            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $levels = $stmt->fetchAll() ?: [];
        } catch (\Exception $e) {
            $levels = [];
        }

        // If table is empty or missing, dynamically fallback to members table and form_fields options
        if (empty($levels)) {
            try {
                $ffStmt = $this->db->query("SELECT options_json FROM form_fields WHERE field_key = 'current_class' LIMIT 1");
                $ffRow  = $ffStmt ? $ffStmt->fetch() : null;
                if ($ffRow && !empty($ffRow['options_json'])) {
                    $decoded = json_decode($ffRow['options_json'], true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $idx => $cName) {
                            $levels[] = [
                                'code' => $cName,
                                'name' => $cName,
                                'sort_order' => $idx + 1,
                                'is_active' => 1
                            ];
                        }
                    }
                }
            } catch (\Exception $e) {}
        }

        if (empty($levels)) {
            try {
                $mStmt = $this->db->query("SELECT DISTINCT current_class FROM members WHERE current_class IS NOT NULL AND current_class != '' ORDER BY current_class ASC");
                $classes = $mStmt ? $mStmt->fetchAll(\PDO::FETCH_COLUMN) : [];
                foreach ($classes as $idx => $cName) {
                    $levels[] = [
                        'code' => $cName,
                        'name' => $cName,
                        'sort_order' => $idx + 1,
                        'is_active' => 1
                    ];
                }
            } catch (\Exception $e) {}
        }

        if (empty($levels)) {
            $defaults = ['1ኛ ዓመት', '2ኛ ዓመት', '3ኛ ዓመት', 'አጠቃላይ ጉባኤ', 'የአመራር አካላት'];
            foreach ($defaults as $idx => $cName) {
                $levels[] = [
                    'code' => $cName,
                    'name' => $cName,
                    'sort_order' => $idx + 1,
                    'is_active' => 1
                ];
            }
        }

        return $levels;
    }

    /**
     * Export attendance records to array for CSV/Excel
     */
    public function exportAttendanceData($startDate, $endDate, $filters = [])
    {
        $records = $this->getAttendanceRecords($startDate, $endDate, $filters);

        $exportData = [];
        foreach ($records as $record) {
            $exportData[] = [
                'Member ID' => $record['member_id'],
                'Member Name' => $record['full_name'],
                'Date' => $record['attendance_date'],
                'Program' => $record['program_type'],
                'Class' => $record['class_level'],
                'Status' => $record['status'],
                'Notes' => $record['notes'] ?? '',
                'Marked By' => $record['marked_by']
            ];
        }

        return $exportData;
    }

    /**
     * Delete attendance record (with audit trail)
     */
    public function deleteAttendanceRecord($recordId, $reason = null, $deletedBy = 'System')
    {
        try {
            // Get record details for audit log
            $sql = "SELECT * FROM attendance_records WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$recordId]);
            $record = $stmt->fetch();

            if (!$record) {
                return false;
            }

            $this->db->beginTransaction();

            // Log to audit trail
            $auditSql = "INSERT INTO attendance_audit_log 
                        (record_id, action, old_status, changed_by, ip_address, change_reason)
                        VALUES (?, 'DELETE', ?, ?, ?, ?)";
            $auditStmt = $this->db->prepare($auditSql);
            $auditStmt->execute([
                $recordId,
                $record['status'],
                $deletedBy,
                $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                $reason
            ]);

            // Delete the record
            $delSql = "DELETE FROM attendance_records WHERE id = ?";
            $delStmt = $this->db->prepare($delSql);
            $delStmt->execute([$recordId]);

            // Update summary
            $this->updateAttendanceSummary($record['member_id']);

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollback();
            error_log("AttendanceService::deleteAttendanceRecord Error: " . $e->getMessage());
            return false;
        }
    }
}
