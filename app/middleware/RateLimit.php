<?php
/**
 * Wuludebrihan Sunday School Management System
 * Rate Limiting Middleware
 * 
 * Prevents brute force attacks on login and other sensitive endpoints
 */

namespace App\Middleware;

use App\Config\Database;

class RateLimit
{
    private static $db = null;

    /**
     * Check if request is rate limited
     * 
     * @param string $identifier Unique identifier (IP, email, etc)
     * @param string $action Action being limited (login, password_reset, etc)
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $windowSeconds Time window in seconds
     * @return bool True if request is allowed, false if rate limited
     */
    public static function checkLimit($identifier, $action, $maxAttempts = 5, $windowSeconds = 900)
    {
        $key = "ratelimit:{$action}:{$identifier}";
        $attempts = self::getAttempts($key);

        if ($attempts >= $maxAttempts) {
            return false;
        }

        return true;
    }

    /**
     * Record an attempt for rate limiting
     * 
     * @param string $identifier Unique identifier
     * @param string $action Action being tracked
     * @param int $windowSeconds Time window for tracking
     */
    public static function recordAttempt($identifier, $action, $windowSeconds = 900)
    {
        $key = "ratelimit:{$action}:{$identifier}";
        $attempts = self::getAttempts($key);
        
        // Store in session since we don't have Redis
        $_SESSION[$key] = [
            'count' => $attempts + 1,
            'last_attempt' => time(),
            'expires' => time() + $windowSeconds
        ];
    }

    /**
     * Get current attempt count
     */
    private static function getAttempts($key)
    {
        if (!isset($_SESSION[$key])) {
            return 0;
        }

        $data = $_SESSION[$key];

        // Check if window has expired
        if (time() > $data['expires']) {
            unset($_SESSION[$key]);
            return 0;
        }

        return $data['count'] ?? 0;
    }

    /**
     * Clear attempts for an identifier
     */
    public static function clearAttempts($identifier, $action)
    {
        $key = "ratelimit:{$action}:{$identifier}";
        unset($_SESSION[$key]);
    }

    /**
     * Get remaining attempts
     */
    public static function getRemainingAttempts($identifier, $action, $maxAttempts = 5)
    {
        $key = "ratelimit:{$action}:{$identifier}";
        $attempts = self::getAttempts($key);
        return max(0, $maxAttempts - $attempts);
    }

    /**
     * Check login rate limit and send response if limited
     */
    public static function checkLoginRateLimit($email)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $maxAttempts = (int)(getenv('RATE_LIMIT_LOGIN') ?: 5);
        $windowSeconds = (int)(getenv('RATE_LIMIT_WINDOW') ?: 900); // 15 minutes

        if (!self::checkLimit($ip, 'login', $maxAttempts, $windowSeconds)) {
            \App\Helpers\ResponseHelper::error(
                'Too many login attempts. Please try again later.',
                429 // Too Many Requests
            );
        }

        // Record this attempt
        self::recordAttempt($ip, 'login', $windowSeconds);

        // Also rate limit by email for additional security
        if (!self::checkLimit($email, 'login_email', $maxAttempts, $windowSeconds)) {
            \App\Helpers\ResponseHelper::error(
                'Too many login attempts. Please try again later.',
                429
            );
        }

        self::recordAttempt($email, 'login_email', $windowSeconds);
    }

    /**
     * Clear rate limit after successful login
     */
    public static function clearLoginRateLimit($email)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        self::clearAttempts($ip, 'login');
        self::clearAttempts($email, 'login_email');
    }
}
