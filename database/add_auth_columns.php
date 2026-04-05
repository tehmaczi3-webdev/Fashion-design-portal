<?php
/**
 * Database migration script to add email verification and password reset columns
 * Run this to update the users table with new authentication features
 */

require_once __DIR__ . '/../config/database.php';

echo "=== Adding Email Verification and Password Reset Columns ===\n\n";

try {
    // Check if columns already exist
    $result = fetchOne("SHOW COLUMNS FROM users LIKE 'email_verified'");
    
    if (!$result) {
        // Add email_verified column
        executeQuery("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0");
        echo "✓ Added 'email_verified' column\n";
    } else {
        echo "✓ 'email_verified' column already exists\n";
    }
    
    // Check verification_token column
    $result = fetchOne("SHOW COLUMNS FROM users LIKE 'verification_token'");
    
    if (!$result) {
        // Add verification_token column
        executeQuery("ALTER TABLE users ADD COLUMN verification_token VARCHAR(255) NULL");
        echo "✓ Added 'verification_token' column\n";
    } else {
        echo "✓ 'verification_token' column already exists\n";
    }
    
    // Check reset_token column
    $result = fetchOne("SHOW COLUMNS FROM users LIKE 'reset_token'");
    
    if (!$result) {
        // Add reset_token column
        executeQuery("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL");
        echo "✓ Added 'reset_token' column\n";
    } else {
        echo "✓ 'reset_token' column already exists\n";
    }
    
    // Check reset_token_expires column
    $result = fetchOne("SHOW COLUMNS FROM users LIKE 'reset_token_expires'");
    
    if (!$result) {
        // Add reset_token_expires column
        executeQuery("ALTER TABLE users ADD COLUMN reset_token_expires DATETIME NULL");
        echo "✓ Added 'reset_token_expires' column\n";
    } else {
        echo "✓ 'reset_token_expires' column already exists\n";
    }
    
    echo "\n=== Database migration complete ===\n";
    echo "The users table now supports:\n";
    echo "- Email verification (email_verified, verification_token)\n";
    echo "- Password reset (reset_token, reset_token_expires)\n";
    
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}