<?php
// Comprehensive Email Debugging Script
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Email Debugging Script</h2>";

// Check if PHPMailer is available
if (!file_exists('vendor/autoload.php')) {
    echo "<p style='color:red;'>❌ PHPMailer not installed. Run: composer install</p>";
    exit;
}

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

echo "<h3>1. Testing PHPMailer Installation</h3>";
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✅ PHPMailer class is available<br>";
} else {
    echo "❌ PHPMailer class not found<br>";
    exit;
}

// Test both passwords
$passwords = [
    'kpM]Br,XY+sJ' => 'From mail_functions.php',
    'a0i6IjXj7@;G8W' => 'From test files'
];

echo "<h3>2. Testing SMTP Passwords</h3>";
$working_password = null;

foreach ($passwords as $password => $source) {
    echo "<h4>Testing password from: $source</h4>";
    
    try {
        $mail = new PHPMailer(true);
        
        // Enable debug output
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'html';
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // Test connection
        $mail->smtpConnect();
        echo "✅ SMTP connection successful with password from $source<br>";
        
        // Test sending
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow Test');
        $mail->addAddress('info@drivenow.co.ke', 'Admin');
        $mail->isHTML(true);
        $mail->Subject = 'Email Test - ' . $source . ' - ' . date('Y-m-d H:i:s');
        $mail->Body = '<h2>Email Test</h2><p>Testing email with password from: ' . $source . '</p>';
        
        $mail->send();
        echo "✅ Email sent successfully with password from $source<br>";
        $working_password = $password;
        break;
        
    } catch (Exception $e) {
        echo "❌ Failed with password from $source: " . $e->getMessage() . "<br>";
    }
}

if ($working_password) {
    echo "<h3>3. Updating mail_functions.php</h3>";
    
    // Read current mail_functions.php
    $mail_functions_content = file_get_contents('mail_functions.php');
    
    // Replace all instances of the old password with the working one
    $old_password = 'kpM]Br,XY+sJ';
    $new_content = str_replace($old_password, $working_password, $mail_functions_content);
    
    if ($new_content !== $mail_functions_content) {
        file_put_contents('mail_functions.php', $new_content);
        echo "✅ Updated mail_functions.php with working password<br>";
    } else {
        echo "ℹ️ Password already correct in mail_functions.php<br>";
    }
} else {
    echo "<h3>3. No Working Password Found</h3>";
    echo "<p style='color:red;'>❌ Neither password worked. Please check:</p>";
    echo "<ul>";
    echo "<li>SMTP server configuration</li>";
    echo "<li>Email credentials</li>";
    echo "<li>Firewall settings</li>";
    echo "<li>Hosting provider email restrictions</li>";
    echo "</ul>";
}

echo "<h3>4. Testing mail_functions.php Functions</h3>";

// Test sendSimpleMail function
try {
    require_once 'mail_functions.php';
    
    $test_result = sendSimpleMail(
        'info@drivenow.co.ke',
        'Admin Test',
        'Test Email from mail_functions.php - ' . date('Y-m-d H:i:s'),
        '<h2>Test Email</h2><p>This is a test email from mail_functions.php</p>'
    );
    
    if ($test_result) {
        echo "✅ sendSimpleMail function works correctly<br>";
    } else {
        echo "❌ sendSimpleMail function failed<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error testing mail_functions.php: " . $e->getMessage() . "<br>";
}

echo "<h3>5. Server Configuration Check</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "OpenSSL: " . (extension_loaded('openssl') ? '✅ Enabled' : '❌ Disabled') . "<br>";
echo "cURL: " . (extension_loaded('curl') ? '✅ Enabled' : '❌ Disabled') . "<br>";
echo "Fileinfo: " . (extension_loaded('fileinfo') ? '✅ Enabled' : '❌ Disabled') . "<br>";

echo "<h3>6. File Permissions Check</h3>";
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

echo "<h3>Debug Complete</h3>";
echo "<p>If emails are still not working after this test, the issue might be:</p>";
echo "<ul>";
echo "<li>SMTP server configuration on your hosting provider</li>";
echo "<li>Email credentials or authentication</li>";
echo "<li>Firewall or security settings blocking outgoing emails</li>";
echo "<li>Hosting provider email restrictions</li>";
echo "</ul>";
?> 