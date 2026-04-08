<?php
// Database connection test script
// This script will help you test if your database connection is working

echo "<h2>DriveNow Database Connection Test</h2>";

// Database configuration
$host = 'localhost';
$dbname = 'pzxgvzjs_DriveNow';
$username = 'pzxgvzjs_user';
$password = 'IkiFVLG;,Z%=';

echo "<p><strong>Testing connection to:</strong></p>";
echo "<ul>";
echo "<li>Host: $host</li>";
echo "<li>Database: $dbname</li>";
echo "<li>Username: $username</li>";
echo "</ul>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    echo "<p style='color: green;'><strong>✅ Database connection successful!</strong></p>";
    
    // Test a simple query
    $stmt = $pdo->query("SELECT COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = '$dbname'");
    $result = $stmt->fetch();
    echo "<p><strong>Tables in database:</strong> " . $result['table_count'] . "</p>";
    
    // Test if our main tables exist
    $tables = ['vehicles', 'locations', 'bookings', 'users'];
    echo "<p><strong>Checking main tables:</strong></p><ul>";
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            echo "<li style='color: green;'>✅ $table table exists (" . $result['count'] . " records)</li>";
        } catch (Exception $e) {
            echo "<li style='color: red;'>❌ $table table missing or inaccessible</li>";
        }
    }
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>❌ Database connection failed!</strong></p>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    
    // Provide troubleshooting tips
    echo "<h3>Troubleshooting Tips:</h3>";
    echo "<ul>";
    echo "<li>Check if the database server is running</li>";
    echo "<li>Verify the database name, username, and password</li>";
    echo "<li>Ensure the database user has proper permissions</li>";
    echo "<li>Check if the database exists</li>";
    echo "<li>Verify the host address is correct</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>PDO Drivers:</strong> " . implode(', ', PDO::getAvailableDrivers()) . "</p>";
echo "<p><strong>MySQL Extension:</strong> " . (extension_loaded('pdo_mysql') ? 'Loaded' : 'Not Loaded') . "</p>";
?> 