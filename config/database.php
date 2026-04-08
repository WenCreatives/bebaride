<?php
// Database configuration
$host = 'localhost';
$dbname = 'pzxgvzjs_bebaride';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Prevent SQL injection
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch (PDOException $e) {
    // Log error instead of displaying it to users
    error_log("Database connection failed: " . $e->getMessage());
    
    // Show user-friendly error message
    die("Database connection failed. Please contact the administrator.");
}
?>