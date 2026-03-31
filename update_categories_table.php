<?php
/**
 * Script to update categories table with status column
 * Run this script once to fix the database schema
 */

require_once 'config/database.php';

echo "<h2>Updating Categories Table</h2>\n";

try {
    // Check if status column exists
    $result = fetchOne("SHOW COLUMNS FROM categories LIKE 'status'");
    
    if ($result) {
        echo "<p style='color: green;'>✓ Status column already exists in categories table</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠ Status column does not exist. Adding it now...</p>\n";
        
        // Add status column
        executeQuery("ALTER TABLE categories ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active'");
        
        echo "<p style='color: green;'>✓ Status column added successfully</p>\n";
        
        // Update existing categories to have 'active' status
        executeQuery("UPDATE categories SET status = 'active' WHERE status IS NULL");
        
        echo "<p style='color: green;'>✓ Existing categories updated with 'active' status</p>\n";
    }
    
    // Verify categories exist
    $categories = fetchAll("SELECT * FROM categories");
    
    echo "<h3>Current Categories in Database:</h3>\n";
    if (empty($categories)) {
        echo "<p style='color: red;'>✗ No categories found in database</p>\n";
        echo "<p>Please run the database/fashion_connect.sql script to insert sample categories</p>\n";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>\n";
        echo "<tr><th>ID</th><th>Name</th><th>Description</th><th>Icon</th><th>Status</th></tr>\n";
        foreach ($categories as $category) {
            echo "<tr>\n";
            echo "<td>{$category['id']}</td>\n";
            echo "<td>{$category['category_name']}</td>\n";
            echo "<td>{$category['description']}</td>\n";
            echo "<td>{$category['icon']}</td>\n";
            echo "<td>{$category['status']}</td>\n";
            echo "</tr>\n";
        }
        echo "</table>\n";
        echo "<p style='color: green;'>✓ Found " . count($categories) . " categories</p>\n";
    }
    
    // Test the API endpoint
    echo "<h3>Testing API Endpoint:</h3>\n";
    $testCategories = CategoryModel::getAll('active');
    if (empty($testCategories)) {
        echo "<p style='color: red;'>✗ CategoryModel::getAll() returned no results</p>\n";
    } else {
        echo "<p style='color: green;'>✓ CategoryModel::getAll() returned " . count($testCategories) . " categories</p>\n";
    }
    
    echo "<h2>Update Complete!</h2>\n";
    echo "<p style='color: green;'>✓ Categories table is now properly configured</p>\n";
    echo "<p>You can now:</p>\n";
    echo "<ul>\n";
    echo "<li>View categories on the customer categories page</li>\n";
    echo "<li>Load categories in the designer profile multi-select</li>\n";
    echo "<li>Save designer categories</li>\n";
    echo "</ul>\n";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>\n";
    echo "<p>Please check your database connection and try again</p>\n";
}
?>
