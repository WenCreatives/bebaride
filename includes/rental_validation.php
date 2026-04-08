<?php
/**
 * Rental Validation Helper Functions
 * Validates booking requests against vehicle-specific rental settings
 */

/**
 * Get vehicle rental settings
 */
function getVehicleRentalSettings($pdo, $vehicle_id) {
    $stmt = $pdo->prepare("SELECT * FROM vehicle_rental_settings WHERE vehicle_id = ? AND is_active = 1");
    $stmt->execute([$vehicle_id]);
    return $stmt->fetch();
}

/**
 * Validate rental duration
 */
function validateRentalDuration($pdo, $vehicle_id, $pickup_datetime, $return_datetime) {
    $settings = getVehicleRentalSettings($pdo, $vehicle_id);
    if (!$settings) {
        return ['valid' => true, 'message' => 'No rental settings configured for this vehicle'];
    }
    
    $pickup = new DateTime($pickup_datetime);
    $return = new DateTime($return_datetime);
    $duration_hours = ($return->getTimestamp() - $pickup->getTimestamp()) / 3600;
    
    $errors = [];
    
    // Check minimum rental duration
    if ($duration_hours < $settings['min_rental_hours']) {
        $errors[] = "Minimum rental duration for this vehicle is {$settings['min_rental_hours']} hours. You selected " . round($duration_hours, 1) . " hours.";
    }
    
    // Check maximum rental duration
    if ($duration_hours > $settings['max_rental_hours']) {
        $errors[] = "Maximum rental duration for this vehicle is {$settings['max_rental_hours']} hours. You selected " . round($duration_hours, 1) . " hours.";
    }
    
    return [
        'valid' => empty($errors),
        'message' => empty($errors) ? 'Duration is valid' : implode(' ', $errors)
    ];
}

/**
 * Validate advance booking time
 */
function validateAdvanceBooking($pdo, $vehicle_id, $pickup_datetime) {
    $settings = getVehicleRentalSettings($pdo, $vehicle_id);
    if (!$settings) {
        return ['valid' => true, 'message' => 'No rental settings configured for this vehicle'];
    }
    
    $pickup = new DateTime($pickup_datetime);
    $now = new DateTime();
    $advance_hours = ($pickup->getTimestamp() - $now->getTimestamp()) / 3600;
    
    if ($advance_hours < $settings['min_advance_booking_hours']) {
        return [
            'valid' => false,
            'message' => "This vehicle requires booking at least {$settings['min_advance_booking_hours']} hours in advance. You're booking " . round($advance_hours, 1) . " hours ahead."
        ];
    }
    
    return ['valid' => true, 'message' => 'Advance booking time is valid'];
}

/**
 * Validate pickup time
 */
function validatePickupTime($pdo, $vehicle_id, $pickup_datetime) {
    $settings = getVehicleRentalSettings($pdo, $vehicle_id);
    if (!$settings) {
        return ['valid' => true, 'message' => 'No rental settings configured for this vehicle'];
    }
    
    $pickup = new DateTime($pickup_datetime);
    $pickup_hour = (int)$pickup->format('H');
    
    if ($pickup_hour < $settings['pickup_start_hour'] || $pickup_hour >= $settings['pickup_end_hour']) {
        return [
            'valid' => false,
            'message' => "Pickup for this vehicle is only available between {$settings['pickup_start_hour']}:00 and {$settings['pickup_end_hour']}:00. You selected {$pickup_hour}:00."
        ];
    }
    
    return ['valid' => true, 'message' => 'Pickup time is valid'];
}

/**
 * Validate return time
 */
function validateReturnTime($pdo, $vehicle_id, $return_datetime) {
    $settings = getVehicleRentalSettings($pdo, $vehicle_id);
    if (!$settings) {
        return ['valid' => true, 'message' => 'No rental settings configured for this vehicle'];
    }
    
    $return = new DateTime($return_datetime);
    $return_hour = (int)$return->format('H');
    
    if ($return_hour < $settings['dropoff_start_hour'] || $return_hour >= $settings['dropoff_end_hour']) {
        return [
            'valid' => false,
            'message' => "Return for this vehicle is only available between {$settings['dropoff_start_hour']}:00 and {$settings['dropoff_end_hour']}:00. You selected {$return_hour}:00."
        ];
    }
    
    return ['valid' => true, 'message' => 'Return time is valid'];
}

/**
 * Comprehensive validation of a rental booking
 */
function validateRentalBooking($pdo, $vehicle_id, $pickup_datetime, $return_datetime) {
    $errors = [];
    
    // Check if vehicle has rental settings
    $settings = getVehicleRentalSettings($pdo, $vehicle_id);
    if (!$settings) {
        return ['valid' => true, 'message' => 'No rental restrictions configured for this vehicle'];
    }
    
    // Validate duration
    $duration_validation = validateRentalDuration($pdo, $vehicle_id, $pickup_datetime, $return_datetime);
    if (!$duration_validation['valid']) {
        $errors[] = $duration_validation['message'];
    }
    
    // Validate advance booking
    $advance_validation = validateAdvanceBooking($pdo, $vehicle_id, $pickup_datetime);
    if (!$advance_validation['valid']) {
        $errors[] = $advance_validation['message'];
    }
    
    // Validate pickup time
    $pickup_validation = validatePickupTime($pdo, $vehicle_id, $pickup_datetime);
    if (!$pickup_validation['valid']) {
        $errors[] = $pickup_validation['message'];
    }
    
    // Validate return time
    $return_validation = validateReturnTime($pdo, $vehicle_id, $return_datetime);
    if (!$return_validation['valid']) {
        $errors[] = $return_validation['message'];
    }
    
    return [
        'valid' => empty($errors),
        'message' => empty($errors) ? 'Booking is valid' : implode(' ', $errors),
        'errors' => $errors
    ];
}

/**
 * Get formatted rental settings for display
 */
function getFormattedRentalSettings($pdo, $vehicle_id) {
    $settings = getVehicleRentalSettings($pdo, $vehicle_id);
    if (!$settings) {
        return null;
    }
    
    return [
        'min_rental' => $settings['min_rental_hours'] . ' hours',
        'max_rental' => $settings['max_rental_hours'] . ' hours',
        'advance_booking' => $settings['min_advance_booking_hours'] . ' hours',
        'pickup_hours' => $settings['pickup_start_hour'] . ':00 - ' . $settings['pickup_end_hour'] . ':00',
        'return_hours' => $settings['dropoff_start_hour'] . ':00 - ' . $settings['dropoff_end_hour'] . ':00'
    ];
} 