<?php
/**
 * Fashion Connect - API Router
 * Handles all API requests and routes them to appropriate controllers
 * Returns JSON responses only - no HTML
 */

// Include rate limiting middleware for auth endpoints
require_once __DIR__ . '/../includes/rate_limiter.php';

// Set headers for JSON response
header('Content-Type: application/json');

// CORS headers - Allow credentials (cookies) to be sent
// Note: When using credentials: 'include', Access-Control-Allow-Origin cannot be '*'
// We need to check the origin and set it dynamically
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
} else {
    // For same-origin requests, don't set CORS headers (browser handles it)
    // This allows credentials to work for same-origin requests
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Configure session settings for proper cookie handling
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax'); // or 'Strict' for more security

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log session info for debugging
error_log("Session ID: " . session_id());
error_log("Session status: " . session_status());

// Include controllers (lazy loading - only include when needed)
// This prevents database connection errors from breaking the entire app
$controllersLoaded = false;

function loadControllers() {
    global $controllersLoaded;
    if ($controllersLoaded) return;
    
    require_once __DIR__ . '/../controllers/AuthController.php';
    require_once __DIR__ . '/../controllers/AppointmentController.php';
    require_once __DIR__ . '/../controllers/CategoryController.php';
    require_once __DIR__ . '/../controllers/DesignerController.php';
    require_once __DIR__ . '/../controllers/AdminController.php';
    require_once __DIR__ . '/../controllers/NotificationController.php';
    
    $controllersLoaded = true;
}

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Debug logging
error_log('=== API REQUEST DEBUG ===');
error_log('REQUEST_URI: ' . $_SERVER['REQUEST_URI']);
error_log('SCRIPT_NAME: ' . $_SERVER['SCRIPT_NAME']);
error_log('Parsed path: ' . $path);
error_log('Method: ' . $method);

// Remove base path if needed (auto-detect from script path)
// Get the full script path including filename
$scriptName = $_SERVER['SCRIPT_NAME'];
if (strpos($path, $scriptName) === 0) {
    // Remove the full script path (including filename)
    $path = substr($path, strlen($scriptName));
} else {
    // Fallback: try using directory path
    $scriptPath = dirname($scriptName);
    if ($scriptPath && $scriptPath !== '/') {
        $scriptPath = rtrim($scriptPath, '/');
        if (strpos($path, $scriptPath) === 0) {
            $path = substr($path, strlen($scriptPath));
        }
    }
}

// Remove trailing slash
$path = rtrim($path, '/');

// Log final path
error_log('Final parsed path: ' . $path);

// Get request body
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

// Handle JSON decode errors
if ($rawInput && $input === null && json_last_error() !== JSON_ERROR_NONE) {
    $response = ['success' => false, 'message' => 'Invalid JSON input'];
    http_response_code(400);
    echo json_encode($response);
    exit;
}

// Helper function to send JSON response
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Helper function to get GET parameters
function getParams() {
    return $_GET;
}

// Route handling
$response = ['success' => false, 'message' => 'Invalid endpoint'];

try {
    // Log the request for debugging
    error_log("API Request: {$method} {$path}");
    
    // AUTH ROUTES
    // Rate limiting is applied to auth endpoints to prevent brute force attacks
    if ($path === '/api/auth/register' && $method === 'POST') {
        // Apply rate limiting: 5 requests per minute
        if (!checkAuthRateLimit('/api/auth/register')) {
            exit;
        }
        loadControllers();
        $response = AuthController::register($input);
    }
    elseif ($path === '/api/auth/login' && $method === 'POST') {
        // Apply rate limiting: 5 requests per minute (prevent brute force)
        if (!checkAuthRateLimit('/api/auth/login')) {
            exit;
        }
        loadControllers();
        $response = AuthController::login($input);
    }
    elseif ($path === '/api/auth/logout' && $method === 'POST') {
        // Apply rate limiting: 10 requests per minute
        if (!checkAuthRateLimit('/api/auth/logout')) {
            exit;
        }
        loadControllers();
        $response = AuthController::logout();
    }
    elseif ($path === '/api/auth/check' && $method === 'GET') {
        // Apply rate limiting: 30 requests per minute (session refresh allowed)
        if (!checkAuthRateLimit('/api/auth/check')) {
            exit;
        }
        // This endpoint doesn't need database connection
        // Just check session variables
        error_log('=== /api/auth/check endpoint reached ===');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        error_log('Session status: ' . session_status());
        error_log('Session ID: ' . session_id());
        $response = [
            'success' => true,
            'logged_in' => isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true,
            'user' => isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true ? [
                'id' => $_SESSION['user_id'] ?? null,
                'name' => $_SESSION['user_name'] ?? null,
                'email' => $_SESSION['user_email'] ?? null,
                'role' => $_SESSION['user_role'] ?? null
            ] : null
        ];
    }
    
    // PASSWORD RESET ROUTES (no auth required)
    elseif ($path === '/api/auth/forgot-password' && $method === 'POST') {
        // Apply rate limiting: 3 requests per minute (very restrictive)
        if (!checkAuthRateLimit('/api/auth/forgot-password')) {
            exit;
        }
        loadControllers();
        $response = AuthController::forgotPassword($input);
    }
    elseif ($path === '/api/auth/reset-password' && $method === 'POST') {
        // Apply rate limiting: 5 requests per minute
        if (!checkAuthRateLimit('/api/auth/reset-password')) {
            exit;
        }
        loadControllers();
        $response = AuthController::resetPassword($input);
    }
    
    // EMAIL VERIFICATION ROUTES (no auth required for verify, auth required for resend)
    elseif ($path === '/api/auth/verify-email' && $method === 'POST') {
        // Apply rate limiting: 5 requests per minute
        if (!checkAuthRateLimit('/api/auth/verify-email')) {
            exit;
        }
        loadControllers();
        $response = AuthController::verifyEmail($input['token'] ?? '');
    }
    elseif ($path === '/api/auth/resend-verification' && $method === 'POST') {
        // Apply rate limiting: 3 requests per minute (prevent abuse)
        if (!checkAuthRateLimit('/api/auth/resend-verification')) {
            exit;
        }
        loadControllers();
        $response = AuthController::resendVerification($input);
    }
    
    // USER PROFILE ROUTES
    // Rate limited to prevent abuse (profile gets 10/min, password gets 3/min)
    elseif ($path === '/api/user/profile' && $method === 'GET') {
        if (!checkAuthRateLimit('/api/user/profile')) {
            exit;
        }
        loadControllers();
        $response = AuthController::getUserProfile();
    }
    elseif ($path === '/api/user/profile' && $method === 'PUT') {
        if (!checkAuthRateLimit('/api/user/profile')) {
            exit;
        }
        loadControllers();
        $response = AuthController::updateUserProfile($input);
    }
    elseif ($path === '/api/user/password' && $method === 'PUT') {
        // Very restrictive: 3 per minute for password changes
        if (!checkAuthRateLimit('/api/user/password')) {
            exit;
        }
        loadControllers();
        $response = AuthController::changePassword($input);
    }
    
    // APPOINTMENT ROUTES
    elseif ($path === '/api/appointments' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $status = $params['status'] ?? null;
        $response = AppointmentController::getMyAppointments($status);
    }
    elseif ($path === '/api/appointments' && $method === 'POST') {
        loadControllers();
        $response = AppointmentController::create($input);
    }
    elseif (preg_match('#^/api/appointments/(\d+)$#', $path, $matches) && $method === 'GET') {
        loadControllers();
        $response = AppointmentController::getById($matches[1]);
    }
    elseif (preg_match('#^/api/appointments/(\d+)/status$#', $path, $matches) && $method === 'PUT') {
        loadControllers();
        $response = AppointmentController::updateStatus($matches[1], $input['status']);
    }
    elseif (preg_match('#^/api/appointments/(\d+)/accept$#', $path, $matches) && $method === 'POST') {
        loadControllers();
        $response = AppointmentController::accept($matches[1]);
    }
    elseif (preg_match('#^/api/appointments/(\d+)/reject$#', $path, $matches) && $method === 'POST') {
        loadControllers();
        $response = AppointmentController::reject($matches[1]);
    }
    elseif (preg_match('#^/api/appointments/(\d+)/cancel$#', $path, $matches) && $method === 'POST') {
        loadControllers();
        $response = AppointmentController::cancel($matches[1]);
    }
    elseif (preg_match('#^/api/appointments/(\d+)/complete$#', $path, $matches) && $method === 'POST') {
        loadControllers();
        $response = AppointmentController::complete($matches[1]);
    }
    elseif ($path === '/api/appointments/stats' && $method === 'GET') {
        loadControllers();
        $response = AppointmentController::getStats();
    }
    
    // CATEGORY ROUTES
    elseif ($path === '/api/categories' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $status = $params['status'] ?? 'active';
        $response = CategoryController::getAll($status);
    }
    elseif (preg_match('#^/api/categories/(\d+)$#', $path, $matches) && $method === 'GET') {
        loadControllers();
        $response = CategoryController::getById($matches[1]);
    }
    elseif (preg_match('#^/api/categories/(\d+)/designers$#', $path, $matches) && $method === 'GET') {
        loadControllers();
        $response = CategoryController::getDesigners($matches[1]);
    }
    elseif ($path === '/api/categories' && $method === 'POST') {
        loadControllers();
        $response = CategoryController::create($input);
    }
    elseif (preg_match('#^/api/categories/(\d+)$#', $path, $matches) && $method === 'PUT') {
        loadControllers();
        $response = CategoryController::update($matches[1], $input);
    }
    elseif (preg_match('#^/api/categories/(\d+)$#', $path, $matches) && $method === 'DELETE') {
        loadControllers();
        $response = CategoryController::delete($matches[1]);
    }
    elseif ($path === '/api/categories/stats' && $method === 'GET') {
        loadControllers();
        $response = CategoryController::getStats();
    }
    
    // DESIGNER ROUTES
    elseif ($path === '/api/designers' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $search = $params['search'] ?? null;
        $categoryId = $params['category_id'] ?? null;
        $location = $params['location'] ?? null;
        $response = DesignerController::getAll($categoryId, $location, $search);
    }
    elseif (preg_match('#^/api/designers/(\d+)$#', $path, $matches) && $method === 'GET') {
        loadControllers();
        $response = DesignerController::getById($matches[1]);
    }
    elseif ($path === '/api/designers/profile' && $method === 'GET') {
        loadControllers();
        $response = DesignerController::getProfile();
    }
    elseif ($path === '/api/designers/profile' && $method === 'PUT') {
        loadControllers();
        $response = DesignerController::updateProfile($input);
    }
    elseif ($path === '/api/designers/profile-image' && $method === 'POST') {
        loadControllers();
        $response = DesignerController::uploadProfileImage($_FILES);
    }
    elseif ($path === '/api/designers/availability' && $method === 'PUT') {
        loadControllers();
        $response = DesignerController::updateAvailability($input);
    }
    elseif ($path === '/api/designers/search' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $keyword = $params['keyword'] ?? '';
        $response = DesignerController::search($keyword);
    }
    elseif ($path === '/api/designers/stats' && $method === 'GET') {
        loadControllers();
        $response = DesignerController::getStats();
    }
    elseif (preg_match('#^/api/designs/(\d+)$#', $path, $matches) && $method === 'GET') {
        loadControllers();
        $response = DesignerController::getDesignById($matches[1]);
    }
    elseif ($path === '/api/designer/designs' && $method === 'GET') {
        loadControllers();
        $response = DesignerController::getMyDesigns();
    }
    elseif ($path === '/api/designer/designs' && $method === 'POST') {
        loadControllers();
        $response = DesignerController::createDesign($_POST, $_FILES);
    }
    elseif (preg_match('#^/api/designer/designs/(\d+)$#', $path, $matches) && $method === 'PUT') {
        loadControllers();
        $response = DesignerController::updateDesign($matches[1], $input);
    }
    elseif (preg_match('#^/api/designer/designs/(\d+)$#', $path, $matches) && $method === 'DELETE') {
        loadControllers();
        $response = DesignerController::deleteDesign($matches[1]);
    }
    
    // ADMIN ROUTES
    elseif ($path === '/api/admin/users' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $role = $params['role'] ?? null;
        $keyword = $params['keyword'] ?? null;
        $response = AdminController::getUsers($role, $keyword);
    }
    elseif (preg_match('#^/api/admin/users/(\d+)$#', $path, $matches) && $method === 'GET') {
        loadControllers();
        $response = AdminController::getUserById($matches[1]);
    }
    elseif (preg_match('#^/api/admin/users/(\d+)$#', $path, $matches) && $method === 'PUT') {
        loadControllers();
        $response = AdminController::updateUser($matches[1], $input);
    }
    elseif (preg_match('#^/api/admin/users/(\d+)$#', $path, $matches) && $method === 'DELETE') {
        loadControllers();
        $response = AdminController::deleteUser($matches[1]);
    }
    elseif ($path === '/api/admin/dashboard' && $method === 'GET') {
        loadControllers();
        $response = AdminController::getDashboardData();
    }
    elseif ($path === '/api/admin/appointments' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $status = $params['status'] ?? null;
        $response = AdminController::getAppointments($status);
    }
    
    // NOTIFICATION ROUTES
    elseif ($path === '/api/notifications' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $status = $params['status'] ?? null;
        $limit = $params['limit'] ?? 50;
        $response = NotificationController::getMyNotifications($status, $limit);
    }
    elseif ($path === '/api/notifications/unread' && $method === 'GET') {
        loadControllers();
        $params = getParams();
        $limit = $params['limit'] ?? 20;
        $response = NotificationController::getUnread($limit);
    }
    elseif (preg_match('#^/api/notifications/(\d+)/read$#', $path, $matches) && $method === 'POST') {
        loadControllers();
        $response = NotificationController::markAsRead($matches[1]);
    }
    elseif ($path === '/api/notifications/read-all' && $method === 'POST') {
        loadControllers();
        $response = NotificationController::markAllAsRead();
    }
    elseif (preg_match('#^/api/notifications/(\d+)$#', $path, $matches) && $method === 'DELETE') {
        loadControllers();
        $response = NotificationController::delete($matches[1]);
    }
    elseif ($path === '/api/notifications/count' && $method === 'GET') {
        loadControllers();
        $response = NotificationController::getCount();
    }
    
    // DEFAULT - 404
    else {
        error_log('=== 404 - Endpoint not found ===');
        error_log('Path did not match any route: ' . $path);
        error_log('Method: ' . $method);
        $response = ['success' => false, 'message' => 'Endpoint not found'];
        http_response_code(404);
    }
    
} catch (Exception $e) {
    error_log("Router Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    $response = [
        'success' => false, 
        'message' => 'Internal server error',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ];
    http_response_code(500);
} catch (Error $e) {
    error_log("PHP Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    $response = [
        'success' => false, 
        'message' => 'PHP error occurred',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ];
    http_response_code(500);
}

// Send response
// Ensure response is valid JSON
if (!is_array($response)) {
    $response = ['success' => false, 'message' => 'Invalid response format'];
}

// Encode JSON and check for errors
$jsonResponse = json_encode($response);
if ($jsonResponse === false) {
    // JSON encoding failed
    error_log("JSON encoding error: " . json_last_error_msg());
    $jsonResponse = json_encode([
        'success' => false,
        'message' => 'JSON encoding failed',
        'error' => json_last_error_msg()
    ]);
}

echo $jsonResponse;
?>
