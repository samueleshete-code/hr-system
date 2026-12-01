<?php
/**
 * Reports Generation & Export
 * Filtered reports in CSV and other formats
 */

function handleReports($method, $action, $id) {
    requireAuth();
    
    if ($method !== 'GET') {
        return sendError('Method not allowed', 405);
    }
    
    $db = getDBConnection();
    $format = $_GET['format'] ?? 'json';
    $reportType = $_GET['type'] ?? 'members';
    
    try {
        switch ($reportType) {
            // ================================================================
            // MEMBERS REPORT
            // ================================================================
            case 'members':
                $department = $_GET['department'] ?? null;
                $status = $_GET['status'] ?? 'Active';
                
                $query = "
                    SELECT 
                        id, full_name, christian_name, gender, phone, email,
                        department, current_class, member_position, join_year, status
                    FROM members 
                    WHERE 1=1
                ";
                $params = [];
                
                if ($status) {
                    $query .= " AND status = ?";
                    $params[] = $status;
                }
                if ($department) {
                    $query .= " AND department = ?";
                    $params[] = $department;
                }
                
                $query .= " ORDER BY full_name ASC";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                
                return sendReportResponse($data, $format, "Members_Report_" . date('Y-m-d'));
                break;
            
            // ================================================================
            // ATTENDANCE REPORT
            // ================================================================
            case 'attendance':
                $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
                $endDate = $_GET['end_date'] ?? date('Y-m-d');
                
                $query = "
                    SELECT 
                        m.id, m.full_name, m.department, ar.attendance_date, ar.status
                    FROM attendance_records ar
                    LEFT JOIN members m ON ar.member_id = m.id
                    WHERE ar.attendance_date BETWEEN ? AND ?
                    ORDER BY ar.attendance_date DESC, m.full_name ASC
                ";
                
                $stmt = $db->prepare($query);
                $stmt->execute([$startDate, $endDate]);
                $data = $stmt->fetchAll();
                
                return sendReportResponse($data, $format, "Attendance_Report_" . $startDate . "_to_" . $endDate);
                break;
            
            // ================================================================
            // LEAVE REQUESTS REPORT
            // ================================================================
            case 'leaves':
                $status = $_GET['status'] ?? null;
                $startDate = $_GET['start_date'] ?? null;
                $endDate = $_GET['end_date'] ?? null;
                
                $query = "
                    SELECT 
                        id, member_name, department, leave_type, start_date, end_date,
                        num_days, reason, status, submitted_at
                    FROM leave_requests
                    WHERE 1=1
                ";
                $params = [];
                
                if ($status) {
                    $query .= " AND status = ?";
                    $params[] = $status;
                }
                if ($startDate) {
                    $query .= " AND start_date >= ?";
                    $params[] = $startDate;
                }
                if ($endDate) {
                    $query .= " AND end_date <= ?";
                    $params[] = $endDate;
                }
                
                $query .= " ORDER BY submitted_at DESC";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                
                return sendReportResponse($data, $format, "Leaves_Report_" . date('Y-m-d'));
                break;
            
            // ================================================================
            // SENSITIVE CHANGES REPORT
            // ================================================================
            case 'changes':
                $status = $_GET['status'] ?? null;
                
                $query = "
                    SELECT 
                        scr.id, m.full_name, scr.field_label_en, scr.old_value, 
                        scr.new_value, scr.reason, scr.status, scr.requested_at
                    FROM sensitive_change_requests scr
                    LEFT JOIN members m ON scr.member_id = m.id
                    WHERE 1=1
                ";
                $params = [];
                
                if ($status) {
                    $query .= " AND scr.status = ?";
                    $params[] = $status;
                }
                
                $query .= " ORDER BY scr.requested_at DESC";
                
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                
                return sendReportResponse($data, $format, "Changes_Report_" . date('Y-m-d'));
                break;
            
            default:
                return sendError('Report type not found', 404);
        }
    } catch (Exception $e) {
        return sendError('Error generating report: ' . $e->getMessage(), 400);
    }
}

// ============================================================================
// HELPER FUNCTION - SEND REPORT IN DIFFERENT FORMATS
// ============================================================================
function sendReportResponse($data, $format, $filename) {
    if ($format === 'csv') {
        // Convert to CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Write BOM for UTF-8 CSV
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        
        if (!empty($data)) {
            // Header row
            fputcsv($output, array_keys($data[0]));
            
            // Data rows
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        logAudit('REPORT_EXPORTED', "Exported $filename as CSV");
        exit;
    } else {
        // Default JSON format
        logAudit('REPORT_GENERATED', "Generated report $filename");
        return sendSuccess($data, "Report generated successfully");
    }
}
