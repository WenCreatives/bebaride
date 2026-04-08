<?php
// Simple email test for server
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Simple Email Test</h2>";

// Test 1: Check if mail functions can be loaded
echo "<h3>Test 1: Load Mail Functions</h3>";
try {
    require_once 'mail_functions.php';
    echo "✅ mail_functions.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading mail functions: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check if PHPMailer is available
echo "<h3>Test 2: PHPMailer Check</h3>";
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✅ PHPMailer class exists<br>";
} else {
    echo "❌ PHPMailer class not found<br>";
    echo "This might be because PHPMailer is not installed via Composer<br>";
}

// Test 3: Test simple email sending
echo "<h3>Test 3: Simple Email Test</h3>";
try {
    $test_email = "test@example.com"; // Change this to a real email for testing
    $test_name = "Test User";
    $subject = "Test Email from DriveNow";
    $body = "<h2>Test Email</h2><p>This is a test email from DriveNow to verify email functionality is working.</p>";
    
    $result = @sendSimpleMail($test_email, $test_name, $subject, $body);
    
    if ($result) {
        echo "✅ Test email sent successfully<br>";
    } else {
        echo "⚠️ Test email failed (this might be expected if SMTP is not configured)<br>";
    }
} catch (Exception $e) {
    echo "❌ Email test error: " . $e->getMessage() . "<br>";
}

// Test 4: Check SMTP settings
echo "<h3>Test 4: SMTP Configuration</h3>";
echo "SMTP Host: mail.drivenow.co.ke<br>";
echo "SMTP Username: info@drivenow.co.ke<br>";
echo "SMTP Port: 465<br>";
echo "SMTP Encryption: SSL<br>";

// Test 5: Check if vendor directory exists
echo "<h3>Test 5: Vendor Directory</h3>";
if (file_exists('vendor/autoload.php')) {
    echo "✅ vendor/autoload.php exists<br>";
} else {
    echo "❌ vendor/autoload.php not found<br>";
    echo "PHPMailer might not be installed. Run: composer install<br>";
}

// Test 6: Check composer.json
echo "<h3>Test 6: Composer Configuration</h3>";
if (file_exists('composer.json')) {
    echo "✅ composer.json exists<br>";
    $composer = json_decode(file_get_contents('composer.json'), true);
    if (isset($composer['require']['phpmailer/phpmailer'])) {
        echo "✅ PHPMailer is listed in composer.json<br>";
    } else {
        echo "❌ PHPMailer not found in composer.json<br>";
    }
} else {
    echo "❌ composer.json not found<br>";
}

echo "<hr>";
echo "<h3>Recommendations</h3>";
echo "<ol>";
echo "<li>If PHPMailer is not installed, run: <code>composer install</code></li>";
echo "<li>Check your server's SMTP settings</li>";
echo "<li>Test with a real email address</li>";
echo "<li>Check server error logs for email-related errors</li>";
echo "</ol>";

echo "<p><strong>To test with a real email:</strong></p>";
echo "<p>Change the <code>\$test_email</code> variable in this file to your email address and run the test again.</p>";
?> 