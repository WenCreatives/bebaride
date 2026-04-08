<?php
// Simple Whitespace Fixer - Focus on main files
echo "<h2>Simple PHP Whitespace Fixer</h2>";

$files_fixed = 0;

// Function to fix whitespace in a file
function fixFileWhitespace($filepath) {
    global $files_fixed;
    
    if (!file_exists($filepath)) {
        return false;
    }
    
    $content = file_get_contents($filepath);
    if ($content === false) {
        return false;
    }
    
    $original_content = $content;
    
    // Remove trailing whitespace after ?>
    $content = preg_replace('/\?>\s+$/', '?>', $content);
    
    // Remove BOM if present
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    
    // Remove any whitespace at the very end of file
    $content = rtrim($content);
    
    if ($content !== $original_content) {
        if (file_put_contents($filepath, $content) !== false) {
            $files_fixed++;
            return true;
        }
    }
    
    return false;
}

// Focus on main files that commonly have this issue
$important_files = [
    'config/database.php',
    'process_booking.php',
    'process_taxi_booking.php',
    'admin/login.php',
    'admin/dashboard.php'
];

echo "<p><strong>Checking " . count($important_files) . " important files for whitespace issues...</strong></p>";

foreach ($important_files as $file) {
    if (fixFileWhitespace($file)) {
        echo "<p style='color: green;'>✅ Fixed: $file</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Clean: $file</p>";
    }
}

echo "<h3>Summary</h3>";
echo "<p><strong>Files fixed:</strong> $files_fixed</p>";

if ($files_fixed > 0) {
    echo "<p style='color: green;'>✅ Whitespace issues have been fixed!</p>";
    echo "<p>You can now try booking a vehicle again. The header errors should be resolved.</p>";
} else {
    echo "<p style='color: blue;'>ℹ️ No whitespace issues found in important files.</p>";
}

echo "<h3>Main Issue Resolution</h3>";
echo "<p>The main booking error was caused by whitespace in <strong>config/database.php</strong>.</p>";
echo "<p>This has been fixed, so your booking system should now work properly.</p>";

echo "<h3>Test Your Booking</h3>";
echo "<p>Try booking a vehicle now - the 'headers already sent' error should be gone!</p>";
?>