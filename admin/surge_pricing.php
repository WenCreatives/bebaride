<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Surge Pricing Management';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_surge'])) {
        $name = $_POST['name'];
        $multiplier = floatval($_POST['multiplier']);
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $days_of_week = implode(',', $_POST['days_of_week'] ?? []);
        $description = $_POST['description'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO taxi_surge_pricing 
                               (name, multiplier, start_time, end_time, days_of_week, description, is_active) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $multiplier, $start_time, $end_time, $days_of_week, $description, $is_active]);
        
        $success = "Surge pricing rule added successfully!";
    } elseif (isset($_POST['update_surge'])) {
        $id = $_POST['surge_id'];
        $name = $_POST['name'];
        $multiplier = floatval($_POST['multiplier']);
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $days_of_week = implode(',', $_POST['days_of_week'] ?? []);
        $description = $_POST['description'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE taxi_surge_pricing SET 
                               name = ?, multiplier = ?, start_time = ?, end_time = ?, 
                               days_of_week = ?, description = ?, is_active = ?, updated_at = NOW() 
                               WHERE id = ?");
        $stmt->execute([$name, $multiplier, $start_time, $end_time, $days_of_week, $description, $is_active, $id]);
        
        $success = "Surge pricing rule updated successfully!";
    } elseif (isset($_POST['delete_surge'])) {
        $id = $_POST['surge_id'];
        $stmt = $pdo->prepare("DELETE FROM taxi_surge_pricing WHERE id = ?");
        $stmt->execute([$id]);
        
        $success = "Surge pricing rule deleted successfully!";
    }
}

// Get all surge pricing rules
$stmt = $pdo->query("SELECT * FROM taxi_surge_pricing ORDER BY multiplier DESC, name");
$surge_rules = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Surge Pricing Management</h4>
    <div>
        <a href="taxi_settings.php" class="btn btn-secondary me-2">
            <i class="fas fa-arrow-left me-2"></i>Back to Taxi Settings
        </a>
        <a href="taxi_category_pricing.php" class="btn btn-info me-2">
            <i class="fas fa-tags me-2"></i>Category Pricing
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSurgeModal">
            <i class="fas fa-plus me-2"></i>Add Surge Rule
        </button>
    </div>
</div>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-12">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5>Surge Pricing Rules</h5>
                <small class="text-muted">Dynamic pricing based on time and demand</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Rule Name</th>
                            <th>Multiplier</th>
                            <th>Time Range</th>
                            <th>Days</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($surge_rules as $rule): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($rule['name']); ?></strong>
                                <?php if ($rule['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($rule['description']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $rule['multiplier'] >= 1.5 ? 'danger' : ($rule['multiplier'] >= 1.2 ? 'warning' : 'info'); ?>">
                                    <?php echo $rule['multiplier']; ?>x
                                </span>
                                <br><small class="text-muted"><?php echo round(($rule['multiplier'] - 1) * 100); ?>% increase</small>
                            </td>
                            <td>
                                <?php echo date('H:i', strtotime($rule['start_time'])); ?> - 
                                <?php echo date('H:i', strtotime($rule['end_time'])); ?>
                            </td>
                            <td>
                                <?php 
                                $days = explode(',', $rule['days_of_week']);
                                $dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                                $displayDays = [];
                                foreach ($days as $day) {
                                    $displayDays[] = $dayNames[$day - 1];
                                }
                                echo implode(', ', $displayDays);
                                ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $rule['is_active'] ? 'success' : 'secondary'; ?>">
                                    <?php echo $rule['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        onclick="editSurgeRule(<?php echo htmlspecialchars(json_encode($rule)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this surge rule?')">
                                    <input type="hidden" name="surge_id" value="<?php echo $rule['id']; ?>">
                                    <button type="submit" name="delete_surge" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Surge Modal -->
<div class="modal fade" id="addSurgeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Surge Pricing Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Rule Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Multiplier</label>
                        <input type="number" name="multiplier" class="form-control" step="0.1" min="1.0" max="5.0" value="1.2" required>
                        <small class="text-muted">1.0 = normal price, 1.5 = 50% increase, 2.0 = double price</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Days of Week</label>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="1" class="form-check-input" checked>
                            <label class="form-check-label">Monday</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="2" class="form-check-input" checked>
                            <label class="form-check-label">Tuesday</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="3" class="form-check-input" checked>
                            <label class="form-check-label">Wednesday</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="4" class="form-check-input" checked>
                            <label class="form-check-label">Thursday</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="5" class="form-check-input" checked>
                            <label class="form-check-label">Friday</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="6" class="form-check-input">
                            <label class="form-check-label">Saturday</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="days_of_week[]" value="7" class="form-check-input">
                            <label class="form-check-label">Sunday</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_active" class="form-check-input" checked>
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_surge" class="btn btn-primary">Add Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Surge Modal -->
<div class="modal fade" id="editSurgeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Surge Pricing Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="surge_id" id="edit_surge_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Rule Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Multiplier</label>
                        <input type="number" name="multiplier" id="edit_multiplier" class="form-control" step="0.1" min="1.0" max="5.0" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" id="edit_start_time" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" id="edit_end_time" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Days of Week</label>
                        <div id="edit_days_container">
                            <!-- Days will be populated by JavaScript -->
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_active" id="edit_is_active" class="form-check-input">
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_surge" class="btn btn-primary">Update Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editSurgeRule(rule) {
    document.getElementById('edit_surge_id').value = rule.id;
    document.getElementById('edit_name').value = rule.name;
    document.getElementById('edit_multiplier').value = rule.multiplier;
    document.getElementById('edit_start_time').value = rule.start_time;
    document.getElementById('edit_end_time').value = rule.end_time;
    document.getElementById('edit_description').value = rule.description;
    document.getElementById('edit_is_active').checked = rule.is_active == 1;
    
    // Populate days
    const daysContainer = document.getElementById('edit_days_container');
    const selectedDays = rule.days_of_week.split(',').map(d => parseInt(d));
    const dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    
    daysContainer.innerHTML = '';
    for (let i = 1; i <= 7; i++) {
        const checked = selectedDays.includes(i) ? 'checked' : '';
        daysContainer.innerHTML += `
            <div class="form-check">
                <input type="checkbox" name="days_of_week[]" value="${i}" class="form-check-input" ${checked}>
                <label class="form-check-label">${dayNames[i-1]}</label>
            </div>
        `;
    }
    
    new bootstrap.Modal(document.getElementById('editSurgeModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
