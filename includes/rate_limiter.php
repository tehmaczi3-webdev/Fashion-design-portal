<?php
/**
 * Fashion Connect - Rate Limiting Middleware
 * Provides rate limiting specifically for authentication endpoints
 * Returns HTTP 429 with proper headers when limit is exceeded
 */

class RateLimiter {
    
    /**
     * Rate limit configurations for auth endpoints
     * Format: 'endpoint_path' => ['max_requests' => X, 'window_seconds' => Y]
     */
    private static $authRateLimits = [
        '/api/auth/login' => [
            'max_requests' => 5,
            'window_seconds' => 60,  // 5 attempts per minute
            'identifier' => 'login'
        ],
        '/api/auth/register' => [
            'max_requests' => 5,
            'window_seconds' => 60,  // 5 attempts per minute
            'identifier' => 'register'
        ],
        '/api/auth/logout' => [
            'max_requests' => 10,
            'window_seconds' => 60,  // 10 attempts per minute
            'identifier' => 'logout'
        ],
        '/api/auth/check' => [
            'max_requests' => 30,
            'window_seconds' => 60,  // 30 checks per minute (session refresh)
            'identifier' => 'check'
        ],
        '/api/user/password' => [
            'max_requests' => 3,
            'window_seconds' => 60,  // 3 attempts per minute (password change - very restrictive)
            'identifier' => 'password_change'
        ],
        '/api/user/profile' => [
            'max_requests' => 10,
            'window_seconds' => 60,  // 10 attempts per minute
            'identifier' => 'profile'
        ],
        // New email verification and password reset endpoints
        '/api/auth/verify-email' => [
            'max_requests' => 5,
            'window_seconds' => 60,  // 5 attempts per minute
            'identifier' => 'verify_email'
        ],
        '/api/auth/resend-verification' => [
            'max_requests' => 3,
            'window_seconds' => 60,  // 3 per minute - prevent abuse
            'identifier' => 'resend_verification'
        ],
        '/api/auth/forgot-password' => [
            'max_requests' => 3,
            'window_seconds' => 60,  // 3 per minute - very restrictive
            'identifier' => 'forgot_password'
        ],
        '/api/auth/reset-password' => [
            'max_requests' => 5,
            'window_seconds' => 60,  // 5 attempts per minute
            'identifier' => 'reset_password'
        ]
    ];
    
    /**
     * Storage file for rate limit counters
     */
    private static $storageFile = __DIR__ . '/../logs/rate_limits.json';
    
