<?php
/**
 * Wuludebrihan Sunday School Management System
 * Leave Requests Management API
 * 
 * Manages leave requests with deep integration into:
 * 1. Member Information (photo, class, department, phone, christian name, profile link)
 * 2. Multi-Program Selection (Education, Prayer, Hymns, Conferences, etc.)
 * 3. Attendance System (automatic leave marking filtered by selected programs, attendance rate protection)
 * 4. Pure Ethiopian Calendar (E.C.) date handling & automated Gregorian storage
 * 5. Leave Countdown & Automated HR/Admin Expiration Notifications
 */

require_once __DIR__ . '/../app/config/bootstrap.php';
require_once __DIR__ . '/../app/helpers/EthiopianCalendarHelper.php';

use App\Middleware\Auth;
use App\Helpers\ResponseHelper;
use App\Helpers\EthiopianCalendarHelper;
use App\Config\Database;
use App\Services\AuthService;
use App\Services\AttendanceService;

header('Content-Type: application/json; charset=utf-8');

$user   = Auth::requireLogin();
$db     = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? 'list';
$input  = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// Visitors may only read approved leaves for attendance context
if (($user['user_role'] ?? '') === 'VISITOR') {
    $canView = !empty($_SESSION['visitor_permissions']['attendance.view']);
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || $action !== 'list' || !$canView) {
        ResponseHelper::forbidden('Visitors cannot access or modify leave requests.');
    }
}

