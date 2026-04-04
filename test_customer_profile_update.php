<?php
/**
 * Test Customer Profile Update
 * This script tests the complete profile update pipeline
 */

echo "=== Customer Profile Update Test ===\n\n";

// Test 1: Check if route exists
echo "Test 1: Route Definition\n";
$routeFile = __DIR__ . '/routes/index.php';
$routeContent = file_get_contents($routeFile);

if (strpos($routeContent, "/api/user/profile") !== false && strpos($routeContent, "PUT") !== false) {
    echo "✓ Route /api/user/profile with PUT method exists\n";
    
    // Check if it calls AuthController::updateUserProfile
    if (strpos($routeContent, "AuthController::updateUserProfile") !== false) {
        echo "✓ Route calls AuthController::updateUserProfile\n";
    } else {
        echo "✗ Route does NOT call AuthController::updateUserProfile\n";
    }
} else {
    echo "✗ Route /api/user/profile with PUT method does NOT exist\n";
}

// Test 2: Check if controller function exists
echo "\nTest 2: Controller Function\n";
$controllerFile = __DIR__ . '/controllers/AuthController.php';
$controllerContent = file_get_contents($controllerFile);

if (strpos($controllerContent, "public static function updateUserProfile") !== false) {
    echo "✓ AuthController::updateUserProfile function exists\n";
    
    // Check if it validates authentication
    if (strpos($controllerContent, "isLoggedIn") !== false) {
        echo "✓ Function validates authentication\n";
    } else {
        echo "⚠ Function may not validate authentication\n";
    }
    
    // Check if it validates required fields
    if (strpos($controllerContent, "empty(\$data['name'])") !== false && strpos($controllerContent, "empty(\$data['email'])") !== false) {
        echo "✓ Function validates required fields (name, email)\n";
    } else {
        echo "⚠ Function may not validate required fields\n";
    }
    
    // Check if it validates email format
    if (strpos($controllerContent, "FILTER_VALIDATE_EMAIL") !== false) {
        echo "✓ Function validates email format\n";
    } else {
        echo "⚠ Function may not validate email format\n";
    }
    
    // Check if it calls UserModel::update
    if (strpos($controllerContent, "UserModel::update") !== false) {
        echo "✓ Function calls UserModel::update\n";
    } else {
        echo "✗ Function does NOT call UserModel::update\n";
    }
} else {
    echo "✗ AuthController::updateUserProfile function does NOT exist\n";
}

// Test 3: Check if model function exists
echo "\nTest 3: Model Function\n";
$modelFile = __DIR__ . '/models/UserModel.php';
$modelContent = file_get_contents($modelFile);

if (strpos($modelContent, "public static function update") !== false) {
    echo "✓ UserModel::update function exists\n";
    
    // Check if it uses updateRecord
    if (strpos($modelContent, "updateRecord") !== false) {
        echo "✓ Function uses updateRecord helper\n";
    } else {
        echo "✗ Function does NOT use updateRecord helper\n";
    }
    
    // Check if it hashes password
    if (strpos($modelContent, "password_hash") !== false) {
        echo "✓ Function hashes password if provided\n";
    } else {
        echo "⚠ Function may not hash password\n";
    }
} else {
    echo "✗ UserModel::update function does NOT exist\n";
}

// Test 4: Check database connection
echo "\nTest 4: Database Connection\n";
try {
    require_once __DIR__ . '/config/database.php';
    $pdo = getDB();
    echo "✓ Database connection successful\n";
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Users table exists\n";
        
        // Check columns
        $stmt = $pdo->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'Field');
        
        $requiredColumns = ['id', 'name', 'email', 'password', 'phone', 'role'];
        $missingColumns = array_diff($requiredColumns, $columnNames);
        
        if (empty($missingColumns)) {
            echo "✓ All required columns exist: " . implode(', ', $requiredColumns) . "\n";
        } else {
            echo "✗ Missing columns: " . implode(', ', $missingColumns) . "\n";
        }
    } else {
        echo "✗ Users table does NOT exist\n";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}

// Test 5: Check frontend API call
echo "\nTest 5: Frontend API Call\n";
$frontendFile = __DIR__ . '/customer/profile.html';
$frontendContent = file_get_contents($frontendFile);

if (strpos($frontendContent, "../routes/index.php/api/user/profile") !== false) {
    echo "✓ Frontend calls correct API endpoint: ../routes/index.php/api/user/profile\n";
    
    // Check if it uses PUT method
    if (strpos($frontendContent, "method: 'PUT'") !== false) {
        echo "✓ Frontend uses PUT method\n";
    } else {
        echo "✗ Frontend does NOT use PUT method\n";
    }
    
    // Check if it sends JSON
    if (strpos($frontendContent, "JSON.stringify") !== false) {
        echo "✓ Frontend sends JSON data\n";
    } else {
        echo "⚠ Frontend may not send JSON data\n";
    }
    
    // Check if it includes credentials
    if (strpos($frontendContent, "credentials: 'include'") !== false) {
        echo "✓ Frontend includes credentials (cookies)\n";
    } else {
        echo "⚠ Frontend may not include credentials\n";
    }
} else {
    echo "✗ Frontend does NOT call correct API endpoint\n";
}

// Test 6: Check password update endpoint
echo "\nTest 6: Password Update Endpoint\n";
if (strpos($routeContent, "/api/user/password") !== false && strpos($routeContent, "PUT") !== false) {
    echo "✓ Route /api/user/password with PUT method exists\n";
    
    // Check if it calls AuthController::changePassword
    if (strpos($routeContent, "AuthController::changePassword") !== false) {
        echo "✓ Route calls AuthController::changePassword\n";
    } else {
        echo "✗ Route does NOT call AuthController::changePassword\n";
    }
} else {
    echo "✗ Route /api/user/password with PUT method does NOT exist\n";
}

// Test 7: Check changePassword function
echo "\nTest 7: Change Password Function\n";
if (strpos($controllerContent, "public static function changePassword") !== false) {
    echo "✓ AuthController::changePassword function exists\n";
    
    // Check if it validates current password
    if (strpos($controllerContent, "verifyCredentials") !== false) {
        echo "✓ Function validates current password\n";
    } else {
        echo "⚠ Function may not validate current password\n";
    }
    
    // Check if it validates new password length
    if (strpos($controllerContent, "strlen") !== false) {
        echo "✓ Function validates new password length\n";
    } else {
        echo "⚠ Function may not validate new password length\n";
    }
} else {
    echo "✗ AuthController::changePassword function does NOT exist\n";
}

echo "\n=== Test Complete ===\n";
echo "\nSummary:\n";
echo "- Frontend endpoint: ../routes/index.php/api/user/profile\n";
echo "- HTTP method: PUT\n";
echo "- Request format: JSON\n";
echo "- Fields: name, email, phone\n";
echo "- Backend route: /api/user/profile (PUT)\n";
echo "- Controller: AuthController::updateUserProfile\n";
echo "- Model: UserModel::update\n";
