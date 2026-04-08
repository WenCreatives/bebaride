<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Simple Whitespace Fixer</h2>";

$files_fixed = 0;

$important_files = [
    'config/database.php',
    'process_booking.php',
    'process_taxi_booking.php',
    'admin/login.php',
    'admin/dashboard.php'
];

echo "<p>Checking " . count($important_files) . " important files...</p>";

foreach ($important_files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        if ($content !== false) {
            $original_content = $content;
            
            // Remove BOM if present
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
            
            // Remove trailing whitespace after ?>
            $content = preg_replace('/\?>\s+$/', '?>', $content);
            
            // Remove any whitespace at the very end of file
            $content = rtrim($content);
            
            if ($content !== $original_content) {
                if (file_put_contents($file, $content) !== false) {
                    $files_fixed++;
                    echo "<p style='color: green;'>Fixed: $file</p>";
                } else {
                    echo "<p style='color: red;'>Failed to write: $file</p>";
                }
            } else {
                echo "<p style='color: blue;'>Clean: $file</p>";
            }
        } else {
            echo "<p style='color: orange;'>Cannot read: $file</p>";
        }
    } else {
        echo "<p style='color: orange;'>File not found: $file</p>";
    }
}

echo "<h3>Summary</h3>";
echo "<p>Files fixed: $files_fixed</p>";

if ($files_fixed > 0) {
    echo "<p style='color: green;'>Whitespace issues fixed!</p>";
} else {
    echo "<p style='color: blue;'>No issues found.</p>";
}

echo "<p>Script completed.</p>";
?> 