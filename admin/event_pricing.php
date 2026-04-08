<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Event Pricing Management';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_event'])) {
        $event_name = $_POST['event_name'];
        $event_type = $_POST['event_type'];
        $multiplier = floatval($_POST['multiplier']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $description = $_POST['description'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $pdo->prepare("INSERT INTO taxi_event_pricing 
                               (event_name, event_type, multiplier, start_date, end_date, start_time, end_time, description, is_active) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$event_name, $event_type, $multiplier, $start_date, $end_date, $start_time, $end_time, $description, $is_active]);
        
        $success = "Event pricing rule added successfully!";
    } elseif (isset($_POST['update_event'])) {
        $id = $_POST['event_id'];
        $event_name = $_POST['event_name'];
        $event_type = $_POST['event_type'];
        $multiplier = floatval($_POST['multiplier']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $description = $_POST['description'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE taxi_event_pricing SET 
                               event_name = ?, event_type = ?, multiplier = ?, start_date = ?, end_date = ?, 
                               start_time = ?, end_time = ?, description = ?, is_active = ?, updated_at = NOW() 
                               WHERE id = ?");
        $stmt->execute([$event_name, $event_type, $multiplier, $start_date, $end_date, $start_time, $end_time, $description, $is_active, $id]);
        
        $success = "Event pricing rule updated successfully!";
    } elseif (isset($_POST['delete_event'])) {
        $id = $_POST['event_id'];
        $stmt = $pdo->prepare("DELETE FROM taxi_event_pricing WHERE id = ?");
        $stmt->execute([$id]);
        
        $success = "Event pricing rule deleted successfully!";
    }
}

// Get all event pricing rules
$stmt = $pdo->query("SELECT * FROM taxi_event_pricing ORDER BY start_date DESC, event_name");
$event_rules = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Event Pricing Management</h4>
    <div>
        <a href="taxi_settings.php" class="btn btn-secondary me-2">
            <i class="fas fa-arrow-left me-2"></i>Back to Taxi Settings
        </a>
        <a href="surge_pricing.php" class="btn btn-warning me-2">
            <i class="fas fa-bolt me-2"></i>Surge Pricing
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEventModal">
            <i class="fas fa-plus me-2"></i>Add Event Rule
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
                <h5>Event Pricing Rules</h5>
                <small class="text-muted">Dynamic pricing based on events, holidays, and weather</small>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Event Name</th>
                            <th>Type</th>
                            <th>Multiplier</th>
                            <th>Date Range</th>
                            <th>Time Range</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($event_rules as $rule): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($rule['event_name']); ?></strong>
                                <?php if ($rule['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($rule['description']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $rule['event_type'] === 'holiday' ? 'danger' : 
                                        ($rule['event_type'] === 'weather' ? 'info' : 
                                        ($rule['event_type'] === 'concert' ? 'warning' : 'secondary')); 
                                ?>">
                                    <?php echo ucfirst($rule['event_type']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $rule['multiplier'] >= 1.5 ? 'danger' : ($rule['multiplier'] >= 1.2 ? 'warning' : 'info'); ?>">
                                    <?php echo $rule['multiplier']; ?>x
                                </span>
                                <br><small class="text-muted"><?php echo round(($rule['multiplier'] - 1) * 100); ?>% increase</small>
                            </td>
                            <td>
                                <?php echo date('M j', strtotime($rule['start_date'])); ?> - 
                                <?php echo date('M j', strtotime($rule['end_date'])); ?>
                                <br><small class="text-muted"><?php echo date('Y', strtotime($rule['start_date'])); ?></small>
                            </td>
                            <td>
                                <?php if ($rule['start_time'] !== '00:00:00' || $rule['end_time'] !== '23:59:59'): ?>
                                    <?php echo date('H:i', strtotime($rule['start_time'])); ?> - 
                                    <?php echo date('H:i', strtotime($rule['end_time'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">All day</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $rule['is_active'] ? 'success' : 'secondary'; ?>">
                                    <?php echo $rule['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        onclick="editEventRule(<?php echo htmlspecialchars(json_encode($rule)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this event rule?')">
                                    <input type="hidden" name="event_id" value="<?php echo $rule['id']; ?>">
                                    <button type="submit" name="delete_event" class="btn btn-sm btn-outline-danger">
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

<!-- Add Event Modal -->
<div class="modal fade" id="addEventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Event Pricing Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Event Name</label>
                        <input type="text" name="event_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Event Type</label>
                        <select name="event_type" class="form-select" required>
                            <option value="holiday">Holiday</option>
                            <option value="weather">Weather</option>
                            <option value="concert">Concert</option>
                            <option value="sports">Sports</option>
                            <option value="conference">Conference</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Multiplier</label>
                        <input type="number" name="multiplier" class="form-control" step="0.1" min="1.0" max="5.0" value="1.2" required>
                        <small class="text-muted">1.0 = normal price, 1.5 = 50% increase, 2.0 = double price</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" class="form-control" value="00:00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" class="form-control" value="23:59">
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
                    <button type="submit" name="add_event" class="btn btn-primary">Add Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Event Modal -->
<div class="modal fade" id="editEventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Event Pricing Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <input type="hidden" name="event_id" id="edit_event_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Event Name</label>
                        <input type="text" name="event_name" id="edit_event_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Event Type</label>
                        <select name="event_type" id="edit_event_type" class="form-select" required>
                            <option value="holiday">Holiday</option>
                            <option value="weather">Weather</option>
                            <option value="concert">Concert</option>
                            <option value="sports">Sports</option>
                            <option value="conference">Conference</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Multiplier</label>
                        <input type="number" name="multiplier" id="edit_multiplier" class="form-control" step="0.1" min="1.0" max="5.0" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" id="edit_start_date" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" id="edit_end_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" id="edit_start_time" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" id="edit_end_time" class="form-control">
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
                    <button type="submit" name="update_event" class="btn btn-primary">Update Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editEventRule(rule) {
    document.getElementById('edit_event_id').value = rule.id;
    document.getElementById('edit_event_name').value = rule.event_name;
    document.getElementById('edit_event_type').value = rule.event_type;
    document.getElementById('edit_multiplier').value = rule.multiplier;
    document.getElementById('edit_start_date').value = rule.start_date;
    document.getElementById('edit_end_date').value = rule.end_date;
    document.getElementById('edit_start_time').value = rule.start_time;
    document.getElementById('edit_end_time').value = rule.end_time;
    document.getElementById('edit_description').value = rule.description;
    document.getElementById('edit_is_active').checked = rule.is_active == 1;
    
    new bootstrap.Modal(document.getElementById('editEventModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