try {
    switch ($action) {
        // ====================================================================
        // LIST LEAVE REQUESTS (With rich member, programs, countdown data)
        // ====================================================================
        case 'list':
            $statusFilter = $_GET['status'] ?? 'ALL';
            $memberFilter = $_GET['member_id'] ?? null;

            $sql = "SELECT 
                        lr.*,
                        m.full_name AS member_name,
                        m.christian_name,
                        m.phone AS member_phone,
                        m.current_class,
                        m.department AS member_dept,
                        m.photo_path,
                        m.gender AS member_gender,
                        m.status AS member_status,
                        COALESCE(att.total_marked, 0) AS total_marked,
                        COALESCE(att.total_present, 0) AS total_present,
                        COALESCE(att.total_absent, 0) AS total_absent,
                        COALESCE(att.total_leave, 0) AS total_leave,
                        COALESCE(att.attendance_rate, 0) AS attendance_rate,
                        COALESCE(att.consecutive_absences, 0) AS consecutive_absences,
                        COALESCE(att.engagement_level, 'None') AS engagement_level
                    FROM leave_requests lr
                    LEFT JOIN members m ON m.id = lr.member_id
                    LEFT JOIN attendance_summary att ON att.member_id = lr.member_id
                    WHERE 1=1";
            $params = [];

            if ($statusFilter !== 'ALL' && in_array($statusFilter, ['PENDING', 'APPROVED', 'REJECTED'])) {
                $sql .= " AND lr.status = ?";
                $params[] = $statusFilter;
            }

            if ($memberFilter) {
                $sql .= " AND lr.member_id = ?";
                $params[] = $memberFilter;
            }

            $sql .= " ORDER BY FIELD(lr.status, 'PENDING', 'APPROVED', 'REJECTED'), lr.submitted_at DESC";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Compute live countdown and expiration status for each request
            $today = date('Y-m-d');
            $activeTodayCount = 0;

            foreach ($requests as &$req) {
                $start = $req['start_date_gc'];
                $end   = $req['end_date_gc'];

                if ($req['status'] === 'APPROVED' && $start && $end) {
                    if ($today >= $start && $today <= $end) {
                        $activeTodayCount++;
                        $daysLeft = (int)ceil((strtotime($end) - strtotime($today)) / 86400);
                        $req['countdown_status'] = 'ACTIVE';
                        $req['days_remaining']  = max(0, $daysLeft);
                    } elseif ($today < $start) {
                        $daysUntil = (int)ceil((strtotime($start) - strtotime($today)) / 86400);
                        $req['countdown_status'] = 'UPCOMING';
                        $req['days_until_start'] = $daysUntil;
                    } else {
                        $daysAgo = (int)floor((strtotime($today) - strtotime($end)) / 86400);
                        $req['countdown_status'] = 'COMPLETED';
                        $req['days_ended_ago']   = $daysAgo;
                    }
                } else {
                    $req['countdown_status'] = 'N/A';
                    $req['days_remaining']   = null;
                }
            }
            unset($req);

            ResponseHelper::success([
                'requests'           => $requests,
                'total'              => count($requests),
                'active_today_count' => $activeTodayCount
            ], 'Leave requests retrieved successfully');
            break;

        // ====================================================================
        // GET MEMBER ATTENDANCE PROFILE & PAST LEAVES
        // ====================================================================
        case 'member-attendance':
            $memberId = trim($_GET['member_id'] ?? $input['member_id'] ?? '');
            if (!$memberId) {
                ResponseHelper::error('Member ID is required', 400);
            }

            // Member Info
            $mStmt = $db->prepare("SELECT id, full_name, christian_name, phone, current_class, department, photo_path, status, gender FROM members WHERE id = ?");
            $mStmt->execute([$memberId]);
            $member = $mStmt->fetch(PDO::FETCH_ASSOC);
            if (!$member) {
                ResponseHelper::notFound('Member not found');
            }

            // Attendance Summary
            $attStmt = $db->prepare("SELECT * FROM attendance_summary WHERE member_id = ?");
            $attStmt->execute([$memberId]);
            $attSummary = $attStmt->fetch(PDO::FETCH_ASSOC) ?: [
                'total_marked' => 0, 'total_present' => 0, 'total_absent' => 0, 'total_leave' => 0,
                'attendance_rate' => 0, 'consecutive_absences' => 0, 'engagement_level' => 'None'
            ];

            // Recent Attendance Records (Last 15)
            $recStmt = $db->prepare("
                SELECT id, attendance_date, attendance_date_eth, program_type, class_level, status, notes, marked_by, created_at 
                FROM attendance_records 
                WHERE member_id = ? 
                ORDER BY attendance_date DESC, id DESC 
                LIMIT 15
            ");
            $recStmt->execute([$memberId]);
            $recentRecords = $recStmt->fetchAll(PDO::FETCH_ASSOC);

            // Member's existing leave requests
            $lStmt = $db->prepare("
                SELECT id, leave_type, programs, start_date_eth, end_date_eth, num_days, status, submitted_at, reason 
                FROM leave_requests 
                WHERE member_id = ? 
                ORDER BY submitted_at DESC
            ");
            $lStmt->execute([$memberId]);
            $pastLeaves = $lStmt->fetchAll(PDO::FETCH_ASSOC);

            ResponseHelper::success([
                'member'         => $member,
                'attendance'     => $attSummary,
                'recent_records' => $recentRecords,
                'past_leaves'    => $pastLeaves
            ], 'Member attendance details retrieved');
            break;

        // ====================================================================
        // CREATE LEAVE REQUEST (Multi-Program, Ethiopian Calendar Only)
        // ====================================================================
        case 'create':
            $mid        = trim($input['member_id'] ?? '');
            $type       = trim($input['leave_type'] ?? '');
            $reason     = trim($input['reason'] ?? '');
            $days       = (int)($input['num_days'] ?? 0);
            $startEth   = trim($input['start_date_eth'] ?? '');
            $endEth     = trim($input['end_date_eth'] ?? '');
            $programsArr = $input['programs'] ?? ['ALL'];

            // Format programs as comma-separated string
            if (is_array($programsArr)) {
                $programsArr = array_filter(array_map('trim', $programsArr));
                $programsStr = empty($programsArr) ? 'ALL' : implode(',', $programsArr);
            } else {
                $programsStr = trim((string)$programsArr) ?: 'ALL';
            }

            if (!$mid || !$type || !$reason || !$days) {
                ResponseHelper::validationError(['fields' => 'Member, leave type, days, and reason are required']);
            }

            // Derive Gregorian dates from input or parse from Ethiopian date
            $startGc = !empty($input['start_date_gc']) ? trim($input['start_date_gc']) : null;
            $endGc   = !empty($input['end_date_gc']) ? trim($input['end_date_gc']) : null;

            // If not provided in GC, convert from Ethiopian components
            if (!$startGc && !empty($input['start_eth_year']) && !empty($input['start_eth_month']) && !empty($input['start_eth_day'])) {
                $startGc = EthiopianCalendarHelper::ethToGreg((int)$input['start_eth_year'], (int)$input['start_eth_month'], (int)$input['start_eth_day']);
            }
            if (!$endGc && !empty($input['end_eth_year']) && !empty($input['end_eth_month']) && !empty($input['end_eth_day'])) {
                $endGc = EthiopianCalendarHelper::ethToGreg((int)$input['end_eth_year'], (int)$input['end_eth_month'], (int)$input['end_eth_day']);
            }

            // Fallback: If only start GC is computed and num_days is present, compute end GC
            if ($startGc && !$endGc && $days > 0) {
                $endGc = date('Y-m-d', strtotime("{$startGc} +" . ($days - 1) . " days"));
            }

            // Verify member exists and is active
            $mStmt = $db->prepare('SELECT id, full_name, department, current_class, phone FROM members WHERE id=?');
            $mStmt->execute([$mid]);
            $member = $mStmt->fetch(PDO::FETCH_ASSOC);
            if (!$member) {
                ResponseHelper::notFound('Member not found');
            }

            // Check for existing overlapping pending or approved leave
            if ($startGc && $endGc) {
                $chkOverlap = $db->prepare("
                    SELECT id, leave_type, start_date_eth, end_date_eth, status 
                    FROM leave_requests 
                    WHERE member_id = ? 
                      AND status IN ('PENDING', 'APPROVED')
                      AND (start_date_gc <= ? AND end_date_gc >= ?)
                    LIMIT 1
                ");
                $chkOverlap->execute([$mid, $endGc, $startGc]);
                $overlap = $chkOverlap->fetch(PDO::FETCH_ASSOC);
                if ($overlap) {
                    ResponseHelper::error(
                        "ይህ አባል አስቀድሞ በዚህ ቀን የተመዘገበ ፈቃድ አለው ({$overlap['leave_type']}: {$overlap['start_date_eth']} - {$overlap['end_date_eth']})",
                        409
                    );
                }
            }

            // Generate atomic leave ID
            $lid = 'LR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $db->prepare("
                INSERT INTO leave_requests (
                    id, member_id, member_name, department, programs, leave_type,
                    start_date_eth, end_date_eth, start_date_gc, end_date_gc,
                    num_days, reason, submitted_by, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')
            ")->execute([
                $lid,
                $mid,
                $member['full_name'],
                $member['department'],
                $programsStr,
                $type,
                $startEth,
                $endEth,
                $startGc,
                $endGc,
                $days,
                $reason,
                $user['user_id']
            ]);

            // Notify HR & Admin about new pending leave request
            try {
                $db->prepare("
                    INSERT INTO notifications (type, title, message, reference_id, is_read, created_at)
                    VALUES ('LEAVE_PENDING', ?, ?, ?, 0, NOW())
                ")->execute([
                    'አዲስ የፈቃድ ጥያቄ ቀርቧል (New Leave Request)',
                    "አባል {$member['full_name']} ({$mid}) ለ {$days} ቀናት የፈቃድ ጥያቄ አቅርበዋል። ፕሮግራሞች፡ {$programsStr}",
                    $lid
                ]);
            } catch (\Exception $notifEx) {
                error_log("Notification error: " . $notifEx->getMessage());
            }

            (new AuthService())->logAudit(
                'LEAVE_REQUEST_CREATE',
                $user['user_id'],
                $user['user_role'],
                "Leave request submitted for {$member['full_name']} ({$mid}): {$type} for {$days} days. Programs: {$programsStr}",
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $lid
            );

            ResponseHelper::success([
                'id'          => $lid,
                'member_id'   => $mid,
                'member_name' => $member['full_name'],
                'programs'    => $programsStr
            ], 'የፈቃድ ጥያቄው በተሳካ ሁኔታ ተመዝግቧል (Leave request submitted successfully)', 201);
            break;

        // ====================================================================
        // APPROVE LEAVE (Filtered by Selected Programs + Attendance Sync)
        // ====================================================================
        case 'approve':
            if ($user['user_role'] !== 'ADMIN' && empty($_SESSION['permissions']['leaves.approve'])) {
                ResponseHelper::forbidden('You do not have permission to approve leave requests');
            }

            $lid = trim($input['leave_id'] ?? '');
            if (!$lid) {
                ResponseHelper::error('Leave ID is required', 400);
            }

            // Fetch leave details
            $stmt = $db->prepare("SELECT * FROM leave_requests WHERE id = ?");
            $stmt->execute([$lid]);
            $leave = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$leave) {
                ResponseHelper::notFound('Leave request not found');
            }

            $db->beginTransaction();
            try {
                // 1. Update leave request status to APPROVED
                $db->prepare("
                    UPDATE leave_requests 
                    SET status = 'APPROVED', reviewed_by = ?, reviewed_at = NOW(), review_note = ? 
                    WHERE id = ?
                ")->execute([$user['user_id'], $input['note'] ?? 'Approved by ' . ($user['user_name'] ?? 'Admin'), $lid]);

                // 2. Sync with Attendance Records:
                // Only update attendance sessions that match the selected program types (or all if ALL)
                $syncedCount = 0;
                $memberId = $leave['member_id'];
                $startGc = $leave['start_date_gc'];
                $endGc = $leave['end_date_gc'];
                $programsStr = $leave['programs'] ?? 'ALL';

                if ($startGc && $endGc) {
                    $attSql = "
                        UPDATE attendance_records 
                        SET status = 'Leave', 
                            notes = CONCAT(COALESCE(notes, ''), ' [Approved Leave: {$leave['leave_type']}]'),
                            updated_at = NOW() 
                        WHERE member_id = ? 
                          AND attendance_date >= ? 
                          AND attendance_date <= ? 
                          AND status = 'Absent'";

                    $attParams = [$memberId, $startGc, $endGc];

                    // If specific programs selected, filter by program_type
                    if ($programsStr !== 'ALL' && !empty($programsStr)) {
                        $progsList = array_map('trim', explode(',', $programsStr));
                        $placeholders = implode(',', array_fill(0, count($progsList), '?'));
                        $attSql .= " AND program_type IN ($placeholders)";
                        $attParams = array_merge($attParams, $progsList);
                    }

                    $updAtt = $db->prepare($attSql);
                    $updAtt->execute($attParams);
                    $syncedCount = $updAtt->rowCount();
                }

                // 3. Recalculate and update member attendance summary
                try {
                    $attService = new AttendanceService();
                    $attService->updateAttendanceSummary($memberId);
                } catch (\Exception $attEx) {
                    error_log("Attendance summary update error on leave approve: " . $attEx->getMessage());
                }

                $db->commit();

                // 4. Audit Log
                (new AuthService())->logAudit(
                    'LEAVE_APPROVED',
                    $user['user_id'],
                    $user['user_role'],
                    "Leave approved: {$lid} for {$leave['member_name']} ({$memberId}). Programs: {$programsStr}. Synced {$syncedCount} attendance sessions.",
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    $lid
                );

                ResponseHelper::success([
                    'leave_id'          => $lid,
                    'member_id'         => $memberId,
                    'synced_attendance' => $syncedCount
                ], 'የፈቃድ ጥያቄው ጸድቋል፤ ከአቴንዳንስ መዝገብ ጋር ተገናኝቷል (Leave approved and linked to attendance)');

            } catch (\Exception $e) {
                $db->rollBack();
                throw $e;
            }
            break;

        // ====================================================================
        // GET SINGLE LEAVE DETAILS (For View / Edit Modal)
        // ====================================================================
        case 'get':
            $lid = trim($_GET['id'] ?? $input['id'] ?? $input['leave_id'] ?? '');
            if (!$lid) {
                ResponseHelper::error('Leave ID is required', 400);
            }

            $stmt = $db->prepare("
                SELECT lr.*,
                       m.full_name, m.christian_name, m.phone, m.current_class, m.department AS member_dept, m.photo_path
                FROM leave_requests lr
                LEFT JOIN members m ON m.id = lr.member_id
                WHERE lr.id = ?
            ");
            $stmt->execute([$lid]);
            $leave = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$leave) {
                ResponseHelper::notFound('Leave request not found');
            }

            // Extract Ethiopian date parts if stored or parse from string
            $programsArr = ($leave['programs'] === 'ALL' || empty($leave['programs']))
                ? ['ALL']
                : array_map('trim', explode(',', $leave['programs']));

            ResponseHelper::success([
                'leave'        => $leave,
                'programs_arr' => $programsArr
            ], 'Leave details retrieved');
            break;

        // ====================================================================
        // UPDATE LEAVE REQUEST
        // ====================================================================
        case 'update':
            $lid = trim($input['id'] ?? $input['leave_id'] ?? '');
            if (!$lid) {
                ResponseHelper::error('Leave ID is required', 400);
            }

            // Fetch existing leave
            $stmt = $db->prepare("SELECT * FROM leave_requests WHERE id = ?");
            $stmt->execute([$lid]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                ResponseHelper::notFound('Leave request not found');
            }

            $type        = trim($input['leave_type'] ?? $existing['leave_type']);
            $reason      = trim($input['reason'] ?? $existing['reason']);
            $days        = (int)($input['num_days'] ?? $existing['num_days']);
            $startEth    = trim($input['start_date_eth'] ?? $existing['start_date_eth']);
            $endEth      = trim($input['end_date_eth'] ?? $existing['end_date_eth']);
            $programsArr = $input['programs'] ?? null;

            if ($programsArr !== null) {
                if (is_array($programsArr)) {
                    $programsArr = array_filter(array_map('trim', $programsArr));
                    $programsStr = empty($programsArr) ? 'ALL' : implode(',', $programsArr);
                } else {
                    $programsStr = trim((string)$programsArr) ?: 'ALL';
                }
            } else {
                $programsStr = $existing['programs'] ?? 'ALL';
            }

            // Convert Gregorian dates if year/month/day provided
            $startGc = !empty($input['start_date_gc']) ? trim($input['start_date_gc']) : null;
            $endGc   = !empty($input['end_date_gc']) ? trim($input['end_date_gc']) : null;

            if (!$startGc && !empty($input['start_eth_year']) && !empty($input['start_eth_month']) && !empty($input['start_eth_day'])) {
                $startGc = EthiopianCalendarHelper::ethToGreg((int)$input['start_eth_year'], (int)$input['start_eth_month'], (int)$input['start_eth_day']);
            }
            if (!$endGc && !empty($input['end_eth_year']) && !empty($input['end_eth_month']) && !empty($input['end_eth_day'])) {
                $endGc = EthiopianCalendarHelper::ethToGreg((int)$input['end_eth_year'], (int)$input['end_eth_month'], (int)$input['end_eth_day']);
            }

            if (!$startGc) $startGc = $existing['start_date_gc'];
            if (!$endGc)   $endGc   = $existing['end_date_gc'];

            $db->beginTransaction();
            try {
                // Update leave record
                $updStmt = $db->prepare("
                    UPDATE leave_requests 
                    SET leave_type = ?,
                        programs = ?,
                        start_date_eth = ?,
                        end_date_eth = ?,
                        start_date_gc = ?,
                        end_date_gc = ?,
                        num_days = ?,
                        reason = ?
                    WHERE id = ?
                ");
                $updStmt->execute([
                    $type,
                    $programsStr,
                    $startEth,
                    $endEth,
                    $startGc,
                    $endGc,
                    $days,
                    $reason,
                    $lid
                ]);

                // If already approved, re-sync attendance for this member
                $syncedCount = 0;
                if ($existing['status'] === 'APPROVED') {
                    $memberId = $existing['member_id'];
                    $attSql = "
                        UPDATE attendance_records 
                        SET status = 'Leave', 
                            notes = CONCAT(COALESCE(notes, ''), ' [Updated Leave: {$type}]'),
                            updated_at = NOW() 
                        WHERE member_id = ? 
                          AND attendance_date >= ? 
                          AND attendance_date <= ? 
                          AND status = 'Absent'";

                    $attParams = [$memberId, $startGc, $endGc];

                    if ($programsStr !== 'ALL' && !empty($programsStr)) {
                        $progsList = array_map('trim', explode(',', $programsStr));
                        $placeholders = implode(',', array_fill(0, count($progsList), '?'));
                        $attSql .= " AND program_type IN ($placeholders)";
                        $attParams = array_merge($attParams, $progsList);
                    }

                    $updAtt = $db->prepare($attSql);
                    $updAtt->execute($attParams);
                    $syncedCount = $updAtt->rowCount();

                    try {
                        $attService = new AttendanceService();
                        $attService->updateAttendanceSummary($memberId);
                    } catch (\Exception $ex) {}
                }

                $db->commit();

                (new AuthService())->logAudit(
                    'LEAVE_UPDATED',
                    $user['user_id'],
                    $user['user_role'],
                    "Leave {$lid} updated for member {$existing['member_name']} ({$existing['member_id']}). Programs: {$programsStr}",
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    $lid
                );

                ResponseHelper::success([
                    'leave_id'          => $lid,
                    'synced_attendance' => $syncedCount
                ], 'የፈቃድ ጥያቄው መረጃ በተሳካ ሁኔታ ተሻሽሏል (Leave request updated successfully)');

            } catch (\Exception $e) {
                $db->rollBack();
                throw $e;
            }
            break;

        // ====================================================================
        // DELETE LEAVE REQUEST
        // ====================================================================
        case 'delete':
            if ($user['user_role'] !== 'ADMIN' && empty($_SESSION['permissions']['leaves.approve'])) {
                ResponseHelper::forbidden('Only Admins or authorized HR officers can delete leave requests');
            }

            $lid = trim($input['id'] ?? $input['leave_id'] ?? $_GET['id'] ?? '');
            if (!$lid) {
                ResponseHelper::error('Leave ID is required', 400);
            }

            // Fetch existing leave details
            $stmt = $db->prepare("SELECT * FROM leave_requests WHERE id = ?");
            $stmt->execute([$lid]);
            $leave = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$leave) {
                ResponseHelper::notFound('Leave request not found');
            }

            $db->beginTransaction();
            try {
                // If leave was APPROVED, revert affected attendance records back from Leave to Absent if marked with this leave note
                if ($leave['status'] === 'APPROVED' && $leave['start_date_gc'] && $leave['end_date_gc']) {
                    $revertSql = "
                        UPDATE attendance_records
                        SET status = 'Absent',
                            notes = REPLACE(notes, ' [Approved Leave: {$leave['leave_type']}]', ''),
                            updated_at = NOW()
                        WHERE member_id = ?
                          AND attendance_date >= ?
                          AND attendance_date <= ?
                          AND status = 'Leave'
                    ";
                    $db->prepare($revertSql)->execute([$leave['member_id'], $leave['start_date_gc'], $leave['end_date_gc']]);

                    try {
                        $attService = new AttendanceService();
                        $attService->updateAttendanceSummary($leave['member_id']);
                    } catch (\Exception $ex) {}
                }

                // Delete the leave record
                $delStmt = $db->prepare("DELETE FROM leave_requests WHERE id = ?");
                $delStmt->execute([$lid]);

                // Clean up any linked notifications
                try {
                    $db->prepare("DELETE FROM notifications WHERE reference_id = ?")->execute([$lid]);
                } catch (\Exception $nex) {}

                $db->commit();

                (new AuthService())->logAudit(
                    'LEAVE_DELETED',
                    $user['user_id'],
                    $user['user_role'],
                    "Leave request {$lid} for {$leave['member_name']} ({$leave['member_id']}) was deleted.",
                    $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    $lid
                );

                ResponseHelper::success(null, 'የፈቃድ ጥያቄው በተሳካ ሁኔታ ተሰርዟል (Leave request deleted successfully)');

            } catch (\Exception $e) {
                $db->rollBack();
                throw $e;
            }
            break;

        // ====================================================================
        // REJECT LEAVE
        // ====================================================================
        case 'reject':
            if ($user['user_role'] !== 'ADMIN' && empty($_SESSION['permissions']['leaves.approve'])) {
                ResponseHelper::forbidden('You do not have permission to reject leave requests');
            }

            $lid  = trim($input['leave_id'] ?? '');
            $note = trim($input['note'] ?? $input['reason'] ?? '');
            if (!$lid) {
                ResponseHelper::error('Leave ID is required', 400);
            }

            $db->prepare("
                UPDATE leave_requests 
                SET status = 'REJECTED', reviewed_by = ?, reviewed_at = NOW(), review_note = ? 
                WHERE id = ? AND status = 'PENDING'
            ")->execute([$user['user_id'], $note ?: 'Rejected', $lid]);

            (new AuthService())->logAudit(
                'LEAVE_REJECTED',
                $user['user_id'],
                $user['user_role'],
                "Leave rejected: {$lid}. Note: {$note}",
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $lid
            );

            ResponseHelper::success(null, 'የፈቃድ ጥያቄው ውድቅ ተደርጓል (Leave rejected)');
            break;

        // ====================================================================
        // SYNC APPROVED LEAVE TO ATTENDANCE SESSIONS
        // ====================================================================
        case 'sync-attendance':
            $lid = trim($input['leave_id'] ?? $_GET['leave_id'] ?? '');
            if (!$lid) {
                ResponseHelper::error('Leave ID is required', 400);
            }

            $stmt = $db->prepare("SELECT * FROM leave_requests WHERE id = ?");
            $stmt->execute([$lid]);
            $leave = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$leave || $leave['status'] !== 'APPROVED') {
                ResponseHelper::error('Only approved leave requests can be synced to attendance', 400);
            }

            $memberId = $leave['member_id'];
            $startGc = $leave['start_date_gc'];
            $endGc = $leave['end_date_gc'];
            $programsStr = $leave['programs'] ?? 'ALL';
            $updatedSessions = 0;

            if ($startGc && $endGc) {
                $attSql = "
                    UPDATE attendance_records 
                    SET status = 'Leave', 
                        notes = CONCAT(COALESCE(notes, ''), ' [Leave: {$leave['leave_type']}]'),
                        updated_at = NOW() 
                    WHERE member_id = ? 
                      AND attendance_date >= ? 
                      AND attendance_date <= ?";

                $attParams = [$memberId, $startGc, $endGc];

                if ($programsStr !== 'ALL' && !empty($programsStr)) {
                    $progsList = array_map('trim', explode(',', $programsStr));
                    $placeholders = implode(',', array_fill(0, count($progsList), '?'));
                    $attSql .= " AND program_type IN ($placeholders)";
                    $attParams = array_merge($attParams, $progsList);
                }

                $stmtAtt = $db->prepare($attSql);
                $stmtAtt->execute($attParams);
                $updatedSessions = $stmtAtt->rowCount();
            }

            $attService = new AttendanceService();
            $attService->updateAttendanceSummary($memberId);

            ResponseHelper::success([
                'member_id'        => $memberId,
                'updated_sessions' => $updatedSessions
            ], "{$updatedSessions} የአቴንዳንስ ክፍለ-ጊዜያት በፈቃድ ሁኔታ ተመዝግበዋል");
            break;

        // ====================================================================
        // ACTIVE LEAVES TODAY (With remaining countdown)
        // ====================================================================
        case 'active-today':
            $today = date('Y-m-d');
            $stmt = $db->prepare("
                SELECT lr.*, m.full_name, m.christian_name, m.current_class, m.phone, m.photo_path
                FROM leave_requests lr
                JOIN members m ON m.id = lr.member_id
                WHERE lr.status = 'APPROVED'
                  AND lr.start_date_gc <= ?
                  AND lr.end_date_gc >= ?
                ORDER BY m.full_name ASC
            ");
            $stmt->execute([$today, $today]);
            $activeLeaves = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($activeLeaves as &$al) {
                $end = $al['end_date_gc'];
                $daysLeft = (int)ceil((strtotime($end) - strtotime($today)) / 86400);
                $al['days_remaining'] = max(0, $daysLeft);
            }
            unset($al);

            ResponseHelper::success([
                'today'         => $today,
                'active_leaves' => $activeLeaves,
                'count'         => count($activeLeaves)
            ]);
            break;

        // ====================================================================
        // CHECK EXPIRED LEAVES & NOTIFY HR / ADMIN
        // ====================================================================
        case 'check-expired':
            $today = date('Y-m-d');
            $stmt = $db->prepare("
                SELECT lr.*, m.full_name, m.christian_name, m.phone, m.current_class, m.department AS member_dept
                FROM leave_requests lr
                JOIN members m ON m.id = lr.member_id
                WHERE lr.status = 'APPROVED'
                  AND lr.end_date_gc < ?
                  AND (lr.expired_notified IS NULL OR lr.expired_notified = 0)
            ");
            $stmt->execute([$today]);
            $expiredList = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $notifiedCount = 0;
            foreach ($expiredList as $exp) {
                $memberInfo = "{$exp['full_name']} ({$exp['member_id']})";
                $leaveTitle = "የፈቃድ ጊዜ ተጠናቋል (Leave Period Ended)";
                $leaveMsg   = "የአባል {$memberInfo} የፈቃድ ጊዜ በ {$exp['end_date_eth']} ተጠናቋል። አባሉ ወደ መደበኛ መርሃ-ግብር መመለሱን ያረጋግጡ።";

                // Insert into system notifications table
                try {
                    $db->prepare("
                        INSERT INTO notifications (type, title, message, reference_id, is_read, created_at)
                        VALUES ('LEAVE_EXPIRED', ?, ?, ?, 0, NOW())
                    ")->execute([$leaveTitle, $leaveMsg, $exp['id']]);

                    // Mark as notified in leave_requests
                    $db->prepare("UPDATE leave_requests SET expired_notified = 1 WHERE id = ?")->execute([$exp['id']]);
                    $notifiedCount++;
                } catch (\Exception $ex) {
                    error_log("Failed to create expired leave notification: " . $ex->getMessage());
                }
            }

            ResponseHelper::success([
                'expired_count'  => count($expiredList),
                'notified_count' => $notifiedCount
            ], "{$notifiedCount} expired leaves notified to HR/Admin.");
            break;

        default:
            ResponseHelper::notFound("Unknown action: {$action}");
    }
} catch (\Exception $e) {
    error_log("Leaves API Error: " . $e->getMessage());
    ResponseHelper::error('An error occurred: ' . $e->getMessage(), 500);
}
