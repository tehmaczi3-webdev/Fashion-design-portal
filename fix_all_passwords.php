<?php
/**
 * Fix All User Passwords Script
 * Verifies and fixes passwords for all users in the database
 */

// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/config/database.php';

echo "=== FIX ALL USER PASSWORDS ===\n\n";

try {
    $db = getDB();
    
    // Get all users
    $stmt = $db->query("SELECT id, name, email, password, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($users) . " users in database\n\n";
    
    $fixedCount = 0;
    
    foreach ($users as $user) {
        echo "Checking user: {$user['name']} ({$user['email']}) - Role: {$user['role']}\n";
        
        // Test common passwords based on role
        $testPasswords = [];
        if ($user['role'] === 'admin') {
            $testPasswords = ['admin123', 'admin', 'password'];
        } elseif ($user['role'] === 'designer') {
            $testPasswords = ['password', 'designer123', 'designer'];
        } else {
            $testPasswords = ['password', 'customer123', 'customer'];
        }
        
        $passwordFound = false;
        foreach ($testPasswords as $testPassword) {
            if (password_verify($testPassword, $user['password'])) {
                echo "   ✓ Password verified: '$testPassword'\n";
                $passwordFound = true;
                break;
            }
        }
        
        if (!$passwordFound) {
            echo "   ✗ Password verification failed for all test passwords\n";
            echo "   Generating new hash for 'password'...\n";
            
            // Generate new hash
            $newHash = password_hash('password', PASSWORD_DEFAULT);
            
            // Update database
            $updateStmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateStmt->execute([$newHash, $user['id']]);
            
            echo "   ✓ Password updated to 'password'\n";
            $fixedCount++;
        }
        
        echo "\n";
    }
    
    echo "=== SUMMARY ===\n";
    echo "Total users: " . count($users) . "\n";
    echo "Passwords fixed: $fixedCount\n\n";
    
    // Test login for each role
    echo "=== TESTING LOGINS ===\n\n";
    
    require_once __DIR__ . '/controllers/AuthController.php';
    
    // Test admin login
    echo "Testing admin login...\n";
    $adminResult = AuthController::login([
        'email' => 'admin@fashionconnect.com',
        'password' => 'admin123'
    ]);
    echo "Result: " . ($adminResult['success'] ? "✓ SUCCESS" : "✗ FAILED - " . $adminResult['message']) . "\n\n";
    
    // Test designer login
    echo "Testing designer login...\n";
    $designerResult = AuthController::login([
        'email' => 'marie@fashionconnect.com',
        'password' => 'password'
    ]);
    echo "Result: " . ($designerResult['success'] ? "✓ SUCCESS" : "✗ FAILED - " . $designerResult['message']) . "\n\n";
    
    // Test customer login
    echo "Testing customer login...\n";
    $customerResult = AuthController::login([
        'email' => 'jean@fashionconnect.com',
        'password' => 'password'
    ]);
    echo "Result: " . ($customerResult['success'] ? "✓ SUCCESS" : "✗ FAILED - " . $customerResult['message']) . "\n\n";
    
    echo "=== ALL TESTS COMPLETE ===\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
