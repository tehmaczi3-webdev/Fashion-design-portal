<?php
/**
 * Fashion Connect - Database Connection Test
 * Use this file to test if your database connection is working
 */

// Display all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Fashion Connect - Database Connection Test</h1>";

// Test 1: Check if PDO is available
echo "<h2>Test 1: PDO Extension</h2>";
if (extension_loaded('pdo')) {
    echo "<p style='color: green;'>✓ PDO extension is loaded</p>";
} else {
    echo "<p style='color: red;'>✗ PDO extension is NOT loaded. Please enable it in php.ini</p>";
}

// Test 2: Check if MySQL PDO driver is available
echo "<h2>Test 2: MySQL PDO Driver</h2>";
if (extension_loaded('pdo_mysql')) {
    echo "<p style='color: green;'>✓ PDO MySQL driver is loaded</p>";
} else {
    echo "<p style='color: red;'>✗ PDO MySQL driver is NOT loaded. Please enable it in php.ini</p>";
}

// Test 3: Try to connect to MySQL server
echo "<h2>Test 3: MySQL Server Connection</h2>";
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Successfully connected to MySQL server</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Failed to connect to MySQL server: " . $e->getMessage() . "</p>";
    echo "<p>Make sure XAMPP MySQL is running</p>";
}

// Test 4: Check if database exists
echo "<h2>Test 4: Database Existence</h2>";
try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SHOW DATABASES LIKE 'fashion_connect'");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($databases) > 0) {
        echo "<p style='color: green;'>✓ Database 'fashion_connect' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Database 'fashion_connect' does NOT exist</p>";
        echo "<p>Please run the SQL file: database/fashion_connect.sql</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error checking database: " . $e->getMessage() . "</p>";
}

// Test 5: Try to connect to the fashion_connect database
echo "<h2>Test 5: Database Connection</h2>";
try {
    $pdo = new PDO('mysql:host=localhost;dbname=fashion_connect;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Successfully connected to 'fashion_connect' database</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Failed to connect to database: " . $e->getMessage() . "</p>";
}

// Test 6: Check if tables exist
echo "<h2>Test 6: Database Tables</h2>";
try {
    $pdo = new PDO('mysql:host=localhost;dbname=fashion_connect;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) > 0) {
        echo "<p style='color: green;'>✓ Found " . count($tables) . " tables:</p>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>✗ No tables found in database</p>";
        echo "<p>Please run the SQL file: database/fashion_connect.sql</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error checking tables: " . $e->getMessage() . "</p>";
}

// Test 7: Test the actual database connection class
echo "<h2>Test 7: Database Class Connection</h2>";
require_once 'config/database.php';

try {
    $db = getDB();
    echo "<p style='color: green;'>✓ Database class connection successful</p>";
    
    // Test a simple query
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "<p style='color: green;'>✓ Query test successful. Users count: " . $result['count'] . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database class connection failed: " . $e->getMessage() . "</p>";
}

echo "<h2>Summary</h2>";
echo "<p>If all tests pass, your database connection is working correctly.</p>";
echo "<p>If you see any errors above, please fix them before proceeding.</p>";
echo "<p><a href='index.html'>Go to Fashion Connect Home</a></p>";
?>
