<?php
/**
 * Simple API Endpoint Test Script
 * Tests if the /api/auth/check endpoint is accessible
 */

echo "<h1>API Endpoint Test</h1>";

// Test 1: Check if routes/index.php exists
echo "<h2>Test 1: File Existence</h2>";
$routesFile = __DIR__ . '/routes/index.php';
if (file_exists($routesFile)) {
    echo "<p style='color: green;'>✓ routes/index.php exists</p>";
} else {
    echo "<p style='color: red;'>✗ routes/index.php does NOT exist</p>";
}

// Test 2: Check if we can include the routes file
echo "<h2>Test 2: File Inclusion</h2>";
try {
    // Capture any output/errors
    ob_start();
    include $routesFile;
    $output = ob_get_clean();
    echo "<p style='color: green;'>✓ routes/index.php can be included</p>";
    if ($output) {
        echo "<p>Output from inclusion:</p>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error including routes/index.php: " . $e->getMessage() . "</p>";
} catch (Error $e) {
    echo "<p style='color: red;'>✗ Fatal error including routes/index.php: " . $e->getMessage() . "</p>";
}

// Test 3: Check PHP error log
echo "<h2>Test 3: PHP Error Log</h2>";
$errorLog = ini_get('error_log');
if ($errorLog && file_exists($errorLog)) {
    echo "<p>Error log location: $errorLog</p>";
    $errors = file_get_contents($errorLog);
    if ($errors) {
        echo "<p>Recent errors:</p>";
        echo "<pre>" . htmlspecialchars(substr($errors, -2000)) . "</pre>";
    } else {
        echo "<p style='color: green;'>✓ No recent errors in error log</p>";
    }
} else {
    echo "<p>Error log not found or not configured</p>";
}

// Test 4: Check session configuration
echo "<h2>Test 4: Session Configuration</h2>";
echo "<p>session.cookie_httponly: " . ini_get('session.cookie_httponly') . "</p>";
echo "<p>session.cookie_secure: " . ini_get('session.cookie_secure') . "</p>";
echo "<p>session.use_strict_mode: " . ini_get('session.use_strict_mode') . "</p>";
echo "<p>session.cookie_samesite: " . ini_get('session.cookie_samesite') . "</p>";

// Test 5: Simulate the API request
echo "<h2>Test 5: Simulate API Request</h2>";
echo "<p>Simulating request to /api/auth/check...</p>";

// Set up the request environment
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/fashion_connect/routes/index.php/api/auth/check';
$_SERVER['SCRIPT_NAME'] = '/fashion_connect/routes/index.php';
$_SERVER['HTTP_ORIGIN'] = 'http://localhost';

// Capture the output
ob_start();
try {
    include $routesFile;
    $response = ob_get_clean();
    echo "<p style='color: green;'>✓ API request executed successfully</p>";
    echo "<p>Response:</p>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
} catch (Exception $e) {
    ob_end_clean();
    echo "<p style='color: red;'>✗ API request failed: " . $e->getMessage() . "</p>";
} catch (Error $e) {
    ob_end_clean();
    echo "<p style='color: red;'>✗ Fatal error during API request: " . $e->getMessage() . "</p>";
}

echo "<h2>Summary</h2>";
echo "<p>If all tests pass, the API endpoint should be accessible.</p>";
echo "<p>If any test fails, check the error messages above.</p>";
?>
