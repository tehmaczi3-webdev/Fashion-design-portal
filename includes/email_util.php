<?php
/**
 * Fashion Connect - Email Utility
 * Handles sending verification and password reset emails
 * For production, configure SMTP settings in config/database.php
 */

class EmailUtility {
    
    // Email configuration - update these for production
    private static $fromEmail = 'noreply@fashionconnect.com';
    private static $fromName = 'Fashion Connect';
    private static $baseUrl = 'http://localhost/fashion_connect';
    
    /**
     * Send email verification email
     * @param string $email User email
     * @param string $name User name
     * @param string $token Verification token
     * @return bool Success status
     */
    public static function sendVerificationEmail($email, $name, $token) {
        $verifyUrl = self::$baseUrl . '/verify-email.html?token=' . $token;
        
        $subject = 'Verify Your Fashion Connect Account';
        
        $message = self::getVerificationEmailTemplate($name, $verifyUrl);
        
        return self::send($email, $subject, $message);
    }
    
    /**
     * Send password reset email
     * @param string $email User email
     * @param string $name User name
     * @param string $token Reset token
     * @return bool Success status
     */
    public static function sendPasswordResetEmail($email, $name, $token) {
        $resetUrl = self::$baseUrl . '/reset-password.html?token=' . $token;
        
        $subject = 'Reset Your Fashion Connect Password';
        
        $message = self::getPasswordResetEmailTemplate($name, $resetUrl);
        
        return self::send($email, $subject, $message);
    }
    
    /**
     * Send email (uses PHP mail function - replace with SMTP for production)
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $message Email body (HTML)
     * @return bool Success status
     */
    private static function send($to, $subject, $message) {
        // For development: log email instead of sending
        $logFile = __DIR__ . '/../logs/emails.log';
        $logEntry = date('Y-m-d H:i:s') . " | To: $to | Subject: $subject\n";
        
        // Create logs directory if not exists
        if (!is_dir(__DIR__ . '/../logs')) {
            mkdir(__DIR__ . '/../logs', 0755, true);
        }
        
        // Log the email
        file_put_contents($logFile, $logEntry, FILE_APPEND);
        
        // Also log full message for debugging
        $fullLog = "\n=== Email Details ===\n";
        $fullLog .= "To: $to\n";
        $fullLog .= "Subject: $subject\n";
        $fullLog .= "Message:\n$message\n";
        $fullLog .= "=====================\n\n";
        file_put_contents($logFile, $fullLog, FILE_APPEND);
        
        // For now, simulate success (in production, use proper SMTP)
        error_log("Email sent to $to: $subject");
        
        return true;
    }
    
    /**
     * Get verification email HTML template
     * @param string $name User name
     * @param string $verifyUrl Verification URL
     * @return string HTML template
     */
    private static function getVerificationEmailTemplate($name, $verifyUrl) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Verify Your Email</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: #f8f9fa; padding: 20px; border-radius: 10px; text-align: center;'>
                <h1 style='color: #2c3e50; margin-bottom: 10px;'>Fashion Connect</h1>
                <h2 style='color: #27ae60;'>Verify Your Email Address</h2>
            </div>
            
            <p>Hello <strong>$name</strong>,</p>
            
            <p>Thank you for registering with Fashion Connect. Please verify your email address by clicking the button below:</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='$verifyUrl' style='background: #27ae60; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>Verify Email</a>
            </div>
            
            <p>Or copy and paste this link into your browser:</p>
            <p style='word-break: break-all; color: #3498db;'>$verifyUrl</p>
            
            <p style='color: #7f8c8d; font-size: 14px;'>This link will expire in 24 hours.</p>
            
            <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
            
            <p style='color: #95a5a6; font-size: 12px;'>
                If you didn't create an account with Fashion Connect, please ignore this email.
            </p>
        </body>
        </html>
        ";
    }
    
    /**
     * Get password reset email HTML template
     * @param string $name User name
     * @param string $resetUrl Reset URL
     * @return string HTML template
     */
    private static function getPasswordResetEmailTemplate($name, $resetUrl) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Reset Your Password</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;'>
            <div style='background: #f8f9fa; padding: 20px; border-radius: 10px; text-align: center;'>
                <h1 style='color: #2c3e50; margin-bottom: 10px;'>Fashion Connect</h1>
                <h2 style='color: #e74c3c;'>Reset Your Password</h2>
            </div>
            
            <p>Hello <strong>$name</strong>,</p>
            
            <p>We received a request to reset your password. Click the button below to create a new password:</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='$resetUrl' style='background: #e74c3c; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>Reset Password</a>
            </div>
            
            <p>Or copy and paste this link into your browser:</p>
            <p style='word-break: break-all; color: #3498db;'>$resetUrl</p>
            
            <p style='color: #7f8c8d; font-size: 14px;'>This link will expire in 1 hour.</p>
            
            <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
            
            <div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                <strong>Security Notice:</strong>
                <ul style='margin: 10px 0 0 0;'>
                    <li>This link can only be used once</li>
                    <li>If you didn't request a password reset, please ignore this email</li>
                    <li>Never share this link with anyone</li>
                </ul>
            </div>
            
            <p style='color: #95a5a6; font-size: 12px;'>
                If you didn't request a password reset, your account may be compromised. Please contact support immediately.
            </p>
        </body>
        </html>
        ";
    }
    
    /**
     * Generate a secure random token
     * @param int $length Token length
     * @return string Random token
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
}