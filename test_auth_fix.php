<?php
// Test the auth_check.php fix
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Testing Auth Check Fix</h2>";

// Test 1: Check if session starts properly
echo "<h3>Test 1: Session Test</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "✅ Session started successfully<br>";
} else {
    echo "✅ Session already active<br>";
}

// Test 2: Check if auth_check.php can be included without errors
echo "<h3>Test 2: Auth Check Include Test</h3>";
try {
    // Simulate being logged in
    $_SESSION['admin_logged_in'] = true;
    
    // Include auth_check.php
    ob_start(); // Capture any output
    require_once 'admin/includes/auth_check.php';
    $output = ob_get_clean();
    
    if (empty($output)) {
        echo "✅ Auth check included without output<br>";
    } else {
        echo "⚠️ Auth check produced output: " . htmlspecialchars($output) . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Auth check error: " . $e->getMessage() . "<br>";
}

// Test 3: Check headers
echo "<h3>Test 3: Headers Test</h3>";
if (headers_sent($file, $line)) {
    echo "⚠️ Headers already sent in $file on line $line<br>";
} else {
    echo "✅ Headers not sent yet<br>";
}

// Test 4: Test redirect simulation
echo "<h3>Test 4: Redirect Test</h3>";
try {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Test if we can set headers
    if (!headers_sent()) {
        echo "✅ Can set headers (redirect would work)<br>";
    } else {
        echo "❌ Cannot set headers<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Redirect test error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h3>Fix Summary</h3>";
echo "<p>The issue was in <code>auth_check.php</code> where:</p>";
echo "<ul>";
echo "<li>Session was being started without checking if it was already active</li>";
echo "<li>This caused 'session already active' notices</li>";
echo "<li>Any output (even invisible characters) before session_start() prevents headers from being set</li>";
echo "<li>This caused the 'headers already sent' warning</li>";
echo "<li>Which prevented redirects from working, causing blank screens</li>";
echo "</ul>";

echo "<p><strong>Fix applied:</strong></p>";
echo "<ul>";
echo "<li>Added session status check before starting session</li>";
echo "<li>Ensured no whitespace or output before session_start()</li>";
echo "<li>Added session start in main booking_details.php file</li>";
echo "</ul>";

echo "<p><a href='admin/booking_details.php?id=27' target='_blank'>Test the fixed booking details page</a></p>";
?> 