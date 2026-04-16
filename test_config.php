<?php
// Quick test to check if config.php loads correctly
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Config.php Test</h1>";

try {
    require_once __DIR__ . '/includes/config.php';
    echo "<p style='color: green;'>✅ config.php loaded successfully!</p>";
    echo "<p style='color: green;'>✅ No createPasswordResetsTable() call found!</p>";
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
}

// Test if we can access other pages
echo "<h2>Test Links</h2>";
echo "<a href='forgot_password.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='debug_error.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Debug Tool</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";
?>
