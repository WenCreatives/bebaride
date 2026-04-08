<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

echo "<h2>Simple Email Test</h2>";

// Test both passwords
$passwords = [
    'kpM]Br,XY+sJ',  // From mail_functions.php
    'a0i6IjXj7@;G8W' // From test files
];

foreach ($passwords as $index => $password) {
    echo "<h3>Testing Password " . ($index + 1) . "</h3>";
    
    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow Test');
        $mail->addAddress('info@drivenow.co.ke', 'Admin');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'DriveNow Email Test - Password ' . ($index + 1) . ' - ' . date('Y-m-d H:i:s');
        $mail->Body = '<h2>Email Test</h2><p>This is a test email from DriveNow to verify SMTP configuration with password ' . ($index + 1) . '.</p>';
        
        $mail->send();
        echo "✅ Password " . ($index + 1) . " works! Email sent successfully.<br>";
        
    } catch (Exception $e) {
        echo "❌ Password " . ($index + 1) . " failed: " . $e->getMessage() . "<br>";
    }
}

echo "<h3>Test Complete</h3>";
echo "<p>Check which password works and update mail_functions.php accordingly.</p>";
?> 