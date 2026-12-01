<?php
/**
 * Authentication & Session Management Endpoints
 * LOGIN, LOGOUT, ROLE SWITCHING
 */

function handleAuth($method, $action, $id) {
    $db = getDBConnection();
    
    switch ($action) {
        // ====================================================================
        // LOGIN
        // ====================================================================
        case 'login':
            if ($method !== 'POST') {
                return sendError('Method not allowed', 405);
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $email = sanitizeInput($data['email'] ?? '');
            $password = $data['password'] ?? '';
            
            if (!$email || !$password) {
                return sendError('Email and password required', 400);
            }
            
            // Check admin account
            $stmt = $db->prepare("
                SELECT id, full_name, email, password_hash, title 
                FROM admin_accounts 
                WHERE email = ? OR phone = ?
            ");
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch();
            
            if ($user && hash_equals($user['password_hash'], hash('sha256', $password))) {
                $_SESSION['user'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = 'ADMIN';
                $_SESSION['email'] = $user['email'];
                
                logAudit('LOGIN_SUCCESS', 'Admin ' . $user['full_name'] . ' logged in');
                
                return sendSuccess([
                    'user_id' => $user['id'],
                    'name' => $user['full_name'],
                    'role' => 'ADMIN',
                    'email' => $user['email'],
                    'title' => $user['title']
                ], 'Login successful', 200);
            }
            
            // Check HR officer account
            $stmt = $db->prepare("
                SELECT id, full_name, email, password_hash, department, status 
                FROM hr_officers 
                WHERE (email = ? OR phone = ?) AND status = 'Active'
            ");
            $stmt->execute([$email, $email]);
            $officer = $stmt->fetch();
            
            if ($officer && hash_equals($officer['password_hash'], hash('sha256', $password))) {
                $_SESSION['user'] = $officer['id'];
                $_SESSION['user_name'] = $officer['full_name'];
                $_SESSION['role'] = 'HR_OFFICER';
                $_SESSION['email'] = $officer['email'];
                $_SESSION['department'] = $officer['department'];
                
                logAudit('LOGIN_SUCCESS', 'HR Officer ' . $officer['full_name'] . ' logged in');
                
                return sendSuccess([
                    'user_id' => $officer['id'],
                    'name' => $officer['full_name'],
                    'role' => 'HR_OFFICER',
                    'email' => $officer['email'],
                    'department' => $officer['department']
                ], 'Login successful', 200);
            }
            
            logAudit('LOGIN_FAILED', "Failed login attempt for email: $email");
            return sendError('Invalid email or password', 401);
            break;
        
        // ====================================================================
        // LOGOUT
        // ====================================================================
        case 'logout':
            if ($method !== 'POST') {
                return sendError('Method not allowed', 405);
            }
            
            $user = getCurrentUser();
            session_destroy();
            
            logAudit('LOGOUT', "User $user logged out");
            return sendSuccess([], 'Logged out successfully', 200);
            break;
        
        // ====================================================================
        // GET CURRENT USER
        // ====================================================================
        case 'me':
            if ($method !== 'GET') {
                return sendError('Method not allowed', 405);
            }
            
            $user = getCurrentUser();
            if (!$user) {
                return sendError('Not authenticated', 401);
            }
            
            return sendSuccess([
                'user_id' => $user,
                'name' => $_SESSION['user_name'] ?? '',
                'role' => $_SESSION['role'] ?? '',
                'email' => $_SESSION['email'] ?? ''
            ], 'User info fetched', 200);
            break;
        
        // ====================================================================
        // CHANGE PASSWORD
        // ====================================================================
        case 'change-password':
            if ($method !== 'POST') {
                return sendError('Method not allowed', 405);
            }
            
            requireAuth();
            
            $data = json_decode(file_get_contents('php://input'), true);
            $oldPassword = $data['oldPassword'] ?? '';
            $newPassword = $data['newPassword'] ?? '';
            $confirmPassword = $data['confirmPassword'] ?? '';
            
            if (!$oldPassword || !$newPassword || !$confirmPassword) {
                return sendError('All password fields required', 400);
            }
            
            if ($newPassword !== $confirmPassword) {
                return sendError('New passwords do not match', 400);
            }
            
            if (strlen($newPassword) < 6) {
                return sendError('Password must be at least 6 characters', 400);
            }
            
            $userId = getCurrentUser();
            $role = getCurrentRole();
            
            // Verify old password and update
            if ($role === 'ADMIN') {
                $stmt = $db->prepare("SELECT password_hash FROM admin_accounts WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                if (!$user || !hash_equals($user['password_hash'], hash('sha256', $oldPassword))) {
                    return sendError('Current password is incorrect', 400);
                }
                
                $newHash = hash('sha256', $newPassword);
                $updateStmt = $db->prepare("UPDATE admin_accounts SET password_hash = ? WHERE id = ?");
                $updateStmt->execute([$newHash, $userId]);
            } else {
                $stmt = $db->prepare("SELECT password_hash FROM hr_officers WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                if (!$user || !hash_equals($user['password_hash'], hash('sha256', $oldPassword))) {
                    return sendError('Current password is incorrect', 400);
                }
                
                $newHash = hash('sha256', $newPassword);
                $updateStmt = $db->prepare("UPDATE hr_officers SET password_hash = ? WHERE id = ?");
                $updateStmt->execute([$newHash, $userId]);
            }
            
            logAudit('PASSWORD_CHANGED', "User $userId changed password");
            return sendSuccess([], 'Password changed successfully', 200);
            break;
        
        default:
            return sendError('Auth action not found', 404);
    }
}
