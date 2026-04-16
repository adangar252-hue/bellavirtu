<?php
// Debug tool to find the exact error
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>CI2 Error Diagnostic Tool</h1>";

// Test 1: Check if we can load config.php
echo "<h2>Testing config.php</h2>";
try {
    require_once __DIR__ . '/includes/config.php';
    echo "<p style='color: green;'>✅ config.php loaded successfully</p>";
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Error in config.php: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
    exit;
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception in config.php: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
    exit;
}

// Test 2: Check database connection
echo "<h2>Testing Database Connection</h2>";
try {
    $conn = getDB();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Test a simple query
    $result = fetchOne("SELECT 1 as test");
    if ($result && $result['test'] == 1) {
        echo "<p style='color: green;'>✅ Database query test passed</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Database query test failed</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test 3: Check if all required functions exist
echo "<h2>Testing Required Functions</h2>";
$required_functions = [
    'isLoggedIn', 'setFlash', 'getFlash', 'hasFlash', 'sanitize', 'validateEmail',
    'getDB', 'fetchOne', 'fetchAll', 'execute', 'insert', 'update', 'delete',
    'generateOTP', 'storeOTP', 'validateOTP', 'getCurrentOTP', 'getCurrentEmail'
];

foreach ($required_functions as $func) {
    if (function_exists($func)) {
        echo "<p style='color: green;'>✅ $func() - Available</p>";
    } else {
        echo "<p style='color: red;'>❌ $func() - Missing</p>";
    }
}

// Test 4: Check if password_resets table exists
echo "<h2>Testing Database Tables</h2>";
try {
    if (tableExists('password_resets')) {
        echo "<p style='color: green;'>✅ password_resets table exists</p>";
        
        // Check table structure
        $structure = fetchAll("DESCRIBE password_resets");
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th style='padding: 8px;'>Field</th><th style='padding: 8px;'>Type</th></tr>";
        foreach ($structure as $row) {
            echo "<tr>";
            echo "<td style='padding: 8px;'>{$row['Field']}</td>";
            echo "<td style='padding: 8px;'>{$row['Type']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ password_resets table not found</p>";
        echo "<p>Creating table...</p>";
        
        // Create table directly here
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
            echo "<p style='color: red;'>❌ Failed to create password_resets table</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Table check error: " . $e->getMessage() . "</p>";
}

// Test 5: Check if users table exists and has data
echo "<h2>Testing Users Table</h2>";
try {
    if (tableExists('users')) {
        echo "<p style='color: green;'>✅ users table exists</p>";
        
        $userCount = countRows('users');
        echo "<p>Users in database: $userCount</p>";
        
        if ($userCount > 0) {
            $users = fetchAll("SELECT id, email, fullname FROM users LIMIT 3");
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr style='background: #f0f0f0;'><th style='padding: 8px;'>ID</th><th style='padding: 8px;'>Email</th><th style='padding: 8px;'>Name</th></tr>";
            foreach ($users as $user) {
                echo "<tr>";
                echo "<td style='padding: 8px;'>{$user['id']}</td>";
                echo "<td style='padding: 8px;'>{$user['email']}</td>";
                echo "<td style='padding: 8px;'>{$user['fullname']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ No users found in database</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ users table not found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Users table error: " . $e->getMessage() . "</p>";
}

// Test 6: Test OTP generation
echo "<h2>Testing OTP Generation</h2>";
try {
    $otp = generateOTP();
    echo "<p style='color: green;'>✅ Generated OTP: $otp</p>";
    echo "<p>OTP length: " . strlen($otp) . " characters</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ OTP generation error: " . $e->getMessage() . "</p>";
}

// Test 7: Check session status
echo "<h2>Testing Session</h2>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<p style='color: green;'>✅ Session is active</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Session is not active</p>";
}

echo "<h2>Navigation</h2>";
echo "<a href='forgot_password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Login</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";

echo "<h2>Error Log</h2>";
if (file_exists(__DIR__ . '/logs/errors.log')) {
    $log = file_get_contents(__DIR__ . '/logs/errors.log');
    if (!empty($log)) {
        echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 5px;'>";
        echo htmlspecialchars($log);
        echo "</pre>";
    } else {
        echo "<p style='color: green;'>✅ No errors in log</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Error log file not found</p>";
}
?>
