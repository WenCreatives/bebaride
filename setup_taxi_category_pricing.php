<?php
require_once 'config/database.php';

echo "<h2>Taxi Category Pricing Setup</h2>";

try {
    // Check if table already exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'taxi_category_pricing'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ Taxi category pricing table already exists!</p>";
    } else {
        // Create the table
        $sql = "CREATE TABLE IF NOT EXISTS `taxi_category_pricing` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `category_name` varchar(50) NOT NULL,
            `display_name` varchar(100) NOT NULL,
            `base_fare` decimal(10,2) NOT NULL DEFAULT 100.00,
            `price_per_km` decimal(8,2) NOT NULL DEFAULT 50.00,
            `waiting_time_rate` decimal(8,2) NOT NULL DEFAULT 2.00,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `passenger_capacity` int(11) NOT NULL DEFAULT 4,
            `luggage_capacity` int(11) NOT NULL DEFAULT 2,
            `icon_class` varchar(50) DEFAULT 'fas fa-car',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `category_name` (`category_name`),
            KEY `idx_is_active` (`is_active`),
            KEY `idx_sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($sql);
        echo "<p style='color: green;'>✅ Taxi category pricing table created successfully!</p>";
    }
    
    // Insert default categories
    $categories = [
        ['economy', 'Economy', 100.00, 20.00, 2.00, 1, 3, 2, 'fas fa-car'],
        ['compact', 'Compact', 120.00, 24.00, 2.50, 2, 4, 3, 'fas fa-car'],
        ['standard', 'Standard', 150.00, 30.00, 3.00, 3, 4, 4, 'fas fa-car'],
        ['luxury', 'Luxury', 200.00, 40.00, 4.00, 4, 4, 4, 'fas fa-car'],
        ['suv', 'SUV', 180.00, 36.00, 3.50, 5, 6, 6, 'fas fa-car'],
        ['van', 'VAN Full-Size', 220.00, 44.00, 4.50, 6, 8, 8, 'fas fa-car'],
        ['minibus', 'MiniBus', 300.00, 60.00, 6.00, 7, 12, 12, 'fas fa-car'],
        ['landcruiser', 'LandCruiser', 250.00, 50.00, 5.00, 8, 7, 7, 'fas fa-car']
    ];
    
    $inserted = 0;
    $updated = 0;
    
    foreach ($categories as $category) {
        $stmt = $pdo->prepare("INSERT INTO taxi_category_pricing 
            (category_name, display_name, base_fare, price_per_km, waiting_time_rate, sort_order, passenger_capacity, luggage_capacity, icon_class) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            base_fare = VALUES(base_fare),
            price_per_km = VALUES(price_per_km),
            waiting_time_rate = VALUES(waiting_time_rate),
            updated_at = NOW()");
        
        $result = $stmt->execute($category);
        if ($stmt->rowCount() == 1) {
            $inserted++;
        } else {
            $updated++;
        }
    }
    
    echo "<p style='color: green;'>✅ Categories processed: $inserted inserted, $updated updated</p>";
    
    // Show current categories
    $stmt = $pdo->query("SELECT * FROM taxi_category_pricing ORDER BY sort_order");
    $current_categories = $stmt->fetchAll();
    
    echo "<h3>Current Taxi Categories:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Category</th><th>Base Fare</th><th>Price/KM</th><th>Waiting Rate</th><th>Capacity</th><th>Status</th>";
    echo "</tr>";
    
    foreach ($current_categories as $cat) {
        $status = $cat['is_active'] ? 'Active' : 'Inactive';
        $status_color = $cat['is_active'] ? 'green' : 'red';
        echo "<tr>";
        echo "<td><strong>{$cat['display_name']}</strong><br><small>{$cat['category_name']}</small></td>";
        echo "<td>KES " . number_format($cat['base_fare'], 2) . "</td>";
        echo "<td>KES " . number_format($cat['price_per_km'], 2) . "</td>";
        echo "<td>KES " . number_format($cat['waiting_time_rate'], 2) . "/min</td>";
        echo "<td>{$cat['passenger_capacity']}p / {$cat['luggage_capacity']}l</td>";
        echo "<td style='color: $status_color;'>$status</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to <a href='admin/taxi_category_pricing.php' target='_blank'>Admin Panel > Category Pricing</a> to customize prices</li>";
    echo "<li>Test the taxi booking page to see the new pricing in action</li>";
    echo "<li>You can now set different base fares and per-kilometer rates for each vehicle category</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
