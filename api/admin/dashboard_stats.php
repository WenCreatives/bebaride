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
    // ─── Total Revenue ─────────────────────────────────────────────────
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) AS total FROM taxi_bookings WHERE booking_status = 'completed'");
    $totalRevenue = (float)$stmt->fetchColumn();

    // Today's revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM taxi_bookings WHERE booking_status = 'completed' AND DATE(created_at) = CURDATE()");
    $todayRevenue = (float)$stmt->fetchColumn();

    // ─── Booking Counts ────────────────────────────────────────────────
    $stmt = $pdo->query("SELECT COUNT(*) FROM taxi_bookings");
    $totalBookings = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM taxi_bookings WHERE DATE(created_at) = CURDATE()");
    $todayBookings = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM taxi_bookings WHERE booking_status = 'pending'");
    $pendingBookings = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM taxi_bookings WHERE booking_status IN ('accepted','driver_arriving','driver_arrived','ride_started')");
    $activeBookings = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM taxi_bookings WHERE booking_status = 'completed'");
    $completedBookings = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM taxi_bookings WHERE booking_status = 'cancelled'");
    $cancelledBookings = (int)$stmt->fetchColumn();

    // ─── Driver Counts ─────────────────────────────────────────────────
    $stmt = $pdo->query("SELECT COUNT(*) FROM drivers");
    $totalDrivers = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM drivers WHERE status = 'online' AND is_active = 1");
    $onlineDrivers = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM drivers WHERE status = 'on_trip' AND is_active = 1");
    $onTripDrivers = (int)$stmt->fetchColumn();

    // ─── Passenger Count ───────────────────────────────────────────────
    $stmt = $pdo->query("SELECT COUNT(*) FROM passengers");
    $totalPassengers = (int)$stmt->fetchColumn();

    // ─── Payment Split ─────────────────────────────────────────────────
    $stmt = $pdo->query("SELECT payment_method, COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS count FROM taxi_bookings WHERE booking_status = 'completed' GROUP BY payment_method");
    $paymentSplit = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── M-Pesa Paid vs Unpaid ─────────────────────────────────────────
    $stmt = $pdo->query("SELECT payment_status, COUNT(*) AS count FROM taxi_bookings GROUP BY payment_status");
    $paymentStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── Average Rating ────────────────────────────────────────────────
    $stmt = $pdo->query("SELECT COALESCE(AVG(rating), 0) FROM ratings");
    $avgRating = round((float)$stmt->fetchColumn(), 2);

    echo json_encode([
        'success' => true,
        'stats' => [
            'total_revenue'     => $totalRevenue,
            'today_revenue'     => $todayRevenue,
            'total_bookings'    => $totalBookings,
            'today_bookings'    => $todayBookings,
            'pending_bookings'  => $pendingBookings,
            'active_bookings'   => $activeBookings,
            'completed_bookings'=> $completedBookings,
            'cancelled_bookings'=> $cancelledBookings,
            'total_drivers'     => $totalDrivers,
            'online_drivers'    => $onlineDrivers,
            'on_trip_drivers'   => $onTripDrivers,
            'total_passengers'  => $totalPassengers,
            'avg_rating'        => $avgRating,
            'payment_split'     => $paymentSplit,
            'payment_status'    => $paymentStatus,
        ],
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
