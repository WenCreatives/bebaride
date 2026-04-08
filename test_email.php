<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Email Test Script</h2>";
echo "<p>Testing email configuration...</p>";

// Test 1: Check if PHPMailer is available
echo "<h3>Test 1: PHPMailer Availability</h3>";
if (file_exists('vendor/autoload.php')) {
    echo "✅ vendor/autoload.php exists<br>";
    require 'vendor/autoload.php';
    
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "✅ PHPMailer class is available<br>";
    } else {
        echo "❌ PHPMailer class not found<br>";
        exit;
    }
} else {
    echo "❌ vendor/autoload.php not found. Please run: composer install<br>";
    exit;
}

// Test 2: Test SMTP Connection
echo "<h3>Test 2: SMTP Connection Test</h3>";
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Enable debug output
    $mail->SMTPDebug = 3;
    $mail->Debugoutput = 'html';
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'mail.drivenow.co.ke';
    $mail->SMTPAuth = true;
    $mail->Username = 'info@drivenow.co.ke';
    $mail->Password = 'a0i6IjXj7@;G8W';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    
    echo "<p>Attempting to connect to SMTP server...</p>";
    
    // Test connection
    $mail->smtpConnect();
    echo "✅ SMTP connection successful<br>";
    
    // Test authentication
    $mail->smtpConnect();
    echo "✅ SMTP authentication successful<br>";
    
} catch (Exception $e) {
    echo "❌ SMTP Error: " . $e->getMessage() . "<br>";
    echo "<p>Debug output:</p>";
    echo "<pre>" . $mail->Debugoutput . "</pre>";
}

// Test 3: Send a test email
echo "<h3>Test 3: Send Test Email</h3>";
try {
    $mail = new PHPMailer(true);
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'mail.drivenow.co.ke';
    $mail->SMTPAuth = true;
    $mail->Username = 'info@drivenow.co.ke';
    $mail->Password = 'a0i6IjXj7@;G8W';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    
    // Recipients
    $mail->setFrom('info@drivenow.co.ke', 'DriveNow Test');
    $mail->addAddress('info@drivenow.co.ke', 'Admin');
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = 'DriveNow Email Test - ' . date('Y-m-d H:i:s');
    $mail->Body = '<h2>Email Test</h2><p>This is a test email from DriveNow to verify SMTP configuration.</p>';
    
    $mail->send();
    echo "✅ Test email sent successfully!<br>";
    
} catch (Exception $e) {
    echo "❌ Email sending failed: " . $e->getMessage() . "<br>";
}

// Test 4: Check server configuration
echo "<h3>Test 4: Server Configuration</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "OpenSSL: " . (extension_loaded('openssl') ? '✅ Enabled' : '❌ Disabled') . "<br>";
echo "cURL: " . (extension_loaded('curl') ? '✅ Enabled' : '❌ Disabled') . "<br>";
echo "Fileinfo: " . (extension_loaded('fileinfo') ? '✅ Enabled' : '❌ Disabled') . "<br>";

// Test 5: Check file permissions
echo "<h3>Test 5: File Permissions</h3>";
$files_to_check = [
    'vendor/autoload.php',
    'mail_functions.php',
    'config/database.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists and is readable<br>";
    } else {
        echo "❌ $file not found<br>";
    }
}

echo "<h3>Test Complete</h3>";
echo "<p>Check the output above for any errors. If emails are still not working, the issue might be:</p>";
echo "<ul>";
echo "<li>SMTP server configuration on your hosting provider</li>";
echo "<li>Email credentials or authentication</li>";
echo "<li>Firewall or security settings blocking outgoing emails</li>";
echo "<li>Hosting provider email restrictions</li>";
echo "</ul>";
?> 