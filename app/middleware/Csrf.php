<?php
/**
 * Wuludebrihan Sunday School Management System
 * CSRF Protection Middleware
 * 
 * Prevents Cross-Site Request Forgery attacks
 */

namespace App\Middleware;

class Csrf
{
    /**
     * Generate CSRF token for session
     */
    public static function generateToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Get current CSRF token
     */
    public static function getToken()
    {
        return $_SESSION['csrf_token'] ?? null;
    }

    /**
     * Verify CSRF token from request
     * 
     * @param string $token Token to verify (from form or header)
     * @return bool True if token is valid
     */
    public static function verifyToken($token)
    {
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Verify CSRF token and send error if invalid
     * Used for API endpoints
     */
    public static function verifyTokenOrFail()
    {
        // Get token from multiple sources
        $token = $_POST['csrf_token'] ?? 
                 $_GET['csrf_token'] ?? 
                 (isset(getallheaders()['X-CSRF-Token']) ? getallheaders()['X-CSRF-Token'] : null);

        if (!$token || !self::verifyToken($token)) {
            \App\Helpers\ResponseHelper::forbidden('Invalid CSRF token');
        }

        return true;
    }

    /**
     * Get CSRF token HTML input field
     */
    public static function inputField($name = 'csrf_token')
    {
        $token = self::generateToken();
        return sprintf('<input type="hidden" name="%s" value="%s">', 
            htmlspecialchars($name), 
            htmlspecialchars($token)
        );
    }

    /**
     * Get CSRF token as meta tag
     */
    public static function metaTag($name = 'csrf-token')
    {
        $token = self::generateToken();
        return sprintf('<meta name="%s" content="%s">', 
            htmlspecialchars($name), 
            htmlspecialchars($token)
        );
    }
}
