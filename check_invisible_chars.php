<?php
// Check for invisible characters in files
echo "<h2>Checking for Invisible Characters</h2>";

$files_to_check = [
    'admin/includes/auth_check.php',
    'admin/booking_details.php',
    'admin/includes/header.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<h3>Checking: $file</h3>";
        
        $content = file_get_contents($file);
        $lines = explode("\n", $content);
        
        echo "<p>File size: " . strlen($content) . " bytes</p>";
        
        // Check first few lines for invisible characters
        for ($i = 0; $i < min(5, count($lines)); $i++) {
            $line = $lines[$i];
            $line_num = $i + 1;
            
            // Convert to hex to see invisible characters
            $hex = bin2hex($line);
            echo "<p>Line $line_num: " . htmlspecialchars($line) . "</p>";
            echo "<p>Hex: $hex</p>";
            
            // Check for BOM
            if (strpos($hex, 'efbbbf') === 0) {
                echo "<p style='color: red;'>⚠️ BOM detected at line $line_num!</p>";
            }
            
            // Check for other invisible characters
            if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $line)) {
                echo "<p style='color: red;'>⚠️ Invisible characters detected at line $line_num!</p>";
            }
        }
        
        echo "<hr>";
    } else {
        echo "<p style='color: red;'>File not found: $file</p>";
    }
}

echo "<h3>Recommendation</h3>";
echo "<p>If BOM or invisible characters are detected, you should:</p>";
echo "<ol>";
echo "<li>Open the file in a text editor that can show invisible characters</li>";
echo "<li>Remove any BOM (Byte Order Mark) from the beginning of the file</li>";
echo "<li>Remove any trailing whitespace or invisible characters</li>";
echo "<li>Save the file with UTF-8 encoding without BOM</li>";
echo "</ol>";
?> 