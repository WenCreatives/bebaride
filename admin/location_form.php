<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Location Form';
$location = null;
$is_edit = false;

// Check if editing existing location
if (isset($_GET['id'])) {
    $is_edit = true;
    $stmt = $pdo->prepare("SELECT * FROM locations WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $location = $stmt->fetch();
    
    if (!$location) {
        header('Location: locations.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $address = $_POST['address'];
    $map_url = $_POST['map_url'];
    
    if ($is_edit) {
        // Update existing location
        $stmt = $pdo->prepare("UPDATE locations SET name = ?, address = ?, map_url = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$name, $address, $map_url, $location['id']]);
    } else {
        // Insert new location
        $stmt = $pdo->prepare("INSERT INTO locations (name, address, map_url) VALUES (?, ?, ?)");
        $stmt->execute([$name, $address, $map_url]);
    }
    
    header('Location: locations.php');
    exit();
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><?php echo $is_edit ? 'Edit Location' : 'Add New Location'; ?></h4>
    <a href="locations.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Locations
    </a>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="stats-card p-4">
            <form method="POST">
                <div class="mb-3">
                    <label for="name" class="form-label">Location Name</label>
                    <input type="text" class="form-control" id="name" name="name" 
                           value="<?php echo htmlspecialchars($location['name'] ?? ''); ?>" 
                           placeholder="e.g., Nairobi CBD Office" required>
                </div>
                
                <div class="mb-3">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3" 
                              placeholder="Enter full address..." required><?php echo htmlspecialchars($location['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="map_url" class="form-label">OpenStreetMap URL</label>
                    <input type="url" class="form-control" id="map_url" name="map_url" 
                           value="<?php echo htmlspecialchars($location['map_url'] ?? ''); ?>" 
                           placeholder="https://www.openstreetmap.org/...">
                    <div class="form-text">
                        <i class="fas fa-info-circle me-1"></i>
                        Get the URL from OpenStreetMap by searching for the location and copying the URL, or use the address search below.
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>
                    <?php echo $is_edit ? 'Update Location' : 'Add Location'; ?>
                </button>
            </form>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="stats-card p-4">
            <h5>Map Preview & Address Search</h5>
            
            <div class="mb-3">
                <label for="searchAddress" class="form-label">Search Address</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="searchAddress" placeholder="Enter address to search...">
                    <button class="btn btn-outline-secondary" type="button" onclick="searchAddress()">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </div>
            
            <div id="mapContainer" style="height: 300px; background: #f8f9fa; border: 2px dashed #dee2e6; display: flex; align-items: center; justify-content: center; border-radius: 8px;">
                <div class="text-center text-muted">
                    <i class="fas fa-map-marked-alt fa-3x mb-2"></i>
                    <p>Map will appear here after address search</p>
                </div>
            </div>
            
            <div class="mt-3">
                <button type="button" class="btn btn-success btn-sm" onclick="useCurrentMap()" id="useMapBtn" disabled>
                    <i class="fas fa-check me-2"></i>Use This Map
                </button>
                <button type="button" class="btn btn-outline-info btn-sm" onclick="clearMap()">
                    <i class="fas fa-times me-2"></i>Clear Map
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentMapUrl = '';

function searchAddress() {
    const address = document.getElementById('searchAddress').value;
    if (!address) return;
    
    // Create OpenStreetMap embed URL
    const encodedAddress = encodeURIComponent(address);
    const mapUrl = `https://www.openstreetmap.org/search?query=${encodedAddress}`;
    
    // Update map container with OpenStreetMap
    document.getElementById('mapContainer').innerHTML = 
        `<iframe src="https://www.openstreetmap.org/export/embed.html?bbox=36.7,-1.4,36.9,-1.2&layer=mapnik&marker=${encodedAddress}" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"></iframe>`;
    
    // Store the URL for use
    currentMapUrl = mapUrl;
    
    // Enable use button
    document.getElementById('useMapBtn').disabled = false;
    
    // Auto-fill address field if empty
    if (!document.getElementById('address').value) {
        document.getElementById('address').value = address;
    }
}

function useCurrentMap() {
    if (currentMapUrl) {
        document.getElementById('map_url').value = currentMapUrl;
        alert('Map URL has been added to the form!');
    }
}

function clearMap() {
    document.getElementById('mapContainer').innerHTML = `
        <div class="text-center text-muted">
            <i class="fas fa-map-marked-alt fa-3x mb-2"></i>
            <p>Map will appear here after address search</p>
        </div>
    `;
    document.getElementById('useMapBtn').disabled = true;
    currentMapUrl = '';
}

// If editing and has map URL, show preview
<?php if ($is_edit && $location['map_url']): ?>
document.addEventListener('DOMContentLoaded', function() {
    const mapUrl = '<?php echo htmlspecialchars($location['map_url']); ?>';
    const embedUrl = mapUrl.replace('maps?q=', 'maps?q=').replace('&output=embed', '') + '&output=embed';
    
    document.getElementById('mapContainer').innerHTML = 
        `<iframe src="${embedUrl}" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>`;
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?> 