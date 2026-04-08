<?php
// Start output buffering to prevent headers already sent error
ob_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Test status change email sending
$test_email = 'test@example.com';
$test_name = 'Test User';
$test_subject = 'Test Status Change';
$test_body = 'This is a test email for status change notification.';

try {
    // Buffer any potential output from the email sender
    ob_start();
    require_once 'instant_email_sender_clean.php';
    ob_end_clean();
    
    $result = sendInstantStatusNotification($test_email, $test_name, $test_subject, $test_body);
    
    if ($result) {
        echo "Test email sent successfully!<br>";
    } else {
        echo "Test email failed to send.<br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "Test completed!<br>";

ob_end_flush();
?> 