<?php
/**
 * Debug Login Script
 * Tests database connection and admin user credentials
 */

// Set headers for JSON response
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/config/database.php';

echo "=== LOGIN DEBUG SCRIPT ===\n\n";

// Test 1: Database Connection
echo "1. Testing Database Connection...\n";
try {
    $db = getDB();
    echo "   ✓ Database connection successful\n\n";
} catch (Exception $e) {
    echo "   ✗ Database connection failed: " . $e->getMessage() . "\n\n";
    exit;
}

// Test 2: Check if admin user exists
echo "2. Checking if admin user exists...\n";
try {
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute(['admin@fashionconnect.com']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "   ✓ Admin user found:\n";
        echo "     - ID: " . $user['id'] . "\n";
        echo "     - Name: " . $user['name'] . "\n";
        echo "     - Email: " . $user['email'] . "\n";
        echo "     - Role: " . $user['role'] . "\n";
        echo "     - Password Hash: " . $user['password'] . "\n\n";
    } else {
        echo "   ✗ Admin user NOT found in database\n\n";
        echo "   Checking all users in database...\n";
        $stmt = $db->query("SELECT id, name, email, role FROM users");
        $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($allUsers) > 0) {
            foreach ($allUsers as $u) {
                echo "     - ID: {$u['id']}, Name: {$u['name']}, Email: {$u['email']}, Role: {$u['role']}\n";
            }
        } else {
            echo "     No users found in database\n";
        }
        echo "\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error checking admin user: " . $e->getMessage() . "\n\n";
}

// Test 3: Test password verification
echo "3. Testing password verification...\n";
if (isset($user) && $user) {
    $testPassword = 'admin123';
    $isValid = password_verify($testPassword, $user['password']);
    
    echo "   Testing password: '$testPassword'\n";
    echo "   Against hash: " . $user['password'] . "\n";
    echo "   Result: " . ($isValid ? "✓ VALID" : "✗ INVALID") . "\n\n";
    
    // Test with wrong password
    $wrongPassword = 'wrongpassword';
    $isInvalid = password_verify($wrongPassword, $user['password']);
    echo "   Testing wrong password: '$wrongPassword'\n";
    echo "   Result: " . ($isInvalid ? "✗ INCORRECTLY VALID" : "✓ CORRECTLY INVALID") . "\n\n";
} else {
    echo "   Skipped - no admin user found\n\n";
}

// Test 4: Test UserModel::verifyCredentials
echo "4. Testing UserModel::verifyCredentials()...\n";
require_once __DIR__ . '/models/UserModel.php';

$testEmail = 'admin@fashionconnect.com';
$testPassword = 'admin123';

$verifiedUser = UserModel::verifyCredentials($testEmail, $testPassword);

if ($verifiedUser) {
    echo "   ✓ verifyCredentials() returned user:\n";
    echo "     - ID: " . $verifiedUser['id'] . "\n";
    echo "     - Name: " . $verifiedUser['name'] . "\n";
    echo "     - Email: " . $verifiedUser['email'] . "\n";
    echo "     - Role: " . $verifiedUser['role'] . "\n\n";
} else {
    echo "   ✗ verifyCredentials() returned NULL (authentication failed)\n\n";
}

// Test 5: Test AuthController::login
echo "5. Testing AuthController::login()...\n";
require_once __DIR__ . '/controllers/AuthController.php';

$loginData = [
    'email' => 'admin@fashionconnect.com',
    'password' => 'admin123'
];

$loginResult = AuthController::login($loginData);

echo "   Login result:\n";
echo "   " . json_encode($loginResult, JSON_PRETTY_PRINT) . "\n\n";

// Test 6: Check password hash format
echo "6. Checking password hash format...\n";
if (isset($user) && $user) {
    $hash = $user['password'];
    echo "   Hash: $hash\n";
    echo "   Hash length: " . strlen($hash) . "\n";
    echo "   Starts with \$2y$: " . (strpos($hash, '$2y$') === 0 ? "✓ YES" : "✗ NO") . "\n";
    echo "   Is valid bcrypt: " . (password_get_info($hash)['algo'] === PASSWORD_BCRYPT ? "✓ YES" : "✗ NO") . "\n\n";
}

echo "=== DEBUG COMPLETE ===\n";
?>
