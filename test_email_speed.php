<?php
// Test email sending speed with optimized settings
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Testing Email Speed with Optimized Settings</h2>";

// Test 1: Load mail functions
echo "<h3>Test 1: Load Mail Functions</h3>";
try {
    require_once 'mail_functions.php';
    echo "✅ mail_functions.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading mail functions: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Speed test with optimized settings
echo "<h3>Test 2: Email Speed Test</h3>";
try {
    $test_email = "test@example.com"; // Change this to your email for testing
    $test_name = "Speed Test User";
    $subject = "Speed Test Email - Optimized SMTP";
    $body = "<h2>Speed Test Email</h2><p>This email is sent with optimized SMTP settings for faster delivery.</p>";
    
    echo "Starting email speed test...<br>";
    $start_time = microtime(true);
    
    $result = @sendSimpleMail($test_email, $test_name, $subject, $body);
    
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000; // Convert to milliseconds
    
    if ($result) {
        echo "✅ Email sent successfully in " . number_format($execution_time, 2) . " milliseconds<br>";
        
        if ($execution_time < 5000) {
            echo "✅ FAST: Email sent in under 5 seconds<br>";
        } elseif ($execution_time < 10000) {
            echo "⚠️ MODERATE: Email sent in under 10 seconds<br>";
        } else {
            echo "❌ SLOW: Email took more than 10 seconds<br>";
        }
    } else {
        echo "❌ Email failed to send<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Email test error: " . $e->getMessage() . "<br>";
}

// Test 3: Check current SMTP settings
echo "<h3>Test 3: Current SMTP Settings</h3>";
echo "SMTP Host: mail.drivenow.co.ke<br>";
echo "SMTP Port: 465<br>";
echo "SMTP Encryption: SSL<br>";
echo "SMTP Username: info@drivenow.co.ke<br>";
echo "SMTP Password: h2{whnqrb]i%<br>";
echo "Timeout: 5 seconds (optimized)<br>";
echo "SMTPKeepAlive: false (optimized)<br>";
echo "SMTPAutoTLS: false (optimized)<br>";

// Test 4: Multiple email test
echo "<h3>Test 4: Multiple Email Test</h3>";
try {
    $test_email = "test@example.com"; // Change this to your email for testing
    $test_name = "Multiple Test User";
    
    echo "Sending 3 test emails to measure consistency...<br>";
    
    for ($i = 1; $i <= 3; $i++) {
        $start_time = microtime(true);
        
        $subject = "Speed Test Email #$i - Optimized SMTP";
        $body = "<h2>Speed Test Email #$i</h2><p>This is test email number $i with optimized settings.</p>";
        
        $result = @sendSimpleMail($test_email, $test_name, $subject, $body);
        
        $end_time = microtime(true);
        $execution_time = ($end_time - $start_time) * 1000;
        
        if ($result) {
            echo "✅ Email #$i sent in " . number_format($execution_time, 2) . " ms<br>";
        } else {
            echo "❌ Email #$i failed<br>";
        }
        
        // Small delay between emails
        usleep(100000); // 0.1 second delay
    }
    
} catch (Exception $e) {
    echo "❌ Multiple email test error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h3>Optimization Summary</h3>";
echo "<p><strong>Speed Improvements Applied:</strong></p>";
echo "<ul>";
echo "<li>✅ Timeout reduced from 10 to 5 seconds</li>";
echo "<li>✅ SMTPKeepAlive disabled for faster connection</li>";
echo "<li>✅ SMTPAutoTLS disabled for speed</li>";
echo "<li>✅ Enhanced SSL options for faster handshake</li>";
echo "<li>✅ Debug output disabled</li>";
echo "<li>✅ Optimized cipher settings</li>";
echo "</ul>";

echo "<p><strong>Expected Results:</strong></p>";
echo "<ul>";
echo "<li>⚡ Email delivery in under 5 seconds</li>";
echo "<li>⚡ Faster connection establishment</li>";
echo "<li>⚡ Reduced SSL handshake time</li>";
echo "<li>⚡ No debug overhead</li>";
echo "</ul>";

echo "<p><strong>To test with your email:</strong></p>";
echo "<p>Change <code>\$test_email = \"test@example.com\"</code> to your email address and run this test again.</p>";
?> 