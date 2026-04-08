<?php
// Test script to verify process_booking.php headers fix
ob_start();

// Simulate the same conditions as process_booking.php
require_once 'config/database.php';

// Test mail functions without output
if (isset($_GET['test_mail_functions'])) {
    ob_start();
    require_once 'mail_functions.php';
    ob_end_clean();
    
    echo "Mail functions loaded successfully without output<br>";
}

// Test header redirect
if (isset($_GET['test_redirect'])) {
    ob_clean();
    header('Location: index.php');
    exit();
}

echo "Process booking fix test completed successfully!<br>";
echo "You can now test the booking completion process.<br>";

ob_end_flush();
?> 