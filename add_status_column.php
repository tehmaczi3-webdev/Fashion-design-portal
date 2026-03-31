<?php
/**
 * Simple script to add status column to categories table
 * Run this script once to fix the database schema
 */

require_once 'config/database.php';

echo "Adding status column to categories table...\n\n";

try {
    // Check if status column exists
    $result = fetchOne("SHOW COLUMNS FROM categories LIKE 'status'");
    
    if ($result) {
        echo "✓ Status column already exists in categories table\n";
    } else {
        echo "⚠ Status column does not exist. Adding it now...\n";
        
        // Add status column
        executeQuery("ALTER TABLE categories ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active'");
        
        echo "✓ Status column added successfully\n";
        
        // Update existing categories to have 'active' status
        executeQuery("UPDATE categories SET status = 'active' WHERE status IS NULL");
        
        echo "✓ Existing categories updated with 'active' status\n";
    }
    
    // Verify categories exist
    $categories = fetchAll("SELECT * FROM categories");
    
    echo "\nCurrent Categories in Database:\n";
    echo str_repeat("-", 80) . "\n";
    printf("%-5s %-25s %-40s %-10s %-10s\n", "ID", "Name", "Description", "Icon", "Status");
    echo str_repeat("-", 80) . "\n";
    
    if (empty($categories)) {
        echo "No categories found in database\n";
        echo "Please run the database/fashion_connect.sql script to insert sample categories\n";
    } else {
        foreach ($categories as $category) {
            printf("%-5s %-25s %-40s %-10s %-10s\n", 
                $category['id'], 
                $category['category_name'], 
                substr($category['description'], 0, 40) . '...',
                $category['icon'],
                $category['status']
            );
        }
        echo str_repeat("-", 80) . "\n";
        echo "✓ Found " . count($categories) . " categories\n";
    }
    
    echo "\n✓ Categories table is now properly configured\n";
    echo "You can now:\n";
    echo "  - View categories on the customer categories page\n";
    echo "  - Load categories in the designer profile multi-select\n";
    echo "  - Save designer categories\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Please check your database connection and try again\n";
}
?>
