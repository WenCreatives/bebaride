<?php
// Test the booking flow
echo "<h1>Booking Flow Test</h1>";

// Test 1: Check if booking_form.php exists and is accessible
echo "<h2>Test 1: Booking Form Page</h2>";
if (file_exists('booking_form.php')) {
    echo "✅ booking_form.php exists<br>";
} else {
    echo "❌ booking_form.php missing<br>";
}

// Test 2: Check if process_booking.php exists
echo "<h2>Test 2: Process Booking Page</h2>";
if (file_exists('process_booking.php')) {
    echo "✅ process_booking.php exists<br>";
} else {
    echo "❌ process_booking.php missing<br>";
}

// Test 3: Check if booking_success.php exists
echo "<h2>Test 3: Success Page</h2>";
if (file_exists('booking_success.php')) {
    echo "✅ booking_success.php exists<br>";
} else {
    echo "❌ booking_success.php missing<br>";
}

// Test 4: Check database connection
echo "<h2>Test 4: Database Connection</h2>";
try {
    require_once 'config/database.php';
    echo "✅ Database connection successful<br>";
    
    // Check if bookings table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'bookings'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Bookings table exists<br>";
    } else {
        echo "❌ Bookings table missing - run create_bookings_table.sql<br>";
    }
    
    // Check if addons table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'addons'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Addons table exists<br>";
    } else {
        echo "❌ Addons table missing<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
}

// Test 5: Check mail functions
echo "<h2>Test 5: Mail Functions</h2>";
if (file_exists('mail_functions.php')) {
    echo "✅ mail_functions.php exists<br>";
} else {
    echo "❌ mail_functions.php missing<br>";
}

// Test 6: Check uploads directory
echo "<h2>Test 6: Uploads Directory</h2>";
if (is_dir('uploads/licenses')) {
    echo "✅ uploads/licenses directory exists<br>";
} else {
    echo "❌ uploads/licenses directory missing<br>";
    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
        echo "✅ Created uploads directory<br>";
    }
    if (!is_dir('uploads/licenses')) {
        mkdir('uploads/licenses', 0755, true);
        echo "✅ Created uploads/licenses directory<br>";
    }
}

echo "<h2>Booking Flow Summary</h2>";
echo "<p>The booking flow should work as follows:</p>";
echo "<ol>";
echo "<li>User clicks 'Book now' on vehicle details page</li>";
echo "<li>User is redirected to booking_form.php with vehicle and date parameters</li>";
echo "<li>User fills in personal details, payment method, and uploads license</li>";
echo "<li>Form submits to process_booking.php</li>";
echo "<li>Booking is processed and email is sent</li>";
echo "<li>User is redirected to booking_success.php with booking ID</li>";
echo "</ol>";

echo "<h2>Test Links</h2>";
echo "<p>To test the booking flow:</p>";
echo "<ul>";
echo "<li><a href='views/vehicle_details.php?id=1'>Vehicle Details Page</a></li>";
echo "<li><a href='booking_form.php?vehicle_id=1&pickup_date=2025-01-15&return_date=2025-01-17&location=1'>Booking Form (with sample data)</a></li>";
echo "</ul>";
?> 