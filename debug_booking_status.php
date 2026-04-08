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

echo "<h2>Debug: Booking Status Update Test</h2>";

// Test database connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test if we can get booking details
$test_booking_id = 27; // Use the actual booking ID found
$stmt = $pdo->prepare("SELECT b.*, v.make, v.model, v.year, v.type, v.features, v.price_per_day,
                       l.name as location_name, l.address as location_address, l.map_url
                       FROM bookings b 
                       JOIN vehicles v ON b.vehicle_id = v.id 
                       JOIN locations l ON v.location_id = l.id 
                       WHERE b.id = ?");
$stmt->execute([$test_booking_id]);
$booking = $stmt->fetch();

if ($booking) {
    echo "<p style='color: green;'>✓ Booking found: ID " . $booking['id'] . " - " . $booking['customer_name'] . "</p>";
    echo "<p>Current status: " . $booking['status'] . "</p>";
    
    // Test status update
    $new_status = 'approved';
    $update_stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
    $result = $update_stmt->execute([$new_status, $test_booking_id]);
    
    if ($result) {
        echo "<p style='color: green;'>✓ Status update successful</p>";
        
        // Verify the update
        $verify_stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
        $verify_stmt->execute([$test_booking_id]);
        $updated_booking = $verify_stmt->fetch();
        echo "<p>Updated status: " . $updated_booking['status'] . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Status update failed</p>";
    }
} else {
    echo "<p style='color: red;'>✗ No booking found with ID " . $test_booking_id . "</p>";
    
    // List available bookings
    $list_stmt = $pdo->prepare("SELECT id, customer_name, status FROM bookings LIMIT 5");
    $list_stmt->execute();
    $bookings = $list_stmt->fetchAll();
    
    if ($bookings) {
        echo "<p>Available bookings:</p>";
        echo "<ul>";
        foreach ($bookings as $b) {
            echo "<li>ID: " . $b['id'] . " - " . $b['customer_name'] . " (Status: " . $b['status'] . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No bookings found in database</p>";
    }
}

echo "<hr>";
echo "<h3>Testing Session Handling</h3>";

// Test session
$_SESSION['test_message'] = "Test session message";
echo "<p>Session test message set: " . $_SESSION['test_message'] . "</p>";

// Test redirect simulation
echo "<p>If this were a real update, we would redirect to: booking_details.php?id=" . $test_booking_id . "</p>";

echo "<hr>";
echo "<h3>Testing Header/Footer Includes</h3>";

// Test if header and footer files exist
if (file_exists('admin/includes/header.php')) {
    echo "<p style='color: green;'>✓ Header file exists</p>";
} else {
    echo "<p style='color: red;'>✗ Header file missing</p>";
}

if (file_exists('admin/includes/footer.php')) {
    echo "<p style='color: green;'>✓ Footer file exists</p>";
} else {
    echo "<p style='color: red;'>✗ Footer file missing</p>";
}

echo "<hr>";
echo "<p><a href='admin/booking_details.php?id=" . $test_booking_id . "' target='_blank'>Test actual booking details page</a></p>";
?> 