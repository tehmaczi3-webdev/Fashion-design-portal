<?php
/**
 * Fashion Connect - Helper Functions
 * Provides utility functions for the application
 */

/**
 * Sanitize input data
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Sanitize array data
 * @param array $data Input array
 * @return array Sanitized array
 */
function sanitizeArray($data) {
    $sanitized = [];
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $sanitized[$key] = sanitizeArray($value);
        } else {
            $sanitized[$key] = sanitize($value);
        }
    }
    return $sanitized;
}

/**
 * Validate email format
 * @param string $email Email to validate
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate date format
 * @param string $date Date string
 * @param string $format Expected format
 * @return bool
 */
function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Validate time format
 * @param string $time Time string
 * @param string $format Expected format
 * @return bool
 */
function isValidTime($time, $format = 'H:i') {
    $t = DateTime::createFromFormat($format, $time);
    return $t && $t->format($format) === $time;
}

/**
 * Format date for display
 * @param string $date Date string
 * @param string $format Output format
 * @return string Formatted date
 */
function formatDate($date, $format = 'F j, Y') {
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

/**
 * Format time for display
 * @param string $time Time string
 * @param string $format Output format
 * @return string Formatted time
 */
function formatTime($time, $format = 'g:i A') {
    $timeObj = DateTime::createFromFormat('H:i:s', $time);
    if (!$timeObj) {
        $timeObj = DateTime::createFromFormat('H:i', $time);
    }
    return $timeObj ? $timeObj->format($format) : $time;
}

/**
 * Get relative time (e.g., "2 hours ago")
 * @param string $datetime Datetime string
 * @return string Relative time
 */
function getRelativeTime($datetime) {
    $now = new DateTime();
    $date = new DateTime($datetime);
    $diff = $now->diff($date);
    
    if ($diff->y > 0) {
        return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    }
    if ($diff->m > 0) {
        return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    }
    if ($diff->d > 0) {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    }
    if ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    }
    if ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    }
    return 'Just now';
}

/**
 * Generate random string
 * @param int $length String length
 * @return string Random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Hash password
 * @param string $password Plain password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 * @param string $password Plain password
 * @param string $hash Hashed password
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Redirect to URL
 * @param string $url URL to redirect to
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Redirect with message
 * @param string $url URL to redirect to
 * @param string $message Message to display
 * @param string $type Message type (success, error, warning, info)
 */
function redirectWithMessage($url, $message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    redirect($url);
}

/**
 * Get flash message
 * @return array|null Flash message data
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'message' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * Check if flash message exists
 * @return bool
 */
function hasFlashMessage() {
    return isset($_SESSION['flash_message']);
}

/**
 * Get status badge HTML
 * @param string $status Status value
 * @return string HTML badge
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'accepted' => '<span class="badge badge-success">Accepted</span>',
        'rejected' => '<span class="badge badge-danger">Rejected</span>',
        'completed' => '<span class="badge badge-info">Completed</span>',
        'cancelled' => '<span class="badge badge-danger">Cancelled</span>',
        'active' => '<span class="badge badge-success">Active</span>',
        'inactive' => '<span class="badge badge-danger">Inactive</span>',
        'read' => '<span class="badge badge-info">Read</span>',
        'unread' => '<span class="badge badge-warning">Unread</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Truncate text
 * @param string $text Text to truncate
 * @param int $length Maximum length
 * @param string $suffix Suffix to add
 * @return string Truncated text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Get file extension
 * @param string $filename Filename
 * @return string File extension
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Check if file type is allowed
 * @param string $filename Filename
 * @param array $allowedTypes Allowed file types
 * @return bool
 */
function isAllowedFileType($filename, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
    $extension = getFileExtension($filename);
    return in_array($extension, $allowedTypes);
}

/**
 * Generate unique filename
 * @param string $originalName Original filename
 * @return string Unique filename
 */
function generateUniqueFilename($originalName) {
    $extension = getFileExtension($originalName);
    $uniqueName = uniqid() . '_' . time() . '.' . $extension;
    return $uniqueName;
}

/**
 * Get base URL
 * @return string Base URL
 */
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = '/fashion_connect';
    return "$protocol://$host$path";
}

/**
 * Get asset URL
 * @param string $path Asset path
 * @return string Full asset URL
 */
function asset($path) {
    return getBaseUrl() . '/' . ltrim($path, '/');
}

/**
 * Debug variable
 * @param mixed $var Variable to debug
 * @param bool $die Whether to stop execution
 */
function debug($var, $die = true) {
    echo '<pre>';
    print_r($var);
    echo '</pre>';
    if ($die) {
        die();
    }
}

/**
 * Log message
 * @param string $message Log message
 * @param string $level Log level
 */
function logMessage($message, $level = 'info') {
    $logFile = __DIR__ . '/../logs/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

/**
 * Get current page name
 * @return string Page name
 */
function getCurrentPage() {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $page = basename($path, '.html');
    return $page ?: 'index';
}

/**
 * Check if current page matches
 * @param string $page Page name
 * @return bool
 */
function isCurrentPage($page) {
    return getCurrentPage() === $page;
}

/**
 * Get pagination data
 * @param int $total Total records
 * @param int $perPage Records per page
 * @param int $currentPage Current page
 * @return array Pagination data
 */
function getPagination($total, $perPage = 10, $currentPage = 1) {
    $totalPages = ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}
?>
