<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Add-ons Management';

// Handle delete action
if (isset($_POST['delete_addon'])) {
    $addon_id = $_POST['addon_id'];
    
    // Check if addon is being used in any bookings
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM booking_addons WHERE addon_id = ?");
    $stmt->execute([$addon_id]);
    $usage_count = $stmt->fetchColumn();
    
    if ($usage_count > 0) {
        $error = "Cannot delete addon - it is being used in {$usage_count} booking(s).";
    } else {
        // Delete from vehicle_addons first
        $stmt = $pdo->prepare("DELETE FROM vehicle_addons WHERE addon_id = ?");
        $stmt->execute([$addon_id]);
        
        // Delete addon
        $stmt = $pdo->prepare("DELETE FROM addons WHERE id = ?");
        $stmt->execute([$addon_id]);
        
        $success = "Addon deleted successfully!";
    }
}

// Handle status toggle
if (isset($_POST['toggle_status'])) {
    $addon_id = $_POST['addon_id'];
    $new_status = $_POST['new_status'];
    
    $stmt = $pdo->prepare("UPDATE addons SET is_active = ? WHERE id = ?");
    $stmt->execute([$new_status, $addon_id]);
    
    $success = "Addon status updated successfully!";
}

// Get add-ons with usage statistics
$stmt = $pdo->query("SELECT a.*, 
                     (SELECT COUNT(*) FROM vehicle_addons WHERE addon_id = a.id) as vehicle_count,
                     (SELECT COUNT(*) FROM booking_addons WHERE addon_id = a.id) as booking_count
                     FROM addons a 
                     ORDER BY a.sort_order, a.name");
$addons = $stmt->fetchAll();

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
    <h4>Add-ons Management</h4>
                    <a href="vehicle_addons.php" class="btn btn-info me-2">
                    <i class="fas fa-link me-2"></i>Assign to Vehicles
                </a>
                <a href="addon_form.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Addon
                </a>
</div>

<div class="stats-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Icon</th>
                    <th>Addon Name</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Type</th>
                    <th>Usage</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($addons as $addon): ?>
                <tr>
                    <td>
                        <i class="<?php echo htmlspecialchars($addon['icon']); ?> fa-2x text-primary"></i>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($addon['name']); ?></strong>
                    </td>
                    <td>
                        <small class="text-muted"><?php echo htmlspecialchars(substr($addon['description'], 0, 50)) . (strlen($addon['description']) > 50 ? '...' : ''); ?></small>
                    </td>
                    <td>
                        <strong>KES <?php echo number_format($addon['price_per_day'], 2); ?></strong>
                        <small class="text-muted d-block">per <?php echo $addon['price_type'] === 'per_day' ? 'day' : 'rental'; ?></small>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $addon['price_type'] === 'per_day' ? 'info' : 'warning'; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $addon['price_type'])); ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex flex-column">
                            <small class="text-muted">Vehicles: <span class="badge bg-secondary"><?php echo $addon['vehicle_count']; ?></span></small>
                            <small class="text-muted">Bookings: <span class="badge bg-info"><?php echo $addon['booking_count']; ?></span></small>
                        </div>
                    </td>
                    <td>
                        <span class="badge bg-<?php echo $addon['is_active'] ? 'success' : 'warning'; ?>">
                            <?php echo $addon['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="addon_form.php?id=<?php echo $addon['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="addon_id" value="<?php echo $addon['id']; ?>">
                                <input type="hidden" name="new_status" value="<?php echo $addon['is_active'] ? '0' : '1'; ?>">
                                <button type="submit" name="toggle_status" class="btn btn-sm btn-outline-<?php echo $addon['is_active'] ? 'warning' : 'success'; ?>" 
                                        onclick="return confirm('Are you sure you want to <?php echo $addon['is_active'] ? 'deactivate' : 'activate'; ?> this addon?')">
                                    <i class="fas fa-<?php echo $addon['is_active'] ? 'pause' : 'play'; ?>"></i>
                                </button>
                            </form>
                            <?php if ($addon['booking_count'] == 0): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="addon_id" value="<?php echo $addon['id']; ?>">
                                <button type="submit" name="delete_addon" class="btn btn-sm btn-outline-danger" 
                                        onclick="return confirm('Are you sure you want to delete this addon?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Addon Statistics</h5>
            </div>
            <div class="card-body">
                <?php
                $total_addons = count($addons);
                $active_addons = count(array_filter($addons, function($a) { return $a['is_active']; }));
                $total_usage = array_sum(array_column($addons, 'booking_count'));
                ?>
                <div class="row text-center">
                    <div class="col-4">
                        <h3 class="text-primary"><?php echo $total_addons; ?></h3>
                        <small class="text-muted">Total Addons</small>
                    </div>
                    <div class="col-4">
                        <h3 class="text-success"><?php echo $active_addons; ?></h3>
                        <small class="text-muted">Active</small>
                    </div>
                    <div class="col-4">
                        <h3 class="text-info"><?php echo $total_usage; ?></h3>
                        <small class="text-muted">Total Usage</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <a href="addon_form.php" class="btn btn-primary btn-sm mb-2 w-100">
                    <i class="fas fa-plus me-2"></i>Create New Addon
                </a>
                <a href="vehicle_addons.php" class="btn btn-info btn-sm mb-2 w-100">
                    <i class="fas fa-link me-2"></i>Manage Vehicle Addons
                </a>
                <a href="vehicles.php" class="btn btn-secondary btn-sm w-100">
                    <i class="fas fa-car me-2"></i>Back to Vehicles
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 