<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Addon Form';
$addon = null;
$is_edit = false;

// Check if editing existing addon
if (isset($_GET['id'])) {
    $is_edit = true;
    $stmt = $pdo->prepare("SELECT * FROM addons WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $addon = $stmt->fetch();
    
    if (!$addon) {
        header('Location: addons.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price_per_day = $_POST['price_per_day'] ?? 0;
        $price_type = $_POST['price_type'] ?? 'per_day';
        $icon = $_POST['icon'] ?? 'fas fa-plus';
        $sort_order = $_POST['sort_order'] ?? 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validation
        if (empty($name)) {
            throw new Exception('Addon name is required');
        }
        
        if ($price_per_day < 0) {
            throw new Exception('Price cannot be negative');
        }
        
        if ($is_edit) {
            // Update existing addon
            $stmt = $pdo->prepare("UPDATE addons SET name = ?, description = ?, price_per_day = ?, 
                                   price_type = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price_per_day, $price_type, $icon, $sort_order, $is_active, $addon['id']]);
            $success = "Addon updated successfully!";
        } else {
            // Insert new addon
            $stmt = $pdo->prepare("INSERT INTO addons (name, description, price_per_day, price_type, icon, sort_order, is_active) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price_per_day, $price_type, $icon, $sort_order, $is_active]);
            $success = "Addon created successfully!";
        }
        
        // Redirect after successful save
        header('Location: addons.php');
        exit();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include 'includes/header.php';
?>

<?php if (isset($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><?php echo $is_edit ? 'Edit Addon' : 'Create New Addon'; ?></h4>
    <a href="addons.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Addons
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $is_edit ? 'Edit' : 'Create'; ?> Addon Details</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Addon Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($addon['name'] ?? ''); ?>" required>
                                <small class="text-muted">e.g., "Theft Protection", "GPS Navigation"</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="icon" class="form-label">Icon</label>
                                <input type="text" class="form-control" id="icon" name="icon" 
                                       value="<?php echo htmlspecialchars($addon['icon'] ?? 'fas fa-plus'); ?>">
                                <small class="text-muted">FontAwesome icon class (e.g., fas fa-shield-alt)</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($addon['description'] ?? ''); ?></textarea>
                        <small class="text-muted">Brief description of what this addon provides</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="price_per_day" class="form-label">Price *</label>
                                <div class="input-group">
                                    <span class="input-group-text">KES</span>
                                    <input type="number" class="form-control" id="price_per_day" name="price_per_day" 
                                           value="<?php echo $addon['price_per_day'] ?? 0; ?>" step="0.01" min="0" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="price_type" class="form-label">Price Type</label>
                                <select class="form-select" id="price_type" name="price_type">
                                    <option value="per_day" <?php echo ($addon['price_type'] ?? 'per_day') === 'per_day' ? 'selected' : ''; ?>>Per Day</option>
                                    <option value="per_rental" <?php echo ($addon['price_type'] ?? 'per_day') === 'per_rental' ? 'selected' : ''; ?>>Per Rental</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="sort_order" class="form-label">Sort Order</label>
                                <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                       value="<?php echo $addon['sort_order'] ?? 0; ?>" min="0">
                                <small class="text-muted">Lower numbers appear first</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($addon['is_active'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active (available for selection)
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="addons.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $is_edit ? 'Update' : 'Create'; ?> Addon
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Icon Preview</h5>
            </div>
            <div class="card-body text-center">
                <div id="icon-preview" class="mb-3">
                    <i class="<?php echo htmlspecialchars($addon['icon'] ?? 'fas fa-plus'); ?> fa-3x text-primary"></i>
                </div>
                <small class="text-muted">This is how the icon will appear to customers</small>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">Popular Icons</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-icon="fas fa-shield-alt">
                            <i class="fas fa-shield-alt"></i>
                        </button>
                    </div>
                    <div class="col-4 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-icon="fas fa-umbrella">
                            <i class="fas fa-umbrella"></i>
                        </button>
                    </div>
                    <div class="col-4 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-icon="fas fa-user-plus">
                            <i class="fas fa-user-plus"></i>
                        </button>
                    </div>
                    <div class="col-4 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-icon="fas fa-map-marked-alt">
                            <i class="fas fa-map-marked-alt"></i>
                        </button>
                    </div>
                    <div class="col-4 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-icon="fas fa-baby">
                            <i class="fas fa-baby"></i>
                        </button>
                    </div>
                    <div class="col-4 mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary icon-btn" data-icon="fas fa-tools">
                            <i class="fas fa-tools"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const iconInput = document.getElementById('icon');
    const iconPreview = document.getElementById('icon-preview');
    const iconButtons = document.querySelectorAll('.icon-btn');
    
    // Update preview when icon input changes
    iconInput.addEventListener('input', function() {
        iconPreview.innerHTML = `<i class="${this.value} fa-3x text-primary"></i>`;
    });
    
    // Set icon when clicking on icon buttons
    iconButtons.forEach(button => {
        button.addEventListener('click', function() {
            const icon = this.getAttribute('data-icon');
            iconInput.value = icon;
            iconPreview.innerHTML = `<i class="${icon} fa-3x text-primary"></i>`;
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?> 