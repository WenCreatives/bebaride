<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

echo "<h2>Testing Booking Status Update Fix</h2>";

// Test 1: Check if we can access the booking details page
echo "<h3>Test 1: Booking Details Page Access</h3>";
echo "<p><a href='admin/booking_details.php?id=27' target='_blank'>Try accessing booking details (requires login)</a></p>";

// Test 2: Check if the database update works
echo "<h3>Test 2: Database Update Test</h3>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get current status
    $stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
    $stmt->execute([27]);
    $current_status = $stmt->fetchColumn();
    
    echo "<p>Current status of booking 27: <strong>$current_status</strong></p>";
    
    // Test status update
    $new_status = $current_status === 'approved' ? 'pending' : 'approved';
    $update_stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
    $result = $update_stmt->execute([$new_status, 27]);
    
    if ($result) {
        echo "<p style='color: green;'>✓ Status updated successfully to: <strong>$new_status</strong></p>";
        
        // Verify the update
        $verify_stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
        $verify_stmt->execute([27]);
        $updated_status = $verify_stmt->fetchColumn();
        echo "<p>Verified status: <strong>$updated_status</strong></p>";
    } else {
        echo "<p style='color: red;'>✗ Status update failed</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

// Test 3: Check session handling
echo "<h3>Test 3: Session Handling</h3>";
$_SESSION['test_booking_update'] = "Test message " . time();
echo "<p>Session test message set: " . $_SESSION['test_booking_update'] . "</p>";

// Test 4: Check file includes
echo "<h3>Test 4: File Includes</h3>";
$files_to_check = [
    'admin/includes/header.php',
    'admin/includes/footer.php',
    'admin/includes/auth_check.php',
    'config/database.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $file exists</p>";
    } else {
        echo "<p style='color: red;'>✗ $file missing</p>";
    }
}

echo "<hr>";
echo "<h3>Instructions for Testing</h3>";
echo "<ol>";
echo "<li>First, log in to the admin panel at: <a href='admin/login.php' target='_blank'>Admin Login</a></li>";
echo "<li>Then try accessing the booking details page: <a href='admin/booking_details.php?id=27' target='_blank'>Booking Details</a></li>";
echo "<li>Try changing the status and see if the page loads properly after the update</li>";
echo "</ol>";

echo "<hr>";
echo "<h3>Potential Issues and Solutions</h3>";
echo "<ul>";
echo "<li><strong>Authentication Required:</strong> You must be logged in to access the admin panel</li>";
echo "<li><strong>Output Before Redirect:</strong> Fixed by moving header include after status update logic</li>";
echo "<li><strong>Session Issues:</strong> Make sure sessions are working properly</li>";
echo "<li><strong>Database Errors:</strong> Check if there are any database connection issues</li>";
echo "</ul>";
?> 