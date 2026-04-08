<?php
// Test script to verify status change emails
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';
require_once 'mail_functions.php';

echo "<h2>Status Change Email Test</h2>";

// Test 1: Test sendPaymentInstructions function
echo "<h3>Test 1: Payment Instructions Email</h3>";
try {
    $test_result = sendPaymentInstructions(
        'info@drivenow.co.ke', // Test email
        'Test Customer',
        12345, // Test booking ID
        [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => '2022'
        ],
        '2024-01-15',
        '2024-01-17',
        15000.00
    );
    
    if ($test_result) {
        echo "✅ Payment instructions email sent successfully!<br>";
    } else {
        echo "❌ Payment instructions email failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Test 2: Test sendSimpleMail function with rejection email
echo "<h3>Test 2: Rejection Email</h3>";
try {
    $subject = 'Booking Rejected - DriveNow';
    $body = getRejectionEmailTemplate(
        'Test Customer',
        12345,
        [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => '2022'
        ]
    );
    
    $test_result = sendSimpleMail('info@drivenow.co.ke', 'Test Customer', $subject, $body);
    
    if ($test_result) {
        echo "✅ Rejection email sent successfully!<br>";
    } else {
        echo "❌ Rejection email failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Test 3: Test completion email
echo "<h3>Test 3: Completion Email</h3>";
try {
    $subject = 'Booking Completed - DriveNow';
    $body = getCompletionEmailTemplate(
        'Test Customer',
        12345,
        [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => '2022'
        ]
    );
    
    $test_result = sendSimpleMail('info@drivenow.co.ke', 'Test Customer', $subject, $body);
    
    if ($test_result) {
        echo "✅ Completion email sent successfully!<br>";
    } else {
        echo "❌ Completion email failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Test 4: Check if there are any actual bookings to test with
echo "<h3>Test 4: Check Real Bookings</h3>";
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings");
    $stmt->execute();
    $booking_count = $stmt->fetch()['total'];
    
    echo "Total bookings in database: $booking_count<br>";
    
    if ($booking_count > 0) {
        $stmt = $pdo->prepare("SELECT b.*, v.make, v.model, v.year FROM bookings b JOIN vehicles v ON b.vehicle_id = v.id ORDER BY b.created_at DESC LIMIT 1");
        $stmt->execute();
        $latest_booking = $stmt->fetch();
        
        if ($latest_booking) {
            echo "Latest booking ID: " . $latest_booking['id'] . "<br>";
            echo "Customer: " . $latest_booking['customer_name'] . " (" . $latest_booking['customer_email'] . ")<br>";
            echo "Status: " . $latest_booking['status'] . "<br>";
            echo "Vehicle: " . $latest_booking['make'] . " " . $latest_booking['model'] . "<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

echo "<h3>Test Complete</h3>";
echo "<p>If all tests pass, the email system is working correctly.</p>";
echo "<p>To test with real bookings:</p>";
echo "<ol>";
echo "<li>Go to Admin Panel > Bookings</li>";
echo "<li>Change a booking status to 'Confirmed' (approved)</li>";
echo "<li>Check if payment instructions email is sent</li>";
echo "<li>Change status to 'Cancelled' (rejected)</li>";
echo "<li>Check if rejection email is sent</li>";
echo "</ol>";
?> 