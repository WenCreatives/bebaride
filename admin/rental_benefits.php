<?php
require_once '../config/database.php';
require_once 'includes/auth_check.php';
require_once 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $icon = trim($_POST['icon']);
            $sort_order = (int)$_POST['sort_order'];
            
            if (!empty($name)) {
                $stmt = $pdo->prepare("INSERT INTO rental_benefits (name, description, icon, sort_order) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $description, $icon, $sort_order]);
                $success_message = "Rental benefit added successfully!";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = (int)$_POST['id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $icon = trim($_POST['icon']);
            $sort_order = (int)$_POST['sort_order'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (!empty($name)) {
                $stmt = $pdo->prepare("UPDATE rental_benefits SET name = ?, description = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$name, $description, $icon, $sort_order, $is_active, $id]);
                $success_message = "Rental benefit updated successfully!";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM rental_benefits WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = "Rental benefit deleted successfully!";
        }
    }
}

// Get all rental benefits
$stmt = $pdo->prepare("SELECT * FROM rental_benefits ORDER BY sort_order, name");
$stmt->execute();
$benefits = $stmt->fetchAll();
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Manage Rental Benefits</h3>
                    <button type="button" class="btn btn-primary float-right" data-toggle="modal" data-target="#addBenefitModal">
                        <i class="fas fa-plus"></i> Add New Benefit
                    </button>
                </div>
                <div class="card-body">
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
                    <?php endif; ?>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Icon</th>
                                    <th>Sort Order</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($benefits as $benefit): ?>
                                    <tr>
                                        <td><?= $benefit['id'] ?></td>
                                        <td><?= htmlspecialchars($benefit['name']) ?></td>
                                        <td><?= htmlspecialchars($benefit['description']) ?></td>
                                        <td><i class="<?= htmlspecialchars($benefit['icon']) ?>"></i> <?= htmlspecialchars($benefit['icon']) ?></td>
                                        <td><?= $benefit['sort_order'] ?></td>
                                        <td>
                                            <span class="badge badge-<?= $benefit['is_active'] ? 'success' : 'danger' ?>">
                                                <?= $benefit['is_active'] ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="editBenefit(<?= htmlspecialchars(json_encode($benefit)) ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this benefit?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $benefit['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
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
    </div>
</div>

<!-- Add Benefit Modal -->
<div class="modal fade" id="addBenefitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Rental Benefit</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label for="name">Benefit Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="icon">Icon Class</label>
                        <input type="text" class="form-control" id="icon" name="icon" value="fas fa-check-circle" placeholder="fas fa-check-circle">
                        <small class="form-text text-muted">FontAwesome icon class (e.g., fas fa-check-circle)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Benefit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Benefit Modal -->
<div class="modal fade" id="editBenefitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Rental Benefit</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-group">
                        <label for="edit_name">Benefit Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_icon">Icon Class</label>
                        <input type="text" class="form-control" id="edit_icon" name="icon" placeholder="fas fa-check-circle">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sort_order">Sort Order</label>
                        <input type="number" class="form-control" id="edit_sort_order" name="sort_order">
                    </div>
                    
                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="edit_is_active" name="is_active">
                            <label class="custom-control-label" for="edit_is_active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Benefit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editBenefit(benefit) {
    document.getElementById('edit_id').value = benefit.id;
    document.getElementById('edit_name').value = benefit.name;
    document.getElementById('edit_description').value = benefit.description;
    document.getElementById('edit_icon').value = benefit.icon;
    document.getElementById('edit_sort_order').value = benefit.sort_order;
    document.getElementById('edit_is_active').checked = benefit.is_active == 1;
    
    $('#editBenefitModal').modal('show');
}
</script>

<?php require_once 'includes/footer.php'; ?> 