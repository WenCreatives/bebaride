<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/taxi_pricing_calculator.php';

$page_title = 'Pricing Analytics';

// Initialize pricing calculator
$pricingCalculator = new TaxiPricingCalculator($pdo);

// Get analytics data
$analytics = $pricingCalculator->getPricingAnalytics(30); // Last 30 days
$currentSurge = $pricingCalculator->getCurrentSurgeStatus();
$currentEvents = $pricingCalculator->getCurrentEventStatus();

// Get recent pricing logs
$stmt = $pdo->query("SELECT * FROM taxi_pricing_log ORDER BY created_at DESC LIMIT 20");
$recentLogs = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Pricing Analytics</h4>
    <div>
        <a href="taxi_settings.php" class="btn btn-secondary me-2">
            <i class="fas fa-arrow-left me-2"></i>Back to Taxi Settings
        </a>
        <a href="surge_pricing.php" class="btn btn-warning me-2">
            <i class="fas fa-bolt me-2"></i>Surge Pricing
        </a>
        <a href="event_pricing.php" class="btn btn-info me-2">
            <i class="fas fa-calendar-alt me-2"></i>Event Pricing
        </a>
    </div>
</div>

<!-- Current Status Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-primary mb-1"><?php echo count($currentSurge); ?></h3>
                    <p class="text-muted mb-0">Active Surge Rules</p>
                </div>
                <div class="text-primary">
                    <i class="fas fa-bolt fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-warning mb-1"><?php echo count($currentEvents); ?></h3>
                    <p class="text-muted mb-0">Active Events</p>
                </div>
                <div class="text-warning">
                    <i class="fas fa-calendar-alt fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-success mb-1"><?php echo count($recentLogs); ?></h3>
                    <p class="text-muted mb-0">Recent Calculations</p>
                </div>
                <div class="text-success">
                    <i class="fas fa-chart-line fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Current Active Rules -->
<?php if (!empty($currentSurge) || !empty($currentEvents)): ?>
<div class="row mb-4">
    <?php if (!empty($currentSurge)): ?>
    <div class="col-md-6">
        <div class="stats-card">
            <h5 class="mb-3">Current Surge Pricing</h5>
            <?php foreach ($currentSurge as $surge): ?>
            <div class="alert alert-info mb-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?php echo htmlspecialchars($surge['name']); ?></strong>
                        <br><small><?php echo htmlspecialchars($surge['description']); ?></small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-warning"><?php echo $surge['multiplier']; ?>x</span>
                        <br><small><?php echo round(($surge['multiplier'] - 1) * 100); ?>% increase</small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($currentEvents)): ?>
    <div class="col-md-6">
        <div class="stats-card">
            <h5 class="mb-3">Current Event Pricing</h5>
            <?php foreach ($currentEvents as $event): ?>
            <div class="alert alert-warning mb-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?php echo htmlspecialchars($event['event_name']); ?></strong>
                        <br><small><?php echo ucfirst($event['event_type']); ?> - <?php echo htmlspecialchars($event['description']); ?></small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-danger"><?php echo $event['multiplier']; ?>x</span>
                        <br><small><?php echo round(($event['multiplier'] - 1) * 100); ?>% increase</small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Analytics by Category -->
<div class="row">
    <div class="col-12">
        <div class="stats-card">
            <h5 class="mb-3">Pricing Analytics by Category (Last 30 Days)</h5>
            
            <?php if (!empty($analytics)): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th>Total Bookings</th>
                            <th>Avg Fare</th>
                            <th>Avg Multiplier</th>
                            <th>Avg Surge</th>
                            <th>Avg Event</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analytics as $category): ?>
                        <tr>
                            <td>
                                <strong><?php echo ucfirst($category['category_name']); ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo $category['total_bookings']; ?></span>
                            </td>
                            <td>
                                <strong>KES <?php echo number_format($category['avg_fare'], 2); ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $category['avg_multiplier'] >= 1.3 ? 'danger' : ($category['avg_multiplier'] >= 1.1 ? 'warning' : 'info'); ?>">
                                    <?php echo number_format($category['avg_multiplier'], 2); ?>x
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo number_format($category['avg_surge'], 2); ?>x
                                </small>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo number_format($category['avg_event'], 2); ?>x
                                </small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No pricing analytics data available yet. Analytics will appear after bookings are made with the new pricing system.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Pricing Calculations -->
<div class="row mt-4">
    <div class="col-12">
        <div class="stats-card">
            <h5 class="mb-3">Recent Pricing Calculations</h5>
            
            <?php if (!empty($recentLogs)): ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Date/Time</th>
                            <th>Category</th>
                            <th>Distance</th>
                            <th>Travel Time</th>
                            <th>Base Calculation</th>
                            <th>Final Multiplier</th>
                            <th>Final Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td>
                                <small><?php echo date('M j, H:i', strtotime($log['created_at'])); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo ucfirst($log['category_name']); ?></span>
                            </td>
                            <td>
                                <small><?php echo $log['distance_km']; ?> km</small>
                            </td>
                            <td>
                                <small><?php echo $log['travel_time_minutes']; ?> min</small>
                            </td>
                            <td>
                                <small>KES <?php echo number_format($log['base_calculation'], 2); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $log['final_multiplier'] >= 1.3 ? 'danger' : ($log['final_multiplier'] >= 1.1 ? 'warning' : 'info'); ?>">
                                    <?php echo number_format($log['final_multiplier'], 2); ?>x
                                </span>
                            </td>
                            <td>
                                <strong>KES <?php echo number_format($log['final_amount'], 2); ?></strong>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No recent pricing calculations found. This will populate as customers use the taxi booking system.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Pricing Formula Display -->
<div class="row mt-4">
    <div class="col-12">
        <div class="stats-card">
            <h5 class="mb-3">Current Pricing Formula</h5>
            <div class="alert alert-success">
                <h6><i class="fas fa-calculator me-2"></i>Uber-Style Pricing Formula</h6>
                <code class="d-block mt-2">
                    Total Fare = (Base Fare + Distance × Price/KM + Travel Time × Price/Minute) × Surge Multiplier × Event Multiplier
                </code>
                <div class="mt-3">
                    <small class="text-muted">
                        <strong>Components:</strong><br>
                        • <strong>Base Fare:</strong> Minimum charge for any trip<br>
                        • <strong>Distance Component:</strong> Price per kilometer × total distance<br>
                        • <strong>Time Component:</strong> Price per minute × travel time<br>
                        • <strong>Surge Multiplier:</strong> Time-based demand pricing (1.0x - 3.0x)<br>
                        • <strong>Event Multiplier:</strong> Event/holiday pricing (1.0x - 3.0x)
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
