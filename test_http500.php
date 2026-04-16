<?php
// Simple test to check if forgot_password.php loads
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Forgot Password Page Test</h1>";

try {
    // Try to load the forgot_password.php file
    include __DIR__ . '/forgot_password.php';
    echo "<p style='color: green;'>✅ forgot_password.php loaded successfully!</p>";
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Error in forgot_password.php: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception in forgot_password.php: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
}

echo "<h2>Direct Access Test</h2>";
echo "<p>If this page loaded without errors, the HTTP 500 error should be resolved.</p>";
echo "<p>Try accessing: <a href='forgot_password.php' target='_blank'>forgot_password.php</a></p>";
?>
