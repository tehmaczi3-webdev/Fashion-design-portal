<?php
/**
 * AuthController - Handles authentication logic
 * No HTML output - returns JSON data only
 */

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/DesignerModel.php';

class AuthController {
    
    /**
     * Register new user
     * @param array $data Registration data
     * @return array Response with success status and message
     */
    public static function register($data) {
        try {
            // Validate required fields
            $required = ['name', 'email', 'password', 'role'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return ['success' => false, 'message' => "Field '{$field}' is required"];
                }
            }
            
            // Validate email format
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }
            
            // Validate role
            $validRoles = ['customer', 'designer'];
            if (!in_array($data['role'], $validRoles)) {
                return ['success' => false, 'message' => 'Invalid role'];
            }
            
            // Check if email exists
            if (UserModel::emailExists($data['email'])) {
                return ['success' => false, 'message' => 'Email already registered'];
            }
            
            // Validate password length
            if (strlen($data['password']) < 6) {
                return ['success' => false, 'message' => 'Password must be at least 6 characters'];
            }
            
            // Create user
            $userId = UserModel::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'phone' => $data['phone'] ?? null
            ]);
            
            if (!$userId) {
                return ['success' => false, 'message' => 'Failed to create user'];
            }
            
            // If designer, create designer profile
            if ($data['role'] === 'designer') {
                $designerId = DesignerModel::create($userId, [
                    'location' => $data['location'] ?? null,
                    'bio' => $data['bio'] ?? null,
                    'specialty' => $data['specialty'] ?? null
                ]);
                
                if (!$designerId) {
                    // Rollback user creation
                    UserModel::delete($userId);
                    return ['success' => false, 'message' => 'Failed to create designer profile'];
                }
                
                // Assign categories to designer if provided
                if (!empty($data['categories']) && is_array($data['categories'])) {
                    foreach ($data['categories'] as $categoryId) {
                        DesignerModel::addCategory($designerId, (int)$categoryId);
                    }
                }
            }
            
            // Get user data for auto-login
            $user = UserModel::getById($userId);
            
            // Start session and set user data
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            // Get designer ID if user is designer
            if ($user['role'] === 'designer') {
                $designer = DesignerModel::getByUserId($user['id']);
                if ($designer) {
                    $_SESSION['designer_id'] = $designer['id'];
                }
            }
            
            // Generate and send verification email (optional - comment out if not needed)
            // require_once __DIR__ . '/../includes/email_util.php';
            // $token = EmailUtility::generateToken();
            // UserModel::setVerificationToken($userId, $token);
            // EmailUtility::sendVerificationEmail($user['email'], $user['name'], $token);
            
            return [
                'success' => true,
                'message' => 'Registration successful',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("AuthController::register Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }
    
    /**
     * Login user
     * @param array $data Login data (email, password)
     * @return array Response with success status, message, and user data
     */
    public static function login($data) {
        try {
            // Validate required fields
            if (empty($data['email']) || empty($data['password'])) {
                return ['success' => false, 'message' => 'Email and password are required'];
            }
            
            // Verify credentials
            $user = UserModel::verifyCredentials($data['email'], $data['password']);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Start session
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            // Get designer ID if user is designer
            if ($user['role'] === 'designer') {
                $designer = DesignerModel::getByUserId($user['id']);
                if ($designer) {
                    $_SESSION['designer_id'] = $designer['id'];
                }
            }
            
            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("AuthController::login Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed'];
        }
    }
    
    /**
     * Logout user
     * @return array Response with success status and message
     */
    public static function logout() {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Clear all session variables
            session_unset();
            
            // Destroy session
            session_destroy();
            
            return ['success' => true, 'message' => 'Logout successful'];
            
        } catch (Exception $e) {
            error_log("AuthController::logout Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Logout failed'];
        }
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public static function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Get current user ID
     * @return int|null
     */
    public static function getUserId() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user role
     * @return string|null
     */
    public static function getUserRole() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['user_role'] ?? null;
    }
    
    /**
     * Get current user data
     * @return array|null
     */
    public static function getCurrentUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'role' => $_SESSION['user_role']
        ];
    }
    
    /**
     * Require authentication
     * @param string $role Required role (optional)
     * @return bool
     */
    public static function requireAuth($role = null) {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        if ($role && self::getUserRole() !== $role) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get redirect URL based on role
     * @param string $role User role
     * @return string Redirect URL
     */
    public static function getRedirectUrl($role) {
        switch ($role) {
            case 'admin':
                return '/admin/dashboard.html';
            case 'designer':
                return '/designer/dashboard.html';
            case 'customer':
                return '/customer/dashboard.html';
            default:
                return '/index.html';
        }
    }
    
    /**
     * Get current user profile
     * @return array Response with success status and user data
     */
    public static function getUserProfile() {
        try {
            if (!self::isLoggedIn()) {
                return ['success' => false, 'message' => 'Not authenticated'];
            }
            
            $userId = self::getUserId();
            $user = UserModel::getById($userId);
            
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            return [
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'role' => $user['role'],
                    'created_at' => $user['created_at']
                ]
            ];
            
        } catch (Exception $e) {
            error_log("AuthController::getUserProfile Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get profile'];
        }
    }
    
    /**
     * Update current user profile
     * @param array $data Profile data to update
     * @return array Response with success status and message
     */
    public static function updateUserProfile($data) {
        try {
            if (!self::isLoggedIn()) {
                return ['success' => false, 'message' => 'Not authenticated'];
            }
            
            $userId = self::getUserId();
            
            // Validate required fields
            if (empty($data['name']) || empty($data['email'])) {
                return ['success' => false, 'message' => 'Name and email are required'];
            }
            
            // Validate email format
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }
            
            // Check if email is already used by another user
            $existingUser = UserModel::getByEmail($data['email']);
            if ($existingUser && $existingUser['id'] != $userId) {
                return ['success' => false, 'message' => 'Email already in use by another account'];
            }
            
            // Update user
            $updateData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null
            ];
            
            $success = UserModel::update($userId, $updateData);
            
            if (!$success) {
                return ['success' => false, 'message' => 'Failed to update profile'];
            }
            
            // Update session data
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['user_name'] = $data['name'];
            $_SESSION['user_email'] = $data['email'];
            
            return ['success' => true, 'message' => 'Profile updated successfully'];
            
        } catch (Exception $e) {
            error_log("AuthController::updateUserProfile Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update profile'];
        }
    }
    
    /**
     * Change current user password
     * @param array $data Password data (current_password, new_password)
     * @return array Response with success status and message
     */
    public static function changePassword($data) {
        try {
            if (!self::isLoggedIn()) {
                return ['success' => false, 'message' => 'Not authenticated'];
            }
            
            $userId = self::getUserId();
            $user = UserModel::getById($userId);
            
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            // Validate required fields
            if (empty($data['current_password']) || empty($data['new_password'])) {
                return ['success' => false, 'message' => 'Current password and new password are required'];
            }
            
            // Verify current password
            if (!password_verify($data['current_password'], $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Validate new password length
            if (strlen($data['new_password']) < 6) {
                return ['success' => false, 'message' => 'New password must be at least 6 characters'];
            }
            
            // Update password
            $success = UserModel::update($userId, ['password' => $data['new_password']]);
            
            if (!$success) {
                return ['success' => false, 'message' => 'Failed to change password'];
            }
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (Exception $e) {
            error_log("AuthController::changePassword Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }
    
    /**
     * Verify email with token
     * @param string $token Verification token
     * @return array Response with success status and message
     */
    public static function verifyEmail($token) {
        try {
            // Find user by verification token
            $user = UserModel::findByVerificationToken($token);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid verification token'];
            }
            
            // Check if already verified
            if ($user['email_verified']) {
                return ['success' => true, 'message' => 'Email already verified'];
            }
            
            // Update verification status
            $success = UserModel::setEmailVerified($user['id'], true);
            
            if (!$success) {
                return ['success' => false, 'message' => 'Failed to verify email'];
            }
            
            return ['success' => true, 'message' => 'Email verified successfully'];
            
        } catch (Exception $e) {
            error_log("AuthController::verifyEmail Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to verify email'];
        }
    }
    
    /**
     * Resend verification email
     * @param array $data Data containing email
     * @return array Response with success status and message
     */
    public static function resendVerification($data) {
        try {
            // Validate email
            if (empty($data['email'])) {
                return ['success' => false, 'message' => 'Email is required'];
            }
            
            // Find user by email
            $user = UserModel::getByEmail($data['email']);
            
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            // Check if already verified
            if ($user['email_verified']) {
                return ['success' => true, 'message' => 'Email already verified'];
            }
            
            // Generate new verification token
            require_once __DIR__ . '/../includes/email_util.php';
            $token = EmailUtility::generateToken();
            
            // Save token
            UserModel::setVerificationToken($user['id'], $token);
            
            // Send verification email
            EmailUtility::sendVerificationEmail($user['email'], $user['name'], $token);
            
            return ['success' => true, 'message' => 'Verification email sent'];
            
        } catch (Exception $e) {
            error_log("AuthController::resendVerification Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to resend verification email'];
        }
    }
    
    /**
     * Request password reset
     * @param array $data Data containing email
     * @return array Response with success status and message
     */
    public static function forgotPassword($data) {
        try {
            // Validate email
            if (empty($data['email'])) {
                return ['success' => false, 'message' => 'Email is required'];
            }
            
            // Find user by email
            $user = UserModel::getByEmail($data['email']);
            
            if (!$user) {
                // Don't reveal if user exists
                return ['success' => true, 'message' => 'If the email exists, a reset link has been sent'];
            }
            
            // Generate reset token
            require_once __DIR__ . '/../includes/email_util.php';
            $token = EmailUtility::generateToken();
            
            // Save token (expires in 1 hour)
            UserModel::setPasswordResetToken($user['id'], $token, 1);
            
            // Send reset email
            EmailUtility::sendPasswordResetEmail($user['email'], $user['name'], $token);
            
            return ['success' => true, 'message' => 'Password reset link sent to your email'];
            
        } catch (Exception $e) {
            error_log("AuthController::forgotPassword Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to process password reset request'];
        }
    }
    
    /**
     * Reset password with token
     * @param array $data Data containing token and new_password
     * @return array Response with success status and message
     */
    public static function resetPassword($data) {
        try {
            // Validate required fields
            if (empty($data['token']) || empty($data['new_password'])) {
                return ['success' => false, 'message' => 'Token and new password are required'];
            }
            
            // Find user by reset token
            $user = UserModel::findByResetToken($data['token']);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid or expired reset token'];
            }
            
            // Validate password length
            if (strlen($data['new_password']) < 6) {
                return ['success' => false, 'message' => 'Password must be at least 6 characters'];
            }
            
            // Update password
            $success = UserModel::update($user['id'], ['password' => $data['new_password']]);
            
            if (!$success) {
                return ['success' => false, 'message' => 'Failed to reset password'];
            }
            
            // Clear reset token
            UserModel::clearResetToken($user['id']);
            
            return ['success' => true, 'message' => 'Password reset successfully'];
            
        } catch (Exception $e) {
            error_log("AuthController::resetPassword Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to reset password'];
        }
    }
}
?>
