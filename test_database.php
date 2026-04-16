<?php
// Test database.php inclusion
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Database.php Inclusion Test</h1>";

// Test 1: Check if file exists
echo "<h2>File Existence Test</h2>";
if (file_exists(__DIR__ . '/includes/database.php')) {
    echo "<p style='color: green;'>database.php file exists!</p>";
} else {
    echo "<p style='color: red;'>database.php file NOT found!</p>";
}

// Test 2: Check if file is readable
echo "<h2>File Readability Test</h2>";
if (is_readable(__DIR__ . '/includes/database.php')) {
    echo "<p style='color: green;'>database.php file is readable!</p>";
} else {
    echo "<p style='color: red;'>database.php file is NOT readable!</p>";
}

// Test 3: Try to include database.php
echo "<h2>Include Test</h2>";
try {
    require_once __DIR__ . '/includes/database.php';
    echo "<p style='color: green;'>database.php included successfully!</p>";
    
    // Test 4: Check if functions exist
    echo "<h2>Function Test</h2>";
    $functions = ['getDB', 'fetchOne', 'fetchAll', 'execute', 'insert', 'update', 'delete'];
    
    foreach ($functions as $func) {
        if (function_exists($func)) {
            echo "<p style='color: green;'>$func() - Available</p>";
        } else {
            echo "<p style='color: red;'>$func() - Missing</p>";
        }
    }
    
    // Test 5: Test database connection
    echo "<h2>Database Connection Test</h2>";
    try {
        $conn = getDB();
        echo "<p style='color: green;'>Database connection successful!</p>";
        
        // Test a simple query
        $result = fetchOne("SELECT 1 as test");
        if ($result && $result['test'] == 1) {
            echo "<p style='color: green;'>Database query test passed!</p>";
        } else {
            echo "<p style='color: red;'>Database query test failed!</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>Database connection failed: " . $e->getMessage() . "</p>";
    }
    
} catch (Error $e) {
    echo "<p style='color: red;'>Error including database.php: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>Exception including database.php: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
}

echo "<h2>Navigation</h2>";
echo "<a href='forgot_password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='test_forgot_password.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Test Forgot Password</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";
?>
