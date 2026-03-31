<?php
/**
 * CategoryModel - Handles all category-related database operations
 * No HTML output - returns data only
 */

require_once __DIR__ . '/../config/database.php';

class CategoryModel {
    
    /**
     * Create new category
     * @param array $data Category data
     * @return int|false Category ID or false on failure
     */
    public static function create($data) {
        try {
            $categoryId = insertRecord('categories', $data);
            return $categoryId;
        } catch (PDOException $e) {
            error_log("CategoryModel::create Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get category by ID
     * @param int $id Category ID
     * @return array|null Category data
     */
    public static function getById($id) {
        try {
            return fetchOne("SELECT * FROM categories WHERE id = ?", [$id]);
        } catch (PDOException $e) {
            error_log("CategoryModel::getById Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all categories
     * @param string $status Filter by status (optional)
     * @return array List of categories
     */
    public static function getAll($status = 'active') {
        try {
            if ($status) {
                return fetchAll("SELECT * FROM categories WHERE status = ? ORDER BY category_name", [$status]);
            }
            return fetchAll("SELECT * FROM categories ORDER BY category_name");
        } catch (PDOException $e) {
            error_log("CategoryModel::getAll Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update category
     * @param int $id Category ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public static function update($id, $data) {
        try {
            $affected = updateRecord('categories', $data, 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("CategoryModel::update Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete category
     * @param int $id Category ID
     * @return bool Success status
     */
    public static function delete($id) {
        try {
            $affected = deleteRecord('categories', 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("CategoryModel::delete Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count categories
     * @param string $status Filter by status (optional)
     * @return int
     */
    public static function count($status = null) {
        try {
            if ($status) {
                return countRecords('categories', 'status = ?', [$status]);
            }
            return countRecords('categories');
        } catch (PDOException $e) {
            error_log("CategoryModel::count Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get designers by category
     * @param int $categoryId Category ID
     * @return array List of designers
     */
    public static function getDesigners($categoryId) {
        try {
            return fetchAll("
                SELECT d.*, u.name, u.email, u.phone 
                FROM designers d 
                JOIN users u ON d.user_id = u.id 
                JOIN designer_categories dc ON d.id = dc.designer_id 
                WHERE dc.category_id = ?
                ORDER BY d.rating DESC
            ", [$categoryId]);
        } catch (PDOException $e) {
            error_log("CategoryModel::getDesigners Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Count designers in category
     * @param int $categoryId Category ID
     * @return int
     */
    public static function countDesigners($categoryId) {
        try {
            return countRecords('designer_categories', 'category_id = ?', [$categoryId]);
        } catch (PDOException $e) {
            error_log("CategoryModel::countDesigners Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Check if category name exists
     * @param string $name Category name
     * @param int $excludeId Exclude category ID (for updates)
     * @return bool
     */
    public static function nameExists($name, $excludeId = null) {
        try {
            if ($excludeId) {
                return recordExists('categories', 'category_name = ? AND id != ?', [$name, $excludeId]);
            }
            return recordExists('categories', 'category_name = ?', [$name]);
        } catch (PDOException $e) {
            error_log("CategoryModel::nameExists Error: " . $e->getMessage());
            return false;
        }
    }
}
?>
