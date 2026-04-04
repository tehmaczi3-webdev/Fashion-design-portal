<?php
/**
 * DesignerController - Handles designer logic
 * No HTML output - returns JSON data only
 */

require_once __DIR__ . '/../models/DesignerModel.php';
require_once __DIR__ . '/../controllers/AuthController.php';

class DesignerController {
    
    /**
     * Get all designers
     * @param int $categoryId Filter by category (optional)
     * @param string $location Filter by location (optional)
     * @param string $search Search keyword (optional)
     * @return array Response with designers list
     */
    public static function getAll($categoryId = null, $location = null, $search = null) {
        try {
            $designers = DesignerModel::getAll($categoryId, $location, $search);
            
            // Add categories, availability, and designs for each designer
            foreach ($designers as &$designer) {
                $designer['categories'] = DesignerModel::getCategories($designer['id']);
                $designer['availability'] = DesignerModel::getAvailability($designer['id']);
                $designer['designs'] = DesignerModel::getDesigns($designer['id']);
            }
            
            return [
                'success' => true,
                'data' => $designers
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::getAll Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get designers'];
        }
    }
    
    /**
     * Get designer by ID
     * @param int $id Designer ID
     * @return array Response with designer data
     */
    public static function getById($id) {
        try {
            $designer = DesignerModel::getById($id);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer not found'];
            }
            
            $designer['categories'] = DesignerModel::getCategories($id);
            $designer['availability'] = DesignerModel::getAvailability($id);
            $designer['designs'] = DesignerModel::getDesigns($id);
            
            return [
                'success' => true,
                'data' => $designer
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::getById Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get designer'];
        }
    }
    
    /**
     * Get current designer profile
     * @return array Response with designer data
     */
    public static function getProfile() {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            $designer['categories'] = DesignerModel::getCategories($designer['id']);
            $designer['availability'] = DesignerModel::getAvailability($designer['id']);
            
            return [
                'success' => true,
                'data' => $designer
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::getProfile Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get profile'];
        }
    }
    
    /**
     * Update designer profile
     * @param array $data Data to update
     * @return array Response with success status and message
     */
    public static function updateProfile($data) {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            // Update user data if provided
            if (isset($data['name']) || isset($data['email']) || isset($data['phone'])) {
                $userData = [];
                if (isset($data['name'])) $userData['name'] = $data['name'];
                if (isset($data['email'])) $userData['email'] = $data['email'];
                if (isset($data['phone'])) $userData['phone'] = $data['phone'];
                
                UserModel::update($userId, $userData);
            }
            
            // Update designer data
            $designerData = [];
            if (isset($data['location'])) $designerData['location'] = $data['location'];
            if (isset($data['bio'])) $designerData['bio'] = $data['bio'];
            if (isset($data['specialty'])) $designerData['specialty'] = $data['specialty'];
            if (isset($data['experience_years'])) $designerData['experience_years'] = $data['experience_years'];
            if (isset($data['profile_image'])) $designerData['profile_image'] = $data['profile_image'];
            
            if (!empty($designerData)) {
                DesignerModel::update($designer['id'], $designerData);
            }
            
            // Update categories if provided
            if (isset($data['categories']) && is_array($data['categories'])) {
                DesignerModel::updateCategories($designer['id'], $data['categories']);
            }
            
            return [
                'success' => true,
                'message' => 'Profile updated successfully'
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::updateProfile Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update profile'];
        }
    }
    
    /**
     * Upload designer profile image
     * @param array $files Uploaded files
     * @return array Response with success status and message
     */
    public static function uploadProfileImage($files) {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            // Validate file was uploaded
            if (!isset($files['profile_image']) || $files['profile_image']['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'No image uploaded or upload failed'];
            }
            
            $file = $files['profile_image'];
            
            // Validate file type (security: prevent executable uploads)
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = mime_content_type($file['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) {
                return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.'];
            }
            
            // Validate file size (max 2MB)
            $maxSize = 2 * 1024 * 1024; // 2MB
            if ($file['size'] > $maxSize) {
                return ['success' => false, 'message' => 'File size exceeds 2MB limit'];
            }
            
            // Use absolute path to uploads directory at project root
            $projectRoot = dirname(__DIR__);
            $uploadDir = $projectRoot . '/uploads/profile_images/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename with timestamp and designer ID
            $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $designer['name'] ?? 'designer');
            $fileName = time() . '_' . $designer['id'] . '_' . $safeName . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filePath)) {
                error_log("Failed to move uploaded profile image to: " . $filePath);
                return ['success' => false, 'message' => 'Failed to save image'];
            }
            
            // Store relative path in database (relative to project root)
            $relativePath = 'uploads/profile_images/' . $fileName;
            
            // Update designer profile with new image path
            $updateData = ['profile_image' => $relativePath];
            DesignerModel::update($designer['id'], $updateData);
            
            error_log("Profile image uploaded: " . $fileName);
            
            return [
                'success' => true,
                'message' => 'Profile image uploaded successfully',
                'profile_image' => $relativePath
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::uploadProfileImage Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to upload profile image'];
        }
    }
    
    /**
     * Update designer availability
     * @param array $data Availability data
     * @return array Response with success status and message
     */
    public static function updateAvailability($data) {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            // Update availability for each day
            foreach ($data as $day => $availability) {
                DesignerModel::updateAvailability($designer['id'], $day, $availability);
            }
            
            return [
                'success' => true,
                'message' => 'Availability updated successfully'
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::updateAvailability Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update availability'];
        }
    }
    
