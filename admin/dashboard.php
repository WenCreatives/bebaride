<?php
require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Dashboard';

// Get statistics
$stats = [];

// Total vehicles
$stmt = $pdo->query("SELECT COUNT(*) as total FROM vehicles");
$stats['vehicles'] = $stmt->fetch()['total'];

// Total locations
$stmt = $pdo->query("SELECT COUNT(*) as total FROM locations");
$stats['locations'] = $stmt->fetch()['total'];

// Total bookings
$stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
$stats['bookings'] = $stmt->fetch()['total'];

// Total revenue
$stmt = $pdo->query("SELECT SUM(total_amount) as total FROM bookings WHERE status = 'confirmed'");
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

// Recent bookings (car rentals)
$stmt = $pdo->query("SELECT b.id, b.customer_name, CONCAT(v.make, ' ', v.model) AS item, b.status, b.total_amount, b.created_at, 'Car' AS type
                     FROM bookings b 
                     JOIN vehicles v ON b.vehicle_id = v.id 
                     ORDER BY b.created_at DESC LIMIT 5");
$car_bookings = $stmt->fetchAll();

// Recent bookings (taxi)
$stmt = $pdo->query("SELECT id, customer_name, CONCAT(pickup_location, ' → ', dropoff_location) AS item, status, NULL AS total_amount, created_at, 'Taxi' AS type
                     FROM taxi_bookings 
                     ORDER BY created_at DESC LIMIT 5");
$taxi_bookings = $stmt->fetchAll();

// Merge and sort by created_at desc, limit 5
$all_bookings = array_merge($car_bookings, $taxi_bookings);
usort($all_bookings, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
$recent_bookings = array_slice($all_bookings, 0, 5);

// Booking status data for chart
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
$booking_status_data = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="stats-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-primary mb-1"><?php echo $stats['vehicles']; ?></h3>
                    <p class="text-muted mb-0">Total Vehicles</p>
                </div>
                <div class="text-primary">
                    <i class="fas fa-car fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="stats-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-success mb-1"><?php echo $stats['locations']; ?></h3>
                    <p class="text-muted mb-0">Locations</p>
                </div>
                <div class="text-success">
                    <i class="fas fa-map-marker-alt fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="stats-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-info mb-1"><?php echo $stats['bookings']; ?></h3>
                    <p class="text-muted mb-0">Total Bookings</p>
                </div>
                <div class="text-info">
                    <i class="fas fa-calendar-check fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="stats-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="text-warning mb-1">KES <?php echo number_format($stats['revenue']); ?></h3>
                    <p class="text-muted mb-0">Total Revenue</p>
                </div>
                <div class="text-warning">
                    <i class="fas fa-money-bill-wave fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="stats-card p-4">
            <h5 class="mb-3">Booking Status Overview</h5>
            <canvas id="bookingChart" width="400" height="200"></canvas>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="stats-card p-4">
            <h5 class="mb-3">Recent Bookings</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Customer</th>
                            <th>Vehicle/Route</th>
                            <th>Status</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_bookings as $booking): ?>
                        <tr style="cursor:pointer;" onclick="window.location.href='<?php echo $booking['type']==='Car' ? 'booking_details.php?id=' . $booking['id'] : 'taxi_bookings.php?view=' . $booking['id'] . '#'.$booking['id']; ?>'">
                            <td>
                                <span class="badge bg-<?php echo $booking['type'] === 'Car' ? 'primary' : 'info'; ?>">
                                    <?php echo $booking['type']; ?> 
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['item']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    if ($booking['type'] === 'Car') {
                                        echo $booking['status'] === 'confirmed' ? 'success' : ($booking['status'] === 'pending' ? 'warning' : 'danger');
                                    } else {
                                        echo $booking['status'] === 'approved' ? 'success' : ($booking['status'] === 'pending' ? 'warning' : ($booking['status'] === 'completed' ? 'primary' : 'danger'));
                                    }
                                ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($booking['type'] === 'Car'): ?>
                                    KES <?php echo number_format($booking['total_amount']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-3">
                <a href="bookings.php" class="btn btn-outline-primary btn-sm">View All Bookings</a>
            </div>
        </div>
    </div>
</div>

<script>
// Booking status chart
const ctx = document.getElementById('bookingChart').getContext('2d');
const bookingChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($booking_status_data, 'status')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($booking_status_data, 'count')); ?>,
            backgroundColor: [
                '#28a745',
                '#ffc107',
                '#dc3545',
                '#17a2b8'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?> 