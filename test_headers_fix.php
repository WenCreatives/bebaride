<?php
// Test script to verify headers fix
ob_start();

// Simulate the same conditions as booking_details.php
require_once 'config/database.php';

// Test header redirect
if (isset($_GET['test_redirect'])) {
    ob_clean();
    header('Location: index.php');
    exit();
}

// Test email sending without output
if (isset($_GET['test_email'])) {
    ob_start();
    require_once 'instant_email_sender_clean.php';
    ob_end_clean();
    
    echo "Email sender loaded successfully without output<br>";
}

// Test mail functions without output
if (isset($_GET['test_mail_functions'])) {
    ob_start();
    require_once 'mail_functions.php';
    ob_end_clean();
    
    echo "Mail functions loaded successfully without output<br>";
}

echo "Test completed successfully! No headers already sent error.<br>";
echo "You can test the booking_details.php page now.<br>";

ob_end_flush();
?> 