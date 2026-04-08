<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Taxi Settings';

// Check if category pricing is set up
$stmt = $pdo->query("SELECT COUNT(*) as count FROM taxi_category_pricing WHERE is_active = 1");
$category_count = $stmt->fetch()['count'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $price_per_km = floatval($_POST['price_per_km']);
    $base_fare = floatval($_POST['base_fare']);
    $waiting_time_rate = floatval($_POST['waiting_time_rate']);
    
    // Update or insert settings
    $stmt = $pdo->prepare("INSERT INTO taxi_settings (price_per_km, base_fare, waiting_time_rate, updated_at) 
                           VALUES (?, ?, ?, NOW()) 
                           ON DUPLICATE KEY UPDATE 
                           price_per_km = VALUES(price_per_km),
                           base_fare = VALUES(base_fare),
                           waiting_time_rate = VALUES(waiting_time_rate),
                           updated_at = NOW()");
    $stmt->execute([$price_per_km, $base_fare, $waiting_time_rate]);
    
    $success = "Taxi settings updated successfully!";
}

// Get current settings
$stmt = $pdo->query("SELECT * FROM taxi_settings ORDER BY id DESC LIMIT 1");
$settings = $stmt->fetch();

include 'includes/header.php';
?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Taxi Settings</h4>
            <div>
                <a href="taxi_category_pricing.php" class="btn btn-primary me-2">
                    <i class="fas fa-tags me-2"></i>Category Pricing
                </a>
                <a href="surge_pricing.php" class="btn btn-warning me-2">
                    <i class="fas fa-bolt me-2"></i>Surge Pricing
                </a>
                <a href="event_pricing.php" class="btn btn-info me-2">
                    <i class="fas fa-calendar-alt me-2"></i>Event Pricing
                </a>
                <a href="pricing_analytics.php" class="btn btn-success">
                    <i class="fas fa-chart-line me-2"></i>Analytics
                </a>
            </div>
        </div>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($category_count > 0): ?>
<div class="alert alert-info alert-dismissible fade show" role="alert">
    <i class="fas fa-info-circle me-2"></i>
    <strong>Category Pricing Active:</strong> The taxi booking system is using individual category pricing. 
    These global settings are only used as a fallback if category pricing is disabled.
    <a href="taxi_category_pricing.php" class="alert-link">Manage category pricing</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php else: ?>
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <strong>Legacy Pricing Active:</strong> No category pricing found. The system is using these global settings with hardcoded multipliers.
    <a href="taxi_category_pricing.php" class="alert-link">Set up category pricing</a> for better control.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Taxi Pricing System Overview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="stats-card">
            <h5 class="mb-3">🚕 Taxi Pricing System Overview</h5>
            <div class="row">
                <div class="col-md-3">
                    <div class="text-center p-3 border rounded">
                        <i class="fas fa-tags fa-2x text-primary mb-2"></i>
                        <h6>Category Pricing</h6>
                        <small class="text-muted">Individual pricing for each vehicle type</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center p-3 border rounded">
                        <i class="fas fa-bolt fa-2x text-warning mb-2"></i>
                        <h6>Surge Pricing</h6>
                        <small class="text-muted">Time-based demand pricing</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center p-3 border rounded">
                        <i class="fas fa-calendar-alt fa-2x text-info mb-2"></i>
                        <h6>Event Pricing</h6>
                        <small class="text-muted">Holiday and special event pricing</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center p-3 border rounded">
                        <i class="fas fa-chart-line fa-2x text-success mb-2"></i>
                        <h6>Analytics</h6>
                        <small class="text-muted">Pricing trends and insights</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="stats-card">
            <form method="post">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Price per Kilometer (KES)</label>
                        <input type="number" name="price_per_km" class="form-control" step="0.01" min="0" 
                               value="<?php echo $settings['price_per_km'] ?? 50; ?>" required>
                        <small class="text-muted">This is the rate charged per kilometer of travel</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Base Fare (KES)</label>
                        <input type="number" name="base_fare" class="form-control" step="0.01" min="0" 
                               value="<?php echo $settings['base_fare'] ?? 100; ?>" required>
                        <small class="text-muted">Minimum fare charged for any trip</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Waiting Time Rate (KES/min)</label>
                        <input type="number" name="waiting_time_rate" class="form-control" step="0.01" min="0" 
                               value="<?php echo $settings['waiting_time_rate'] ?? 2; ?>" required>
                        <small class="text-muted">Rate charged per minute of waiting time</small>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="stats-card">
            <h5 class="mb-3">Current Settings</h5>
            <div class="list-group list-group-flush">
                <div class="list-group-item d-flex justify-content-between">
                    <span>Price per KM:</span>
                    <strong>KES <?php echo number_format($settings['price_per_km'] ?? 50, 2); ?></strong>
                </div>
                <div class="list-group-item d-flex justify-content-between">
                    <span>Base Fare:</span>
                    <strong>KES <?php echo number_format($settings['base_fare'] ?? 100, 2); ?></strong>
                </div>
                <div class="list-group-item d-flex justify-content-between">
                    <span>Waiting Rate:</span>
                    <strong>KES <?php echo number_format($settings['waiting_time_rate'] ?? 2, 2); ?>/min</strong>
                </div>
                <?php if ($settings): ?>
                <div class="list-group-item d-flex justify-content-between">
                    <span>Last Updated:</span>
                    <small><?php echo date('M j, Y H:i', strtotime($settings['updated_at'])); ?></small>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($category_count > 0): ?>
            <div class="mt-3 p-3 bg-light rounded">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    <strong><?php echo $category_count; ?> active categories</strong> are using individual pricing.
                </small>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 