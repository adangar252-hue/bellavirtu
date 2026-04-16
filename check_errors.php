<?php
// Check current error log
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Error Log Check</h1>";

// Check for PHP error log
$errorLog = ini_get('error_log');
echo "<p>PHP Error Log: $errorLog</p>";

// Check common error log locations
$logFiles = [
    __DIR__ . '/logs/errors.log',
    __DIR__ . '/error.log',
    __DIR__ . '/php_errors.log',
    'C:/laragon/logs/php/php_error.log',
    'C:/laragon/logs/apache/error.log'
];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        echo "<h3>Found: " . basename($logFile) . "</h3>";
        $content = file_get_contents($logFile);
        if (!empty(trim($content))) {
            // Show last 10 lines
            $lines = array_slice(explode("\n", $content), -10);
            echo "<pre style='background: #f8f9fa; padding: 10px; max-height: 300px; overflow-y: auto;'>";
            foreach ($lines as $line) {
                if (!empty(trim($line))) {
                    echo htmlspecialchars($line) . "\n";
                }
            }
            echo "</pre>";
        } else {
            echo "<p style='color: green;'>Log file is empty</p>";
        }
    }
}

// Check if forgot_password.php file exists and is readable
$forgotFile = __DIR__ . '/forgot_password.php';
echo "<h2>Forgot Password File Check</h2>";
if (file_exists($forgotFile)) {
    echo "<p style='color: green;'>✅ forgot_password.php exists</p>";
    if (is_readable($forgotFile)) {
        echo "<p style='color: green;'>✅ forgot_password.php is readable</p>";
        
        // Check file size
        $size = filesize($forgotFile);
        echo "<p>File size: " . $size . " bytes</p>";
        
        // Check first few lines
        $lines = file($forgotFile);
        echo "<h3>First 5 lines:</h3>";
        echo "<pre style='background: #f8f9fa; padding: 10px;'>";
        for ($i = 0; $i < min(5, count($lines)); $i++) {
            echo ($i + 1) . ": " . htmlspecialchars($lines[$i]);
        }
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>❌ forgot_password.php is not readable</p>";
    }
} else {
    echo "<p style='color: red;'>❌ forgot_password.php does not exist</p>";
}

echo "<h2>Test Links</h2>";
echo "<a href='test_http500.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Test HTTP 500</a>";
echo "<a href='forgot_password.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";
?>
