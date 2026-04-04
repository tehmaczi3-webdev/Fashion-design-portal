<?php
/**
 * Fix Admin Password Script
 * Generates correct bcrypt hash and updates the database
 */

// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/config/database.php';

echo "=== FIX ADMIN PASSWORD ===\n\n";

// Generate correct hash for admin123
$correctPassword = 'admin123';
$correctHash = password_hash($correctPassword, PASSWORD_DEFAULT);

echo "1. Generated new hash for password '$correctPassword':\n";
echo "   Hash: $correctHash\n\n";

// Verify the new hash works
$isValid = password_verify($correctPassword, $correctHash);
echo "2. Verification test: " . ($isValid ? "✓ VALID" : "✗ INVALID") . "\n\n";

// Update database
echo "3. Updating admin password in database...\n";
try {
    $db = getDB();
    
    // Update admin user password
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
    $result = $stmt->execute([$correctHash, 'admin@fashionconnect.com']);
    
    if ($stmt->rowCount() > 0) {
        echo "   ✓ Admin password updated successfully\n\n";
    } else {
        echo "   ✗ No rows updated (admin user may not exist)\n\n";
    }
    
    // Verify the update
    echo "4. Verifying update...\n";
    $stmt = $db->prepare("SELECT password FROM users WHERE email = ?");
    $stmt->execute(['admin@fashionconnect.com']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $verifyResult = password_verify($correctPassword, $user['password']);
        echo "   Password verification: " . ($verifyResult ? "✓ SUCCESS" : "✗ FAILED") . "\n\n";
    }
    
} catch (Exception $e) {
    echo "   ✗ Error updating password: " . $e->getMessage() . "\n\n";
}

// Test login with new password
echo "5. Testing login with corrected password...\n";
require_once __DIR__ . '/controllers/AuthController.php';

$loginData = [
    'email' => 'admin@fashionconnect.com',
    'password' => 'admin123'
];

$loginResult = AuthController::login($loginData);

echo "   Login result:\n";
echo "   " . json_encode($loginResult, JSON_PRETTY_PRINT) . "\n\n";

echo "=== FIX COMPLETE ===\n";
?>
