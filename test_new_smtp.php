<?php
// Test new SMTP credentials
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Testing New SMTP Credentials</h2>";

// Test 1: Check if mail functions can be loaded
echo "<h3>Test 1: Load Mail Functions</h3>";
try {
    require_once 'mail_functions.php';
    echo "✅ mail_functions.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading mail functions: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check SMTP configuration
echo "<h3>Test 2: SMTP Configuration</h3>";
echo "SMTP Host: mail.drivenow.co.ke<br>";
echo "SMTP Port: 465<br>";
echo "SMTP Encryption: SSL<br>";
echo "SMTP Username: info@drivenow.co.ke<br>";
echo "SMTP Password: h2{whnqrb]i% (updated)<br>";

// Test 3: Test simple email sending
echo "<h3>Test 3: Simple Email Test</h3>";
try {
    $test_email = "test@example.com"; // Change this to your email for testing
    $test_name = "Test User";
    $subject = "Test Email - New SMTP Credentials";
    $body = "<h2>Test Email</h2><p>This is a test email using the new SMTP credentials.</p>";
    
    $result = @sendSimpleMail($test_email, $test_name, $subject, $body);
    
    if ($result) {
        echo "✅ Test email sent successfully with new credentials<br>";
    } else {
        echo "⚠️ Test email failed (this might be expected if SMTP is not configured)<br>";
    }
} catch (Exception $e) {
    echo "❌ Email test error: " . $e->getMessage() . "<br>";
}

// Test 4: Test payment instructions email
echo "<h3>Test 4: Payment Instructions Email Test</h3>";
try {
    $test_email = "test@example.com"; // Change this to your email for testing
    $test_name = "Test User";
    
    $vehicle = [
        'make' => 'Toyota',
        'model' => 'Corolla',
        'year' => '2020'
    ];
    
    $result = @sendPaymentInstructions(
        $test_email,
        $test_name,
        27, // test booking ID
        $vehicle,
        '2024-01-15',
        '2024-01-17',
        5000
    );
    
    if ($result) {
        echo "✅ Payment instructions email sent successfully<br>";
    } else {
        echo "⚠️ Payment instructions email failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Payment instructions test error: " . $e->getMessage() . "<br>";
}

// Test 5: Check if all functions use the new password
echo "<h3>Test 5: Password Update Verification</h3>";
$mail_functions_content = file_get_contents('mail_functions.php');
$old_password_count = substr_count($mail_functions_content, 'kpM]Br,XY+sJ');
$new_password_count = substr_count($mail_functions_content, 'h2{whnqrb]i%');

echo "Old password occurrences: $old_password_count<br>";
echo "New password occurrences: $new_password_count<br>";

if ($old_password_count == 0) {
    echo "✅ All old passwords have been replaced<br>";
} else {
    echo "⚠️ Found $old_password_count old password occurrences<br>";
}

if ($new_password_count > 0) {
    echo "✅ New password is being used<br>";
} else {
    echo "❌ New password not found<br>";
}

echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "<ol>";
echo "<li>Change the test email address to your real email</li>";
echo "<li>Run this test again to verify emails are being sent</li>";
echo "<li>Test the booking status changes to see if emails work</li>";
echo "</ol>";

echo "<p><strong>To test with your email:</strong></p>";
echo "<p>Change <code>\$test_email = \"test@example.com\"</code> to your email address and run this test again.</p>";

echo "<p><strong>Updated Functions:</strong></p>";
echo "<ul>";
echo "<li>sendBookingConfirmation() - Updated SMTP credentials</li>";
echo "<li>sendAdminNotification() - Updated SMTP credentials</li>";
echo "<li>sendPaymentInstructions() - Updated SMTP credentials</li>";
echo "<li>sendSimpleMail() - Updated SMTP credentials</li>";
echo "</ul>";
?> 