<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

try {
    // ─── Daily revenue (last 30 days) ──────────────────────────────────
    $stmt = $pdo->query("
        SELECT DATE(created_at) AS day, 
               COALESCE(SUM(total_amount), 0) AS revenue,
               COUNT(*) AS rides
        FROM taxi_bookings 
        WHERE booking_status = 'completed' 
          AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY day ASC
    ");
    $dailyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── Period summaries ──────────────────────────────────────────────
    $periods = [];
    
    // Today
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS rides FROM taxi_bookings WHERE booking_status = 'completed' AND DATE(created_at) = CURDATE()");
    $periods['today'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // This week
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS rides FROM taxi_bookings WHERE booking_status = 'completed' AND YEARWEEK(created_at) = YEARWEEK(CURDATE())");
    $periods['week'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // This month
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS rides FROM taxi_bookings WHERE booking_status = 'completed' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $periods['month'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // All time
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS rides FROM taxi_bookings WHERE booking_status = 'completed'");
    $periods['all_time'] = $stmt->fetch(PDO::FETCH_ASSOC);

    // ─── Payment method breakdown ──────────────────────────────────────
    $stmt = $pdo->query("
        SELECT payment_method, 
               COALESCE(SUM(total_amount), 0) AS total,
               COUNT(*) AS count
        FROM taxi_bookings 
        WHERE booking_status = 'completed'
        GROUP BY payment_method
    ");
    $paymentBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── M-Pesa transactions (recent 20) ───────────────────────────────
    $stmt = $pdo->query("
        SELECT m.*, b.pickup_location, b.dropoff_location, b.customer_name
        FROM mpesa_transactions m
        LEFT JOIN taxi_bookings b ON b.id = m.booking_id
        ORDER BY m.created_at DESC
        LIMIT 20
    ");
    $mpesaTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── Top drivers by revenue ────────────────────────────────────────
    $stmt = $pdo->query("
        SELECT d.id, d.name, d.phone, d.vehicle_model, d.average_rating, d.total_ratings,
               COUNT(b.id) AS rides, COALESCE(SUM(b.total_amount), 0) AS revenue
        FROM drivers d
        LEFT JOIN taxi_bookings b ON b.driver_id = d.id AND b.booking_status = 'completed'
        GROUP BY d.id
        ORDER BY revenue DESC
        LIMIT 10
    ");
    $topDrivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'daily_revenue'      => $dailyRevenue,
        'periods'            => $periods,
        'payment_breakdown'  => $paymentBreakdown,
        'mpesa_transactions' => $mpesaTransactions,
        'top_drivers'        => $topDrivers,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
