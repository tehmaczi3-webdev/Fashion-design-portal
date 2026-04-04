<?php
/**
 * AdminController - Handles admin logic
 * No HTML output - returns JSON data only
 */

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../controllers/AuthController.php';

class AdminController {
    
    /**
     * Get all users
     * @param string $role Filter by role (optional)
     * @param string $keyword Search keyword (optional)
     * @return array Response with users list
     */
    public static function getUsers($role = null, $keyword = null) {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            if ($keyword) {
                $users = UserModel::search($keyword, $role);
            } else {
                $users = UserModel::getAll($role);
            }
            
            return [
                'success' => true,
                'data' => $users
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::getUsers Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get users'];
        }
    }
    
    /**
     * Get user by ID
     * @param int $id User ID
     * @return array Response with user data
     */
    public static function getUserById($id) {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            $user = UserModel::getById($id);
            
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            // Remove password from response
            unset($user['password']);
            
            return [
                'success' => true,
                'data' => $user
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::getUserById Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get user'];
        }
    }
    
    /**
     * Update user
     * @param int $id User ID
     * @param array $data Data to update
     * @return array Response with success status and message
     */
    public static function updateUser($id, $data) {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            // Check if user exists
            $user = UserModel::getById($id);
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            // Check if email exists (excluding current user)
            if (isset($data['email']) && $data['email'] !== $user['email']) {
                if (UserModel::emailExists($data['email'])) {
                    return ['success' => false, 'message' => 'Email already exists'];
                }
            }
            
            // Update user
            $updated = UserModel::update($id, $data);
            
            if (!$updated) {
                return ['success' => false, 'message' => 'Failed to update user'];
            }
            
            return [
                'success' => true,
                'message' => 'User updated successfully'
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::updateUser Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update user'];
        }
    }
    
    /**
     * Delete user
     * @param int $id User ID
     * @return array Response with success status and message
     */
    public static function deleteUser($id) {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            // Check if user exists
            $user = UserModel::getById($id);
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            // Prevent deleting admin
            if ($user['role'] === 'admin') {
                return ['success' => false, 'message' => 'Cannot delete admin user'];
            }
            
            // Delete user
            $deleted = UserModel::delete($id);
            
            if (!$deleted) {
                return ['success' => false, 'message' => 'Failed to delete user'];
            }
            
            return [
                'success' => true,
                'message' => 'User deleted successfully'
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::deleteUser Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete user'];
        }
    }
    
    /**
     * Get dashboard statistics
     * @return array Response with statistics
     */
    public static function getDashboardStats() {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            $totalUsers = UserModel::countByRole('customer') + UserModel::countByRole('designer') + UserModel::countByRole('admin');
            $totalDesigners = UserModel::countByRole('designer');
            $totalCustomers = UserModel::countByRole('customer');
            $totalAppointments = AppointmentModel::count();
            $pendingAppointments = AppointmentModel::count('pending');
            $completedAppointments = AppointmentModel::count('completed');
            
            return [
                'success' => true,
                'data' => [
                    'total_users' => $totalUsers,
                    'total_designers' => $totalDesigners,
                    'total_customers' => $totalCustomers,
                    'total_appointments' => $totalAppointments,
                    'pending_appointments' => $pendingAppointments,
                    'completed_appointments' => $completedAppointments
                ]
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::getDashboardStats Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get statistics'];
        }
    }
    
    /**
     * Get dashboard data with stats, recent users, and recent appointments
     * @return array Response with dashboard data
     */
    public static function getDashboardData() {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            // Get statistics
            $totalUsers = UserModel::countByRole('customer') + UserModel::countByRole('designer') + UserModel::countByRole('admin');
            $totalDesigners = UserModel::countByRole('designer');
            $totalCustomers = UserModel::countByRole('customer');
            $totalAppointments = AppointmentModel::count();
            
            // Get recent users (last 10)
            $recentUsers = UserModel::getRecent(10);
            
            // Get recent appointments (last 10)
            $recentAppointments = AppointmentModel::getRecent(10);
            
            return [
                'success' => true,
                'stats' => [
                    'total_users' => $totalUsers,
                    'total_designers' => $totalDesigners,
                    'total_customers' => $totalCustomers,
                    'total_appointments' => $totalAppointments
                ],
                'recent_users' => $recentUsers,
                'recent_appointments' => $recentAppointments
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::getDashboardData Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get dashboard data'];
        }
    }
    
    /**
     * Get all appointments
     * @param string $status Filter by status (optional)
     * @return array Response with appointments list
     */
    public static function getAppointments($status = null) {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            $appointments = AppointmentModel::getAll($status);
            
            return [
                'success' => true,
                'data' => $appointments
            ];
            
        } catch (Exception $e) {
            error_log("AdminController::getAppointments Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get appointments'];
        }
    }
}
?>
