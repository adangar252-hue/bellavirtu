<?php
// Comprehensive error diagnostic tool
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Comprehensive Error Diagnostic</h1>";

// Test 1: Check PHP version and basic settings
echo "<h2>PHP Environment</h2>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";
echo "<p>Memory Limit: " . ini_get('memory_limit') . "</p>";
echo "<p>Max Execution Time: " . ini_get('max_execution_time') . "</p>";
echo "<p>Display Errors: " . (ini_get('display_errors') ? 'On' : 'Off') . "</p>";

// Test 2: Check file permissions
echo "<h2>File Permissions</h2>";
$files_to_check = [
    __DIR__ . '/includes/config.php',
    __DIR__ . '/includes/core.php',
    __DIR__ . '/includes/database.php',
    __DIR__ . '/includes/cart_functions.php',
    __DIR__ . '/includes/email_functions.php',
    __DIR__ . '/includes/functions.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = substr(sprintf('%o', fileperms($file)), -4);
        $readable = is_readable($file) ? '✅' : '❌';
        echo "<p>$readable " . basename($file) . " - Permissions: $perms</p>";
    } else {
        echo "<p>❌ " . basename($file) . " - FILE NOT FOUND</p>";
    }
}

// Test 3: Try loading config.php step by step
echo "<h2>Step-by-Step Config Loading</h2>";

// First, check if we can start session
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    echo "<p style='color: green;'>✅ Session started</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Session error: " . $e->getMessage() . "</p>";
}

// Load files one by one
$required_files = [
    'auth.php',
    'session.php', 
    'core.php',
    'database.php',
    'functions.php',
    'cart_functions.php',
    'email_functions.php'
];

foreach ($required_files as $file) {
    $filepath = __DIR__ . '/includes/' . $file;
    try {
        require_once $filepath;
        echo "<p style='color: green;'>✅ $file loaded</p>";
    } catch (Error $e) {
        echo "<p style='color: red;'>❌ Error in $file: " . $e->getMessage() . "</p>";
        echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
        break;
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Exception in $file: " . $e->getMessage() . "</p>";
        break;
    }
}

// Test 4: Check database connection
echo "<h2>Database Connection Test</h2>";
try {
    $conn = getDB();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// Test 5: Check for syntax errors in key files
echo "<h2>Syntax Check</h2>";
foreach ($required_files as $file) {
    $filepath = __DIR__ . '/includes/' . $file;
    if (file_exists($filepath)) {
        $output = [];
        $return_code = 0;
        exec("php -l \"$filepath\" 2>&1", $output, $return_code);
        
        if ($return_code === 0) {
            echo "<p style='color: green;'>✅ $file - No syntax errors</p>";
        } else {
            echo "<p style='color: red;'>❌ $file - Syntax error:</p>";
            echo "<pre style='background: #f8f9fa; padding: 10px;'>";
            echo htmlspecialchars(implode("\n", $output));
            echo "</pre>";
        }
    }
}

// Test 6: Check current config.php content
echo "<h2>Config.php Content Check</h2>";
$config_file = __DIR__ . '/includes/config.php';
if (file_exists($config_file)) {
    $content = file_get_contents($config_file);
    $lines = explode("\n", $content);
    
    echo "<p>Config.php has " . count($lines) . " lines</p>";
    
    // Check for the problematic function call
    if (strpos($content, 'createPasswordResetsTable()') !== false) {
        echo "<p style='color: red;'>❌ Found createPasswordResetsTable() call in config.php</p>";
        
        // Find the line number
        foreach ($lines as $line_num => $line) {
            if (strpos($line, 'createPasswordResetsTable()') !== false) {
                echo "<p style='color: red;'>Found on line " . ($line_num + 1) . ": " . htmlspecialchars($line) . "</p>";
            }
        }
    } else {
        echo "<p style='color: green;'>✅ No createPasswordResetsTable() call found in config.php</p>";
    }
    
    // Show last 10 lines
    echo "<h3>Last 10 lines of config.php:</h3>";
    echo "<pre style='background: #f8f9fa; padding: 10px;'>";
    for ($i = max(0, count($lines) - 10); $i < count($lines); $i++) {
        echo ($i + 1) . ": " . htmlspecialchars($lines[$i]) . "\n";
    }
    echo "</pre>";
}

echo "<h2>Test Links</h2>";
echo "<a href='forgot_password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='index.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";
echo "<a href='clear_cache.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Clear Cache</a>";
?>
