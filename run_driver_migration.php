<?php
require_once __DIR__ . '/config/database.php';

echo "Starting database migration...\n";

// Ensure the driver_id and booking_status columns are added to taxi_bookings if they don't exist
try {
    $pdo->exec("
        ALTER TABLE `taxi_bookings`
        ADD COLUMN IF NOT EXISTS `driver_id` int(11) DEFAULT NULL AFTER `id`,
        ADD COLUMN IF NOT EXISTS `booking_status` enum('pending','accepted','driver_arriving','driver_arrived','ride_started','completed','cancelled') NOT NULL DEFAULT 'pending' AFTER `status`,
        ADD INDEX IF NOT EXISTS `idx_driver_id` (`driver_id`),
        ADD INDEX IF NOT EXISTS `idx_booking_status` (`booking_status`);
    ");
    echo "✔ taxi_bookings table updated successfully.\n";
} catch (PDOException $e) {
    echo "Note on taxi_bookings: " . $e->getMessage() . "\n";
}

// Create drivers table
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `drivers` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `name` varchar(255) NOT NULL,
          `phone` varchar(50) NOT NULL,
          `email` varchar(255) DEFAULT NULL,
          `password_hash` varchar(255) NOT NULL,
          `vehicle_type` varchar(100) DEFAULT NULL COMMENT 'economy, compact, standard, suv, luxury, van, minibus, landcruiser',
          `vehicle_plate` varchar(50) DEFAULT NULL,
          `vehicle_model` varchar(100) DEFAULT NULL,
          `profile_photo` varchar(500) DEFAULT NULL,
          `driver_token` varchar(64) DEFAULT NULL COMMENT 'Session token',
          `status` enum('offline','online','on_trip') NOT NULL DEFAULT 'offline',
          `current_lat` decimal(10,8) DEFAULT NULL,
          `current_lng` decimal(11,8) DEFAULT NULL,
          `is_active` tinyint(1) NOT NULL DEFAULT 1,
          `last_seen` timestamp NULL DEFAULT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `phone` (`phone`),
          KEY `idx_status` (`status`),
          KEY `idx_vehicle_type` (`vehicle_type`),
          KEY `idx_is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✔ drivers table created successfully.\n";
} catch (PDOException $e) {
    exit("Error creating drivers table: " . $e->getMessage() . "\n");
}

// Insert test driver
try {
    $stmt = $pdo->prepare("
        INSERT INTO `drivers` 
        (`name`, `phone`, `email`, `password_hash`, `vehicle_type`, `vehicle_plate`, `vehicle_model`, `is_active`)
        VALUES 
        ('John Kamau', '0712345678', 'john@bebaride.com', SHA2(CONCAT('driver123', 'BEBARIDE_SECRET_2024'), 256), 'economy', 'KBZ 001A', 'Toyota Vitz', 1)
        ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
    ");
    $stmt->execute();
    echo "✔ Test driver (John Kamau - 0712345678) inserted/updated successfully.\n";
} catch (PDOException $e) {
    exit("Error inserting driver: " . $e->getMessage() . "\n");
}

echo "\nMigration completed successfully!\n";
