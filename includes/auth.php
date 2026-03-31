<?php
/**
 * Fashion Connect - Authentication Helper
 * Provides session management and authentication functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Get current user ID
 * @return int|null
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user name
 * @return string|null
 */
function getUserName() {
    return $_SESSION['user_name'] ?? null;
}

/**
 * Get current user email
 * @return string|null
 */
function getUserEmail() {
    return $_SESSION['user_email'] ?? null;
}

/**
 * Get current user role
 * @return string|null
 */
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Get current designer ID (if user is designer)
 * @return int|null
 */
function getDesignerId() {
    return $_SESSION['designer_id'] ?? null;
}

/**
 * Get all session data
 * @return array
 */
function getSessionData() {
    return [
        'user_id' => getUserId(),
        'user_name' => getUserName(),
        'user_email' => getUserEmail(),
        'user_role' => getUserRole(),
        'designer_id' => getDesignerId(),
        'logged_in' => isLoggedIn()
    ];
}

/**
 * Set session data
 * @param array $data User data
 */
function setSessionData($data) {
    $_SESSION['user_id'] = $data['id'];
    $_SESSION['user_name'] = $data['name'];
    $_SESSION['user_email'] = $data['email'];
    $_SESSION['user_role'] = $data['role'];
    $_SESSION['logged_in'] = true;
}

/**
 * Set designer session data
 * @param int $designerId Designer ID
 */
function setDesignerSession($designerId) {
    $_SESSION['designer_id'] = $designerId;
}

/**
 * Clear session data (logout)
 */
function clearSession() {
    session_unset();
    session_destroy();
}

/**
 * Require authentication
 * Redirects to login page if not logged in
 * @param string $role Required role (optional)
 */
function requireAuth($role = null) {
    if (!isLoggedIn()) {
        header('Location: /fashion_connect/login.html');
        exit;
    }
    
    if ($role && getUserRole() !== $role) {
        header('Location: /fashion_connect/index.html');
        exit;
    }
}

/**
 * Require guest (not logged in)
 * Redirects to dashboard if already logged in
 */
function requireGuest() {
    if (isLoggedIn()) {
        $role = getUserRole();
        switch ($role) {
            case 'admin':
                header('Location: /fashion_connect/admin/dashboard.html');
                break;
            case 'designer':
                header('Location: /fashion_connect/designer/dashboard.html');
                break;
            case 'customer':
                header('Location: /fashion_connect/customer/dashboard.html');
                break;
            default:
                header('Location: /fashion_connect/index.html');
        }
        exit;
    }
}

/**
 * Get redirect URL based on role
 * @param string $role User role
 * @return string Redirect URL
 */
function getRedirectUrl($role) {
    switch ($role) {
        case 'admin':
            return '/fashion_connect/admin/dashboard.html';
        case 'designer':
            return '/fashion_connect/designer/dashboard.html';
        case 'customer':
            return '/fashion_connect/customer/dashboard.html';
        default:
            return '/fashion_connect/index.html';
    }
}

/**
 * Check if user has specific role
 * @param string $role Role to check
 * @return bool
 */
function hasRole($role) {
    return getUserRole() === $role;
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Check if user is designer
 * @return bool
 */
function isDesigner() {
    return hasRole('designer');
}

/**
 * Check if user is customer
 * @return bool
 */
function isCustomer() {
    return hasRole('customer');
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token for forms
 * @return string
 */
function getCsrfToken() {
    return generateCsrfToken();
}
?>
