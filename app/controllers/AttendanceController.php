<?php
/**
 * Wuludebrihan Sunday School Management System
 * Attendance Controller
 * 
 * API endpoints for attendance management
 */

namespace App\Controllers;

use App\Services\AttendanceService;
use App\Models\Member;

class AttendanceController
{
    private $attendanceService;
    private $memberModel;

    public function __construct()
    {
        $this->attendanceService = new AttendanceService();
        $this->memberModel = new Member();
    }

    /**
     * Mark attendance for a single member
     * POST /api/attendance/mark
     */
    public function markAttendance()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        // Validate input
        $required = ['member_id', 'date', 'program_type', 'class_level', 'status'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                return sendError("Missing required field: $field", 400);
            }
        }

        // Validate status
        if (!in_array($input['status'], ['Present', 'Absent', 'Leave'])) {
            return sendError("Invalid status: {$input['status']}", 400);
        }

        // Validate date format
        if (!$this->isValidDate($input['date'])) {
            return sendError("Invalid date format: {$input['date']}", 400);
        }

        $result = $this->attendanceService->markAttendance(
            $input['member_id'],
            $input['date'],
            $input['program_type'],
            $input['class_level'],
            $input['status'],
            $input['notes'] ?? null,
            $_SESSION['user'] ?? 'System'
        );

        if ($result) {
            return sendSuccess(['record_saved' => true], 'Attendance marked successfully');
        } else {
            return sendError('Failed to mark attendance', 500);
        }
    }

    /**
     * Mark bulk attendance
     * POST /api/attendance/bulk
     */
    public function markBulkAttendance()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['records']) || !is_array($input['records'])) {
            return sendError('Invalid records format', 400);
        }

        $result = $this->attendanceService->markBulkAttendance(
            $input['records'],
            $_SESSION['user'] ?? 'System'
        );

        return sendSuccess($result, 'Bulk attendance processed');
    }

    /**
     * Get attendance records for date range
     * GET /api/attendance/records?startDate=2026-01-01&endDate=2026-01-31&filters
     */
    public function getRecords()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $startDate = sanitizeInput($_GET['startDate'] ?? null);
        $endDate = sanitizeInput($_GET['endDate'] ?? null);

        if (!$startDate || !$endDate) {
            return sendError('Missing startDate or endDate', 400);
        }

        $filters = [
            'program_type' => sanitizeInput($_GET['program_type'] ?? null),
            'class_level' => sanitizeInput($_GET['class_level'] ?? null),
            'status' => sanitizeInput($_GET['status'] ?? null),
            'member_id' => sanitizeInput($_GET['member_id'] ?? null)
        ];

        // Remove null values
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $records = $this->attendanceService->getAttendanceRecords($startDate, $endDate, $filters);

        return sendSuccess([
            'records' => $records,
            'count' => count($records)
        ], 'Attendance records retrieved');
    }

    /**
     * Get individual member's attendance history
     * GET /api/attendance/member/{memberId}?startDate=&endDate=&program_type=
     */
    public function getMemberHistory()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $memberId = sanitizeInput($_GET['member_id'] ?? null);

        if (!$memberId) {
            return sendError('Missing member_id', 400);
        }

        // Verify member exists
        $member = $this->memberModel->getById($memberId);
        if (!$member) {
            return sendError('Member not found', 404);
        }

        $history = $this->attendanceService->getMemberAttendanceHistory(
            $memberId,
            sanitizeInput($_GET['startDate'] ?? null),
            sanitizeInput($_GET['endDate'] ?? null),
            sanitizeInput($_GET['program_type'] ?? null)
        );

        $stats = $this->attendanceService->calculateMemberStats(
            $memberId,
            sanitizeInput($_GET['startDate'] ?? null),
            sanitizeInput($_GET['endDate'] ?? null)
        );

        return sendSuccess([
            'member' => $member,
            'history' => $history,
            'statistics' => $stats
        ], 'Member attendance history retrieved');
    }

    /**
     * Get engagement level report
     * GET /api/attendance/engagement?startDate=&endDate=&class_level=
     */
    public function getEngagementReport()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $startDate = sanitizeInput($_GET['startDate'] ?? null);
        $endDate = sanitizeInput($_GET['endDate'] ?? null);

        if (!$startDate || !$endDate) {
            return sendError('Missing startDate or endDate', 400);
        }

        $classLevel = sanitizeInput($_GET['class_level'] ?? null);

        $report = $this->attendanceService->getEngagementReport($startDate, $endDate, $classLevel);

        // Calculate summaries
        $summary = [
            'High' => count($report['High']),
            'Medium' => count($report['Medium']),
            'Low' => count($report['Low'])
        ];

        return sendSuccess([
            'summary' => $summary,
            'report' => $report,
            'date_range' => ['start' => $startDate, 'end' => $endDate]
        ], 'Engagement report generated');
    }

    /**
     * Get active absence alerts
     * GET /api/attendance/alerts
     */
    public function getAlerts()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $alerts = $this->attendanceService->getActiveAlerts(
            sanitizeInput($_GET['class_level'] ?? null)
        );

        return sendSuccess([
            'alerts' => $alerts,
            'count' => count($alerts)
        ], 'Absence alerts retrieved');
    }

    /**
     * Resolve absence alert
     * POST /api/attendance/alerts/{alertId}/resolve
     */
    public function resolveAlert()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $alertId = sanitizeInput($_GET['alert_id'] ?? null);

        if (!$alertId) {
            return sendError('Missing alert_id', 400);
        }

        $result = $this->attendanceService->resolveAlert(
            $alertId,
            $input['notes'] ?? null
        );

        if ($result) {
            return sendSuccess(['alert_resolved' => true], 'Alert resolved successfully');
        } else {
            return sendError('Failed to resolve alert', 500);
        }
    }

    /**
     * Get dashboard statistics
     * GET /api/attendance/dashboard?date=&class_level=
     */
    public function getDashboard()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $stats = $this->attendanceService->getDashboardStats(
            sanitizeInput($_GET['date'] ?? null),
            sanitizeInput($_GET['class_level'] ?? null)
        );

        $alerts = $this->attendanceService->getActiveAlerts();

        return sendSuccess([
            'statistics' => $stats,
            'alerts' => $alerts,
            'alerts_count' => count($alerts)
        ], 'Dashboard data retrieved');
    }

    /**
     * Get program types
     * GET /api/attendance/program-types
     */
    public function getProgramTypes()
    {
        $types = $this->attendanceService->getProgramTypes();
        return sendSuccess(['programs' => $types], 'Program types retrieved');
    }

    /**
     * Get class levels
     * GET /api/attendance/class-levels
     */
    public function getClassLevels()
    {
        $levels = $this->attendanceService->getClassLevels();
        return sendSuccess(['classes' => $levels], 'Class levels retrieved');
    }

    /**
     * Get departments
     * GET /api/attendance/departments
     */
    public function getDepartments()
    {
        $departments = $this->attendanceService->getDepartments();
        return sendSuccess(['departments' => $departments], 'Departments retrieved');
    }

    /**
     * Search members for attendance marking
     * GET /api/attendance/members/search?q=&class_level=&department=
     */
    public function searchMembers()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $query = sanitizeInput($_GET['q'] ?? '');
        $classLevel = sanitizeInput($_GET['class_level'] ?? null);
        $department = sanitizeInput($_GET['department'] ?? null);

        // If classLevel or department is provided, allow empty or 0-char search to load all members in that group
        if ($classLevel || $department) {
            $filters = ['status' => 'Active'];
            if ($classLevel) $filters['class'] = $classLevel;
            if ($department) $filters['department'] = $department;
            
            if ($query !== '' && strlen($query) >= 1) {
                $members = $this->memberModel->search($query, 100);
                if ($classLevel) {
                    $members = array_filter($members, fn($m) => ($m['current_class'] ?? '') === $classLevel);
                }
                if ($department) {
                    $members = array_filter($members, fn($m) => ($m['department'] ?? '') === $department);
                }
            } else {
                $result = $this->memberModel->getAll($filters, 1, 300);
                $members = $result['members'] ?? [];
            }
        } else {
            if (strlen($query) < 2) {
                return sendError('Search query too short', 400);
            }
            $members = $this->memberModel->search($query, 50);
        }

        return sendSuccess([
            'members' => array_values($members),
            'count' => count($members)
        ], 'Members found');
    }

    /**
     * Delete attendance record
     * DELETE /api/attendance/record/{recordId}
     */
    public function deleteRecord()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $recordId = sanitizeInput($_GET['record_id'] ?? null);

        if (!$recordId) {
            return sendError('Missing record_id', 400);
        }

        $result = $this->attendanceService->deleteAttendanceRecord(
            $recordId,
            $input['reason'] ?? null,
            $_SESSION['user'] ?? 'System'
        );

        if ($result) {
            return sendSuccess(['record_deleted' => true], 'Attendance record deleted');
        } else {
            return sendError('Failed to delete record', 500);
        }
    }

    /**
     * Export attendance data
     * GET /api/attendance/export?startDate=&endDate=&format=csv
     */
    public function exportData()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return sendError('Method Not Allowed', 405);
        }

        $startDate = sanitizeInput($_GET['startDate'] ?? null);
        $endDate = sanitizeInput($_GET['endDate'] ?? null);
        $format = sanitizeInput($_GET['format'] ?? 'csv');

        if (!$startDate || !$endDate) {
            return sendError('Missing date range', 400);
        }

        $filters = [
            'program_type' => sanitizeInput($_GET['program_type'] ?? null),
            'class_level' => sanitizeInput($_GET['class_level'] ?? null)
        ];
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $data = $this->attendanceService->exportAttendanceData($startDate, $endDate, $filters);

        if ($format === 'csv') {
            return $this->exportAsCSV($data, "attendance_{$startDate}_to_{$endDate}");
        } else {
            return sendSuccess(['data' => $data], 'Export data generated');
        }
    }

    /**
     * Helper: Validate date format (YYYY-MM-DD)
     */
    private function isValidDate($date)
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * Helper: Export as CSV
     */
    private function exportAsCSV($data, $filename)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");

        $output = fopen('php://output', 'w');

        if (!empty($data)) {
            // Write headers
            fputcsv($output, array_keys($data[0]));

            // Write rows
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }

        fclose($output);
        exit;
    }
}