    /**
     * Search designers
     * @param string $keyword Search keyword
     * @return array Response with designers list
     */
    public static function search($keyword) {
        try {
            $designers = DesignerModel::search($keyword);
            
            // Add categories for each designer
            foreach ($designers as &$designer) {
                $designer['categories'] = DesignerModel::getCategories($designer['id']);
            }
            
            return [
                'success' => true,
                'data' => $designers
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::search Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to search designers'];
        }
    }
    
    /**
     * Get designer statistics (Admin only)
     * @return array Response with statistics
     */
    public static function getStats() {
        try {
            if (!AuthController::requireAuth('admin')) {
                return ['success' => false, 'message' => 'Admin access required'];
            }
            
            $total = DesignerModel::count();
            
            return [
                'success' => true,
                'data' => [
                    'total' => $total
                ]
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::getStats Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get statistics'];
        }
    }
    
    /**
     * Get design by ID
     * @param int $id Design ID
     * @return array Response with design data
     */
    public static function getDesignById($id) {
        try {
            $design = DesignerModel::getDesignById($id);
            
            if (!$design) {
                return ['success' => false, 'message' => 'Design not found'];
            }
            
            return [
                'success' => true,
                'design' => $design
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::getDesignById Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get design'];
        }
    }
    
    /**
     * Get current designer's designs
     * @return array Response with designs list
     */
    public static function getMyDesigns() {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            $designs = DesignerModel::getDesigns($designer['id']);
            
            return [
                'success' => true,
                'designs' => $designs
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::getMyDesigns Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get designs'];
        }
    }
    
    /**
     * Create new design
     * @param array $data Design data
     * @param array $file Uploaded file
     * @return array Response with success status and message
     */
    public static function createDesign($data, $file) {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            // Validate required fields
            if (empty($data['title'])) {
                return ['success' => false, 'message' => 'Title is required'];
            }
            
            // Handle file upload
            if (!isset($file['image']) || $file['image']['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'Image upload failed'];
            }
            
            // Validate file type (security: prevent executable uploads)
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $fileType = mime_content_type($file['image']['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) {
                return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.'];
            }
            
            // Validate file size (max 5MB)
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($file['image']['size'] > $maxSize) {
                return ['success' => false, 'message' => 'File size exceeds 5MB limit'];
            }
            
            // Use absolute path to uploads directory at project root
            $projectRoot = dirname(__DIR__); // Go up one level from controllers/
            $uploadDir = $projectRoot . '/uploads/designs/';
            
            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename with timestamp
            $fileExtension = pathinfo($file['image']['name'], PATHINFO_EXTENSION);
            $fileName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;
            
            // Move uploaded file
            if (!move_uploaded_file($file['image']['tmp_name'], $filePath)) {
                error_log("Failed to move uploaded file to: " . $filePath);
                return ['success' => false, 'message' => 'Failed to save image'];
            }
            
            // Store relative path in database (relative to project root)
            $relativePath = 'uploads/designs/' . $fileName;
            
            // Log upload details for debugging
            error_log("Design image uploaded: " . $fileName);
            error_log("Saved to: " . $filePath);
            error_log("Database path: " . $relativePath);
            
            // Create design
            $designData = [
                'designer_id' => $designer['id'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'image_path' => $relativePath,
                'category_id' => $data['category_id'] ?? null,
                'price' => $data['price'] ?? null
            ];
            
            $designId = DesignerModel::createDesign($designData);
            
            if (!$designId) {
                return ['success' => false, 'message' => 'Failed to create design'];
            }
            
            return [
                'success' => true,
                'message' => 'Design created successfully',
                'design_id' => $designId
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::createDesign Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create design'];
        }
    }
    
    /**
     * Update design
     * @param int $id Design ID
     * @param array $data Design data to update
     * @return array Response with success status and message
     */
    public static function updateDesign($id, $data) {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            // Verify design belongs to designer
            $design = DesignerModel::getDesignById($id);
            if (!$design || $design['designer_id'] != $designer['id']) {
                return ['success' => false, 'message' => 'Design not found or access denied'];
            }
            
            // Update design
            $updateData = [];
            if (isset($data['title'])) $updateData['title'] = $data['title'];
            if (isset($data['description'])) $updateData['description'] = $data['description'];
            if (isset($data['category_id'])) $updateData['category_id'] = $data['category_id'];
            if (isset($data['price'])) $updateData['price'] = $data['price'];
            if (isset($data['is_available'])) $updateData['is_available'] = $data['is_available'];
            
            if (!empty($updateData)) {
                DesignerModel::updateDesign($id, $updateData);
            }
            
            return [
                'success' => true,
                'message' => 'Design updated successfully'
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::updateDesign Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update design'];
        }
    }
    
    /**
     * Delete design
     * @param int $id Design ID
     * @return array Response with success status and message
     */
    public static function deleteDesign($id) {
        try {
            if (!AuthController::requireAuth('designer')) {
                return ['success' => false, 'message' => 'Designer access required'];
            }
            
            $userId = AuthController::getUserId();
            $designer = DesignerModel::getByUserId($userId);
            
            if (!$designer) {
                return ['success' => false, 'message' => 'Designer profile not found'];
            }
            
            // Verify design belongs to designer
            $design = DesignerModel::getDesignById($id);
            if (!$design || $design['designer_id'] != $designer['id']) {
                return ['success' => false, 'message' => 'Design not found or access denied'];
            }
            
            // Delete design
            DesignerModel::deleteDesign($id);
            
            return [
                'success' => true,
                'message' => 'Design deleted successfully'
            ];
            
        } catch (Exception $e) {
            error_log("DesignerController::deleteDesign Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete design'];
        }
    }
}
?>
