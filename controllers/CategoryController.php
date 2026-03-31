<?php
/**
 * CategoryController - Handles category logic
 * No HTML output - returns JSON data only
 */

require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../controllers/AuthController.php';

class CategoryController {
    
    /**
     * Get all categories
     * @param string $status Filter by status (optional)
     * @return array Response with categories list
     */
    public static function getAll($status = 'active') {
        try {
            $categories = CategoryModel::getAll($status);
            
            // Add designer count for each category
            foreach ($categories as &$category) {
                $category['designer_count'] = CategoryModel::countDesigners($category['id']);
            }
            
            return [
                'success' => true,
                'categories' => $categories
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::getAll Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get categories'];
        }
    }
    
    /**
     * Get category by ID
     * @param int $id Category ID
     * @return array Response with category data
     */
    public static function getById($id) {
        try {
            $category = CategoryModel::getById($id);
            
            if (!$category) {
                return ['success' => false, 'message' => 'Category not found'];
            }
            
            $category['designer_count'] = CategoryModel::countDesigners($id);
            
            return [
                'success' => true,
                'data' => $category
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::getById Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get category'];
        }
    }
    
    /**
     * Get designers by category
     * @param int $categoryId Category ID
     * @return array Response with designers list
     */
    public static function getDesigners($categoryId) {
        try {
            $designers = CategoryModel::getDesigners($categoryId);
            
            return [
                'success' => true,
                'data' => $designers
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::getDesigners Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get designers'];
        }
    }
    
    /**
     * Create new category (Admin only)
     * @param array $data Category data
     * @return array Response with success status and message
     */
    public static function create($data) {
        try {
            // Check authentication and admin role
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            // Validate required fields
            if (empty($data['category_name'])) {
                return ['success' => false, 'message' => 'Category name is required'];
            }
            
            // Check if name exists
            if (CategoryModel::nameExists($data['category_name'])) {
                return ['success' => false, 'message' => 'Category name already exists'];
            }
            
            // Create category
            $categoryId = CategoryModel::create([
                'category_name' => $data['category_name'],
                'description' => $data['description'] ?? null,
                'icon' => $data['icon'] ?? null,
                'status' => $data['status'] ?? 'active'
            ]);
            
            if (!$categoryId) {
                return ['success' => false, 'message' => 'Failed to create category'];
            }
            
            return [
                'success' => true,
                'message' => 'Category created successfully',
                'category_id' => $categoryId
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::create Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create category'];
        }
    }
    
    /**
     * Update category (Admin only)
     * @param int $id Category ID
     * @param array $data Data to update
     * @return array Response with success status and message
     */
    public static function update($id, $data) {
        try {
            // Check authentication and admin role
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            // Check if category exists
            $category = CategoryModel::getById($id);
            if (!$category) {
                return ['success' => false, 'message' => 'Category not found'];
            }
            
            // Check if name exists (excluding current category)
            if (isset($data['category_name']) && CategoryModel::nameExists($data['category_name'], $id)) {
                return ['success' => false, 'message' => 'Category name already exists'];
            }
            
            // Update category
            $updated = CategoryModel::update($id, $data);
            
            if (!$updated) {
                return ['success' => false, 'message' => 'Failed to update category'];
            }
            
            return [
                'success' => true,
                'message' => 'Category updated successfully'
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::update Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update category'];
        }
    }
    
    /**
     * Delete category (Admin only)
     * @param int $id Category ID
     * @return array Response with success status and message
     */
    public static function delete($id) {
        try {
            // Check authentication and admin role
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            // Check if category exists
            $category = CategoryModel::getById($id);
            if (!$category) {
                return ['success' => false, 'message' => 'Category not found'];
            }
            
            // Delete category
            $deleted = CategoryModel::delete($id);
            
            if (!$deleted) {
                return ['success' => false, 'message' => 'Failed to delete category'];
            }
            
            return [
                'success' => true,
                'message' => 'Category deleted successfully'
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::delete Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete category'];
        }
    }
    
    /**
     * Get category statistics (Admin only)
     * @return array Response with statistics
     */
    public static function getStats() {
        try {
            // Check authentication and admin role
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            $total = CategoryModel::count();
            $active = CategoryModel::count('active');
            $inactive = CategoryModel::count('inactive');
            
            return [
                'success' => true,
                'data' => [
                    'total' => $total,
                    'active' => $active,
                    'inactive' => $inactive
                ]
            ];
            
        } catch (Exception $e) {
            error_log("CategoryController::getStats Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get statistics'];
        }
    }
}
?>
