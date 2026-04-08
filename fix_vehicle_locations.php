<?php
// Vehicle Location Fixer
// This script will automatically assign a default location to vehicles that don't have one

echo "<h2>DriveNow Vehicle Location Fixer</h2>";

require_once 'config/database.php';

try {
    // Check if we have any locations
    $stmt = $pdo->query("SELECT id, name FROM locations ORDER BY id LIMIT 1");
    $default_location = $stmt->fetch();
    
    if (!$default_location) {
        echo "<p style='color: red;'>❌ No locations found in database!</p>";
        echo "<p>You need to add at least one location first:</p>";
        echo "<ol>";
        echo "<li>Go to your admin panel</li>";
        echo "<li>Go to Locations section</li>";
        echo "<li>Add a new location</li>";
        echo "<li>Then run this script again</li>";
        echo "</ol>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Found default location: " . htmlspecialchars($default_location['name']) . " (ID: " . $default_location['id'] . ")</p>";
    
    // Find vehicles without location
    $stmt = $pdo->query("SELECT id, make, model FROM vehicles WHERE location_id IS NULL OR location_id = ''");
    $vehicles_without_location = $stmt->fetchAll();
    
    if (count($vehicles_without_location) == 0) {
        echo "<p style='color: green;'>✅ All vehicles already have locations assigned!</p>";
        exit;
    }
    
    echo "<p><strong>Found " . count($vehicles_without_location) . " vehicles without location:</strong></p>";
    echo "<ul>";
    foreach ($vehicles_without_location as $vehicle) {
        echo "<li>" . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) . " (ID: " . $vehicle['id'] . ")</li>";
    }
    echo "</ul>";
    
    // Ask for confirmation
    if (!isset($_POST['confirm'])) {
        echo "<form method='POST'>";
        echo "<p><strong>This will assign all vehicles without location to: " . htmlspecialchars($default_location['name']) . "</strong></p>";
        echo "<p><input type='submit' name='confirm' value='Fix Vehicle Locations' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'></p>";
        echo "</form>";
        exit;
    }
    
    // Fix the vehicles
    $stmt = $pdo->prepare("UPDATE vehicles SET location_id = ? WHERE location_id IS NULL OR location_id = ''");
    $stmt->execute([$default_location['id']]);
    $affected_rows = $stmt->rowCount();
    
    echo "<p style='color: green;'>✅ Successfully updated $affected_rows vehicles!</p>";
    echo "<p>All vehicles now have location: " . htmlspecialchars($default_location['name']) . "</p>";
    echo "<p><a href='check_vehicle_locations.php'>Click here to verify the fix</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 