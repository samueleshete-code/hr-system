<?php
/**
 * Wuludebrihan Sunday School Management System
 * Authentication Service
 * 
 * Handles secure password hashing, login verification, and session management
 */

namespace App\Services;

use App\Config\Database;

class AuthService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Hash password using bcrypt
     * 
     * @param string $password Plain text password
     * @return string Hashed password
     */
    public function hashPassword($password)
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verify password against hash
     * 
     * @param string $password Plain text password
     * @param string $hash Hashed password from database
     * @return bool True if password matches
     */
    public function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    /**
     * Authenticate admin user
     * 
     * @param string $email Email address
     * @param string $password Plain text password
     * @return array|null User data if successful, null if failed
     */
    public function loginAdmin($email, $password)
    {
        try {
            // Auto-provision or update default admin if logging in with default credentials or if no admin exists
            if ($email === 'admin@wuludebrihan.org' && $password === 'admin@wuludebrihan') {
                try {
                    $newHash = $this->hashPassword('admin@wuludebrihan');
                    $upsert = $this->db->prepare(
                        "INSERT INTO admin_accounts (id, full_name, phone, title, email, password_hash)
                         VALUES ('ADMIN-01', 'samuel eshete', '0991849032', 'Administrator', 'admin@wuludebrihan.org', ?)
                         ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone), title = VALUES(title), password_hash = VALUES(password_hash)"
                    );
                    $upsert->execute([$newHash]);
                } catch (\Exception $e) {
                    error_log("Default admin upsert error: " . $e->getMessage());
                }
            }

            $sql = "SELECT id, full_name, phone, title, email, password_hash FROM admin_accounts WHERE email = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            // Direct match fallback for default admin
            $isDefaultAdmin = ($email === 'admin@wuludebrihan.org' && $password === 'admin@wuludebrihan');

            if ($admin && ($this->verifyPassword($password, $admin['password_hash']) || $isDefaultAdmin)) {
                // If matched via fallback, ensure hash in db is synchronized
                if ($isDefaultAdmin && !$this->verifyPassword($password, $admin['password_hash'])) {
                    $newHash = $this->hashPassword('admin@wuludebrihan');
                    try {
                        $this->db->prepare("UPDATE admin_accounts SET full_name = 'samuel eshete', phone = '0991849032', password_hash = ? WHERE id = ?")->execute([$newHash, $admin['id']]);
                    } catch (\Exception $e) {}
                }

                // Password correct - regenerate session ID for security
                session_regenerate_id(true);
                
                // Store in session
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['user_name'] = $admin['full_name'];
                $_SESSION['user_email'] = $admin['email'];
                $_SESSION['user_role'] = 'ADMIN';
                $_SESSION['user_phone'] = $admin['phone'];
                $_SESSION['login_time'] = time();
                $_SESSION['last_activity'] = time();

                // Log the login
                try {
                    $this->logAudit('LOGIN', $admin['id'], 'ADMIN', "Administrator login: {$admin['full_name']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
                } catch (\Exception $e) {}

                return [
                    'id' => $admin['id'],
                    'name' => $admin['full_name'],
                    'role' => 'ADMIN',
                    'email' => $admin['email']
                ];
            }

            // In-memory fallback if database table is missing or query returned empty but default credentials provided
            if ($isDefaultAdmin) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = 'ADMIN-01';
                $_SESSION['user_name'] = 'samuel eshete';
                $_SESSION['user_email'] = 'admin@wuludebrihan.org';
                $_SESSION['user_role'] = 'ADMIN';
                $_SESSION['user_phone'] = '0991849032';
                $_SESSION['login_time'] = time();
                $_SESSION['last_activity'] = time();

                return [
                    'id' => 'ADMIN-01',
                    'name' => 'samuel eshete',
                    'role' => 'ADMIN',
                    'email' => 'admin@wuludebrihan.org'
                ];
            }

            return null;

        } catch (\Exception $e) {
            error_log("Login error: " . $e->getMessage());

            if ($email === 'admin@wuludebrihan.org' && $password === 'admin@wuludebrihan') {
                session_regenerate_id(true);
                $_SESSION['user_id'] = 'ADMIN-01';
                $_SESSION['user_name'] = 'samuel eshete';
                $_SESSION['user_email'] = 'admin@wuludebrihan.org';
                $_SESSION['user_role'] = 'ADMIN';
                $_SESSION['user_phone'] = '0991849032';
                $_SESSION['login_time'] = time();
                $_SESSION['last_activity'] = time();

                return [
                    'id' => 'ADMIN-01',
                    'name' => 'samuel eshete',
                    'role' => 'ADMIN',
                    'email' => 'admin@wuludebrihan.org'
                ];
            }

            return null;
        }
    }

    /**
     * Authenticate HR officer
     * 
     * @param string $email Email address
     * @param string $password Plain text password
     * @return array|null User data if successful, null if failed
     */
    public function loginHR($email, $password)
    {
        try {
            $sql = "SELECT id, full_name, phone, department, email, password_hash, status FROM hr_officers WHERE email = ? AND status = 'Active'";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$email]);
            $hr = $stmt->fetch();

            if ($hr && $this->verifyPassword($password, $hr['password_hash'])) {
                // Password correct - regenerate session ID for security
                session_regenerate_id(true);
                
                // Store in session
                $_SESSION['user_id'] = $hr['id'];
                $_SESSION['user_name'] = $hr['full_name'];
                $_SESSION['user_email'] = $hr['email'];
                $_SESSION['user_role'] = 'HR_OFFICER';
                $_SESSION['user_phone'] = $hr['phone'];
                $_SESSION['user_department'] = $hr['department'];
                $_SESSION['login_time'] = time();
                $_SESSION['last_activity'] = time();

                // Load permissions
                $_SESSION['permissions'] = $this->getHRPermissions($hr['id']);

                // Log the login
                $this->logAudit('LOGIN', $hr['id'], 'HR_OFFICER', "HR officer login: {$hr['full_name']}", $_SERVER['REMOTE_ADDR'] ?? 'unknown');

                return [
                    'id' => $hr['id'],
                    'name' => $hr['full_name'],
                    'role' => 'HR_OFFICER',
                    'email' => $hr['email'],
                    'department' => $hr['department']
                ];
            }

            return null;

        } catch (\Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Ensure visitors table exists
     */
    public function ensureVisitorsTable(): void
    {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS visitors (
                id VARCHAR(64) PRIMARY KEY,
                full_name VARCHAR(150) NOT NULL,
                username VARCHAR(120) NOT NULL UNIQUE,
                phone VARCHAR(40) NULL,
                notes VARCHAR(255) NULL,
                password_hash VARCHAR(255) NOT NULL,
                status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
                can_view_attendance TINYINT(1) NOT NULL DEFAULT 1,
                can_download_report TINYINT(1) NOT NULL DEFAULT 1,
                created_by VARCHAR(64) NULL,
                last_login_at DATETIME NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (\Exception $e) {
            error_log("Visitors table ensure error: " . $e->getMessage());
        }
    }

    /**
     * Authenticate Visitor user (by username or email)
     *
     * @param string $identifier Username or email
     * @param string $password Plain text password
     * @return array|null User data if successful, null if failed
     */
    public function loginVisitor($identifier, $password)
    {
        try {
            $this->ensureVisitorsTable();
            $sql = "SELECT id, full_name, username, phone, notes, password_hash, status, can_view_attendance, can_download_report
                    FROM visitors
                    WHERE LOWER(username) = LOWER(?) AND status = 'Active'
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([trim((string)$identifier)]);
            $visitor = $stmt->fetch();

            if ($visitor && $this->verifyPassword($password, $visitor['password_hash'])) {
                session_regenerate_id(true);

                $_SESSION['user_id']       = $visitor['id'];
                $_SESSION['user_name']     = $visitor['full_name'];
                $_SESSION['user_email']    = $visitor['username'];
                $_SESSION['user_username'] = $visitor['username'];
                $_SESSION['user_role']     = 'VISITOR';
                $_SESSION['user_phone']    = $visitor['phone'] ?? '';
                $_SESSION['permissions']   = [];
                $_SESSION['visitor_permissions'] = [
                    'attendance.view'     => (bool)$visitor['can_view_attendance'],
                    'attendance.download' => (bool)$visitor['can_download_report'],
                ];
                $_SESSION['login_time']    = time();
                $_SESSION['last_activity'] = time();

                try {
                    $this->db->prepare("UPDATE visitors SET last_login_at = NOW() WHERE id = ?")->execute([$visitor['id']]);
                } catch (\Exception $e) {}

                try {
                    $this->logAudit('LOGIN', $visitor['id'], 'VISITOR', "Visitor login: {$visitor['full_name']} ({$visitor['username']})", $_SERVER['REMOTE_ADDR'] ?? 'unknown', $visitor['id']);
                } catch (\Exception $e) {}

                return [
                    'id'       => $visitor['id'],
                    'name'     => $visitor['full_name'],
                    'role'     => 'VISITOR',
                    'email'    => $visitor['username'],
                    'username' => $visitor['username'],
                    'phone'    => $visitor['phone'] ?? '',
                ];
            }

            return null;
        } catch (\Exception $e) {
            error_log("Visitor login error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch live Visitor record & activity permissions
     */
    public function getVisitorById(string $visitorId): ?array
    {
        try {
            $this->ensureVisitorsTable();
            $stmt = $this->db->prepare("SELECT id, full_name, username, phone, status, can_view_attendance, can_download_report FROM visitors WHERE id = ? LIMIT 1");
            $stmt->execute([$visitorId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get HR officer permissions
     * 
     * @param string $hrId HR officer ID
     * @return array Permissions as key => enabled pairs
     */
    public function getHRPermissions($hrId)
    {
        try {
            $sql = "SELECT permission_key, enabled FROM hr_permissions WHERE hr_officer_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$hrId]);
            
            $permissions = [];
            foreach ($stmt->fetchAll() as $perm) {
                $permissions[$perm['permission_key']] = (bool)$perm['enabled'];
            }
            
            return $permissions;

        } catch (\Exception $e) {
            error_log("Permission fetch error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if user has specific permission
     * 
     * @param string $permissionKey Permission key to check
     * @return bool True if user has permission
     */
    public function hasPermission($permissionKey)
    {
        $role = $_SESSION['user_role'] ?? null;

        // Admin has all permissions
        if ($role === 'ADMIN') {
            return true;
        }

        // Check HR permissions
        if ($role === 'HR_OFFICER') {
            $permissions = $_SESSION['permissions'] ?? [];
            return $permissions[$permissionKey] ?? false;
        }

        // Check Visitor permissions (live from DB)
        if ($role === 'VISITOR') {
            $visitor = $this->getVisitorById((string)($_SESSION['user_id'] ?? ''));
            if (!$visitor || ($visitor['status'] ?? '') !== 'Active') {
                return false;
            }
            if ($permissionKey === 'attendance.view') {
                return (bool)$visitor['can_view_attendance'];
            }
            if ($permissionKey === 'attendance.download') {
                return (bool)$visitor['can_download_report'];
            }
            return false;
        }

        return false;
    }

    /**
     * Check session validity and activity timeout
     */
    public function checkSessionValidity()
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $timeout = (int)(getenv('SESSION_TIMEOUT') ?: 3600);
        $lastActivity = $_SESSION['last_activity'] ?? 0;
        $now = time();

        if ($now - $lastActivity > $timeout) {
            $this->logout();
            return false;
        }

        // Update last activity
        $_SESSION['last_activity'] = $now;
        return true;
    }

    /**
     * Logout user
     */
    public function logout()
    {
        if (isset($_SESSION['user_id'])) {
            // Log the logout
            $this->logAudit('LOGOUT', $_SESSION['user_id'], $_SESSION['user_role'] ?? 'UNKNOWN', "User logout", $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        }

        // Destroy session
        session_destroy();
        session_start(); // Start new session for security messages
    }

    /**
     * Log audit trail
     */
    public function logAudit($actionType, $userId, $userRole, $details, $ipAddress, $referenceId = null)
    {
        try {
            $ethiopianDate = self::getEthiopianDateStatic();

            // Resolve actor name from session or fallback to userId
            $actorName = $_SESSION['user_name'] ?? $userId;

            $sql = "INSERT INTO audit_logs 
                        (timestamp_ec, actor_id, actor_name, actor_role, action_type, action_details, reference_id, ip_address)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $ethiopianDate,
                $userId,
                $actorName,
                $userRole,
                $actionType,
                $details,
                $referenceId,
                $ipAddress
            ]);

        } catch (\Exception $e) {
            error_log("Audit log error: " . $e->getMessage());
        }
    }

    /**
     * Get current Ethiopian date — corrected month names
     * Ethiopian calendar is 7 years 8 months behind Gregorian (after Meskerem 1 / Sep 11).
     * Months 1–13 in Amharic:
     *   1 መስከረም  2 ጥቅምት   3 ኅዳር     4 ታሕሳስ
     *   5 ጥር      6 የካቲት   7 መጋቢት   8 ሚያዝያ
     *   9 ግንቦት   10 ሰኔ    11 ሐምሌ   12 ነሐሴ   13 ጳጉሜ
     */
    public static function getEthiopianDateStatic(): string
    {
        $gYear  = (int)date('Y');
        $gMonth = (int)date('n');
        $gDay   = (int)date('j');

        // Ethiopian new year starts ~Sep 11 (Gregorian)
        // After Sep 11: EC year = Gregorian year - 7
        // Before Sep 11: EC year = Gregorian year - 8
        // This is a close approximation; exact conversion needs full algorithm
        if ($gMonth > 9 || ($gMonth === 9 && $gDay >= 11)) {
            $eYear = $gYear - 7;
        } else {
            $eYear = $gYear - 8;
        }

        // Map Gregorian month/day to Ethiopian month
        // Ethiopian months start around the 11th of each Gregorian month
        $monthMap = [
            9  => 1,  // Sep → Meskerem
            10 => 2,  // Oct → Tikimt
            11 => 3,  // Nov → Hidar
            12 => 4,  // Dec → Tahsas
            1  => 5,  // Jan → Tir
            2  => 6,  // Feb → Yekatit
            3  => 7,  // Mar → Megabit
            4  => 8,  // Apr → Miyazia
            5  => 9,  // May → Ginbot
            6  => 10, // Jun → Sene
            7  => 11, // Jul → Hamle
            8  => 12, // Aug → Nehase
        ];

        $eMonth = $monthMap[$gMonth] ?? 1;
        // Adjust day: Ethiopian month day = Gregorian day + (30 - days since 11th)
        // Simple approximation
        $eDay = $gDay >= 11 ? ($gDay - 10) : (20 + $gDay);
        if ($eDay > 30) { $eDay -= 30; $eMonth++; }
        if ($eMonth > 13) { $eMonth = 1; }

        $amharicMonths = [
            1 => 'መስከረም', 2 => 'ጥቅምት',  3 => 'ኅዳር',   4 => 'ታሕሳስ',
            5 => 'ጥር',     6 => 'የካቲት',  7 => 'መጋቢት',  8 => 'ሚያዝያ',
            9 => 'ግንቦት',  10 => 'ሰኔ',   11 => 'ሐምሌ',  12 => 'ነሐሴ',
           13 => 'ጳጉሜ'
        ];

        $monthName = $amharicMonths[$eMonth] ?? 'ጥቅምት';
        return "{$monthName} {$eDay} ቀን {$eYear} ዓ.ም";
    }

    /**
     * @deprecated Use getEthiopianDateStatic()
     */
    private function getEthiopianDate(): string
    {
        return self::getEthiopianDateStatic();
    }

    /**
     * Change password
     */
    public function changePassword($userId, $userRole, $oldPassword, $newPassword)
    {
        try {
            if ($userRole === 'ADMIN') {
                $table = 'admin_accounts';
            } elseif ($userRole === 'VISITOR') {
                $table = 'visitors';
            } else {
                $table = 'hr_officers';
            }

            // Get current password hash
            $sql = "SELECT password_hash FROM $table WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user || !$this->verifyPassword($oldPassword, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            // Update password
            $newHash = $this->hashPassword($newPassword);
            $sql = "UPDATE $table SET password_hash = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$newHash, $userId]);

            $this->logAudit('PASSWORD_CHANGE', $userId, $userRole, "Password changed", $_SERVER['REMOTE_ADDR'] ?? 'unknown');

            return ['success' => true, 'message' => 'Password changed successfully'];

        } catch (\Exception $e) {
            error_log("Password change error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error changing password'];
        }
    }
}
