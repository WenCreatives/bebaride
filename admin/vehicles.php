<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Vehicle Management';

// Handle delete action
if (isset($_POST['delete_vehicle'])) {
    $vehicle_id = $_POST['vehicle_id'];
    
    // Delete vehicle images first
    $stmt = $pdo->prepare("DELETE FROM vehicle_images WHERE vehicle_id = ?");
    $stmt->execute([$vehicle_id]);
    
    // Delete vehicle
    $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
    $stmt->execute([$vehicle_id]);
    
    $success = "Vehicle deleted successfully!";
}

// Get vehicles with location info
$stmt = $pdo->query("SELECT v.*, l.name as location_name, 
                     (SELECT COUNT(*) FROM vehicle_images WHERE vehicle_id = v.id) as image_count
                     FROM vehicles v 
                     LEFT JOIN locations l ON v.location_id = l.id 
                     ORDER BY v.created_at DESC");
$vehicles = $stmt->fetchAll();

include 'includes/header.php';
?>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Vehicle Management</h4>
    <div>
        <a href="vehicle_rental_settings.php" class="btn btn-info me-2">
            <i class="fas fa-clock me-2"></i>Rental Settings
        </a>
        <a href="vehicle_form.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Add New Vehicle
        </a>
    </div>
</div>

<div class="stats-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Image</th>
                    <th>Vehicle</th>
                    <th>Location</th>
                    <th>Price/Day</th>
                    <th>Status</th>
                    <th>Images</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vehicles as $vehicle): ?>
                <tr>
                    <td>
                        <?php
                        // Get first image
                        $stmt = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ? LIMIT 1");
                        $stmt->execute([$vehicle['id']]);
                        $image = $stmt->fetch();
                        ?>
                        <?php if ($image): ?>
                            <?php if (strpos($image['image_path'], 'http') === 0): ?>
                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" 
                                     alt="Vehicle" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                            <?php else: ?>
                            <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" 
                                 alt="Vehicle" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="bg-light d-flex align-items-center justify-content-center" 
                                 style="width: 60px; height: 60px; border-radius: 8px;">
                                <i class="fas fa-car text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($vehicle['year']); ?> • <?php echo htmlspecialchars($vehicle['type']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($vehicle['location_name'] ?? 'No Location'); ?></td>
                    <td>KES <?php echo number_format($vehicle['price_per_day']); ?></td>
                    <td>
                        <span class="badge bg-<?php echo $vehicle['status'] === 'available' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($vehicle['status']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-info"><?php echo $vehicle['image_count']; ?> images</span>
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="vehicle_form.php?id=<?php echo $vehicle['id']; ?>" 
                               class="btn btn-sm btn-outline-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                    onclick="confirmDelete(<?php echo $vehicle['id']; ?>, '<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>')"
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
                <p>Are you sure you want to delete <strong id="vehicleName"></strong>?</p>
                <p class="text-muted">This action cannot be undone and will also delete all associated images.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="vehicle_id" id="deleteVehicleId">
                    <button type="submit" name="delete_vehicle" class="btn btn-danger">Delete Vehicle</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(vehicleId, vehicleName) {
    document.getElementById('deleteVehicleId').value = vehicleId;
    document.getElementById('vehicleName').textContent = vehicleName;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?> 