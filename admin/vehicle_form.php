<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Vehicle Form';
$vehicle = null;
$is_edit = false;

// Check if editing existing vehicle
if (isset($_GET['id'])) {
    $is_edit = true;
    $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $vehicle = $stmt->fetch();
    
    if (!$vehicle) {
        header('Location: vehicles.php');
        exit();
    }
    
    // Get vehicle images
    $stmt = $pdo->prepare("SELECT * FROM vehicle_images WHERE vehicle_id = ? ORDER BY id");
    $stmt->execute([$vehicle['id']]);
    $vehicle_images = $stmt->fetchAll();
}

// Get locations for dropdown
$stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
$locations = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $make = $_POST['make'] ?? '';
        $model = $_POST['model'] ?? '';
        $year = $_POST['year'] ?? '';
        $type = $_POST['type'] ?? '';
        $location_selection = $_POST['location_id'] ?? '';
        $price_per_day = $_POST['price_per_day'] ?? '';
        $features = $_POST['features'] ?? '';
        $status = $_POST['status'] ?? 'available';
        $seats = $_POST['seats'] ?? 5;
        $transmission = $_POST['transmission'] ?? 'Manual';
        $fuel_type = $_POST['fuel_type'] ?? 'Petrol';
        $description = $_POST['description'] ?? '';
        
        if ($is_edit) {
            // Update existing vehicle - only single location for editing
            $location_id = $location_selection;
            $stmt = $pdo->prepare("UPDATE vehicles SET make = ?, model = ?, year = ?, type = ?, 
                                   location_id = ?, price_per_day = ?, features = ?, status = ?, 
                                   seats = ?, transmission = ?, fuel_type = ?, description = ?
                                   WHERE id = ?");
            $stmt->execute([$make, $model, $year, $type, $location_id, $price_per_day, $features, $status, 
                           $seats, $transmission, $fuel_type, $description, $vehicle['id']]);
            $vehicle_id = $vehicle['id'];
        } else {
            // Insert new vehicle(s)
            if ($location_selection === 'all') {
                // Create vehicle in all locations
                $vehicle_ids = [];
                foreach ($locations as $location) {
                    $stmt = $pdo->prepare("INSERT INTO vehicles (make, model, year, type, location_id, price_per_day, 
                                           features, status, seats, transmission, fuel_type, description) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$make, $model, $year, $type, $location['id'], $price_per_day, $features, $status,
                                   $seats, $transmission, $fuel_type, $description]);
                    $vehicle_ids[] = $pdo->lastInsertId();
                }
                $vehicle_id = $vehicle_ids[0]; // Use first vehicle ID for image uploads
            } else {
                // Create vehicle in single location
                $stmt = $pdo->prepare("INSERT INTO vehicles (make, model, year, type, location_id, price_per_day, 
                                       features, status, seats, transmission, fuel_type, description) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$make, $model, $year, $type, $location_selection, $price_per_day, $features, $status,
                               $seats, $transmission, $fuel_type, $description]);
                $vehicle_id = $pdo->lastInsertId();
            }
        }
    
        // Handle image uploads
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $upload_dir = '../uploads/vehicles/';
            
            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    throw new Exception("Failed to create upload directory: " . $upload_dir);
                }
            }
            
            // Check if directory is writable
            if (!is_writable($upload_dir)) {
                throw new Exception("Upload directory is not writable: " . $upload_dir);
            }
            
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if (!empty($_FILES['images']['name'][$key])) {
                    // Check for upload errors
                    if ($_FILES['images']['error'][$key] !== UPLOAD_ERR_OK) {
                        $error_messages = [
                            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
                        ];
                        $error_msg = $error_messages[$_FILES['images']['error'][$key]] ?? 'Unknown upload error';
                        throw new Exception("Upload error for " . $_FILES['images']['name'][$key] . ": " . $error_msg);
                    }
                    
                    // Check file size (max 5MB to match PHP upload_max_filesize)
                    $max_size = 5 * 1024 * 1024; // 5MB
                    if ($_FILES['images']['size'][$key] > $max_size) {
                        throw new Exception("File too large: " . $_FILES['images']['name'][$key] . " (max 5MB)");
                    }
                    
                    // Validate file type
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $file_type = $_FILES['images']['type'][$key];
                    
                    if (in_array($file_type, $allowed_types)) {
                        $file_extension = pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION);
                        
                        // Generate unique filename to avoid conflicts
                        do {
                        $file_name = time() . '_' . $key . '_' . uniqid() . '.' . $file_extension;
                        $file_path = $upload_dir . $file_name;
                        } while (file_exists($file_path));
                        
                        if (move_uploaded_file($tmp_name, $file_path)) {
                            $image_path = 'uploads/vehicles/' . $file_name;
                            
                            if ($is_edit) {
                                // For editing, just add to the single vehicle
                                $stmt = $pdo->prepare("INSERT INTO vehicle_images (vehicle_id, image_path) VALUES (?, ?)");
                                $stmt->execute([$vehicle_id, $image_path]);
                            } else {
                                // For new vehicles, add images to all created vehicles
                                if ($location_selection === 'all') {
                                    foreach ($vehicle_ids as $vid) {
                                        $stmt = $pdo->prepare("INSERT INTO vehicle_images (vehicle_id, image_path) VALUES (?, ?)");
                                        $stmt->execute([$vid, $image_path]);
                                    }
                                } else {
                                    $stmt = $pdo->prepare("INSERT INTO vehicle_images (vehicle_id, image_path) VALUES (?, ?)");
                                    $stmt->execute([$vehicle_id, $image_path]);
                                }
                            }
                        } else {
                            $upload_error = error_get_last();
                            $error_msg = "Failed to upload image: " . $_FILES['images']['name'][$key];
                            if ($upload_error) {
                                $error_msg .= " - " . $upload_error['message'];
                            }
                            throw new Exception($error_msg);
                        }
                    } else {
                        throw new Exception("Invalid file type for: " . $_FILES['images']['name'][$key] . ". Allowed types: JPG, PNG, GIF");
                    }
                }
            }
        }
        
        header('Location: vehicles.php');
        exit();
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
        // Log the error for debugging
        error_log("Vehicle form error: " . $e->getMessage());
    }
}

