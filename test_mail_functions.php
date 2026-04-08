<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing mail functions...<br>";

try {
    require_once 'mail_functions.php';
    echo "✅ Mail functions loaded successfully!<br>";
    
    // Test if PHPMailer is available
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "✅ PHPMailer class found!<br>";
    } else {
        echo "❌ PHPMailer class not found!<br>";
    }
    
    // Test if our functions exist
    if (function_exists('sendSimpleMail')) {
        echo "✅ sendSimpleMail function exists!<br>";
    } else {
        echo "❌ sendSimpleMail function not found!<br>";
    }
    
    if (function_exists('getCancellationEmailTemplate')) {
        echo "✅ getCancellationEmailTemplate function exists!<br>";
    } else {
        echo "❌ getCancellationEmailTemplate function not found!<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error loading mail functions: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
}
?> 