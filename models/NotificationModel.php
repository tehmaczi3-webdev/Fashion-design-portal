<?php
/**
 * NotificationModel - Handles all notification-related database operations
 * No HTML output - returns data only
 */

require_once __DIR__ . '/../config/database.php';

class NotificationModel {
    
    /**
     * Create new notification
     * @param array $data Notification data
     * @return int|false Notification ID or false on failure
     */
    public static function create($data) {
        try {
            $notificationId = insertRecord('notifications', $data);
            return $notificationId;
        } catch (PDOException $e) {
            error_log("NotificationModel::create Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get notification by ID
     * @param int $id Notification ID
     * @return array|null Notification data
     */
    public static function getById($id) {
        try {
            return fetchOne("SELECT * FROM notifications WHERE id = ?", [$id]);
        } catch (PDOException $e) {
            error_log("NotificationModel::getById Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get notifications by user ID
     * @param int $userId User ID
     * @param string $status Filter by status (optional)
     * @param int $limit Number of records
     * @return array List of notifications
     */
    public static function getByUserId($userId, $status = null, $limit = 50) {
        try {
            $sql = "SELECT * FROM notifications WHERE user_id = ?";
            $params = [$userId];
            
            if ($status) {
                $sql .= " AND status = ?";
                $params[] = $status;
            }
            
            $sql .= " ORDER BY created_at DESC LIMIT ?";
            $params[] = $limit;
            
            return fetchAll($sql, $params);
        } catch (PDOException $e) {
            error_log("NotificationModel::getByUserId Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get unread notifications by user ID
     * @param int $userId User ID
     * @param int $limit Number of records
     * @return array List of unread notifications
     */
    public static function getUnread($userId, $limit = 20) {
        try {
            return fetchAll(
                "SELECT * FROM notifications WHERE user_id = ? AND status = 'unread' ORDER BY created_at DESC LIMIT ?",
                [$userId, $limit]
            );
        } catch (PDOException $e) {
            error_log("NotificationModel::getUnread Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mark notification as read
     * @param int $id Notification ID
     * @return bool Success status
     */
    public static function markAsRead($id) {
        try {
            $affected = updateRecord('notifications', ['status' => 'read'], 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("NotificationModel::markAsRead Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mark all notifications as read for user
     * @param int $userId User ID
     * @return bool Success status
     */
    public static function markAllAsRead($userId) {
        try {
            $affected = updateRecord('notifications', ['status' => 'read'], 'user_id = ? AND status = ?', [$userId, 'unread']);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("NotificationModel::markAllAsRead Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete notification
     * @param int $id Notification ID
     * @return bool Success status
     */
    public static function delete($id) {
        try {
            $affected = deleteRecord('notifications', 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("NotificationModel::delete Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete all notifications for user
     * @param int $userId User ID
     * @return bool Success status
     */
    public static function deleteAll($userId) {
        try {
            deleteRecord('notifications', 'user_id = ?', [$userId]);
            return true;
        } catch (PDOException $e) {
            error_log("NotificationModel::deleteAll Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count notifications by user
     * @param int $userId User ID
     * @param string $status Filter by status (optional)
     * @return int
     */
    public static function count($userId, $status = null) {
        try {
            if ($status) {
                return countRecords('notifications', 'user_id = ? AND status = ?', [$userId, $status]);
            }
            return countRecords('notifications', 'user_id = ?', [$userId]);
        } catch (PDOException $e) {
            error_log("NotificationModel::count Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Count unread notifications
     * @param int $userId User ID
     * @return int
     */
    public static function countUnread($userId) {
        try {
            return countRecords('notifications', 'user_id = ? AND status = ?', [$userId, 'unread']);
        } catch (PDOException $e) {
            error_log("NotificationModel::countUnread Error: " . $e->getMessage());
            return 0;
        }
    }
}
?>
