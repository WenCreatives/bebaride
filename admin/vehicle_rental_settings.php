<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Vehicle Rental Settings';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_settings'])) {
        $vehicle_id = $_POST['vehicle_id'];
        $min_rental_hours = (int)$_POST['min_rental_hours'];
        $max_rental_hours = (int)$_POST['max_rental_hours'];
        $min_advance_booking_hours = (int)$_POST['min_advance_booking_hours'];
        $pickup_start_hour = (int)$_POST['pickup_start_hour'];
        $pickup_end_hour = (int)$_POST['pickup_end_hour'];
        $dropoff_start_hour = (int)$_POST['dropoff_start_hour'];
        $dropoff_end_hour = (int)$_POST['dropoff_end_hour'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validation
        $errors = [];
        if ($min_rental_hours < 1) $errors[] = "Minimum rental hours must be at least 1";
        if ($max_rental_hours < $min_rental_hours) $errors[] = "Maximum rental hours must be greater than minimum";
        if ($min_advance_booking_hours < 0) $errors[] = "Minimum advance booking hours cannot be negative";
        if ($pickup_start_hour < 0 || $pickup_start_hour > 23) $errors[] = "Pickup start hour must be between 0-23";
        if ($pickup_end_hour < 0 || $pickup_end_hour > 23) $errors[] = "Pickup end hour must be between 0-23";
        if ($dropoff_start_hour < 0 || $dropoff_start_hour > 23) $errors[] = "Dropoff start hour must be between 0-23";
        if ($dropoff_end_hour < 0 || $dropoff_end_hour > 23) $errors[] = "Dropoff end hour must be between 0-23";
        if ($pickup_start_hour >= $pickup_end_hour) $errors[] = "Pickup start hour must be before end hour";
        if ($dropoff_start_hour >= $dropoff_end_hour) $errors[] = "Dropoff start hour must be before end hour";
        
        if (empty($errors)) {
            try {
                // Check if settings exist for this vehicle
                $stmt = $pdo->prepare("SELECT id FROM vehicle_rental_settings WHERE vehicle_id = ?");
                $stmt->execute([$vehicle_id]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    // Update existing settings
                    $stmt = $pdo->prepare("UPDATE vehicle_rental_settings SET 
                        min_rental_hours = ?, max_rental_hours = ?, min_advance_booking_hours = ?,
                        pickup_start_hour = ?, pickup_end_hour = ?, dropoff_start_hour = ?, 
                        dropoff_end_hour = ?, is_active = ? WHERE vehicle_id = ?");
                    $stmt->execute([$min_rental_hours, $max_rental_hours, $min_advance_booking_hours,
                                  $pickup_start_hour, $pickup_end_hour, $dropoff_start_hour, 
                                  $dropoff_end_hour, $is_active, $vehicle_id]);
                } else {
                    // Insert new settings
                    $stmt = $pdo->prepare("INSERT INTO vehicle_rental_settings 
                        (vehicle_id, min_rental_hours, max_rental_hours, min_advance_booking_hours,
                         pickup_start_hour, pickup_end_hour, dropoff_start_hour, dropoff_end_hour, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$vehicle_id, $min_rental_hours, $max_rental_hours, $min_advance_booking_hours,
                                  $pickup_start_hour, $pickup_end_hour, $dropoff_start_hour, 
                                  $dropoff_end_hour, $is_active]);
                }
                
                $success = "Rental settings saved successfully!";
            } catch (Exception $e) {
                $error = "Error saving settings: " . $e->getMessage();
            }
        } else {
            $error = implode("<br>", $errors);
        }
    }
}

// Get vehicles with their rental settings
$stmt = $pdo->query("SELECT v.*, l.name as location_name, 
                     vrs.min_rental_hours, vrs.max_rental_hours, vrs.min_advance_booking_hours,
                     vrs.pickup_start_hour, vrs.pickup_end_hour, vrs.dropoff_start_hour, 
                     vrs.dropoff_end_hour, vrs.is_active, vrs.id as settings_id
                     FROM vehicles v 
                     LEFT JOIN locations l ON v.location_id = l.id 
                     LEFT JOIN vehicle_rental_settings vrs ON v.id = vrs.vehicle_id
                     ORDER BY v.make, v.model");
$vehicles = $stmt->fetchAll();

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
    <h4>Vehicle Rental Settings</h4>
    <a href="vehicles.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Vehicles
    </a>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Configure Rental Rules for Each Vehicle</h5>
                <small class="text-muted">Set specific rental rules that will be enforced during customer bookings</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Vehicle</th>
                                <th>Location</th>
                                <th>Min Rental (hrs)</th>
                                <th>Max Rental (hrs)</th>
                                <th>Advance Booking (hrs)</th>
                                <th>Pickup Hours</th>
                                <th>Dropoff Hours</th>
                                <th>Status</th>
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
                                <td><?php echo $vehicle['min_rental_hours'] ?? 'Not set'; ?></td>
                                <td><?php echo $vehicle['max_rental_hours'] ?? 'Not set'; ?></td>
                                <td><?php echo $vehicle['min_advance_booking_hours'] ?? 'Not set'; ?></td>
                                <td>
                                    <?php if ($vehicle['pickup_start_hour'] !== null): ?>
                                        <?php echo $vehicle['pickup_start_hour']; ?>:00 - <?php echo $vehicle['pickup_end_hour']; ?>:00
                                    <?php else: ?>
                                        Not set
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($vehicle['dropoff_start_hour'] !== null): ?>
                                        <?php echo $vehicle['dropoff_start_hour']; ?>:00 - <?php echo $vehicle['dropoff_end_hour']; ?>:00
                                    <?php else: ?>
                                        Not set
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($vehicle['settings_id']): ?>
                                        <span class="badge bg-<?php echo $vehicle['is_active'] ? 'success' : 'warning'; ?>">
                                            <?php echo $vehicle['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Not Configured</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary" 
                                            data-bs-toggle="modal" data-bs-target="#settingsModal<?php echo $vehicle['id']; ?>">
                                        <i class="fas fa-cog me-1"></i>Configure
                                    </button>
                                </td>
                            </tr>
                            
                            <!-- Settings Modal for each vehicle -->
                            <div class="modal fade" id="settingsModal<?php echo $vehicle['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['id']; ?>">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Rental Settings - <?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="min_rental_hours_<?php echo $vehicle['id']; ?>" class="form-label">Minimum Rental Duration (hours) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="min_rental_hours_<?php echo $vehicle['id']; ?>" 
                                                                   name="min_rental_hours" 
                                                                   value="<?php echo $vehicle['min_rental_hours'] ?? 1; ?>" 
                                                                   min="1" required>
                                                            <small class="text-muted">Shortest allowed rental period</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="max_rental_hours_<?php echo $vehicle['id']; ?>" class="form-label">Maximum Rental Duration (hours) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="max_rental_hours_<?php echo $vehicle['id']; ?>" 
                                                                   name="max_rental_hours" 
                                                                   value="<?php echo $vehicle['max_rental_hours'] ?? 168; ?>" 
                                                                   min="1" required>
                                                            <small class="text-muted">Longest allowed rental period (168 = 7 days)</small>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="min_advance_booking_hours_<?php echo $vehicle['id']; ?>" class="form-label">Minimum Advance Booking (hours) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="min_advance_booking_hours_<?php echo $vehicle['id']; ?>" 
                                                                   name="min_advance_booking_hours" 
                                                                   value="<?php echo $vehicle['min_advance_booking_hours'] ?? 1; ?>" 
                                                                   min="0" required>
                                                            <small class="text-muted">How far in advance customers must book</small>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Settings Status</label>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" 
                                                                       id="is_active_<?php echo $vehicle['id']; ?>" 
                                                                       name="is_active" 
                                                                       <?php echo ($vehicle['is_active'] ?? true) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="is_active_<?php echo $vehicle['id']; ?>">
                                                                    Active (enforce these rules)
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="pickup_start_hour_<?php echo $vehicle['id']; ?>" class="form-label">Pickup Start Hour (0-23) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="pickup_start_hour_<?php echo $vehicle['id']; ?>" 
                                                                   name="pickup_start_hour" 
                                                                   value="<?php echo $vehicle['pickup_start_hour'] ?? 8; ?>" 
                                                                   min="0" max="23" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="pickup_end_hour_<?php echo $vehicle['id']; ?>" class="form-label">Pickup End Hour (0-23) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="pickup_end_hour_<?php echo $vehicle['id']; ?>" 
                                                                   name="pickup_end_hour" 
                                                                   value="<?php echo $vehicle['pickup_end_hour'] ?? 18; ?>" 
                                                                   min="0" max="23" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="dropoff_start_hour_<?php echo $vehicle['id']; ?>" class="form-label">Dropoff Start Hour (0-23) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="dropoff_start_hour_<?php echo $vehicle['id']; ?>" 
                                                                   name="dropoff_start_hour" 
                                                                   value="<?php echo $vehicle['dropoff_start_hour'] ?? 8; ?>" 
                                                                   min="0" max="23" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="dropoff_end_hour_<?php echo $vehicle['id']; ?>" class="form-label">Dropoff End Hour (0-23) *</label>
                                                            <input type="number" class="form-control" 
                                                                   id="dropoff_end_hour_<?php echo $vehicle['id']; ?>" 
                                                                   name="dropoff_end_hour" 
                                                                   value="<?php echo $vehicle['dropoff_end_hour'] ?? 18; ?>" 
                                                                   min="0" max="23" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle me-2"></i>
                                                    <strong>How these settings work:</strong><br>
                                                    • Customers cannot book rentals shorter than the minimum duration<br>
                                                    • Customers cannot book rentals longer than the maximum duration<br>
                                                    • Customers must book at least the specified hours in advance<br>
                                                    • Pickup and dropoff times must fall within the allowed hours
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="save_settings" class="btn btn-primary">
                                                    <i class="fas fa-save me-2"></i>Save Settings
                                                </button>
                                            </div>
                                        </form>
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

<script>
// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const minRental = parseInt(form.querySelector('[name="min_rental_hours"]').value);
            const maxRental = parseInt(form.querySelector('[name="max_rental_hours"]').value);
            const pickupStart = parseInt(form.querySelector('[name="pickup_start_hour"]').value);
            const pickupEnd = parseInt(form.querySelector('[name="pickup_end_hour"]').value);
            const dropoffStart = parseInt(form.querySelector('[name="dropoff_start_hour"]').value);
            const dropoffEnd = parseInt(form.querySelector('[name="dropoff_end_hour"]').value);
            
            let errors = [];
            
            if (maxRental < minRental) {
                errors.push('Maximum rental hours must be greater than minimum rental hours');
            }
            if (pickupStart >= pickupEnd) {
                errors.push('Pickup start hour must be before end hour');
            }
            if (dropoffStart >= dropoffEnd) {
                errors.push('Dropoff start hour must be before end hour');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('Please fix the following errors:\n' + errors.join('\n'));
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?> 