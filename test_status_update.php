<?php
// Test status update functionality
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

echo "<h2>Status Update Test</h2>";

// Test 1: Check if we can connect to database
echo "<h3>1. Database Connection Test</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
    $result = $stmt->fetch();
    echo "✅ Database connected. Total bookings: " . $result['count'] . "<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check if we can update a booking status
echo "<h3>2. Status Update Test</h3>";
if (isset($_POST['test_update'])) {
    $booking_id = $_POST['booking_id'] ?? 1;
    $new_status = $_POST['new_status'] ?? 'pending';
    
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$new_status, $booking_id]);
        
        if ($result) {
            echo "✅ Status update successful! Booking #$booking_id updated to '$new_status'<br>";
            
            // Check the updated status
            $stmt = $pdo->prepare("SELECT status FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            $booking = $stmt->fetch();
            if ($booking) {
                echo "✅ Verified: Booking #$booking_id status is now '" . $booking['status'] . "'<br>";
            }
        } else {
            echo "❌ Status update failed<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error updating status: " . $e->getMessage() . "<br>";
    }
} else {
    echo "<p>No test update performed yet.</p>";
}

// Test 3: Show current bookings
echo "<h3>3. Current Bookings</h3>";
try {
    $stmt = $pdo->query("SELECT id, customer_name, status, created_at FROM bookings ORDER BY id DESC LIMIT 5");
    $bookings = $stmt->fetchAll();
    
    if (!empty($bookings)) {
        echo "<table border='1' style='border-collapse:collapse;width:100%;'>";
        echo "<tr><th>ID</th><th>Customer</th><th>Status</th><th>Created</th></tr>";
        foreach ($bookings as $booking) {
            echo "<tr>";
            echo "<td>" . $booking['id'] . "</td>";
            echo "<td>" . htmlspecialchars($booking['customer_name']) . "</td>";
            echo "<td>" . $booking['status'] . "</td>";
            echo "<td>" . $booking['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No bookings found.</p>";
    }
} catch (Exception $e) {
    echo "❌ Error fetching bookings: " . $e->getMessage() . "<br>";
}

// Test form
echo "<h3>4. Test Status Update</h3>";
echo "<form method='POST'>";
echo "<p>";
echo "Booking ID: <input type='number' name='booking_id' value='1' min='1'><br>";
echo "New Status: <select name='new_status'>";
echo "<option value='pending'>Pending</option>";
echo "<option value='approved'>Approved</option>";
echo "<option value='rejected'>Rejected</option>";
echo "<option value='completed'>Completed</option>";
echo "</select><br>";
echo "<input type='submit' name='test_update' value='Test Update'>";
echo "</p>";
echo "</form>";

echo "<h3>✅ Test Complete</h3>";
echo "<p>If all tests pass, the status update functionality should work on the production server.</p>";
echo "<p><a href='admin/bookings.php'>Go to Bookings</a> | <a href='admin/taxi_bookings.php'>Go to Taxi Bookings</a></p>";
?> 