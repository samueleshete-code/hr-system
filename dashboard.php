<?php
/**
 * Dashboard KPI Data
 * Summary statistics and analytics
 */

function handleDashboard($method, $action, $id) {
    requireAuth();
    
    if ($method !== 'GET') {
        return sendError('Method not allowed', 405);
    }
    
    $db = getDBConnection();
    
    try {
        // Total members
        $memberStmt = $db->query("SELECT COUNT(*) as total FROM members WHERE status != 'Archived'");
        $totalMembers = $memberStmt->fetch()['total'];
        
        // Members by department
        $deptStmt = $db->query("
            SELECT department, COUNT(*) as count 
            FROM members 
            WHERE status != 'Archived'
            GROUP BY department
            ORDER BY count DESC
        ");
        $membersByDept = $deptStmt->fetchAll();
        
        // Members by class
        $classStmt = $db->query("
            SELECT current_class, COUNT(*) as count 
            FROM members 
            WHERE status != 'Archived'
            GROUP BY current_class
            ORDER BY count DESC
        ");
        $membersByClass = $classStmt->fetchAll();
        
        // Gender distribution
        $genderStmt = $db->query("
            SELECT gender, COUNT(*) as count 
            FROM members 
            WHERE status != 'Archived'
            GROUP BY gender
        ");
        $membersByGender = $genderStmt->fetchAll();
        
        // Pending approvals
        $approvalsStmt = $db->query("
            SELECT COUNT(*) as total FROM sensitive_change_requests WHERE status = 'PENDING'
        ");
        $pendingApprovals = $approvalsStmt->fetch()['total'];
        
        // Pending leave requests
        $leavesStmt = $db->query("
            SELECT COUNT(*) as total FROM leave_requests WHERE status = 'PENDING'
        ");
        $pendingLeaves = $leavesStmt->fetch()['total'];
        
        // Recent activities
        $auditStmt = $db->query("
            SELECT * FROM audit_logs 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $recentActivities = $auditStmt->fetchAll();
        
        // Active HR officers
        $hrStmt = $db->query("
            SELECT COUNT(*) as total FROM hr_officers WHERE status = 'Active'
        ");
        $activeHrOfficers = $hrStmt->fetch()['total'];
        
        $dashboard = [
            'summary' => [
                'total_members' => $totalMembers,
                'pending_approvals' => $pendingApprovals,
                'pending_leaves' => $pendingLeaves,
                'active_hr_officers' => $activeHrOfficers
            ],
            'members_by_department' => $membersByDept,
            'members_by_class' => $membersByClass,
            'members_by_gender' => $membersByGender,
            'recent_activities' => $recentActivities
        ];
        
        return sendSuccess($dashboard, 'Dashboard data fetched');
    } catch (Exception $e) {
        return sendError('Error fetching dashboard data: ' . $e->getMessage(), 400);
    }
}
