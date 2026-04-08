<?php
require_once __DIR__ . '/../../config/database.php';

echo "Running passenger auth migration...\n";

// 1. Create passengers table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `passengers` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `name` VARCHAR(255) DEFAULT NULL,
      `phone` VARCHAR(20) NOT NULL,
      `email` VARCHAR(255) DEFAULT NULL,
      `profile_photo` VARCHAR(500) DEFAULT NULL,
      `auth_token` VARCHAR(64) DEFAULT NULL,
      `total_rides` INT NOT NULL DEFAULT 0,
      `is_active` TINYINT(1) NOT NULL DEFAULT 1,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY `phone` (`phone`),
      KEY `idx_auth_token` (`auth_token`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✔ passengers table ready.\n";

// 2. Create otp_codes table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `otp_codes` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `phone` VARCHAR(20) NOT NULL,
      `code` VARCHAR(6) NOT NULL,
      `expires_at` TIMESTAMP NOT NULL,
      `attempts` INT NOT NULL DEFAULT 0,
      `used` TINYINT(1) NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY `idx_phone` (`phone`),
      KEY `idx_expires` (`expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✔ otp_codes table ready.\n";

// 3. Add passenger_id to taxi_bookings
try {
    $pdo->exec("ALTER TABLE `taxi_bookings` ADD COLUMN IF NOT EXISTS `passenger_id` INT DEFAULT NULL AFTER `driver_id`");
    echo "✔ taxi_bookings.passenger_id column ready.\n";
} catch (Exception $e) {
    echo "Note: " . $e->getMessage() . "\n";
}

echo "\nMigration completed successfully!\n";
