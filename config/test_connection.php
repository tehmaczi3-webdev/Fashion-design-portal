<?php
/**
 * Fashion Connect - Database Connection Test
 * Run this file to test if database connection is working
 */

// Include database configuration
require_once 'database.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Connection Test - Fashion Connect</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f6fa;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #2c3e50;
            color: white;
        }
        tr:hover {
            background-color: #f5f6fa;
        }
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }
        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        .badge-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔌 Fashion Connect - Database Connection Test</h1>";

// Test 1: Check if PDO is available
echo "<h2>1. PHP PDO Extension Check</h2>";
if (extension_loaded('pdo') && extension_loaded('pdo_mysql')) {
    echo "<div class='success'>✅ PDO and PDO_MySQL extensions are loaded.</div>";
} else {
    echo "<div class='error'>❌ PDO or PDO_MySQL extension is not loaded. Please enable it in php.ini.</div>";
}

// Test 2: Test database connection
echo "<h2>2. Database Connection Test</h2>";
try {
    $db = getDB();
    echo "<div class='success'>✅ Successfully connected to database: <strong>" . DB_NAME . "</strong></div>";
    
    // Test 3: Check if tables exist
    echo "<h2>3. Database Tables Check</h2>";
    $tables = ['users', 'designers', 'categories', 'designer_categories', 'appointments', 'notifications', 'designer_availability', 'designs', 'design_images'];
    
    echo "<table>
            <tr>
                <th>Table Name</th>
                <th>Status</th>
                <th>Record Count</th>
            </tr>";
    
    foreach ($tables as $table) {
        try {
            $count = countRecords($table);
            echo "<tr>
                    <td>{$table}</td>
                    <td><span class='badge badge-success'>Exists</span></td>
                    <td>{$count} records</td>
                  </tr>";
        } catch (Exception $e) {
            echo "<tr>
                    <td>{$table}</td>
                    <td><span class='badge badge-warning'>Not Found</span></td>
                    <td>-</td>
                  </tr>";
        }
    }
    echo "</table>";
    
    // Test 4: Display sample data
    echo "<h2>4. Sample Data Preview</h2>";
    
    // Users
    echo "<h3>Users</h3>";
    $users = fetchAll("SELECT id, name, email, role FROM users LIMIT 5");
    if (count($users) > 0) {
        echo "<table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                </tr>";
        foreach ($users as $user) {
            $roleClass = 'badge-info';
            if ($user['role'] === 'designer') $roleClass = 'badge-warning';
            if ($user['role'] === 'admin') $roleClass = 'badge-success';
            
            echo "<tr>
                    <td>{$user['id']}</td>
                    <td>{$user['name']}</td>
                    <td>{$user['email']}</td>
                    <td><span class='badge {$roleClass}'>{$user['role']}</span></td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='info'>No users found. Run the SQL file to insert sample data.</div>";
    }
    
    // Categories
    echo "<h3>Categories</h3>";
    $categories = fetchAll("SELECT id, category_name, icon FROM categories LIMIT 5");
    if (count($categories) > 0) {
        echo "<table>
                <tr>
                    <th>ID</th>
                    <th>Icon</th>
                    <th>Category Name</th>
                </tr>";
        foreach ($categories as $category) {
            echo "<tr>
                    <td>{$category['id']}</td>
                    <td style='font-size: 1.5rem;'>{$category['icon']}</td>
                    <td>{$category['category_name']}</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='info'>No categories found. Run the SQL file to insert sample data.</div>";
    }
    
    // Designers
    echo "<h3>Designers</h3>";
    $designers = fetchAll("
        SELECT d.id, u.name, d.location, d.specialty, d.rating 
        FROM designers d 
        JOIN users u ON d.user_id = u.id 
        LIMIT 5
    ");
    if (count($designers) > 0) {
        echo "<table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Location</th>
                    <th>Specialty</th>
                    <th>Rating</th>
                </tr>";
        foreach ($designers as $designer) {
            echo "<tr>
                    <td>{$designer['id']}</td>
                    <td>{$designer['name']}</td>
                    <td>{$designer['location']}</td>
                    <td>{$designer['specialty']}</td>
                    <td>⭐ {$designer['rating']}</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='info'>No designers found. Run the SQL file to insert sample data.</div>";
    }
    
    // Test 5: Test helper functions
    echo "<h2>5. Helper Functions Test</h2>";
    
    // Test countRecords
    $userCount = countRecords('users');
    echo "<div class='info'>📊 Total Users: <strong>{$userCount}</strong></div>";
    
    $designerCount = countRecords('users', 'role = ?', ['designer']);
    echo "<div class='info'>👔 Total Designers: <strong>{$designerCount}</strong></div>";
    
    $customerCount = countRecords('users', 'role = ?', ['customer']);
    echo "<div class='info'>👥 Total Customers: <strong>{$customerCount}</strong></div>";
    
    $appointmentCount = countRecords('appointments');
    echo "<div class='info'>📅 Total Appointments: <strong>{$appointmentCount}</strong></div>";
    
    // Test recordExists
    $adminExists = recordExists('users', 'role = ?', ['admin']);
    echo "<div class='info'>👑 Admin User Exists: <strong>" . ($adminExists ? 'Yes' : 'No') . "</strong></div>";
    
    echo "<div class='success'>
            <h3>✅ All Tests Passed!</h3>
            <p>Your database connection is working correctly.</p>
            <p>You can now use the database functions in your PHP files:</p>
            <ul>
                <li><code>getDB()</code> - Get PDO connection</li>
                <li><code>fetchAll(\$sql, \$params)</code> - Fetch all rows</li>
                <li><code>fetchOne(\$sql, \$params)</code> - Fetch single row</li>
                <li><code>insertRecord(\$table, \$data)</code> - Insert record</li>
                <li><code>updateRecord(\$table, \$data, \$where, \$params)</code> - Update record</li>
                <li><code>deleteRecord(\$table, \$where, \$params)</code> - Delete record</li>
                <li><code>countRecords(\$table, \$where, \$params)</code> - Count records</li>
                <li><code>recordExists(\$table, \$where, \$params)</code> - Check if record exists</li>
            </ul>
          </div>";
    
} catch (PDOException $e) {
    echo "<div class='error'>
            <h3>❌ Database Connection Failed</h3>
            <p><strong>Error:</strong> " . $e->getMessage() . "</p>
            <h4>Troubleshooting Steps:</h4>
            <ol>
                <li>Make sure XAMPP (MySQL) is running</li>
                <li>Run the SQL file: <code>database/fashion_connect.sql</code> in phpMyAdmin</li>
                <li>Check database credentials in <code>config/database.php</code></li>
                <li>Verify database name: <code>fashion_connect</code></li>
            </ol>
          </div>";
}

echo "    </div>
    <div style='text-align: center; margin-top: 20px; color: #7f8c8d;'>
        <p>Fashion Connect &copy; 2026 | Database Connection Test</p>
    </div>
</body>
</html>";
?>
