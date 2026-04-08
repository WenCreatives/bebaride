<?php
// Simple server environment test
echo "Testing server environment...<br>";

// Test 1: Basic PHP
echo "PHP Version: " . phpversion() . "<br>";

// Test 2: Error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
echo "Error reporting enabled<br>";

// Test 3: Database
try {
    require_once 'config/database.php';
    echo "Database connection: OK<br>";
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
}

// Test 4: Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "Session: OK<br>";

// Test 5: File includes
$files = ['admin/includes/header.php', 'admin/includes/footer.php', 'admin/includes/auth_check.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "$file: EXISTS<br>";
    } else {
        echo "$file: MISSING<br>";
    }
}

echo "Test complete!";
?> 