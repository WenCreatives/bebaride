<?php
// Whitespace checker for PHP files
// This script will help identify files that might have whitespace issues

echo "<h2>DriveNow PHP Files Whitespace Check</h2>";

$files_to_check = [
    'config/database.php',
    'process_booking.php',
    'admin_access.php',
    'admin/login.php',
    'admin/includes/header.php',
    'views/partials/header.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<h3>Checking: $file</h3>";
        
        $content = file_get_contents($file);
        $lines = explode("\n", $content);
        
        // Check for BOM
        if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
            echo "<p style='color: red;'>❌ BOM detected at the beginning of file</p>";
        } else {
            echo "<p style='color: green;'>✅ No BOM detected</p>";
        }
        
        // Check for whitespace before opening PHP tag
        if (preg_match('/^\s+<\?php/', $content)) {
            echo "<p style='color: red;'>❌ Whitespace before opening PHP tag</p>";
        } else {
            echo "<p style='color: green;'>✅ No whitespace before opening PHP tag</p>";
        }
        
        // Check for whitespace after closing PHP tag
        if (preg_match('/\?>\s+$/', $content)) {
            echo "<p style='color: red;'>❌ Whitespace after closing PHP tag</p>";
        } else {
            echo "<p style='color: green;'>✅ No whitespace after closing PHP tag</p>";
        }
        
        // Check for empty lines at the beginning
        $first_line = trim($lines[0]);
        if (empty($first_line) && count($lines) > 1) {
            echo "<p style='color: orange;'>⚠️ Empty lines at the beginning of file</p>";
        } else {
            echo "<p style='color: green;'>✅ No empty lines at beginning</p>";
        }
        
        // Check for empty lines at the end
        $last_line = trim(end($lines));
        if (empty($last_line) && count($lines) > 1) {
            echo "<p style='color: orange;'>⚠️ Empty lines at the end of file</p>";
        } else {
            echo "<p style='color: green;'>✅ No empty lines at end</p>";
        }
        
        echo "<hr>";
    } else {
        echo "<p style='color: red;'>❌ File not found: $file</p>";
    }
}

echo "<h3>Recommendations:</h3>";
echo "<ul>";
echo "<li>Ensure no whitespace before &lt;?php tags</li>";
echo "<li>Ensure no whitespace after ?&gt; tags</li>";
echo "<li>Remove any BOM (Byte Order Mark) from files</li>";
echo "<li>Save files as UTF-8 without BOM</li>";
echo "<li>Check for empty lines at the beginning and end of files</li>";
echo "</ul>";
?> 