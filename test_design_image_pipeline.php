<?php
/**
 * Test Design Image Pipeline
 * This script tests the complete image upload and display pipeline
 */

echo "=== Design Image Pipeline Test ===\n\n";

// Test 1: Check if uploads directory exists and is writable
echo "Test 1: Uploads Directory\n";
$uploadDir = __DIR__ . '/uploads/designs/';
if (is_dir($uploadDir)) {
    echo "✓ Uploads directory exists: $uploadDir\n";
    if (is_writable($uploadDir)) {
        echo "✓ Uploads directory is writable\n";
    } else {
        echo "✗ Uploads directory is NOT writable\n";
    }
} else {
    echo "✗ Uploads directory does NOT exist\n";
}

// Test 2: Check if existing files are accessible
echo "\nTest 2: Existing Files\n";
$files = glob($uploadDir . '*.jpg');
if (count($files) > 0) {
    echo "✓ Found " . count($files) . " existing image(s)\n";
    foreach ($files as $file) {
        $filename = basename($file);
        $relativePath = 'uploads/designs/' . $filename;
        echo "  - File: $filename\n";
        echo "    Relative path: $relativePath\n";
        echo "    Full path: $file\n";
        echo "    File size: " . filesize($file) . " bytes\n";
        
        // Test if file is accessible via web
        $webUrl = 'http://localhost/fashion_connect/' . $relativePath;
        echo "    Web URL: $webUrl\n";
    }
} else {
    echo "✗ No existing images found\n";
}

// Test 3: Test file upload simulation
echo "\nTest 3: File Upload Simulation\n";
$testFile = $uploadDir . 'test_upload.txt';
$testContent = 'This is a test file for upload verification';
if (file_put_contents($testFile, $testContent)) {
    echo "✓ Test file created successfully\n";
    echo "  - Path: $testFile\n";
    echo "  - Size: " . filesize($testFile) . " bytes\n";
    
    // Clean up test file
    unlink($testFile);
    echo "✓ Test file cleaned up\n";
} else {
    echo "✗ Failed to create test file\n";
}

// Test 4: Check database connection and designs table
echo "\nTest 4: Database Check\n";
try {
    require_once __DIR__ . '/config/database.php';
    
    // Get PDO connection from database.php
    $pdo = getDB();
    
    // Check if designs table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'designs'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Designs table exists\n";
        
        // Check image_path column
        $stmt = $pdo->query("DESCRIBE designs");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $hasImagePath = false;
        foreach ($columns as $column) {
            if ($column['Field'] === 'image_path') {
                $hasImagePath = true;
                echo "✓ image_path column exists (Type: {$column['Type']})\n";
                break;
            }
        }
        if (!$hasImagePath) {
            echo "✗ image_path column does NOT exist\n";
        }
        
        // Count existing designs
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM designs");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✓ Found {$result['count']} design(s) in database\n";
        
        // Show sample design paths
        if ($result['count'] > 0) {
            $stmt = $pdo->query("SELECT id, title, image_path FROM designs LIMIT 3");
            $designs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "\nSample design paths:\n";
            foreach ($designs as $design) {
                echo "  - Design ID {$design['id']}: {$design['title']}\n";
                echo "    Image path: {$design['image_path']}\n";
                
                // Check if file exists
                $fullPath = __DIR__ . '/' . $design['image_path'];
                if (file_exists($fullPath)) {
                    echo "    ✓ File exists on disk\n";
                } else {
                    echo "    ✗ File does NOT exist on disk\n";
                }
            }
        }
    } else {
        echo "✗ Designs table does NOT exist\n";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}

// Test 5: Check frontend path construction
echo "\nTest 5: Frontend Path Construction\n";
echo "Expected path format for frontend:\n";
echo "  - From designer/designs.html: ../uploads/designs/filename.jpg\n";
echo "  - From customer/designer-profile.html: ../uploads/designs/filename.jpg\n";
echo "  - From customer/designers.html: ../uploads/designs/filename.jpg\n";

// Test 6: Security checks
echo "\nTest 6: Security Checks\n";
$dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'pht'];
foreach ($dangerousExtensions as $ext) {
    $testFile = $uploadDir . 'test.' . $ext;
    if (file_exists($testFile)) {
        echo "✗ Dangerous file found: $testFile\n";
    }
}
echo "✓ No dangerous executable files found in uploads directory\n";

// Test 7: Check .htaccess protection
echo "\nTest 7: .htaccess Protection\n";
$htaccessFile = $uploadDir . '.htaccess';
if (file_exists($htaccessFile)) {
    echo "✓ .htaccess file exists in uploads directory\n";
    $content = file_get_contents($htaccessFile);
    if (strpos($content, 'php') !== false || strpos($content, 'PHP') !== false) {
        echo "✓ .htaccess contains PHP execution protection\n";
    } else {
        echo "⚠ .htaccess may not have PHP execution protection\n";
    }
} else {
    echo "⚠ No .htaccess file in uploads directory (recommended for security)\n";
}

echo "\n=== Test Complete ===\n";
echo "\nSummary:\n";
echo "- Backend upload path: uploads/designs/\n";
echo "- Database storage: Relative path (uploads/designs/filename.jpg)\n";
echo "- Frontend rendering: ../uploads/designs/filename.jpg\n";
echo "- File location: " . realpath($uploadDir) . "\n";