// Handle image deletion
if (isset($_POST['delete_image'])) {
    $image_id = $_POST['image_id'];
    
    // Get image path
    $stmt = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE id = ?");
    $stmt->execute([$image_id]);
    $image = $stmt->fetch();
    
    if ($image) {
        // Delete file
        if (file_exists('../' . $image['image_path'])) {
            unlink('../' . $image['image_path']);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM vehicle_images WHERE id = ?");
        $stmt->execute([$image_id]);
    }
    
    header('Location: vehicle_form.php?id=' . $vehicle['id']);
    exit();
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><?php echo $is_edit ? 'Edit Vehicle' : 'Add New Vehicle'; ?></h4>
    <a href="vehicles.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Vehicles
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="stats-card p-4">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="make" class="form-label">Make</label>
                        <input type="text" class="form-control" id="make" name="make" 
                               value="<?php echo htmlspecialchars($vehicle['make'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="model" class="form-label">Model</label>
                        <input type="text" class="form-control" id="model" name="model" 
                               value="<?php echo htmlspecialchars($vehicle['model'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="year" class="form-label">Year</label>
                        <input type="number" class="form-control" id="year" name="year" 
                               value="<?php echo htmlspecialchars($vehicle['year'] ?? ''); ?>" min="1900" max="2030" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="">Select Type</option>
                            <option value="economy" <?php echo ($vehicle['type'] ?? '') === 'economy' ? 'selected' : ''; ?>>Economy</option>
                            <option value="compact" <?php echo ($vehicle['type'] ?? '') === 'compact' ? 'selected' : ''; ?>>Compact</option>
                            <option value="suv" <?php echo ($vehicle['type'] ?? '') === 'suv' ? 'selected' : ''; ?>>SUV</option>
                            <option value="luxury" <?php echo ($vehicle['type'] ?? '') === 'luxury' ? 'selected' : ''; ?>>Luxury</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="available" <?php echo ($vehicle['status'] ?? '') === 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="booked" <?php echo ($vehicle['status'] ?? '') === 'booked' ? 'selected' : ''; ?>>Booked</option>
                            <option value="maintenance" <?php echo ($vehicle['status'] ?? '') === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="location_id" class="form-label">Location</label>
                        <select class="form-select" id="location_id" name="location_id" required <?php echo $is_edit ? 'disabled' : ''; ?>>
                            <option value="">Select Location</option>
                            <?php if (!$is_edit): ?>
                            <option value="all">All Locations</option>
                            <?php endif; ?>
                            <?php foreach ($locations as $location): ?>
                            <option value="<?php echo $location['id']; ?>" 
                                    <?php echo ($vehicle['location_id'] ?? '') == $location['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($location['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($is_edit): ?>
                        <input type="hidden" name="location_id" value="<?php echo $vehicle['location_id']; ?>">
                        <small class="form-text text-muted">Location cannot be changed when editing. Create a new vehicle to assign to different locations.</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="price_per_day" class="form-label">Price per Day (KES)</label>
                        <input type="number" class="form-control" id="price_per_day" name="price_per_day" 
                               value="<?php echo htmlspecialchars($vehicle['price_per_day'] ?? ''); ?>" min="0" step="0.01" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="seats" class="form-label">Seats</label>
                        <input type="number" class="form-control" id="seats" name="seats" 
                               value="<?php echo htmlspecialchars($vehicle['seats'] ?? '5'); ?>" min="2" max="15" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="transmission" class="form-label">Transmission</label>
                        <select class="form-select" id="transmission" name="transmission" required>
                            <option value="Manual" <?php echo ($vehicle['transmission'] ?? '') === 'Manual' ? 'selected' : ''; ?>>Manual</option>
                            <option value="Automatic" <?php echo ($vehicle['transmission'] ?? '') === 'Automatic' ? 'selected' : ''; ?>>Automatic</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="fuel_type" class="form-label">Fuel Type</label>
                        <select class="form-select" id="fuel_type" name="fuel_type" required>
                            <option value="Petrol" <?php echo ($vehicle['fuel_type'] ?? '') === 'Petrol' ? 'selected' : ''; ?>>Petrol</option>
                            <option value="Diesel" <?php echo ($vehicle['fuel_type'] ?? '') === 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                            <option value="Hybrid" <?php echo ($vehicle['fuel_type'] ?? '') === 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                            <option value="Electric" <?php echo ($vehicle['fuel_type'] ?? '') === 'Electric' ? 'selected' : ''; ?>>Electric</option>
                        </select>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="features" class="form-label">Features</label>
                    <textarea class="form-control" id="features" name="features" rows="3" 
                              placeholder="e.g., Air Conditioning, GPS, Bluetooth, Leather Seats"><?php echo htmlspecialchars($vehicle['features'] ?? ''); ?></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4" 
                              placeholder="Detailed description of the vehicle"><?php echo htmlspecialchars($vehicle['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="images" class="form-label">Vehicle Images</label>
                    <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                    <div class="form-text">You can select multiple images. Supported formats: JPG, PNG, GIF (max 5MB per file)</div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>
                    <?php echo $is_edit ? 'Update Vehicle' : 'Add Vehicle'; ?>
                </button>
            </form>
        </div>
    </div>
    
    <?php if ($is_edit && isset($vehicle_images)): ?>
    <div class="col-md-4">
        <div class="stats-card p-4">
            <h5>Current Images</h5>
            <div class="row">
                <?php foreach ($vehicle_images as $image): ?>
                <div class="col-6 mb-3">
                    <div class="position-relative">
                        <?php if (strpos($image['image_path'], 'http') === 0): ?>
                            <img src="<?php echo htmlspecialchars($image['image_path']); ?>" 
                                 alt="Vehicle Image" class="img-fluid rounded" style="height: 100px; object-fit: cover; width: 100%;">
                        <?php else: ?>
                        <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" 
                             alt="Vehicle Image" class="img-fluid rounded" style="height: 100px; object-fit: cover; width: 100%;">
                        <?php endif; ?>
                        <form method="POST" class="position-absolute top-0 end-0 m-1">
                            <input type="hidden" name="image_id" value="<?php echo $image['id']; ?>">
                            <button type="submit" name="delete_image" class="btn btn-danger btn-sm" 
                                    onclick="return confirm('Delete this image?')">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?> 