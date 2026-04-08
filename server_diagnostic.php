<?php
// Server Diagnostic for DriveNow - Identify blank screen issue
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>DriveNow Server Diagnostic</h2>";
echo "<p>Testing server environment to identify blank screen issue...</p>";

// Test 1: Basic PHP functionality
echo "<h3>1. PHP Environment</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Error Reporting: " . (error_reporting() ? 'Enabled' : 'Disabled') . "<br>";
echo "Display Errors: " . (ini_get('display_errors') ? 'On' : 'Off') . "<br>";

// Test 2: Database connection
echo "<h3>2. Database Connection</h3>";
try {
    require_once 'config/database.php';
    echo "✅ Database connection successful<br>";
    
    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
    $result = $stmt->fetch();
    echo "✅ Database query successful. Bookings: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: File system and permissions
echo "<h3>3. File System Check</h3>";
$critical_files = [
    'admin/booking_details.php',
    'admin/includes/header.php',
    'admin/includes/footer.php',
    'admin/includes/auth_check.php',
    'config/database.php'
];

foreach ($critical_files as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $perms_octal = substr(sprintf('%o', $perms), -4);
        echo "✅ $file exists (permissions: $perms_octal)<br>";
        
        if (is_readable($file)) {
            echo "✅ $file is readable<br>";
        } else {
            echo "❌ $file is not readable<br>";
        }
    } else {
        echo "❌ $file does not exist<br>";
    }
}

// Test 4: Session handling
echo "<h3>4. Session Test</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "✅ Session started successfully<br>";
echo "Session save path: " . session_save_path() . "<br>";
echo "Session name: " . session_name() . "<br>";

// Test 5: Output buffering
echo "<h3>5. Output Buffering</h3>";
if (ob_get_level()) {
    echo "⚠️ Output buffering is active (level: " . ob_get_level() . ")<br>";
} else {
    echo "✅ No output buffering<br>";
}

// Test 6: Headers
echo "<h3>6. Headers Check</h3>";
if (headers_sent($file, $line)) {
    echo "⚠️ Headers already sent in $file on line $line<br>";
} else {
    echo "✅ Headers not sent yet<br>";
}

// Test 7: Memory and execution
echo "<h3>7. Server Resources</h3>";
echo "Memory limit: " . ini_get('memory_limit') . "<br>";
echo "Max execution time: " . ini_get('max_execution_time') . " seconds<br>";
echo "Memory usage: " . number_format(memory_get_usage(true) / 1024 / 1024, 2) . " MB<br>";

echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "<p>1. Check the server error logs for any PHP errors</p>";
echo "<p>2. Test the booking details page with this diagnostic</p>";
echo "<p>3. Compare server environment with local environment</p>";
?> 