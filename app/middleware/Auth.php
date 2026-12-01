<?php
/**
 * Wuludebrihan Sunday School Management System
 * Authentication Middleware
 * 
 * Verifies user session and validates authentication before accessing protected resources
 */

namespace App\Middleware;

use App\Helpers\ResponseHelper;

class Auth
{
    /**
     * Require authentication.
     * - For API requests (URL contains /api/ or request expects JSON): returns JSON 401.
     * - For page requests: redirects to login.php.
     */
    public static function requireLogin()
    {
        $authService = new \App\Services\AuthService();

        if (!$authService->checkSessionValidity()) {
            self::handleUnauthenticated('Session expired or invalid. Please login again.');
        }

        // Enforce live Active status & permissions for Visitor accounts
        if (($_SESSION['user_role'] ?? '') === 'VISITOR') {
            $visitor = $authService->getVisitorById((string)($_SESSION['user_id'] ?? ''));
            if (!$visitor || ($visitor['status'] ?? '') !== 'Active') {
                $authService->logout();
                self::handleUnauthenticated('Visitor account has been deactivated by Administrator.');
            }
            $_SESSION['user_name'] = $visitor['full_name'];
            $_SESSION['visitor_permissions'] = [
                'attendance.view'     => (bool)$visitor['can_view_attendance'],
                'attendance.download' => (bool)$visitor['can_download_report'],
            ];
        }

        return [
            'user_id'    => $_SESSION['user_id'],
            'user_name'  => $_SESSION['user_name'],
            'user_role'  => $_SESSION['user_role'],
            'user_email' => $_SESSION['user_email'] ?? ''
        ];
    }

    /**
     * Send 401/redirect depending on whether this is an API or page request.
     */
    private static function handleUnauthenticated(string $message = 'Please login to continue'): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $acceptsJson = str_contains($uri, '/api/')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
            || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

        if ($acceptsJson) {
            ResponseHelper::unauthorized($message);
        } else {
            // Page request — redirect to login
            $baseUrl  = defined('BASE_URL') ? BASE_URL : '';
            $loginUrl = $baseUrl . '/login.php?redirect=' . urlencode($uri);
            header('Location: ' . $loginUrl);
            exit;
        }
    }

    /**
     * Require admin role.
     * For API requests → JSON 403.
     * For page requests → redirect to dashboard with error.
     */
    public static function requireAdmin()
    {
        $user = self::requireLogin();

        if ($user['user_role'] !== 'ADMIN') {
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            $isApi = str_contains($uri, '/api/');
            if ($isApi) {
                ResponseHelper::forbidden('This action requires administrator privileges');
            } else {
                $baseUrl = defined('BASE_URL') ? BASE_URL : '';
                header('Location: ' . $baseUrl . '/dashboard.php?error=forbidden');
                exit;
            }
        }

        return $user;
    }

    /**
     * Require HR officer role.
     */
    public static function requireHR()
    {
        $user = self::requireLogin();

        if ($user['user_role'] !== 'HR_OFFICER') {
            ResponseHelper::forbidden('This action requires HR officer privileges');
        }

        return $user;
    }

    /**
     * Check specific permission
     */
    public static function requirePermission($permissionKey)
    {
        $user = self::requireLogin();
        
        $authService = new \App\Services\AuthService();
        if (!$authService->hasPermission($permissionKey)) {
            ResponseHelper::forbidden("You do not have permission to perform this action: $permissionKey");
        }
        
        return $user;
    }

    /**
     * Optional authentication - returns user if logged in, null otherwise
     */
    public static function optionalLogin()
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        $authService = new \App\Services\AuthService();
        if (!$authService->checkSessionValidity()) {
            return null;
        }
        
        return [
            'user_id' => $_SESSION['user_id'],
            'user_name' => $_SESSION['user_name'],
            'user_role' => $_SESSION['user_role']
        ];
    }

    /**
     * Check if user is admin
     */
    public static function isAdmin()
    {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'ADMIN';
    }

    /**
     * Check if user is HR
     */
    public static function isHR()
    {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'HR_OFFICER';
    }

    /**
     * Check if user is Visitor
     */
    public static function isVisitor()
    {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'VISITOR';
    }

    /**
     * Block Visitor from accessing non-attendance pages or write APIs
     */
    public static function rejectVisitor(string $message = 'Visitors can only view and download attendance reports.'): void
    {
        if (($_SESSION['user_role'] ?? '') !== 'VISITOR') {
            return;
        }
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $isApi = str_contains($uri, '/api/')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));
        if ($isApi) {
            ResponseHelper::forbidden($message);
        } else {
            $baseUrl = defined('BASE_URL') ? BASE_URL : '';
            header('Location: ' . $baseUrl . '/attendance.php?error=visitor_restricted');
            exit;
        }
    }
}
