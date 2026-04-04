<?php
/**
 * DesignerModel - Handles all designer-related database operations
 * No HTML output - returns data only
 */

require_once __DIR__ . '/../config/database.php';

class DesignerModel {
    
    /**
     * Create designer profile
     * @param int $userId User ID
     * @param array $data Designer data
     * @return int|false Designer ID or false on failure
     */
    public static function create($userId, $data) {
        try {
            $data['user_id'] = $userId;
            $designerId = insertRecord('designers', $data);
            return $designerId;
        } catch (PDOException $e) {
            error_log("DesignerModel::create Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get designer by ID
     * @param int $id Designer ID
     * @return array|null Designer data with user info
     */
    public static function getById($id) {
        try {
            return fetchOne("
                SELECT d.*, u.name, u.email, u.phone 
                FROM designers d 
                JOIN users u ON d.user_id = u.id 
                WHERE d.id = ?
            ", [$id]);
        } catch (PDOException $e) {
            error_log("DesignerModel::getById Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get designer by user ID
     * @param int $userId User ID
     * @return array|null Designer data
     */
    public static function getByUserId($userId) {
        try {
            return fetchOne("
                SELECT d.*, u.name, u.email, u.phone 
                FROM designers d 
                JOIN users u ON d.user_id = u.id 
                WHERE d.user_id = ?
            ", [$userId]);
        } catch (PDOException $e) {
            error_log("DesignerModel::getByUserId Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all designers
     * @param int $categoryId Filter by category (optional)
     * @param string $location Filter by location (optional)
     * @param string $search Search keyword (optional)
     * @return array List of designers
     */
    public static function getAll($categoryId = null, $location = null, $search = null) {
        try {
            $sql = "
                SELECT d.*, u.name, u.email, u.phone 
                FROM designers d 
                JOIN users u ON d.user_id = u.id 
                WHERE 1=1
            ";
            $params = [];
            
            if ($search) {
                $searchTerm = "%{$search}%";
                $sql .= " AND (u.name LIKE ? OR d.location LIKE ? OR d.specialty LIKE ?)";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if ($categoryId) {
                $sql .= " AND d.id IN (SELECT designer_id FROM designer_categories WHERE category_id = ?)";
                $params[] = $categoryId;
            }
            
            if ($location) {
                $sql .= " AND d.location LIKE ?";
                $params[] = "%{$location}%";
            }
            
            $sql .= " ORDER BY d.rating DESC";
            
            return fetchAll($sql, $params);
        } catch (PDOException $e) {
            error_log("DesignerModel::getAll Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update designer profile
     * @param int $id Designer ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public static function update($id, $data) {
        try {
            $affected = updateRecord('designers', $data, 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("DesignerModel::update Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete designer
     * @param int $id Designer ID
     * @return bool Success status
     */
    public static function delete($id) {
        try {
            $affected = deleteRecord('designers', 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("DesignerModel::delete Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get designer categories
     * @param int $designerId Designer ID
     * @return array List of categories
     */
    public static function getCategories($designerId) {
        try {
            return fetchAll("
                SELECT c.* 
                FROM categories c 
                JOIN designer_categories dc ON c.id = dc.category_id 
                WHERE dc.designer_id = ?
            ", [$designerId]);
        } catch (PDOException $e) {
            error_log("DesignerModel::getCategories Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Add designer to category
     * @param int $designerId Designer ID
     * @param int $categoryId Category ID
     * @return bool Success status
     */
    public static function addCategory($designerId, $categoryId) {
        try {
            insertRecord('designer_categories', [
                'designer_id' => $designerId,
                'category_id' => $categoryId
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("DesignerModel::addCategory Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Remove designer from category
     * @param int $designerId Designer ID
     * @param int $categoryId Category ID
     * @return bool Success status
     */
    public static function removeCategory($designerId, $categoryId) {
        try {
            deleteRecord('designer_categories', 'designer_id = ? AND category_id = ?', [$designerId, $categoryId]);
            return true;
        } catch (PDOException $e) {
            error_log("DesignerModel::removeCategory Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update designer categories (remove all old ones and add new ones)
     * @param int $designerId Designer ID
     * @param array $categoryIds Array of category IDs
     * @return bool Success status
     */
    public static function updateCategories($designerId, $categoryIds) {
        try {
            // Remove all existing categories for this designer
            deleteRecord('designer_categories', 'designer_id = ?', [$designerId]);
            
            // Add new categories
            if (!empty($categoryIds) && is_array($categoryIds)) {
                foreach ($categoryIds as $categoryId) {
                    self::addCategory($designerId, (int)$categoryId);
                }
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("DesignerModel::updateCategories Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get designer availability
     * @param int $designerId Designer ID
     * @return array List of availability slots
     */
    public static function getAvailability($designerId) {
        try {
            return fetchAll("
                SELECT * FROM designer_availability 
                WHERE designer_id = ? 
                ORDER BY FIELD(day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')
            ", [$designerId]);
        } catch (PDOException $e) {
            error_log("DesignerModel::getAvailability Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get designer designs
     * @param int $designerId Designer ID
     * @return array List of designs
     */
    public static function getDesigns($designerId) {
        try {
            return fetchAll("
                SELECT * FROM designs 
                WHERE designer_id = ? AND is_available = TRUE
                ORDER BY created_at DESC
            ", [$designerId]);
        } catch (PDOException $e) {
            error_log("DesignerModel::getDesigns Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get design by ID
     * @param int $id Design ID
     * @return array|null Design data with category name
     */
    public static function getDesignById($id) {
        try {
            return fetchOne("
                SELECT d.*, c.category_name 
                FROM designs d 
                LEFT JOIN categories c ON d.category_id = c.id 
                WHERE d.id = ? AND d.is_available = TRUE
            ", [$id]);
        } catch (PDOException $e) {
            error_log("DesignerModel::getDesignById Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update designer availability
     * @param int $designerId Designer ID
     * @param string $dayOfWeek Day of week
     * @param array $data Availability data
     * @return bool Success status
     */
    public static function updateAvailability($designerId, $dayOfWeek, $data) {
        try {
            // Check if availability exists
            $exists = recordExists('designer_availability', 'designer_id = ? AND day_of_week = ?', [$designerId, $dayOfWeek]);
            
            if ($exists) {
                updateRecord('designer_availability', $data, 'designer_id = ? AND day_of_week = ?', [$designerId, $dayOfWeek]);
            } else {
                $data['designer_id'] = $designerId;
                $data['day_of_week'] = $dayOfWeek;
                insertRecord('designer_availability', $data);
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("DesignerModel::updateAvailability Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count designers
     * @return int
     */
    public static function count() {
        try {
            return countRecords('designers');
        } catch (PDOException $e) {
            error_log("DesignerModel::count Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Search designers
     * @param string $keyword Search keyword
     * @return array
     */
    public static function search($keyword) {
        try {
            $searchTerm = "%{$keyword}%";
            return fetchAll("
                SELECT d.*, u.name, u.email, u.phone 
                FROM designers d 
                JOIN users u ON d.user_id = u.id 
                WHERE u.name LIKE ? OR d.location LIKE ? OR d.specialty LIKE ?
                ORDER BY d.rating DESC
            ", [$searchTerm, $searchTerm, $searchTerm]);
        } catch (PDOException $e) {
            error_log("DesignerModel::search Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create new design
     * @param array $data Design data
     * @return int|false Design ID or false on failure
     */
    public static function createDesign($data) {
        try {
            $designId = insertRecord('designs', $data);
            return $designId;
        } catch (PDOException $e) {
            error_log("DesignerModel::createDesign Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update design
     * @param int $id Design ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public static function updateDesign($id, $data) {
        try {
            $affected = updateRecord('designs', $data, 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("DesignerModel::updateDesign Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete design
     * @param int $id Design ID
     * @return bool Success status
     */
    public static function deleteDesign($id) {
        try {
            $affected = deleteRecord('designs', 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("DesignerModel::deleteDesign Error: " . $e->getMessage());
            return false;
        }
    }
}
?>
