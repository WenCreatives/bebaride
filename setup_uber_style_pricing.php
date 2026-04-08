<?php
require_once 'config/database.php';

echo "<h2>🚗 Uber-Style Taxi Pricing Setup</h2>";
echo "<p>This will implement travel time pricing, surge pricing, and event-based pricing like Uber.</p>";

try {
    // Step 1: Check if category pricing exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'taxi_category_pricing'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ Taxi category pricing table not found. Please run setup_taxi_category_pricing.php first.</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Taxi category pricing table found</p>";
    
    // Step 2: Add travel time pricing columns
    $stmt = $pdo->query("SHOW COLUMNS FROM taxi_category_pricing LIKE 'price_per_minute'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE taxi_category_pricing ADD COLUMN price_per_minute DECIMAL(8,2) DEFAULT 2.00 AFTER price_per_km");
        $pdo->exec("ALTER TABLE taxi_category_pricing ADD COLUMN price_per_hour DECIMAL(8,2) DEFAULT 120.00 AFTER price_per_minute");
        echo "<p style='color: green;'>✅ Added travel time pricing columns</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Travel time pricing columns already exist</p>";
    }
    
    // Step 3: Create surge pricing table
    $stmt = $pdo->query("SHOW TABLES LIKE 'taxi_surge_pricing'");
    if ($stmt->rowCount() == 0) {
        $sql = "CREATE TABLE IF NOT EXISTS `taxi_surge_pricing` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `multiplier` decimal(4,2) NOT NULL DEFAULT 1.00,
            `start_time` time NOT NULL,
            `end_time` time NOT NULL,
            `days_of_week` varchar(20) DEFAULT '1,2,3,4,5,6,7',
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `description` text,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_active` (`is_active`),
            KEY `idx_time_range` (`start_time`, `end_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($sql);
        echo "<p style='color: green;'>✅ Created surge pricing table</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Surge pricing table already exists</p>";
    }
    
    // Step 4: Create event pricing table
    $stmt = $pdo->query("SHOW TABLES LIKE 'taxi_event_pricing'");
    if ($stmt->rowCount() == 0) {
        $sql = "CREATE TABLE IF NOT EXISTS `taxi_event_pricing` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `event_name` varchar(200) NOT NULL,
            `event_type` enum('weather','holiday','concert','sports','conference','other') NOT NULL,
            `multiplier` decimal(4,2) NOT NULL DEFAULT 1.00,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `start_time` time DEFAULT '00:00:00',
            `end_time` time DEFAULT '23:59:59',
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `description` text,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_active` (`is_active`),
            KEY `idx_date_range` (`start_date`, `end_date`),
            KEY `idx_event_type` (`event_type`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($sql);
        echo "<p style='color: green;'>✅ Created event pricing table</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Event pricing table already exists</p>";
    }
    
    // Step 5: Create pricing log table
    $stmt = $pdo->query("SHOW TABLES LIKE 'taxi_pricing_log'");
    if ($stmt->rowCount() == 0) {
        $sql = "CREATE TABLE IF NOT EXISTS `taxi_pricing_log` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `booking_id` int(11) DEFAULT NULL,
            `category_name` varchar(50) NOT NULL,
            `base_fare` decimal(10,2) NOT NULL,
            `distance_km` decimal(8,2) NOT NULL,
            `price_per_km` decimal(8,2) NOT NULL,
            `travel_time_minutes` int(11) NOT NULL,
            `price_per_minute` decimal(8,2) NOT NULL,
            `surge_multiplier` decimal(4,2) DEFAULT 1.00,
            `event_multiplier` decimal(4,2) DEFAULT 1.00,
            `final_multiplier` decimal(4,2) NOT NULL,
            `base_calculation` decimal(10,2) NOT NULL,
            `final_amount` decimal(10,2) NOT NULL,
            `pricing_factors` json DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_booking_id` (`booking_id`),
            KEY `idx_category` (`category_name`),
            KEY `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($sql);
        echo "<p style='color: green;'>✅ Created pricing log table</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Pricing log table already exists</p>";
    }
    
    // Step 6: Insert default surge pricing rules
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM taxi_surge_pricing");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        $surgeRules = [
            ['Morning Rush Hour', 1.3, '07:00:00', '09:00:00', '1,2,3,4,5', 'Weekday morning rush hour'],
            ['Evening Rush Hour', 1.4, '17:00:00', '19:00:00', '1,2,3,4,5', 'Weekday evening rush hour'],
            ['Weekend Peak', 1.2, '10:00:00', '18:00:00', '6,7', 'Weekend daytime peak'],
            ['Late Night', 1.5, '22:00:00', '06:00:00', '1,2,3,4,5,6,7', 'Late night premium'],
            ['Friday Night', 1.3, '19:00:00', '23:00:00', '5', 'Friday night entertainment']
        ];
        
        foreach ($surgeRules as $rule) {
            $stmt = $pdo->prepare("INSERT INTO taxi_surge_pricing (name, multiplier, start_time, end_time, days_of_week, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute($rule);
        }
        echo "<p style='color: green;'>✅ Inserted default surge pricing rules</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Surge pricing rules already exist</p>";
    }
    
    // Step 7: Insert sample event pricing
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM taxi_event_pricing");
    $count = $stmt->fetch()['count'];
    
    if ($count == 0) {
        $eventRules = [
            ['Christmas Holiday', 'holiday', 1.5, '2024-12-24', '2024-12-26', 'Christmas holiday premium'],
            ['New Year Eve', 'holiday', 2.0, '2024-12-31', '2025-01-01', 'New Year celebration premium'],
            ['Rainy Weather', 'weather', 1.2, '2024-01-01', '2024-12-31', 'Weather-related premium'],
            ['Major Concert', 'concert', 1.4, '2024-06-15', '2024-06-15', 'Concert event premium']
        ];
        
        foreach ($eventRules as $rule) {
            $stmt = $pdo->prepare("INSERT INTO taxi_event_pricing (event_name, event_type, multiplier, start_date, end_date, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute($rule);
        }
        echo "<p style='color: green;'>✅ Inserted sample event pricing rules</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Event pricing rules already exist</p>";
    }
    
    // Step 8: Update categories with travel time pricing
    $categories = [
        ['economy', 2.00, 120.00],
        ['compact', 2.50, 150.00],
        ['standard', 3.00, 180.00],
        ['luxury', 4.00, 240.00],
        ['suv', 3.50, 210.00],
        ['van', 4.50, 270.00],
        ['minibus', 6.00, 360.00],
        ['landcruiser', 5.00, 300.00]
    ];
    
    foreach ($categories as $category) {
        $stmt = $pdo->prepare("UPDATE taxi_category_pricing SET price_per_minute = ?, price_per_hour = ? WHERE category_name = ?");
        $stmt->execute($category);
    }
    echo "<p style='color: green;'>✅ Updated categories with travel time pricing</p>";
    
    // Step 9: Show current setup
    echo "<h3>📊 Current Uber-Style Pricing Setup</h3>";
    
    // Show categories with travel time pricing
    $stmt = $pdo->query("SELECT * FROM taxi_category_pricing ORDER BY sort_order");
    $categories = $stmt->fetchAll();
    
    echo "<h4>Vehicle Categories with Travel Time Pricing:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Category</th><th>Base Fare</th><th>Price/KM</th><th>Price/Min</th><th>Price/Hour</th>";
    echo "</tr>";
    
    foreach ($categories as $cat) {
        echo "<tr>";
        echo "<td><strong>{$cat['display_name']}</strong></td>";
        echo "<td>KES " . number_format($cat['base_fare'], 2) . "</td>";
        echo "<td>KES " . number_format($cat['price_per_km'], 2) . "</td>";
        echo "<td>KES " . number_format($cat['price_per_minute'], 2) . "</td>";
        echo "<td>KES " . number_format($cat['price_per_hour'], 2) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show surge pricing rules
    $stmt = $pdo->query("SELECT * FROM taxi_surge_pricing ORDER BY multiplier DESC");
    $surgeRules = $stmt->fetchAll();
    
    echo "<h4>Surge Pricing Rules:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Rule</th><th>Multiplier</th><th>Time Range</th><th>Days</th><th>Status</th>";
    echo "</tr>";
    
    foreach ($surgeRules as $rule) {
        $status = $rule['is_active'] ? 'Active' : 'Inactive';
        $statusColor = $rule['is_active'] ? 'green' : 'red';
        echo "<tr>";
        echo "<td><strong>{$rule['name']}</strong></td>";
        echo "<td>{$rule['multiplier']}x (" . round(($rule['multiplier'] - 1) * 100) . "% increase)</td>";
        echo "<td>{$rule['start_time']} - {$rule['end_time']}</td>";
        echo "<td>{$rule['days_of_week']}</td>";
        echo "<td style='color: $statusColor;'>$status</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show event pricing rules
    $stmt = $pdo->query("SELECT * FROM taxi_event_pricing ORDER BY multiplier DESC");
    $eventRules = $stmt->fetchAll();
    
    echo "<h4>Event Pricing Rules:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>Event</th><th>Type</th><th>Multiplier</th><th>Date Range</th><th>Status</th>";
    echo "</tr>";
    
    foreach ($eventRules as $rule) {
        $status = $rule['is_active'] ? 'Active' : 'Inactive';
        $statusColor = $rule['is_active'] ? 'green' : 'red';
        echo "<tr>";
        echo "<td><strong>{$rule['event_name']}</strong></td>";
        echo "<td>{$rule['event_type']}</td>";
        echo "<td>{$rule['multiplier']}x (" . round(($rule['multiplier'] - 1) * 100) . "% increase)</td>";
        echo "<td>{$rule['start_date']} to {$rule['end_date']}</td>";
        echo "<td style='color: $statusColor;'>$status</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>🎯 Next Steps</h3>";
    echo "<ol>";
    echo "<li><strong>Test the System:</strong> Visit the taxi booking page to see Uber-style pricing in action</li>";
    echo "<li><strong>Manage Surge Pricing:</strong> <a href='admin/surge_pricing.php' target='_blank'>Admin > Surge Pricing</a></li>";
    echo "<li><strong>Manage Event Pricing:</strong> <a href='admin/event_pricing.php' target='_blank'>Admin > Event Pricing</a></li>";
    echo "<li><strong>View Analytics:</strong> <a href='admin/pricing_analytics.php' target='_blank'>Admin > Pricing Analytics</a></li>";
    echo "</ol>";
    
    echo "<h3>🚀 Uber-Style Formula Now Active</h3>";
    echo "<p><strong>New Pricing Formula:</strong></p>";
    echo "<code>Total Fare = (Base Fare + Distance × Price/KM + Travel Time × Price/Minute) × Surge Multiplier × Event Multiplier</code>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
