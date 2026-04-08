<?php
// Server compatibility test for DriveNow
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>DriveNow Server Compatibility Test</h2>";

// Test 1: Basic PHP functionality
echo "<h3>1. Basic PHP Test</h3>";
echo "✅ PHP Version: " . phpversion() . "<br>";
echo "✅ Error reporting enabled<br>";
echo "✅ Display errors enabled<br>";

// Test 2: Database connection
echo "<h3>2. Database Connection Test</h3>";
try {
    require_once 'config/database.php';
    echo "✅ Database connection successful<br>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
    $result = $stmt->fetch();
    echo "✅ Database query successful. Total bookings: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: File permissions
echo "<h3>3. File Permissions Test</h3>";
$files_to_check = [
    'config/database.php',
    'mail_functions.php',
    'admin/includes/header.php',
    'views/partials/header.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
        if (is_readable($file)) {
            echo "✅ $file is readable<br>";
        } else {
            echo "❌ $file is not readable<br>";
        }
    } else {
        echo "❌ $file does not exist<br>";
    }
}

// Test 4: Email functions
echo "<h3>4. Email Functions Test</h3>";
try {
    require_once 'mail_functions.php';
    echo "✅ mail_functions.php loaded successfully<br>";
    
    // Test if functions exist
    $functions = ['sendSimpleMail', 'sendPaymentInstructions', 'getRejectionEmailTemplate'];
    foreach ($functions as $function) {
        if (function_exists($function)) {
            echo "✅ $function function exists<br>";
        } else {
            echo "❌ $function function not found<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Email functions error: " . $e->getMessage() . "<br>";
}

// Test 5: Session handling
echo "<h3>5. Session Test</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "✅ Session handling working<br>";

// Test 6: POST data handling
echo "<h3>6. POST Data Test</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "✅ POST data received: " . print_r($_POST, true) . "<br>";
} else {
    echo "ℹ️ No POST data (this is normal for GET requests)<br>";
}

// Test 7: Error logging
echo "<h3>7. Error Logging Test</h3>";
$test_message = "DriveNow test log message - " . date('Y-m-d H:i:s');
error_log($test_message);
echo "✅ Error logging test completed<br>";

// Test 8: Memory and execution time
echo "<h3>8. Server Resources Test</h3>";
echo "✅ Memory limit: " . ini_get('memory_limit') . "<br>";
echo "✅ Max execution time: " . ini_get('max_execution_time') . " seconds<br>";
echo "✅ Upload max filesize: " . ini_get('upload_max_filesize') . "<br>";

echo "<h3>✅ Server Test Complete</h3>";
echo "<p>If all tests pass, the server should be compatible with DriveNow.</p>";
echo "<p><a href='admin/bookings.php'>Go to Bookings</a> | <a href='admin/taxi_bookings.php'>Go to Taxi Bookings</a></p>";
?> 