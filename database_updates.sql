-- Database updates for Google Maps integration in taxi booking system

-- Add new fields to taxi_bookings table
ALTER TABLE taxi_bookings 
ADD COLUMN pickup_lat DECIMAL(10, 8) NULL AFTER dropoff_location,
ADD COLUMN pickup_lng DECIMAL(11, 8) NULL AFTER pickup_lat,
ADD COLUMN dropoff_lat DECIMAL(10, 8) NULL AFTER pickup_lng,
ADD COLUMN dropoff_lng DECIMAL(11, 8) NULL AFTER dropoff_lat,
ADD COLUMN distance_km DECIMAL(8, 2) NULL AFTER dropoff_lng,
ADD COLUMN duration_minutes INT NULL AFTER distance_km,
ADD COLUMN total_amount DECIMAL(10, 2) NULL AFTER duration_minutes,
ADD COLUMN price_per_km DECIMAL(8, 2) NULL AFTER total_amount,
ADD COLUMN base_fare DECIMAL(8, 2) NULL AFTER price_per_km;

-- Create taxi_settings table
CREATE TABLE IF NOT EXISTS taxi_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    price_per_km DECIMAL(8, 2) NOT NULL DEFAULT 50.00,
    base_fare DECIMAL(8, 2) NOT NULL DEFAULT 100.00,
    waiting_time_rate DECIMAL(8, 2) NOT NULL DEFAULT 2.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default taxi settings
INSERT INTO taxi_settings (price_per_km, base_fare, waiting_time_rate) 
VALUES (50.00, 100.00, 2.00)
ON DUPLICATE KEY UPDATE 
    price_per_km = VALUES(price_per_km),
    base_fare = VALUES(base_fare),
    waiting_time_rate = VALUES(waiting_time_rate);

-- Add indexes for better performance
ALTER TABLE taxi_bookings 
ADD INDEX idx_pickup_coords (pickup_lat, pickup_lng),
ADD INDEX idx_dropoff_coords (dropoff_lat, dropoff_lng),
ADD INDEX idx_distance (distance_km),
ADD INDEX idx_total_amount (total_amount); 

-- Vehicle Rental Settings Table
-- This table stores rental rules configured by admin for each vehicle

CREATE TABLE IF NOT EXISTS `vehicle_rental_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `min_rental_hours` int(11) NOT NULL DEFAULT 1,
  `max_rental_hours` int(11) NOT NULL DEFAULT 168, -- 7 days default
  `min_advance_booking_hours` int(11) NOT NULL DEFAULT 1,
  `pickup_start_hour` int(11) NOT NULL DEFAULT 8,
  `pickup_end_hour` int(11) NOT NULL DEFAULT 18,
  `dropoff_start_hour` int(11) NOT NULL DEFAULT 8,
  `dropoff_end_hour` int(11) NOT NULL DEFAULT 18,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicle_id` (`vehicle_id`),
  KEY `idx_vehicle_id` (`vehicle_id`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add-ons Management System
-- This table stores available add-ons that can be applied to vehicles

CREATE TABLE IF NOT EXISTS `addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text,
  `price_per_day` decimal(10,2) NOT NULL DEFAULT 0.00,
  `price_type` enum('per_day','per_rental') NOT NULL DEFAULT 'per_day',
  `icon` varchar(100) DEFAULT 'fas fa-plus',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vehicle Add-ons Relationship
-- This table links vehicles to available add-ons

CREATE TABLE IF NOT EXISTS `vehicle_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` int(11) NOT NULL,
  `addon_id` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicle_addon_unique` (`vehicle_id`, `addon_id`),
  KEY `idx_vehicle_id` (`vehicle_id`),
  KEY `idx_addon_id` (`addon_id`),
  FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Booking Add-ons
-- This table stores which add-ons were selected for each booking

CREATE TABLE IF NOT EXISTS `booking_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `addon_id` int(11) NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_booking_id` (`booking_id`),
  KEY `idx_addon_id` (`addon_id`),
  FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default add-ons
INSERT INTO `addons` (`name`, `description`, `price_per_day`, `price_type`, `icon`, `sort_order`) VALUES
('Theft Protection', 'Comprehensive theft protection coverage for your rental vehicle', 18.00, 'per_day', 'fas fa-shield-alt', 1),
('Full Insurance', 'Complete insurance coverage including collision and comprehensive', 23.00, 'per_day', 'fas fa-umbrella', 2),
('Additional Driver', 'Add an additional driver to your rental agreement', 20.00, 'per_day', 'fas fa-user-plus', 3),
('GPS Navigation', 'Portable GPS navigation system for your journey', 15.00, 'per_day', 'fas fa-map-marked-alt', 4),
('Child Seat', 'Child safety seat for young passengers', 12.00, 'per_day', 'fas fa-baby', 5),
('Roadside Assistance', '24/7 roadside assistance and support', 25.00, 'per_day', 'fas fa-tools', 6);

-- Rental Benefits Table
-- This table stores rental benefits that can be configured by admin

CREATE TABLE IF NOT EXISTS `rental_benefits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text,
  `icon` varchar(100) DEFAULT 'fas fa-check-circle',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default rental benefits
INSERT INTO `rental_benefits` (`name`, `description`, `icon`, `sort_order`) VALUES
('Free Cancellation', 'Cancel your booking for free up to 24 hours before pickup', 'fas fa-check-circle', 1),
('Pay at Pickup', 'Pay for your rental when you pick up the vehicle', 'fas fa-check-circle', 2),
('Unlimited Mileage', 'No mileage restrictions on your rental', 'fas fa-check-circle', 3),
('Shuttle to Car', 'Complimentary shuttle service to your rental vehicle', 'fas fa-check-circle', 4);

-- Add rental settings for existing vehicles (optional)
-- INSERT INTO vehicle_rental_settings (vehicle_id, min_rental_hours, max_rental_hours, min_advance_booking_hours, pickup_start_hour, pickup_end_hour, dropoff_start_hour, dropoff_end_hour)
-- SELECT id, 1, 168, 1, 8, 18, 8, 18 FROM vehicles; 