<?php
// Simple debug page for testing image uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>Debug Information:</h3>";
    echo "<pre>";
    echo "POST Data:\n";
    print_r($_POST);
    echo "\nFILES Data:\n";
    print_r($_FILES);
    echo "\nUpload Directory Check:\n";
    
    $upload_dir = 'uploads/vehicles/';
    echo "Directory exists: " . (is_dir($upload_dir) ? 'YES' : 'NO') . "\n";
    echo "Directory writable: " . (is_writable($upload_dir) ? 'YES' : 'NO') . "\n";
    
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        echo "\nProcessing files:\n";
        foreach ($_FILES['images']['name'] as $key => $name) {
            if (!empty($name)) {
                echo "File $key: $name\n";
                echo "  Error: " . $_FILES['images']['error'][$key] . "\n";
                echo "  Size: " . $_FILES['images']['size'][$key] . " bytes\n";
                echo "  Type: " . $_FILES['images']['type'][$key] . "\n";
                echo "  Temp: " . $_FILES['images']['tmp_name'][$key] . "\n";
            }
        }
    }
    echo "</pre>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Image Upload Debug</title>
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="images/favicon.png">
    <style>
        body { 
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
    font-weight: 400;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    margin: 20px; 
}
        form { border: 1px solid #ccc; padding: 20px; max-width: 500px; }
    </style>
</head>
<body>
    <h2>Image Upload Debug Test</h2>
    
    <form method="POST" enctype="multipart/form-data">
        <div>
            <label for="images">Select Images:</label><br>
            <input type="file" name="images[]" id="images" multiple accept="image/*">
        </div>
        <br>
        <button type="submit">Test Upload</button>
    </form>
    
    <p><a href="admin/vehicle_form.php?id=1">Back to Vehicle Form</a></p>
</body>
</html> 