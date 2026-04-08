<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Debug Booking Form</h1>";

// Check URL parameters
$vehicle_id = isset($_GET['vehicle_id']) ? (int)$_GET['vehicle_id'] : 0;
$pickup_date = isset($_GET['pickup_date']) ? $_GET['pickup_date'] : '';
$return_date = isset($_GET['return_date']) ? $_GET['return_date'] : '';
$location_id = isset($_GET['location']) ? (int)$_GET['location'] : 0;

echo "<p>Vehicle ID: " . $vehicle_id . "</p>";
echo "<p>Pickup Date: " . $pickup_date . "</p>";
echo "<p>Return Date: " . $return_date . "</p>";
echo "<p>Location ID: " . $location_id . "</p>";

try {
    require_once 'config/database.php';
    echo "<p>✅ Database connection successful</p>";
    
    // Get vehicle details
    $stmt = $pdo->prepare("SELECT v.*, l.name AS location_name, l.address FROM vehicles v LEFT JOIN locations l ON v.location_id = l.id WHERE v.id = ? LIMIT 1");
    $stmt->execute([$vehicle_id]);
    $vehicle = $stmt->fetch();
    
    if ($vehicle) {
        echo "<p>✅ Vehicle found</p>";
        echo "<pre>";
        print_r($vehicle);
        echo "</pre>";
        
        // Calculate rental days
        $days = 0;
        if ($pickup_date && $return_date) {
            $pickup = new DateTime($pickup_date);
            $return = new DateTime($return_date);
            $interval = $pickup->diff($return);
            $days = $interval->days;
        }
        
        echo "<p>Days: " . $days . "</p>";
        
        // Calculate total price
        $total_price = $vehicle['price_per_day'] * $days;
        echo "<p>Total Price: KES " . number_format($total_price) . "</p>";
        
    } else {
        echo "<p>❌ Vehicle not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 