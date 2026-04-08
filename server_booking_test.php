<?php
// Server-specific booking status update test
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Server Booking Status Update Test</h2>";

// Test 1: Check if we can access the booking details page
echo "<h3>Test 1: Direct Access Test</h3>";
echo "<p><a href='admin/booking_details.php?id=27' target='_blank'>Test booking details page</a></p>";

// Test 2: Simulate the exact status update process
echo "<h3>Test 2: Status Update Simulation</h3>";

try {
    require_once 'config/database.php';
    
    // Get current booking status
    $stmt = $pdo->prepare("SELECT id, customer_name, status FROM bookings WHERE id = ?");
    $stmt->execute([27]);
    $booking = $stmt->fetch();
    
    if ($booking) {
        echo "<p>Current booking: ID " . $booking['id'] . " - " . $booking['customer_name'] . " (Status: " . $booking['status'] . ")</p>";
        
        // Simulate the exact status update logic from booking_details.php
        $new_status = $booking['status'] === 'approved' ? 'pending' : 'approved';
        
        echo "<p>Attempting to update status to: <strong>$new_status</strong></p>";
        
        // Test the exact query from booking_details.php
        $update_stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
        $result = $update_stmt->execute([$new_status, 27]);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Status update successful</p>";
            
            // Verify the update
            $verify_stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
            $verify_stmt->execute([27]);
            $updated_status = $verify_stmt->fetchColumn();
            echo "<p>Verified status: <strong>$updated_status</strong></p>";
            
            // Test session handling
            $_SESSION['booking_update_success'] = "Status updated to " . ucfirst($new_status) . " successfully!";
            echo "<p>Session message set: " . $_SESSION['booking_update_success'] . "</p>";
            
        } else {
            echo "<p style='color: red;'>❌ Status update failed</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Booking not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test 3: Check for potential server-specific issues
echo "<h3>Test 3: Server Configuration Check</h3>";

// Check output buffering
if (ob_get_level()) {
    echo "<p>⚠️ Output buffering is active (level: " . ob_get_level() . ")</p>";
} else {
    echo "<p>✅ No output buffering</p>";
}

// Check if headers have been sent
if (headers_sent($file, $line)) {
    echo "<p>⚠️ Headers already sent in $file on line $line</p>";
} else {
    echo "<p>✅ Headers not sent yet</p>";
}

// Check session configuration
echo "<p>Session save path: " . session_save_path() . "</p>";
echo "<p>Session name: " . session_name() . "</p>";
echo "<p>Session status: " . session_status() . "</p>";

// Test 4: Check file permissions and includes
echo "<h3>Test 4: File System Check</h3>";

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
        echo "<p>✅ $file exists (permissions: $perms_octal)</p>";
        
        if (is_readable($file)) {
            echo "<p>✅ $file is readable</p>";
        } else {
            echo "<p>❌ $file is not readable</p>";
        }
    } else {
        echo "<p>❌ $file does not exist</p>";
    }
}

// Test 5: Check for any error logs
echo "<h3>Test 5: Error Log Check</h3>";
$log_files = [
    '/var/log/apache2/error.log',
    '/var/log/httpd/error_log',
    '/Applications/XAMPP/xamppfiles/logs/php_error_log',
    '/Applications/XAMPP/xamppfiles/logs/error_log'
];

foreach ($log_files as $log_file) {
    if (file_exists($log_file)) {
        echo "<p>✅ Error log exists: $log_file</p>";
        $log_size = filesize($log_file);
        echo "<p>Log size: " . number_format($log_size) . " bytes</p>";
    }
}

echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "<ol>";
echo "<li>Run this test on the server to identify the specific issue</li>";
echo "<li>Check the server error logs for any PHP errors</li>";
echo "<li>Compare the server environment with local environment</li>";
echo "<li>Test the actual booking details page on the server</li>";
echo "</ol>";

echo "<p><strong>Common Server Issues:</strong></p>";
echo "<ul>";
echo "<li>Different PHP version between local and server</li>";
echo "<li>Different MySQL version or configuration</li>";
echo "<li>File permissions issues</li>";
echo "<li>Session configuration differences</li>";
echo "<li>Output buffering settings</li>";
echo "<li>Error reporting settings</li>";
echo "</ul>";
?> 