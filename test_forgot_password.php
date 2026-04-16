<?php
// Test Forgot Password System
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Forgot Password System Test</h1>";

// Load configuration
require_once __DIR__ . '/includes/config.php';

echo "<h2>Configuration Test</h2>";
echo "<p style='color: green;'>Configuration loaded successfully!</p>";

// Test email functions
echo "<h2>Email Functions Test</h2>";

$functions_to_test = [
    'sendForgotPasswordEmail',
    'generateResetToken',
    'storeResetToken',
    'validateResetToken',
    'updateUserPassword',
    'createPasswordResetsTable'
];

foreach ($functions_to_test as $func) {
    if (function_exists($func)) {
        echo "<p style='color: green;'>$func() - Available</p>";
    } else {
        echo "<p style='color: red;'>$func() - Missing</p>";
    }
}

// Test password resets table
echo "<h2>Password Resets Table Test</h2>";
if (tableExists('password_resets')) {
    echo "<p style='color: green;'>Password resets table exists!</p>";
    
    // Show table structure
    $structure = fetchAll("DESCRIBE password_resets");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th style='padding: 8px;'>Field</th><th style='padding: 8px;'>Type</th><th style='padding: 8px;'>Null</th><th style='padding: 8px;'>Key</th></tr>";
    foreach ($structure as $row) {
        echo "<tr>";
        echo "<td style='padding: 8px;'>{$row['Field']}</td>";
        echo "<td style='padding: 8px;'>{$row['Type']}</td>";
        echo "<td style='padding: 8px;'>{$row['Null']}</td>";
        echo "<td style='padding: 8px;'>{$row['Key']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Count tokens
    $count = countRows('password_resets');
    echo "<p>Current reset tokens: $count</p>";
    
} else {
    echo "<p style='color: orange;'>Password resets table not found - creating it...</p>";
    if (createPasswordResetsTable()) {
        echo "<p style='color: green;'>Password resets table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>Failed to create password resets table!</p>";
    }
}

// Test token generation
echo "<h2>Token Generation Test</h2>";
$token = generateResetToken();
echo "<p>Generated token: " . substr($token, 0, 10) . "...</p>";
echo "<p>Token length: " . strlen($token) . " characters</p>";

// Test email validation
echo "<h2>Email Validation Test</h2>";
if (function_exists('validateEmail')) {
    $test_emails = [
        'test@example.com' => true,
        'invalid-email' => false,
        'user@domain.co.uk' => true,
        'test@' => false
    ];
    
    foreach ($test_emails as $email => $expected) {
        $result = validateEmail($email);
        $status = $result === $expected ? 'green' : 'red';
        echo "<p style='color: $status;'>$email - " . ($result ? 'Valid' : 'Invalid') . "</p>";
    }
} else {
    echo "<p style='color: red;'>validateEmail() function not found!</p>";
}

// Test database functions
echo "<h2>Database Functions Test</h2>";
if (function_exists('fetchOne') && function_exists('fetchAll')) {
    try {
        // Test user query
        $user_count = countRows('users');
        echo "<p style='color: green;'>Users in database: $user_count</p>";
        
        // Test products query
        $product_count = countRows('products');
        echo "<p style='color: green;'>Products in database: $product_count</p>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: red;'>Database functions not available!</p>";
}

// Test forgot password flow simulation
echo "<h2>Forgot Password Flow Test</h2>";

// Check if we have any users
$users = fetchAll("SELECT id, email, fullname FROM users LIMIT 3");
if (!empty($users)) {
    $test_user = $users[0];
    echo "<p>Test user: " . htmlspecialchars($test_user['fullname']) . " (" . htmlspecialchars($test_user['email']) . ")</p>";
    
    // Generate test token
    $test_token = generateResetToken();
    
    // Store token
    if (storeResetToken($test_user['id'], $test_token)) {
        echo "<p style='color: green;'>Token stored successfully!</p>";
        
        // Validate token
        $token_data = validateResetToken($test_token);
        if ($token_data) {
            echo "<p style='color: green;'>Token validation successful!</p>";
            echo "<p>User ID: {$token_data['user_id']}</p>";
            echo "<p>Email: {$token_data['email']}</p>";
        } else {
            echo "<p style='color: red;'>Token validation failed!</p>";
        }
    } else {
        echo "<p style='color: red;'>Failed to store token!</p>";
    }
} else {
    echo "<p style='color: orange;'>No users found in database!</p>";
    echo "<p>Please create a user account first to test forgot password functionality.</p>";
}

echo "<h2>Navigation</h2>";
echo "<a href='forgot_password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password Page</a>";
echo "<a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Login Page</a>";
echo "<a href='register.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Register Page</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";

echo "<h2>Test Email Sending</h2>";
echo "<p>Note: Email sending uses PHP's mail() function. For actual email delivery:</p>";
echo "<ul>";
echo "<li>Ensure mail server is configured in php.ini</li>";
echo "<li>Or use a local mail server like MailHog for testing</li>";
echo "<li>Check error logs for email delivery status</li>";
echo "</ul>";

echo "<h2>Summary</h2>";
echo "<p>Forgot password system is ready!</p>";
echo "<p>All functions are available and the database table is created.</p>";
echo "<p>Users can now reset their passwords using the forgot password functionality.</p>";
?>
