<?php
// Script to check email logs and recent activity
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>Email Logs Check</h2>";

// Check PHP error log
echo "<h3>1. PHP Error Log Check</h3>";
$error_log_paths = [
    '/Applications/XAMPP/xamppfiles/logs/php_error_log',
    '/Applications/XAMPP/xamppfiles/logs/error_log',
    '/var/log/apache2/error.log',
    '/var/log/nginx/error.log',
    error_get_last() ? 'Current session errors' : null
];

foreach ($error_log_paths as $log_path) {
    if ($log_path && file_exists($log_path)) {
        echo "<h4>Checking: $log_path</h4>";
        
        // Get last 50 lines of the log
        $lines = file($log_path);
        $recent_lines = array_slice($lines, -50);
        
        $email_errors = [];
        foreach ($recent_lines as $line) {
            if (stripos($line, 'email') !== false || 
                stripos($line, 'mail') !== false || 
                stripos($line, 'smtp') !== false ||
                stripos($line, 'PHPMailer') !== false) {
                $email_errors[] = trim($line);
            }
        }
        
        if (!empty($email_errors)) {
            echo "<p style='color:red;'>Found email-related errors:</p>";
            echo "<pre style='background:#f5f5f5;padding:10px;max-height:300px;overflow-y:scroll;'>";
            foreach ($email_errors as $error) {
                echo htmlspecialchars($error) . "\n";
            }
            echo "</pre>";
        } else {
            echo "<p style='color:green;'>✅ No email-related errors found in this log</p>";
        }
    }
}

// Check recent bookings and their status changes
echo "<h3>2. Recent Booking Status Changes</h3>";
try {
    require_once 'config/database.php';
    
    $stmt = $pdo->prepare("
        SELECT b.id, b.customer_name, b.customer_email, b.status, b.updated_at, v.make, v.model 
        FROM bookings b 
        JOIN vehicles v ON b.vehicle_id = v.id 
        WHERE b.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY b.updated_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_bookings = $stmt->fetchAll();
    
    if (!empty($recent_bookings)) {
        echo "<table border='1' style='border-collapse:collapse;width:100%;'>";
        echo "<tr><th>ID</th><th>Customer</th><th>Email</th><th>Status</th><th>Updated</th><th>Vehicle</th></tr>";
        
        foreach ($recent_bookings as $booking) {
            echo "<tr>";
            echo "<td>" . $booking['id'] . "</td>";
            echo "<td>" . htmlspecialchars($booking['customer_name']) . "</td>";
            echo "<td>" . htmlspecialchars($booking['customer_email']) . "</td>";
            echo "<td>" . $booking['status'] . "</td>";
            echo "<td>" . $booking['updated_at'] . "</td>";
            echo "<td>" . $booking['make'] . " " . $booking['model'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No recent booking status changes found.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>Database error: " . $e->getMessage() . "</p>";
}

// Check if email functions are being called
echo "<h3>3. Email Function Call Test</h3>";
echo "<p>Testing if email functions can be called:</p>";

try {
    require_once 'mail_functions.php';
    
    // Test if functions exist
    $functions_to_test = [
        'sendSimpleMail',
        'sendPaymentInstructions',
        'sendBookingConfirmation',
        'sendAdminNotification',
        'getRejectionEmailTemplate',
        'getCompletionEmailTemplate'
    ];
    
    foreach ($functions_to_test as $function) {
        if (function_exists($function)) {
            echo "✅ $function function exists<br>";
        } else {
            echo "❌ $function function not found<br>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>Error loading mail functions: " . $e->getMessage() . "</p>";
}

echo "<h3>4. Recommendations</h3>";
echo "<ul>";
echo "<li><strong>Check Spam/Junk folders:</strong> Emails might be going to spam</li>";
echo "<li><strong>Verify customer email addresses:</strong> Make sure they are valid</li>";
echo "<li><strong>Test with real bookings:</strong> Change status of actual bookings</li>";
echo "<li><strong>Monitor error logs:</strong> Check for any new email errors</li>";
echo "</ul>";

echo "<h3>5. Quick Test</h3>";
echo "<p>To test if emails are working with real data:</p>";
echo "<ol>";
echo "<li>Go to Admin Panel > Bookings</li>";
echo "<li>Find a booking with status 'pending'</li>";
echo "<li>Change status to 'Confirmed'</li>";
echo "<li>Check if customer receives payment instructions email</li>";
echo "<li>Check spam/junk folder if email not received</li>";
echo "</ol>";
?> 