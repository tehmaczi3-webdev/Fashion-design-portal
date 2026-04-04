<?php
/**
 * UserModel - Handles all user-related database operations
 * No HTML output - returns data only
 */

require_once __DIR__ . '/../config/database.php';

class UserModel {
    
    /**
     * Create a new user
     * @param array $data User data (name, email, password, role, phone)
     * @return int|false Last insert ID or false on failure
     */
    public static function create($data) {
        try {
            // Hash password
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $userId = insertRecord('users', $data);
            
            return $userId;
        } catch (PDOException $e) {
            error_log("UserModel::create Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user by ID
     * @param int $id User ID
     * @return array|null User data or null
     */
    public static function getById($id) {
        try {
            return fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
        } catch (PDOException $e) {
            error_log("UserModel::getById Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get user by email
     * @param string $email User email
     * @return array|null User data or null
     */
    public static function getByEmail($email) {
        try {
            return fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
        } catch (PDOException $e) {
            error_log("UserModel::getByEmail Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all users
     * @param string $role Filter by role (optional)
     * @return array List of users
     */
    public static function getAll($role = null) {
        try {
            if ($role) {
                return fetchAll("SELECT * FROM users WHERE role = ? ORDER BY created_at DESC", [$role]);
            }
            // By default, exclude admin users - only show customers and designers
            return fetchAll("SELECT * FROM users WHERE role IN ('customer', 'designer') ORDER BY created_at DESC");
        } catch (PDOException $e) {
            error_log("UserModel::getAll Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update user
     * @param int $id User ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public static function update($id, $data) {
        try {
            // If password is being updated, hash it
            if (isset($data['password'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            $affected = updateRecord('users', $data, 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("UserModel::update Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete user
     * @param int $id User ID
     * @return bool Success status
     */
    public static function delete($id) {
        try {
            $affected = deleteRecord('users', 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("UserModel::delete Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verify user credentials
     * @param string $email User email
     * @param string $password User password
     * @return array|null User data if valid, null otherwise
     */
    public static function verifyCredentials($email, $password) {
        try {
            $user = self::getByEmail($email);
            
            if ($user && password_verify($password, $user['password'])) {
                return $user;
            }
            
            return null;
        } catch (PDOException $e) {
            error_log("UserModel::verifyCredentials Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Check if email exists
     * @param string $email Email to check
     * @return bool
     */
    public static function emailExists($email) {
        try {
            return recordExists('users', 'email = ?', [$email]);
        } catch (PDOException $e) {
            error_log("UserModel::emailExists Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count users by role
     * @param string $role User role
     * @return int
     */
    public static function countByRole($role) {
        try {
            return countRecords('users', 'role = ?', [$role]);
        } catch (PDOException $e) {
            error_log("UserModel::countByRole Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get users with pagination
     * @param int $limit Number of records
     * @param int $offset Offset
     * @param string $role Filter by role (optional)
     * @return array
     */
    public static function getPaginated($limit, $offset, $role = null) {
        try {
            if ($role) {
                return fetchAll(
                    "SELECT * FROM users WHERE role = ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
                    [$role, $limit, $offset]
                );
            }
            // By default, exclude admin users - only show customers and designers
            return fetchAll(
                "SELECT * FROM users WHERE role IN ('customer', 'designer') ORDER BY created_at DESC LIMIT ? OFFSET ?",
                [$limit, $offset]
            );
        } catch (PDOException $e) {
            error_log("UserModel::getPaginated Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Search users
     * @param string $keyword Search keyword
     * @param string $role Filter by role (optional)
     * @return array
     */
    public static function search($keyword, $role = null) {
        try {
            $searchTerm = "%{$keyword}%";
            
            if ($role) {
                return fetchAll(
                    "SELECT * FROM users WHERE role = ? AND (name LIKE ? OR email LIKE ?) ORDER BY created_at DESC",
                    [$role, $searchTerm, $searchTerm]
                );
            }
            // By default, exclude admin users - only show customers and designers
            return fetchAll(
                "SELECT * FROM users WHERE role IN ('customer', 'designer') AND (name LIKE ? OR email LIKE ?) ORDER BY created_at DESC",
                [$searchTerm, $searchTerm]
            );
        } catch (PDOException $e) {
            error_log("UserModel::search Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get recent users
     * @param int $limit Number of records to fetch
     * @return array
     */
    public static function getRecent($limit = 10) {
        try {
            return fetchAll(
                "SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT ?",
                [$limit]
            );
        } catch (PDOException $e) {
            error_log("UserModel::getRecent Error: " . $e->getMessage());
            return [];
        }
    }
}
?>
