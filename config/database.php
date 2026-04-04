<?php
/**
 * Fashion Connect - Database Configuration
 * PDO Database Connection for XAMPP
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'fashion_connect');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default: empty password
define('DB_CHARSET', 'utf8mb4');

/**
 * Database Connection Class
 * Uses PDO for secure database operations
 */
class Database {
    private static $instance = null;
    private $connection;
    
    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        try {
            // DSN (Data Source Name)
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            // PDO options for security and performance
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,            // Throw exceptions on errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // Fetch associative arrays
                PDO::ATTR_EMULATE_PREPARES => false,                     // Use real prepared statements
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            
            // Create PDO connection
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // Log error
            error_log("Database Connection Error: " . $e->getMessage());
            
            // Provide helpful error message for debugging
            $errorMessage = "Database connection failed. ";
            
            if (strpos($e->getMessage(), 'Connection refused') !== false) {
                $errorMessage .= "MySQL server is not running. Please start XAMPP MySQL.";
            } elseif (strpos($e->getMessage(), 'Unknown database') !== false) {
                $errorMessage .= "Database 'fashion_connect' does not exist. Please run database/fashion_connect.sql";
            } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
                $errorMessage .= "Access denied. Check username/password in config/database.php";
            } else {
                $errorMessage .= "Error: " . $e->getMessage();
            }
            
            die($errorMessage);
        }
    }
    
    /**
     * Get database instance (Singleton Pattern)
     * @return Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get the PDO connection
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prevent cloning of the instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization of the instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Helper function to get database connection
 * @return PDO
 */
function getDB() {
    return Database::getInstance()->getConnection();
}

/**
 * Test database connection
 * @return bool
 */
function testConnection() {
    try {
        $db = getDB();
        $stmt = $db->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Execute a query with parameters (Prepared Statement)
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters to bind
 * @return PDOStatement
 */
function executeQuery($sql, $params = []) {
    try {
        $db = getDB();
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Fetch single row
 * @param string $sql SQL query
 * @param array $params Parameters
 * @return array|null
 */
function fetchOne($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt->fetch();
}

/**
 * Fetch all rows
 * @param string $sql SQL query
 * @param array $params Parameters
 * @return array
 */
function fetchAll($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt->fetchAll();
}

/**
 * Insert record and return last insert ID
 * @param string $table Table name
 * @param array $data Associative array of column => value
 * @return int Last insert ID
 */
function insertRecord($table, $data) {
    try {
        $db = getDB();
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($data);
        
        return $db->lastInsertId();
    } catch (PDOException $e) {
        error_log("Insert Error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Update record
 * @param string $table Table name
 * @param array $data Associative array of column => value
 * @param string $where WHERE clause
 * @param array $whereParams Parameters for WHERE clause
 * @return int Number of affected rows
 */
function updateRecord($table, $data, $where, $whereParams = []) {
    try {
        $db = getDB();
        
        $set = [];
        foreach ($data as $column => $value) {
            $set[] = "{$column} = :{$column}";
        }
        $setClause = implode(', ', $set);
        
        // Convert positional parameters (?) to named parameters for consistency
        $whereNamed = $where;
        $whereNamedParams = [];
        $paramIndex = 0;
        
        // Replace ? with named parameters
        while (strpos($whereNamed, '?') !== false) {
            $paramName = "where_param_{$paramIndex}";
            $whereNamed = preg_replace('/\?/', ":{$paramName}", $whereNamed, 1);
            $whereNamedParams[$paramName] = $whereParams[$paramIndex];
            $paramIndex++;
        }
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$whereNamed}";
        
        $stmt = $db->prepare($sql);
        $stmt->execute(array_merge($data, $whereNamedParams));
        
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log("Update Error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Delete record
 * @param string $table Table name
 * @param string $where WHERE clause
 * @param array $params Parameters
 * @return int Number of affected rows
 */
function deleteRecord($table, $where, $params = []) {
    try {
        $db = getDB();
        
        $sql = "DELETE FROM {$table} WHERE {$where}";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log("Delete Error: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Count records
 * @param string $table Table name
 * @param string $where WHERE clause (optional)
 * @param array $params Parameters
 * @return int
 */
function countRecords($table, $where = '1=1', $params = []) {
    $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$where}";
    $result = fetchOne($sql, $params);
    return (int) $result['count'];
}

/**
 * Check if record exists
 * @param string $table Table name
 * @param string $where WHERE clause
 * @param array $params Parameters
 * @return bool
 */
function recordExists($table, $where, $params = []) {
    return countRecords($table, $where, $params) > 0;
}

/**
 * Begin transaction
 * @return void
 */
function beginTransaction() {
    getDB()->beginTransaction();
}

/**
 * Commit transaction
 * @return void
 */
function commitTransaction() {
    getDB()->commit();
}

/**
 * Rollback transaction
 * @return void
 */
function rollbackTransaction() {
    getDB()->rollBack();
}

// Example usage (commented out):
/*
// Get database connection
$db = getDB();

// Fetch all users
$users = fetchAll("SELECT * FROM users");

// Fetch single user
$user = fetchOne("SELECT * FROM users WHERE email = ?", ['john@example.com']);

// Insert new user
$userId = insertRecord('users', [
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => password_hash('password123', PASSWORD_DEFAULT),
    'role' => 'customer'
]);

// Update user
updateRecord('users', ['name' => 'Jane Doe'], 'id = ?', [1]);

// Delete user
deleteRecord('users', 'id = ?', [1]);

// Count users
$totalUsers = countRecords('users');
$designers = countRecords('users', 'role = ?', ['designer']);
*/
?>
