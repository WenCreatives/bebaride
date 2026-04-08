<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Location Management';

// Handle delete action
if (isset($_POST['delete_location'])) {
    $location_id = $_POST['location_id'];
    
    // Check if location has vehicles
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM vehicles WHERE location_id = ?");
    $stmt->execute([$location_id]);
    $vehicle_count = $stmt->fetch()['count'];
    
    if ($vehicle_count > 0) {
        $error = "Cannot delete location with assigned vehicles. Please reassign vehicles first.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM locations WHERE id = ?");
        $stmt->execute([$location_id]);
        $success = "Location deleted successfully!";
    }
}

// Get locations
$stmt = $pdo->query("SELECT l.*, 
                     (SELECT COUNT(*) FROM vehicles WHERE location_id = l.id) as vehicle_count
                     FROM locations l 
                     ORDER BY l.created_at DESC");
$locations = $stmt->fetchAll();

include 'includes/header.php';
?>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Location Management</h4>
    <a href="location_form.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add New Location
    </a>
</div>

<div class="stats-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Location Name</th>
                    <th>Address</th>
                    <th>Vehicles</th>
                    <th>Map</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($locations as $location): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($location['name']); ?></strong>
                    </td>
                    <td>
                        <small class="text-muted"><?php echo htmlspecialchars($location['address']); ?></small>
                    </td>
                    <td>
                        <span class="badge bg-info"><?php echo $location['vehicle_count']; ?> vehicles</span>
                    </td>
                    <td>
                        <?php if ($location['map_url']): ?>
                            <a href="<?php echo htmlspecialchars($location['map_url']); ?>" 
                               target="_blank" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-map-marked-alt"></i> View Map
                            </a>
                        <?php else: ?>
                            <span class="text-muted">No map</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="location_form.php?id=<?php echo $location['id']; ?>" 
                               class="btn btn-sm btn-outline-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                    onclick="confirmDelete(<?php echo $location['id']; ?>, '<?php echo htmlspecialchars($location['name']); ?>', <?php echo $location['vehicle_count']; ?>)"
                                    title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="locationName"></strong>?</p>
                <div id="vehicleWarning" class="alert alert-warning" style="display: none;">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    This location has <span id="vehicleCount"></span> assigned vehicles. Please reassign them first.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="location_id" id="deleteLocationId">
                    <button type="submit" name="delete_location" class="btn btn-danger" id="deleteBtn">Delete Location</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(locationId, locationName, vehicleCount) {
    document.getElementById('deleteLocationId').value = locationId;
    document.getElementById('locationName').textContent = locationName;
    
    const vehicleWarning = document.getElementById('vehicleWarning');
    const deleteBtn = document.getElementById('deleteBtn');
    
    if (vehicleCount > 0) {
        document.getElementById('vehicleCount').textContent = vehicleCount;
        vehicleWarning.style.display = 'block';
        deleteBtn.disabled = true;
        deleteBtn.textContent = 'Cannot Delete';
    } else {
        vehicleWarning.style.display = 'none';
        deleteBtn.disabled = false;
        deleteBtn.textContent = 'Delete Location';
    }
    
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?> 