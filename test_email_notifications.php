<?php
// Test email notifications for status changes
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Testing Email Notifications for Status Changes</h2>";

// Test 1: Check if mail functions exist
echo "<h3>Test 1: Mail Functions Check</h3>";
try {
    require_once 'mail_functions.php';
    echo "✅ mail_functions.php loaded successfully<br>";
    
    // Check if required functions exist
    $functions = ['sendPaymentInstructions', 'sendSimpleMail', 'getRejectionEmailTemplate', 'getCompletionEmailTemplate'];
    foreach ($functions as $function) {
        if (function_exists($function)) {
            echo "✅ $function function exists<br>";
        } else {
            echo "❌ $function function not found<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error loading mail functions: " . $e->getMessage() . "<br>";
}

// Test 2: Check database connection
echo "<h3>Test 2: Database Connection</h3>";
try {
    require_once 'config/database.php';
    echo "✅ Database connection successful<br>";
    
    // Get a test booking
    $stmt = $pdo->prepare("SELECT b.*, v.make, v.model, v.year FROM bookings b JOIN vehicles v ON b.vehicle_id = v.id WHERE b.id = ?");
    $stmt->execute([27]);
    $booking = $stmt->fetch();
    
    if ($booking) {
        echo "✅ Test booking found: ID " . $booking['id'] . " - " . $booking['customer_name'] . "<br>";
        echo "Email: " . $booking['customer_email'] . "<br>";
        echo "Current status: " . $booking['status'] . "<br>";
    } else {
        echo "❌ No test booking found<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: Test email sending (if booking exists)
if (isset($booking)) {
    echo "<h3>Test 3: Email Sending Test</h3>";
    
    try {
        // Test rejection email
        $subject = 'Test - Booking Rejected - DriveNow';
        $body = getRejectionEmailTemplate(
            $booking['customer_name'],
            $booking['id'],
            [
                'make' => $booking['make'],
                'model' => $booking['model'],
                'year' => $booking['year']
            ]
        );
        
        echo "✅ Rejection email template generated<br>";
        echo "Template length: " . strlen($body) . " characters<br>";
        
        // Test completion email
        $completion_body = getCompletionEmailTemplate(
            $booking['customer_name'],
            $booking['id'],
            [
                'make' => $booking['make'],
                'model' => $booking['model'],
                'year' => $booking['year']
            ]
        );
        
        echo "✅ Completion email template generated<br>";
        echo "Template length: " . strlen($completion_body) . " characters<br>";
        
        // Test payment instructions
        $payment_result = @sendPaymentInstructions(
            $booking['customer_email'],
            $booking['customer_name'],
            $booking['id'],
            [
                'make' => $booking['make'],
                'model' => $booking['model'],
                'year' => $booking['year']
            ],
            $booking['pickup_date'],
            $booking['return_date'],
            $booking['total_amount']
        );
        
        if ($payment_result) {
            echo "✅ Payment instructions email sent successfully<br>";
        } else {
            echo "⚠️ Payment instructions email failed (this might be expected if SMTP is not configured)<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Email test error: " . $e->getMessage() . "<br>";
    }
}

// Test 4: Check SMTP configuration
echo "<h3>Test 4: SMTP Configuration</h3>";
$smtp_config = [
    'host' => 'mail.drivenow.co.ke',
    'username' => 'info@drivenow.co.ke',
    'port' => 465,
    'encryption' => 'SSL'
];

echo "SMTP Host: " . $smtp_config['host'] . "<br>";
echo "SMTP Username: " . $smtp_config['username'] . "<br>";
echo "SMTP Port: " . $smtp_config['port'] . "<br>";
echo "SMTP Encryption: " . $smtp_config['encryption'] . "<br>";

// Test 5: Check if PHPMailer is available
echo "<h3>Test 5: PHPMailer Check</h3>";
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✅ PHPMailer class exists<br>";
} else {
    echo "❌ PHPMailer class not found<br>";
}

echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "<ol>";
echo "<li>Test the booking details page: <a href='admin/booking_details.php?id=27' target='_blank'>Booking Details</a></li>";
echo "<li>Try changing the status and see if email notifications are sent</li>";
echo "<li>Check the server error logs for any email-related errors</li>";
echo "</ol>";

echo "<p><strong>Email Notification Types:</strong></p>";
echo "<ul>";
echo "<li><strong>Approved:</strong> Sends payment instructions</li>";
echo "<li><strong>Rejected:</strong> Sends rejection notification</li>";
echo "<li><strong>Completed:</strong> Sends completion notification</li>";
echo "</ul>";
?> 