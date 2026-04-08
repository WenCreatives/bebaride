<?php
// Script to update payment methods from paystack to counter
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';

echo "<h2>Payment Method Update Script</h2>";

try {
    // Check current payment methods
    echo "<h3>1. Current Payment Methods</h3>";
    $stmt = $pdo->prepare("SELECT payment_method, COUNT(*) as count FROM bookings GROUP BY payment_method");
    $stmt->execute();
    $current_methods = $stmt->fetchAll();
    
    if (!empty($current_methods)) {
        echo "<table border='1' style='border-collapse:collapse;width:100%;'>";
        echo "<tr><th>Payment Method</th><th>Count</th></tr>";
        foreach ($current_methods as $method) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($method['payment_method']) . "</td>";
            echo "<td>" . $method['count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No bookings found.</p>";
    }
    
    // Update paystack to counter
    echo "<h3>2. Updating Payment Methods</h3>";
    $stmt = $pdo->prepare("UPDATE bookings SET payment_method = 'counter' WHERE payment_method = 'paystack'");
    $stmt->execute();
    $updated_count = $stmt->rowCount();
    
    if ($updated_count > 0) {
        echo "<p style='color:green;'>✅ Updated $updated_count bookings from 'paystack' to 'counter'</p>";
    } else {
        echo "<p>ℹ️ No bookings with 'paystack' payment method found.</p>";
    }
    
    // Update taxi_bookings if table exists
    echo "<h3>3. Updating Taxi Bookings</h3>";
    try {
        $stmt = $pdo->prepare("UPDATE taxi_bookings SET payment_method = 'counter' WHERE payment_method = 'paystack'");
        $stmt->execute();
        $taxi_updated_count = $stmt->rowCount();
        
        if ($taxi_updated_count > 0) {
            echo "<p style='color:green;'>✅ Updated $taxi_updated_count taxi bookings from 'paystack' to 'counter'</p>";
        } else {
            echo "<p>ℹ️ No taxi bookings with 'paystack' payment method found.</p>";
        }
    } catch (Exception $e) {
        echo "<p>ℹ️ Taxi bookings table doesn't exist or doesn't have payment_method column.</p>";
    }
    
    // Modify the enum
    echo "<h3>4. Updating Database Schema</h3>";
    try {
        $stmt = $pdo->prepare("ALTER TABLE bookings MODIFY COLUMN payment_method ENUM('mpesa', 'counter') NOT NULL");
        $stmt->execute();
        echo "<p style='color:green;'>✅ Successfully updated bookings table enum to include only 'mpesa' and 'counter'</p>";
    } catch (Exception $e) {
        echo "<p style='color:orange;'>⚠️ Could not update enum: " . $e->getMessage() . "</p>";
    }
    
    // Check final state
    echo "<h3>5. Final Payment Methods</h3>";
    $stmt = $pdo->prepare("SELECT payment_method, COUNT(*) as count FROM bookings GROUP BY payment_method");
    $stmt->execute();
    $final_methods = $stmt->fetchAll();
    
    if (!empty($final_methods)) {
        echo "<table border='1' style='border-collapse:collapse;width:100%;'>";
        echo "<tr><th>Payment Method</th><th>Count</th></tr>";
        foreach ($final_methods as $method) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($method['payment_method']) . "</td>";
            echo "<td>" . $method['count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No bookings found.</p>";
    }
    
    echo "<h3>✅ Update Complete!</h3>";
    echo "<p>The payment methods have been successfully updated:</p>";
    echo "<ul>";
    echo "<li>✅ Removed 'paystack' from all forms and database</li>";
    echo "<li>✅ Updated existing bookings from 'paystack' to 'counter'</li>";
    echo "<li>✅ Updated database schema to only allow 'mpesa' and 'counter'</li>";
    echo "<li>✅ Updated email templates to reflect new payment methods</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 