    /**
     * Check if rate limit is exceeded for the given endpoint
     * @param string $endpoint The API endpoint path
     * @return array [allowed => bool, remaining => int, reset_time => int, retry_after => int]
     */
    public static function check($endpoint) {
        // Only apply rate limiting to auth endpoints
        if (!isset(self::$authRateLimits[$endpoint])) {
            // Not a rate-limited endpoint, allow request
            return [
                'allowed' => true,
                'remaining' => -1,
                'reset_time' => 0,
                'retry_after' => 0
            ];
        }
        
        $config = self::$authRateLimits[$endpoint];
        
        // Get client identifier (IP address)
        $clientIp = self::getClientIp();
        
        // Create unique key for this endpoint + client
        $key = $endpoint . '_' . $clientIp;
        
        // Get current counts from storage
        $counts = self::loadCounts();
        
        // Get current time
        $now = time();
        
        // Initialize or update the count for this key
        if (!isset($counts[$key])) {
            $counts[$key] = [
                'count' => 0,
                'window_start' => $now
            ];
        }
        
        // Check if we're in a new window
        if ($now - $counts[$key]['window_start'] >= $config['window_seconds']) {
            // Reset for new window
            $counts[$key] = [
                'count' => 0,
                'window_start' => $now
            ];
        }
        
        // Calculate remaining requests
        $remaining = max(0, $config['max_requests'] - $counts[$key]['count']);
        
        // Calculate reset time
        $resetTime = $counts[$key]['window_start'] + $config['window_seconds'];
        $retryAfter = max(0, $resetTime - $now);
        
        // Check if limit exceeded
        if ($counts[$key]['count'] >= $config['max_requests']) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_time' => $resetTime,
                'retry_after' => $retryAfter,
                'limit' => $config['max_requests'],
                'window' => $config['window_seconds']
            ];
        }
        
        // Increment counter (but don't save yet - we'll save periodically)
        $counts[$key]['count']++;
        self::saveCounts($counts);
        
        return [
            'allowed' => true,
            'remaining' => $remaining - 1,
            'reset_time' => $resetTime,
            'retry_after' => 0
        ];
    }
    
    /**
     * Apply rate limit and send 429 response if exceeded
     * @param string $endpoint The API endpoint path
     * @return bool True if request is allowed, false if rate limited
     */
    public static function limit($endpoint) {
        $result = self::check($endpoint);
        
        if (!$result['allowed']) {
            // Set HTTP response code
            http_response_code(429);
            
            // Set rate limit headers
            header('Content-Type: application/json');
            header('Retry-After: ' . $result['retry_after']);
            header('X-RateLimit-Limit: ' . $result['limit']);
            header('X-RateLimit-Remaining: 0');
            header('X-RateLimit-Reset: ' . $result['reset_time']);
            
            // Return JSON error response
            $response = [
                'success' => false,
                'message' => 'Too many requests. Please try again later.',
                'rate_limit' => [
                    'limit' => $result['limit'],
                    'window' => $result['window'],
                    'retry_after' => $result['retry_after'],
                    'reset_at' => date('Y-m-d H:i:s', $result['reset_time'])
                ]
            ];
            
            echo json_encode($response);
            return false;
        }
        
        // Set informational headers even for allowed requests
        if ($result['remaining'] >= 0) {
            header('X-RateLimit-Limit: ' . self::$authRateLimits[$endpoint]['max_requests']);
            header('X-RateLimit-Remaining: ' . $result['remaining']);
            header('X-RateLimit-Reset: ' . $result['reset_time']);
        }
        
        return true;
    }
    
    /**
     * Get client IP address
     * @return string
     */
    private static function getClientIp() {
        // Check for forwarded header (if behind proxy)
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if (!empty($ip)) {
            // Take first IP if multiple
            $ip = explode(',', $ip)[0];
            return trim($ip);
        }
        
        // Check for real IP header
        $ip = $_SERVER['HTTP_X_REAL_IP'] ?? '';
        if (!empty($ip)) {
            return trim($ip);
        }
        
        // Fall back to remote address
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Load rate limit counts from storage file
     * @return array
     */
    private static function loadCounts() {
        // Ensure logs directory exists
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        if (!file_exists(self::$storageFile)) {
            return [];
        }
        
        $content = file_get_contents(self::$storageFile);
        $data = json_decode($content, true);
        
        if (!is_array($data)) {
            return [];
        }
        
        // Clean up old entries (older than 1 hour)
        $now = time();
        $cleaned = [];
        foreach ($data as $key => $entry) {
            if (isset($entry['window_start']) && ($now - $entry['window_start']) < 3600) {
                $cleaned[$key] = $entry;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Save rate limit counts to storage file
     * @param array $counts
     */
    private static function saveCounts($counts) {
        $json = json_encode($counts);
        file_put_contents(self::$storageFile, $json, LOCK_EX);
    }
    
    /**
     * Get rate limit configuration for an endpoint
     * @param string $endpoint
     * @return array|null
     */
    public static function getConfig($endpoint) {
        return self::$authRateLimits[$endpoint] ?? null;
    }
    
    /**
     * Check if an endpoint requires rate limiting
     * @param string $endpoint
     * @return bool
     */
    public static function isRateLimitedEndpoint($endpoint) {
        return isset(self::$authRateLimits[$endpoint]);
    }
}

/**
 * Helper function to apply rate limiting to auth routes
 * Call this at the beginning of auth route handlers
 * @param string $endpoint The API endpoint path
 * @return bool True if request allowed, exits with 429 if limited
 */
function checkAuthRateLimit($endpoint) {
    return RateLimiter::limit($endpoint);
}