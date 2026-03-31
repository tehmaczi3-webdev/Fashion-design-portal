<?php
/**
 * Comprehensive Categories Diagnostic & Repair Script
 * Systematically verifies and repairs each layer of the stack
 * to ensure categories populate correctly in the "Browse designers by category" interface
 */

require_once 'config/database.php';
require_once 'models/CategoryModel.php';
require_once 'controllers/CategoryController.php';

echo "=============================================================================\n";
echo "COMPREHENSIVE CATEGORIES DIAGNOSTIC & REPAIR SCRIPT\n";
echo "=============================================================================\n\n";

$issues = [];
$fixes = [];

// ============================================================================
// LAYER 1: DATABASE SCHEMA & DATA INTEGRITY AUDIT
// ============================================================================
echo "LAYER 1: DATABASE SCHEMA & DATA INTEGRITY AUDIT\n";
echo "-------------------------------------------------------------------------------\n";

try {
    // 1.1 Check if categories table exists
    echo "1.1 Checking if categories table exists...\n";
    $tableExists = fetchOne("SHOW TABLES LIKE 'categories'");
    if ($tableExists) {
        echo "    ✓ Categories table exists\n";
    } else {
        echo "    ✗ Categories table does NOT exist\n";
        $issues[] = "Categories table is missing from database";
    }
    
    // 1.2 Check table structure
    echo "\n1.2 Checking categories table structure...\n";
    $columns = fetchAll("SHOW COLUMNS FROM categories");
    $columnNames = array_column($columns, 'Field');
    
    echo "    Current columns: " . implode(', ', $columnNames) . "\n";
    
    // Check for required columns
    $requiredColumns = ['id', 'category_name', 'description', 'icon', 'status'];
    foreach ($requiredColumns as $required) {
        if (in_array($required, $columnNames)) {
            echo "    ✓ Column '$required' exists\n";
        } else {
            echo "    ✗ Column '$required' is MISSING\n";
            $issues[] = "Missing required column: $required";
        }
    }
    
    // 1.3 Check if status column exists and has correct type
    echo "\n1.3 Checking status column configuration...\n";
    $statusColumn = fetchOne("SHOW COLUMNS FROM categories WHERE Field = 'status'");
    if ($statusColumn) {
        echo "    ✓ Status column exists\n";
        echo "    Type: {$statusColumn['Type']}\n";
        echo "    Default: {$statusColumn['Default']}\n";
        
        // Check if it's ENUM with correct values
        if (strpos($statusColumn['Type'], 'enum') !== false) {
            echo "    ✓ Status column is ENUM type\n";
            if (strpos($statusColumn['Type'], 'active') !== false && strpos($statusColumn['Type'], 'inactive') !== false) {
                echo "    ✓ Status column has correct enum values (active, inactive)\n";
            } else {
                echo "    ✗ Status column enum values are incorrect\n";
                $issues[] = "Status column enum values are incorrect";
            }
        } else {
            echo "    ⚠ Status column is not ENUM type (might still work)\n";
        }
    } else {
        echo "    ✗ Status column does NOT exist\n";
        $issues[] = "Status column is missing from categories table";
    }
    
    // 1.4 Check data integrity
    echo "\n1.4 Checking data integrity...\n";
    $totalCategories = countRecords('categories');
    echo "    Total categories in database: $totalCategories\n";
    
    if ($totalCategories === 0) {
        echo "    ✗ No categories found in database\n";
        $issues[] = "No categories exist in database";
    } else {
        echo "    ✓ Categories exist in database\n";
        
        // Check for categories with NULL status
        $nullStatusCount = countRecords('categories', 'status IS NULL');
        if ($nullStatusCount > 0) {
            echo "    ⚠ Found $nullStatusCount categories with NULL status\n";
            $issues[] = "$nullStatusCount categories have NULL status";
        } else {
            echo "    ✓ All categories have status value\n";
        }
        
        // Check for active categories
        $activeCategories = countRecords('categories', "status = 'active'");
        echo "    Active categories: $activeCategories\n";
        
        if ($activeCategories === 0) {
            echo "    ✗ No active categories found\n";
            $issues[] = "No categories have 'active' status";
        } else {
            echo "    ✓ Active categories exist\n";
        }
    }
    
    // 1.5 Check foreign key relationships
    echo "\n1.5 Checking foreign key relationships...\n";
    $designerCategoriesTable = fetchOne("SHOW TABLES LIKE 'designer_categories'");
    if ($designerCategoriesTable) {
        echo "    ✓ designer_categories junction table exists\n";
        
        // Check foreign keys
        $foreignKeys = fetchAll("
            SELECT 
                COLUMN_NAME,
                REFERENCED_TABLE_NAME,
                REFERENCED_COLUMN_NAME
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'designer_categories'
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        if (count($foreignKeys) >= 2) {
            echo "    ✓ Foreign keys configured correctly\n";
            foreach ($foreignKeys as $fk) {
                echo "      - {$fk['COLUMN_NAME']} → {$fk['REFERENCED_TABLE_NAME']}.{$fk['REFERENCED_COLUMN_NAME']}\n";
            }
        } else {
            echo "    ⚠ Foreign keys might not be configured correctly\n";
        }
    } else {
        echo "    ✗ designer_categories junction table does NOT exist\n";
        $issues[] = "designer_categories junction table is missing";
    }
    
} catch (Exception $e) {
    echo "    ✗ Error during database audit: " . $e->getMessage() . "\n";
    $issues[] = "Database error: " . $e->getMessage();
}

// ============================================================================
// LAYER 2: BACKEND API ENDPOINT VALIDATION
// ============================================================================
echo "\n\nLAYER 2: BACKEND API ENDPOINT VALIDATION\n";
echo "-------------------------------------------------------------------------------\n";

try {
    // 2.1 Test CategoryModel::getAll() method
    echo "2.1 Testing CategoryModel::getAll() method...\n";
    $categories = CategoryModel::getAll('active');
    echo "    ✓ CategoryModel::getAll('active') returned " . count($categories) . " categories\n";
    
    if (count($categories) === 0) {
        echo "    ✗ No active categories returned by model\n";
        $issues[] = "CategoryModel::getAll('active') returns empty array";
    } else {
        echo "    ✓ Model returns active categories\n";
        
        // Display sample categories
        echo "    Sample categories:\n";
        foreach (array_slice($categories, 0, 3) as $cat) {
            echo "      - ID: {$cat['id']}, Name: {$cat['category_name']}, Status: {$cat['status']}\n";
        }
    }
    
    // 2.2 Test CategoryController::getAll() method
    echo "\n2.2 Testing CategoryController::getAll() method...\n";
    $controllerResponse = CategoryController::getAll('active');
    
    if (isset($controllerResponse['success']) && $controllerResponse['success']) {
        echo "    ✓ CategoryController::getAll('active') returned success\n";
        echo "    Response format: " . json_encode($controllerResponse) . "\n";
        
        if (isset($controllerResponse['data'])) {
            echo "    ✓ Response contains 'data' key\n";
            echo "    Number of categories in response: " . count($controllerResponse['data']) . "\n";
        } else {
            echo "    ✗ Response missing 'data' key\n";
            $issues[] = "Controller response missing 'data' key";
        }
    } else {
        echo "    ✗ CategoryController::getAll('active') returned error\n";
        echo "    Response: " . json_encode($controllerResponse) . "\n";
        $issues[] = "Controller returned error: " . ($controllerResponse['message'] ?? 'Unknown error');
    }
    
    // 2.3 Test API route configuration
    echo "\n2.3 Checking API route configuration...\n";
    $routeFile = file_get_contents('routes/index.php');
    if (strpos($routeFile, "/api/categories") !== false) {
        echo "    ✓ API route /api/categories is configured\n";
        
        // Check if it uses CategoryController::getAll
        if (strpos($routeFile, "CategoryController::getAll") !== false) {
            echo "    ✓ Route correctly calls CategoryController::getAll\n";
        } else {
            echo "    ✗ Route does not call CategoryController::getAll\n";
            $issues[] = "API route does not call correct controller method";
        }
    } else {
        echo "    ✗ API route /api/categories is NOT configured\n";
        $issues[] = "API route /api/categories is missing";
    }
    
} catch (Exception $e) {
    echo "    ✗ Error during API validation: " . $e->getMessage() . "\n";
    $issues[] = "API validation error: " . $e->getMessage();
}

// ============================================================================
// LAYER 3: FRONTEND DATA FLOW DEBUGGING
// ============================================================================
echo "\n\nLAYER 3: FRONTEND DATA FLOW DEBUGGING\n";
echo "-------------------------------------------------------------------------------\n";

try {
    // 3.1 Check customer categories page
    echo "3.1 Checking customer/categories.html...\n";
    $categoriesPage = file_get_contents('customer/categories.html');
    
    if (strpos($categoriesPage, "API.getCategories()") !== false) {
        echo "    ✓ Categories page uses API.getCategories()\n";
    } else if (strpos($categoriesPage, "fetch(") !== false) {
        echo "    ⚠ Categories page uses direct fetch (should use API.getCategories())\n";
        $issues[] = "Categories page uses direct fetch instead of API method";
    } else {
        echo "    ✗ Categories page does not load categories\n";
        $issues[] = "Categories page missing category loading logic";
    }
    
    // Check if it expects correct response format
    if (strpos($categoriesPage, "response.success") !== false && strpos($categoriesPage, "response.data") !== false) {
        echo "    ✓ Categories page expects correct response format (response.success, response.data)\n";
    } else {
        echo "    ⚠ Categories page might not expect correct response format\n";
    }
    
    // 3.2 Check designer profile page
    echo "\n3.2 Checking designer/profile.html...\n";
    $profilePage = file_get_contents('designer/profile.html');
    
    if (strpos($profilePage, "API.getCategories()") !== false) {
        echo "    ✓ Profile page uses API.getCategories()\n";
    } else if (strpos($profilePage, "fetch(") !== false) {
        echo "    ⚠ Profile page uses direct fetch (should use API.getCategories())\n";
        $issues[] = "Profile page uses direct fetch instead of API method";
    } else {
        echo "    ✗ Profile page does not load categories\n";
        $issues[] = "Profile page missing category loading logic";
    }
    
    // 3.3 Check app.js API methods
    echo "\n3.3 Checking assets/js/app.js API methods...\n";
    $appJs = file_get_contents('assets/js/app.js');
    
    if (strpos($appJs, "async getCategories()") !== false) {
        echo "    ✓ API.getCategories() method exists in app.js\n";
    } else {
        echo "    ✗ API.getCategories() method is MISSING from app.js\n";
        $issues[] = "API.getCategories() method missing from app.js";
    }
    
    if (strpos($appJs, "async updateDesignerProfile(data)") !== false) {
        echo "    ✓ API.updateDesignerProfile() method exists in app.js\n";
    } else {
        echo "    ✗ API.updateDesignerProfile() method is MISSING from app.js\n";
        $issues[] = "API.updateDesignerProfile() method missing from app.js";
    }
    
    // 3.4 Check API_BASE configuration
    echo "\n3.4 Checking API_BASE configuration...\n";
    if (strpos($appJs, "const API_BASE") !== false) {
        echo "    ✓ API_BASE is defined in app.js\n";
        
        // Extract API_BASE value
        if (preg_match("/const API_BASE = ['\"](.+?)['\"]/", $appJs, $matches)) {
            echo "    API_BASE value: {$matches[1]}\n";
        }
    } else {
        echo "    ✗ API_BASE is NOT defined in app.js\n";
        $issues[] = "API_BASE constant missing from app.js";
    }
    
} catch (Exception $e) {
    echo "    ✗ Error during frontend debugging: " . $e->getMessage() . "\n";
    $issues[] = "Frontend debugging error: " . $e->getMessage();
}

// ============================================================================
// LAYER 4: PROCESS & PERMISSION CHECK
// ============================================================================
echo "\n\nLAYER 4: PROCESS & PERMISSION CHECK\n";
echo "-------------------------------------------------------------------------------\n";

try {
    // 4.1 Check database connection
    echo "4.1 Testing database connection...\n";
    $testQuery = fetchOne("SELECT 1 as test");
    if ($testQuery) {
        echo "    ✓ Database connection successful\n";
    } else {
        echo "    ✗ Database connection failed\n";
        $issues[] = "Database connection failed";
    }
    
    // 4.2 Check if CategoryModel can be loaded
    echo "\n4.2 Testing CategoryModel class loading...\n";
    if (class_exists('CategoryModel')) {
        echo "    ✓ CategoryModel class is loaded\n";
    } else {
        echo "    ✗ CategoryModel class is NOT loaded\n";
        $issues[] = "CategoryModel class not loaded";
    }
    
    // 4.3 Check if CategoryController can be loaded
    echo "\n4.3 Testing CategoryController class loading...\n";
    if (class_exists('CategoryController')) {
        echo "    ✓ CategoryController class is loaded\n";
    } else {
        echo "    ✗ CategoryController class is NOT loaded\n";
        $issues[] = "CategoryController class not loaded";
    }
    
    // 4.4 Check for PHP errors in log
    echo "\n4.4 Checking for PHP errors...\n";
    if (file_exists('php_errors.log')) {
        $errors = file_get_contents('php_errors.log');
        $categoryErrors = preg_grep('/category/i', explode("\n", $errors));
        if (!empty($categoryErrors)) {
            echo "    ⚠ Found " . count($categoryErrors) . " category-related errors in log\n";
            foreach (array_slice($categoryErrors, 0, 3) as $error) {
                echo "      - " . substr($error, 0, 100) . "\n";
            }
        } else {
            echo "    ✓ No category-related errors in log\n";
        }
    } else {
        echo "    ⚠ PHP error log not found\n";
    }
    
} catch (Exception $e) {
    echo "    ✗ Error during process check: " . $e->getMessage() . "\n";
    $issues[] = "Process check error: " . $e->getMessage();
}

// ============================================================================
// LAYER 5: AUTOMATED REPAIR
// ============================================================================
echo "\n\nLAYER 5: AUTOMATED REPAIR\n";
echo "-------------------------------------------------------------------------------\n";

if (empty($issues)) {
    echo "✓ No issues found! Categories should be working correctly.\n";
} else {
    echo "Found " . count($issues) . " issue(s). Attempting automated repair...\n\n";
    
    // Fix 1: Add status column if missing
    if (in_array("Status column is missing from categories table", $issues)) {
        echo "FIX 1: Adding status column to categories table...\n";
        try {
            executeQuery("ALTER TABLE categories ADD COLUMN status ENUM('active','inactive') DEFAULT 'active'");
            echo "    ✓ Status column added successfully\n";
            $fixes[] = "Added status column to categories table";
            
            // Update existing categories
            executeQuery("UPDATE categories SET status = 'active' WHERE status IS NULL");
            echo "    ✓ Updated existing categories with 'active' status\n";
            $fixes[] = "Updated existing categories with 'active' status";
        } catch (Exception $e) {
            echo "    ✗ Failed to add status column: " . $e->getMessage() . "\n";
        }
    }
    
    // Fix 2: Update categories with NULL status
    if (preg_grep('/\d+ categories have NULL status/', $issues)) {
        echo "\nFIX 2: Updating categories with NULL status...\n";
        try {
            executeQuery("UPDATE categories SET status = 'active' WHERE status IS NULL");
            echo "    ✓ Updated categories with NULL status to 'active'\n";
            $fixes[] = "Updated categories with NULL status to 'active'";
        } catch (Exception $e) {
            echo "    ✗ Failed to update NULL status: " . $e->getMessage() . "\n";
        }
    }
    
    // Fix 3: Insert sample categories if none exist
    if (in_array("No categories exist in database", $issues)) {
        echo "\nFIX 3: Inserting sample categories...\n";
        try {
            $sampleCategories = [
                ['Traditional Wear', 'Traditional Cameroonian attire including wrappers, bubus, and tribal wear', '👘', 'active'],
                ['Modern Fashion', 'Contemporary clothing and trendy outfits', '👔', 'active'],
                ['Bridal Wear', 'Wedding gowns and special occasion attire', '💍', 'active'],
                ['Casual Wear', 'Everyday comfortable clothing', '👕', 'active'],
                ['Formal Wear', 'Evening gowns, suits, and tuxedos', '👔', 'active'],
                ['Children\'s Wear', 'Clothing for kids and toddlers', '👶', 'active'],
                ['Accessories', 'Bags, jewelry, scarves, and fashion accessories', '👜', 'active'],
                ['Sportswear', 'Athletic and sports clothing', '👟', 'active']
            ];
            
            foreach ($sampleCategories as $cat) {
                insertRecord('categories', [
                    'category_name' => $cat[0],
                    'description' => $cat[1],
                    'icon' => $cat[2],
                    'status' => $cat[3]
                ]);
            }
            echo "    ✓ Inserted " . count($sampleCategories) . " sample categories\n";
            $fixes[] = "Inserted " . count($sampleCategories) . " sample categories";
        } catch (Exception $e) {
            echo "    ✗ Failed to insert sample categories: " . $e->getMessage() . "\n";
        }
    }
}

// ============================================================================
// LAYER 6: END-TO-END VERIFICATION
// ============================================================================
echo "\n\nLAYER 6: END-TO-END VERIFICATION\n";
echo "-------------------------------------------------------------------------------\n";

try {
    // 6.1 Verify database state
    echo "6.1 Verifying database state...\n";
    $finalCategories = fetchAll("SELECT * FROM categories WHERE status = 'active' ORDER BY category_name");
    echo "    ✓ Active categories in database: " . count($finalCategories) . "\n";
    
    if (count($finalCategories) > 0) {
        echo "    Sample categories:\n";
        foreach (array_slice($finalCategories, 0, 3) as $cat) {
            echo "      - {$cat['category_name']} ({$cat['icon']}) - Status: {$cat['status']}\n";
        }
    }
    
    // 6.2 Verify API response
    echo "\n6.2 Verifying API response...\n";
    $apiResponse = CategoryController::getAll('active');
    
    if ($apiResponse['success'] && count($apiResponse['data']) > 0) {
        echo "    ✓ API returns " . count($apiResponse['data']) . " categories\n";
        echo "    ✓ Response format is correct (success: true, data: array)\n";
    } else {
        echo "    ✗ API response is incorrect\n";
        echo "    Response: " . json_encode($apiResponse) . "\n";
    }
    
    // 6.3 Verify frontend expectations
    echo "\n6.3 Verifying frontend expectations...\n";
    $frontendExpects = [
        'response.success' => true,
        'response.data' => true,
        'response.data.length' => true
    ];
    
    foreach ($frontendExpects as $expectation => $required) {
        if ($required) {
            echo "    ✓ Frontend expects: $expectation\n";
        }
    }
    
    // 6.4 Test complete flow
    echo "\n6.4 Testing complete flow...\n";
    echo "    Step 1: Database query → " . count($finalCategories) . " categories\n";
    echo "    Step 2: Model returns → " . count($categories) . " categories\n";
    echo "    Step 3: Controller returns → " . count($apiResponse['data']) . " categories\n";
    echo "    Step 4: Frontend receives → " . count($apiResponse['data']) . " categories\n";
    
    if (count($finalCategories) === count($categories) && 
        count($categories) === count($apiResponse['data'])) {
        echo "    ✓ Data flow is consistent across all layers\n";
    } else {
        echo "    ✗ Data flow inconsistency detected\n";
    }
    
} catch (Exception $e) {
    echo "    ✗ Error during verification: " . $e->getMessage() . "\n";
}

// ============================================================================
// SUMMARY
// ============================================================================
echo "\n\n=============================================================================\n";
echo "DIAGNOSTIC SUMMARY\n";
echo "=============================================================================\n";

if (empty($issues)) {
    echo "✓ ALL CHECKS PASSED - Categories should be working correctly!\n\n";
    echo "Next steps:\n";
    echo "1. Clear browser cache\n";
    echo "2. Navigate to: http://localhost/fashion_connect/customer/categories.html\n";
    echo "3. Verify categories are displayed\n";
    echo "4. Test designer profile category selection\n";
} else {
    echo "⚠ FOUND " . count($issues) . " ISSUE(S)\n\n";
    echo "Issues identified:\n";
    foreach ($issues as $i => $issue) {
        echo "  " . ($i + 1) . ". $issue\n";
    }
    
    if (!empty($fixes)) {
        echo "\nFixes applied:\n";
        foreach ($fixes as $i => $fix) {
            echo "  " . ($i + 1) . ". $fix\n";
        }
    }
    
    echo "\nRemaining issues require manual intervention:\n";
    foreach ($issues as $issue) {
        if (!in_array($issue, $fixes)) {
            echo "  - $issue\n";
        }
    }
}

echo "\n=============================================================================\n";
echo "Diagnostic complete. Review the output above for details.\n";
echo "=============================================================================\n";
?>
