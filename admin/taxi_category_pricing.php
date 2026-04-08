<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Taxi Category Pricing';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_category'])) {
        $category_id = $_POST['category_id'];
        $base_fare = floatval($_POST['base_fare']);
        $price_per_km = floatval($_POST['price_per_km']);
        $waiting_time_rate = floatval($_POST['waiting_time_rate']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE taxi_category_pricing SET 
                               base_fare = ?, price_per_km = ?, waiting_time_rate = ?, price_per_minute = ?, is_active = ?, updated_at = NOW() 
                               WHERE id = ?");
        $stmt->execute([$base_fare, $price_per_km, $waiting_time_rate, $waiting_time_rate, $is_active, $category_id]);
        
        $success = "Category pricing updated successfully!";
    }
}

// Get all taxi categories
$stmt = $pdo->query("SELECT * FROM taxi_category_pricing ORDER BY sort_order, display_name");
$categories = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Taxi Category Pricing</h4>
    <div>
        <a href="taxi_settings.php" class="btn btn-secondary me-2">
            <i class="fas fa-arrow-left me-2"></i>Back to Taxi Settings
        </a>
        <button type="button" class="btn btn-info" onclick="runPricingSQL()">
            <i class="fas fa-database me-2"></i>Setup Database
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
                <h5>Category Pricing Management</h5>
                <small class="text-muted">Each category can have its own pricing structure</small>
            </div>
            
            <?php if (empty($categories)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                No taxi categories found. Please run the database setup first.
            </div>
            <?php else: ?>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th>Base Fare (KES)</th>
                            <th>Price per KM (KES)</th>
                            <th>Time Rate (KES/min)</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="<?php echo htmlspecialchars($category['icon_class']); ?> me-2 text-primary"></i>
                                    <div>
                                        <strong><?php echo htmlspecialchars($category['display_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($category['category_name']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                    <input type="number" name="base_fare" class="form-control form-control-sm" 
                                           value="<?php echo $category['base_fare']; ?>" step="0.01" min="0" 
                                           style="width: 80px;" onchange="this.form.submit()">
                                    <input type="hidden" name="price_per_km" value="<?php echo $category['price_per_km']; ?>">
                                    <input type="hidden" name="waiting_time_rate" value="<?php echo $category['waiting_time_rate']; ?>">
                                    <input type="hidden" name="is_active" value="<?php echo $category['is_active']; ?>">
                                    <input type="hidden" name="update_category" value="1">
                                </form>
                            </td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                    <input type="hidden" name="base_fare" value="<?php echo $category['base_fare']; ?>">
                                    <input type="number" name="price_per_km" class="form-control form-control-sm" 
                                           value="<?php echo $category['price_per_km']; ?>" step="0.01" min="0" 
                                           style="width: 80px;" onchange="this.form.submit()">
                                    <input type="hidden" name="waiting_time_rate" value="<?php echo $category['waiting_time_rate']; ?>">
                                    <input type="hidden" name="is_active" value="<?php echo $category['is_active']; ?>">
                                    <input type="hidden" name="update_category" value="1">
                                </form>
                            </td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                    <input type="hidden" name="base_fare" value="<?php echo $category['base_fare']; ?>">
                                    <input type="hidden" name="price_per_km" value="<?php echo $category['price_per_km']; ?>">
                                    <input type="number" name="waiting_time_rate" class="form-control form-control-sm" 
                                           value="<?php echo $category['waiting_time_rate']; ?>" step="0.01" min="0" 
                                           style="width: 80px;" onchange="this.form.submit()">
                                    <input type="hidden" name="is_active" value="<?php echo $category['is_active']; ?>">
                                    <input type="hidden" name="update_category" value="1">
                                </form>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i><?php echo $category['passenger_capacity']; ?>
                                    <i class="fas fa-suitcase ms-2 me-1"></i><?php echo $category['luggage_capacity']; ?>
                                </small>
                            </td>
                            <td>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                    <input type="hidden" name="base_fare" value="<?php echo $category['base_fare']; ?>">
                                    <input type="hidden" name="price_per_km" value="<?php echo $category['price_per_km']; ?>">
                                    <input type="hidden" name="waiting_time_rate" value="<?php echo $category['waiting_time_rate']; ?>">
                                    <div class="form-check form-switch">
                                        <input type="checkbox" name="is_active" class="form-check-input" 
                                               value="1" <?php echo $category['is_active'] ? 'checked' : ''; ?> 
                                               onchange="this.form.submit()">
                                    </div>
                                    <input type="hidden" name="update_category" value="1">
                                </form>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        onclick="previewPricing('<?php echo $category['category_name']; ?>', <?php echo $category['base_fare']; ?>, <?php echo $category['price_per_km']; ?>)">
                                    <i class="fas fa-calculator"></i> Preview
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Pricing Preview Modal -->
<div class="modal fade" id="pricingPreviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pricing Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Distance (km)</label>
                    <input type="number" id="previewDistance" class="form-control" value="50" min="1" max="500">
                </div>
                <div id="pricingPreviewResults"></div>
            </div>
        </div>
    </div>
</div>

<script>
function previewPricing(categoryName, baseFare, pricePerKm) {
    const modal = new bootstrap.Modal(document.getElementById('pricingPreviewModal'));
    modal.show();
    
    document.getElementById('previewDistance').onchange = function() {
        updatePricingPreview(categoryName, baseFare, pricePerKm, this.value);
    };
    
    updatePricingPreview(categoryName, baseFare, pricePerKm, 50);
}

function updatePricingPreview(categoryName, baseFare, pricePerKm, distance) {
    const total = parseFloat(baseFare) + (parseFloat(pricePerKm) * parseFloat(distance));
    const resultsDiv = document.getElementById('pricingPreviewResults');
    
    resultsDiv.innerHTML = `
        <div class="alert alert-info">
            <h6>${categoryName.charAt(0).toUpperCase() + categoryName.slice(1)} Category</h6>
            <p class="mb-1"><strong>Base Fare:</strong> KES ${parseFloat(baseFare).toLocaleString()}</p>
            <p class="mb-1"><strong>Price per KM:</strong> KES ${parseFloat(pricePerKm).toLocaleString()}</p>
            <p class="mb-1"><strong>Distance:</strong> ${distance} km</p>
            <hr>
            <p class="mb-0"><strong>Total Fare:</strong> KES ${total.toLocaleString()}</p>
        </div>
    `;
}

function runPricingSQL() {
    if (confirm('This will create the taxi category pricing table and insert default data. Continue?')) {
        // You can implement AJAX call here to run the SQL
        alert('Please run the SQL file: create_taxi_category_pricing.sql in your database');
    }
}
</script>

<?php include 'includes/footer.php'; ?>
