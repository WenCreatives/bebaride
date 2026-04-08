<?php
// Vehicle Location Checker
// This script will help diagnose the vehicle location issue

echo "<h2>DriveNow Vehicle Location Check</h2>";

require_once 'config/database.php';

try {
    // Check if vehicles table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'vehicles'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ Vehicles table does not exist!</p>";
        exit;
    }
    
    // Check if locations table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'locations'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ Locations table does not exist!</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Both vehicles and locations tables exist</p>";
    
    // Get all vehicles with their location info
    $stmt = $pdo->query("SELECT v.id, v.make, v.model, v.location_id, l.name as location_name 
                         FROM vehicles v 
                         LEFT JOIN locations l ON v.location_id = l.id 
                         ORDER BY v.id");
    $vehicles = $stmt->fetchAll();
    
    echo "<h3>Vehicle Location Analysis</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Vehicle ID</th>";
    echo "<th>Make/Model</th>";
    echo "<th>Location ID</th>";
    echo "<th>Location Name</th>";
    echo "<th>Status</th>";
    echo "</tr>";
    
    $vehicles_without_location = 0;
    $vehicles_with_location = 0;
    
    foreach ($vehicles as $vehicle) {
        $status = '';
        $row_color = '';
        
        if ($vehicle['location_id'] === null || $vehicle['location_id'] == '') {
            $status = '❌ No Location';
            $row_color = 'background-color: #ffe6e6;';
            $vehicles_without_location++;
        } elseif ($vehicle['location_name'] === null) {
            $status = '❌ Invalid Location ID';
            $row_color = 'background-color: #ffe6e6;';
            $vehicles_without_location++;
        } else {
            $status = '✅ OK';
            $row_color = 'background-color: #e6ffe6;';
            $vehicles_with_location++;
        }
        
        echo "<tr style='$row_color'>";
        echo "<td>" . $vehicle['id'] . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) . "</td>";
        echo "<td>" . ($vehicle['location_id'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($vehicle['location_name'] ?? 'NULL') . "</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<h3>Summary</h3>";
    echo "<p><strong>Total Vehicles:</strong> " . count($vehicles) . "</p>";
    echo "<p><strong>Vehicles with Location:</strong> $vehicles_with_location</p>";
    echo "<p><strong>Vehicles without Location:</strong> $vehicles_without_location</p>";
    
    if ($vehicles_without_location > 0) {
        echo "<p style='color: red;'><strong>❌ Problem Found:</strong> $vehicles_without_location vehicles don't have a location assigned!</p>";
        echo "<h3>How to Fix:</h3>";
        echo "<ol>";
        echo "<li>Go to your admin panel</li>";
        echo "<li>Edit each vehicle that shows 'No Location'</li>";
        echo "<li>Assign a location to each vehicle</li>";
        echo "<li>Save the changes</li>";
        echo "</ol>";
    } else {
        echo "<p style='color: green;'><strong>✅ All vehicles have locations assigned!</strong></p>";
    }
    
    // Check available locations
    echo "<h3>Available Locations</h3>";
    $stmt = $pdo->query("SELECT id, name, address FROM locations ORDER BY name");
    $locations = $stmt->fetchAll();
    
    if (count($locations) == 0) {
        echo "<p style='color: red;'>❌ No locations found in database!</p>";
        echo "<p>You need to add locations first before vehicles can be assigned to them.</p>";
    } else {
        echo "<ul>";
        foreach ($locations as $location) {
            echo "<li><strong>ID: " . $location['id'] . "</strong> - " . htmlspecialchars($location['name']) . " (" . htmlspecialchars($location['address']) . ")</li>";
        }
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 