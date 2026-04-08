<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Vehicle Add-ons Management';

// Handle addon assignment/removal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_addon'])) {
        $vehicle_id = $_POST['vehicle_id'];
        $addon_id = $_POST['addon_id'];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO vehicle_addons (vehicle_id, addon_id) VALUES (?, ?)");
            $stmt->execute([$vehicle_id, $addon_id]);
            $success = "Addon assigned to vehicle successfully!";
        } catch (Exception $e) {
            $error = "Error assigning addon: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['remove_addon'])) {
        $vehicle_id = $_POST['vehicle_id'];
        $addon_id = $_POST['addon_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM vehicle_addons WHERE vehicle_id = ? AND addon_id = ?");
            $stmt->execute([$vehicle_id, $addon_id]);
            $success = "Addon removed from vehicle successfully!";
        } catch (Exception $e) {
            $error = "Error removing addon: " . $e->getMessage();
        }
    }
}

// Get vehicles with their assigned add-ons
$stmt = $pdo->query("SELECT v.*, l.name as location_name,
                     (SELECT COUNT(*) FROM vehicle_addons WHERE vehicle_id = v.id) as addon_count
                     FROM vehicles v 
                     LEFT JOIN locations l ON v.location_id = l.id 
                     ORDER BY v.make, v.model");
$vehicles = $stmt->fetchAll();

// Get all available add-ons
$stmt = $pdo->query("SELECT * FROM addons WHERE is_active = 1 ORDER BY sort_order, name");
$available_addons = $stmt->fetchAll();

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
    <h4>Vehicle Add-ons Management</h4>
    <div>
        <a href="addons.php" class="btn btn-info me-2">
            <i class="fas fa-cog me-2"></i>Manage Add-ons
        </a>
        <a href="vehicles.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Vehicles
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Assign Add-ons to Vehicles</h5>
                <small class="text-muted">Select which add-ons are available for each vehicle</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Vehicle</th>
                                <th>Location</th>
                                <th>Current Add-ons</th>
                                <th>Available Add-ons</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehicles as $vehicle): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($vehicle['year']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($vehicle['location_name'] ?? 'No Location'); ?></td>
                                <td>
                                    <?php
                                    // Get assigned add-ons for this vehicle
                                    $stmt = $pdo->prepare("SELECT a.* FROM addons a 
                                                         INNER JOIN vehicle_addons va ON a.id = va.addon_id 
                                                         WHERE va.vehicle_id = ? AND a.is_active = 1 
                                                         ORDER BY a.sort_order, a.name");
                                    $stmt->execute([$vehicle['id']]);
                                    $assigned_addons = $stmt->fetchAll();
                                    
                                    if (empty($assigned_addons)): ?>
                                        <span class="text-muted">No add-ons assigned</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($assigned_addons as $addon): ?>
                                                <span class="badge bg-primary">
                                                    <i class="<?php echo htmlspecialchars($addon['icon']); ?> me-1"></i>
                                                    <?php echo htmlspecialchars($addon['name']); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($available_addons as $addon): ?>
                                            <?php
                                            $is_assigned = false;
                                            foreach ($assigned_addons as $assigned) {
                                                if ($assigned['id'] == $addon['id']) {
                                                    $is_assigned = true;
                                                    break;
                                                }
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $is_assigned ? 'success' : 'secondary'; ?>">
                                                <i class="<?php echo htmlspecialchars($addon['icon']); ?> me-1"></i>
                                                <?php echo htmlspecialchars($addon['name']); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" data-bs-target="#addonModal<?php echo $vehicle['id']; ?>">
                                            <i class="fas fa-edit me-1"></i>Manage
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Addon Management Modal for each vehicle -->
                            <div class="modal fade" id="addonModal<?php echo $vehicle['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Manage Add-ons - <?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6>Assigned Add-ons</h6>
                                                    <?php if (empty($assigned_addons)): ?>
                                                        <p class="text-muted">No add-ons assigned to this vehicle.</p>
                                                    <?php else: ?>
                                                        <div class="list-group">
                                                            <?php foreach ($assigned_addons as $addon): ?>
                                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                    <div>
                                                                        <i class="<?php echo htmlspecialchars($addon['icon']); ?> me-2 text-primary"></i>
                                                                        <strong><?php echo htmlspecialchars($addon['name']); ?></strong>
                                                                        <br>
                                                                        <small class="text-muted">KES <?php echo number_format($addon['price_per_day'], 2); ?> per <?php echo $addon['price_type'] === 'per_day' ? 'day' : 'rental'; ?></small>
                                                                    </div>
                                                                    <form method="POST" style="display: inline;">
                                                                        <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['id']; ?>">
                                                                        <input type="hidden" name="addon_id" value="<?php echo $addon['id']; ?>">
                                                                        <button type="submit" name="remove_addon" class="btn btn-sm btn-outline-danger" 
                                                                                onclick="return confirm('Remove this addon from the vehicle?')">
                                                                            <i class="fas fa-times"></i>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6>Available Add-ons</h6>
                                                    <div class="list-group">
                                                        <?php foreach ($available_addons as $addon): ?>
                                                            <?php
                                                            $is_assigned = false;
                                                            foreach ($assigned_addons as $assigned) {
                                                                if ($assigned['id'] == $addon['id']) {
                                                                    $is_assigned = true;
                                                                    break;
                                                                }
                                                            }
                                                            ?>
                                                            <?php if (!$is_assigned): ?>
                                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                                    <div>
                                                                        <i class="<?php echo htmlspecialchars($addon['icon']); ?> me-2 text-primary"></i>
                                                                        <strong><?php echo htmlspecialchars($addon['name']); ?></strong>
                                                                        <br>
                                                                        <small class="text-muted">KES <?php echo number_format($addon['price_per_day'], 2); ?> per <?php echo $addon['price_type'] === 'per_day' ? 'day' : 'rental'; ?></small>
                                                                    </div>
                                                                    <form method="POST" style="display: inline;">
                                                                        <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['id']; ?>">
                                                                        <input type="hidden" name="addon_id" value="<?php echo $addon['id']; ?>">
                                                                        <button type="submit" name="assign_addon" class="btn btn-sm btn-outline-success">
                                                                            <i class="fas fa-plus"></i>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Stats</h5>
            </div>
            <div class="card-body">
                <?php
                $total_vehicles = count($vehicles);
                $vehicles_with_addons = count(array_filter($vehicles, function($v) { return $v['addon_count'] > 0; }));
                $total_addons = count($available_addons);
                ?>
                <div class="row text-center">
                    <div class="col-4">
                        <h3 class="text-primary"><?php echo $total_vehicles; ?></h3>
                        <small class="text-muted">Total Vehicles</small>
                    </div>
                    <div class="col-4">
                        <h3 class="text-success"><?php echo $vehicles_with_addons; ?></h3>
                        <small class="text-muted">With Add-ons</small>
                    </div>
                    <div class="col-4">
                        <h3 class="text-info"><?php echo $total_addons; ?></h3>
                        <small class="text-muted">Available Add-ons</small>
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
                <a href="addons.php" class="btn btn-primary btn-sm mb-2 w-100">
                    <i class="fas fa-plus me-2"></i>Create New Addon
                </a>
                <a href="vehicles.php" class="btn btn-secondary btn-sm w-100">
                    <i class="fas fa-car me-2"></i>Back to Vehicles
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 