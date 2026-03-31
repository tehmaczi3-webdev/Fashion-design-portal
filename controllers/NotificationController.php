<?php
/**
 * NotificationController - Handles notification logic
 * No HTML output - returns JSON data only
 */

require_once __DIR__ . '/../models/NotificationModel.php';
require_once __DIR__ . '/../controllers/AuthController.php';

class NotificationController {
    
    /**
     * Get notifications for current user
     * @param string $status Filter by status (optional)
     * @param int $limit Number of records
     * @return array Response with notifications list
     */
    public static function getMyNotifications($status = null, $limit = 50) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $notifications = NotificationModel::getByUserId($userId, $status, $limit);
            
            return [
                'success' => true,
                'data' => $notifications
            ];
            
        } catch (Exception $e) {
            error_log("NotificationController::getMyNotifications Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get notifications'];
        }
    }
    
    /**
     * Get unread notifications for current user
     * @param int $limit Number of records
     * @return array Response with unread notifications list
     */
    public static function getUnread($limit = 20) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $notifications = NotificationModel::getUnread($userId, $limit);
            
            return [
                'success' => true,
                'data' => $notifications
            ];
            
        } catch (Exception $e) {
            error_log("NotificationController::getUnread Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get unread notifications'];
        }
    }
    
    /**
     * Mark notification as read
     * @param int $id Notification ID
     * @return array Response with success status and message
     */
    public static function markAsRead($id) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $notification = NotificationModel::getById($id);
            
            if (!$notification) {
                return ['success' => false, 'message' => 'Notification not found'];
            }
            
            // Check if notification belongs to user
            if ($notification['user_id'] !== $userId) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            $marked = NotificationModel::markAsRead($id);
            
            if (!$marked) {
                return ['success' => false, 'message' => 'Failed to mark as read'];
            }
            
            return [
                'success' => true,
                'message' => 'Notification marked as read'
            ];
            
        } catch (Exception $e) {
            error_log("NotificationController::markAsRead Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to mark as read'];
        }
    }
    
    /**
     * Mark all notifications as read
     * @return array Response with success status and message
     */
    public static function markAllAsRead() {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $marked = NotificationModel::markAllAsRead($userId);
            
            if (!$marked) {
                return ['success' => false, 'message' => 'Failed to mark all as read'];
            }
            
            return [
                'success' => true,
                'message' => 'All notifications marked as read'
            ];
            
        } catch (Exception $e) {
            error_log("NotificationController::markAllAsRead Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to mark all as read'];
        }
    }
    
    /**
     * Delete notification
     * @param int $id Notification ID
     * @return array Response with success status and message
     */
    public static function delete($id) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $notification = NotificationModel::getById($id);
            
            if (!$notification) {
                return ['success' => false, 'message' => 'Notification not found'];
            }
            
            // Check if notification belongs to user
            if ($notification['user_id'] !== $userId) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            $deleted = NotificationModel::delete($id);
            
            if (!$deleted) {
                return ['success' => false, 'message' => 'Failed to delete notification'];
            }
            
            return [
                'success' => true,
                'message' => 'Notification deleted'
            ];
            
        } catch (Exception $e) {
            error_log("NotificationController::delete Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete notification'];
        }
    }
    
    /**
     * Get notification count
     * @return array Response with notification count
     */
    public static function getCount() {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $total = NotificationModel::count($userId);
            $unread = NotificationModel::countUnread($userId);
            
            return [
                'success' => true,
                'data' => [
                    'total' => $total,
                    'unread' => $unread
                ]
            ];
            
        } catch (Exception $e) {
            error_log("NotificationController::getCount Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get count'];
        }
    }
}
?>
