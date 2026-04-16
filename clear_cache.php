<?php
// Clear all caches and restart session
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Cache Clear & Reset</h1>";

// Clear session
session_destroy();
echo "<p style='color: green;'>✅ Session cleared</p>";

// Clear opcache if available
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "<p style='color: green;'>✅ OPcache cleared</p>";
}

// Clear session files
$sessionPath = session_save_path();
if ($sessionPath && is_dir($sessionPath)) {
    $files = glob($sessionPath . '/sess_*');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    echo "<p style='color: green;'>✅ Session files cleared</p>";
}

// Clear any temporary files
$tempFiles = glob(__DIR__ . '/cache/*');
foreach ($tempFiles as $file) {
    if (is_file($file)) {
        unlink($file);
    }
}
echo "<p style='color: green;'>✅ Cache files cleared</p>";

// Clear error log
$errorLog = __DIR__ . '/logs/errors.log';
if (file_exists($errorLog)) {
    file_put_contents($errorLog, '');
    echo "<p style='color: green;'>✅ Error log cleared</p>";
}

echo "<h2>Reset Complete</h2>";
echo "<p>All caches have been cleared. Please try accessing the site again.</p>";

echo "<h2>Test Links</h2>";
echo "<a href='test_config.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Test Config</a>";
echo "<a href='forgot_password.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Forgot Password</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Home</a>";
?>
