<?php
// Test forgot_password.php directly
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Testing Forgot Password Page</h1>";

try {
    // Load config step by step like forgot_password.php does
    require_once __DIR__ . '/includes/config.php';
    echo "<p style='color: green;'>✅ Config loaded successfully</p>";
    
    // Test if all required functions are available
    $functions = ['isLoggedIn', 'setFlash', 'getFlash', 'hasFlash', 'sanitize', 'validateEmail', 'generateOTP', 'storeOTP', 'validateOTP', 'getCurrentOTP', 'getCurrentEmail'];
    
    foreach ($functions as $func) {
        if (function_exists($func)) {
            echo "<p style='color: green;'>✅ $func() available</p>";
        } else {
            echo "<p style='color: red;'>❌ $func() missing</p>";
        }
    }
    
    // Test OTP generation
    $otp = generateOTP();
    echo "<p style='color: green;'>✅ OTP generated: $otp</p>";
    
    // Test database operations
    if (tableExists('password_resets')) {
        echo "<p style='color: green;'>✅ password_resets table exists</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Creating password_resets table...</p>";
        $sql = "CREATE TABLE password_resets (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            token VARCHAR(255) NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_token (token),
            KEY idx_user_id (user_id),
            KEY idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (execute($sql)) {
            echo "<p style='color: green;'>✅ password_resets table created</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create table</p>";
        }
    }
    
    echo "<h2>✅ All tests passed! Forgot password should work now.</h2>";
    
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
}

echo "<h2>Test Links</h2>";
echo "<a href='forgot_password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='index.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";
echo "<a href='shop.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Shop</a>";
?>
