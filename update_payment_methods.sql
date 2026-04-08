-- Update payment methods from paystack to counter
-- This script updates existing bookings and modifies the enum

-- First, update any existing bookings that have 'paystack' payment method to 'counter'
UPDATE bookings SET payment_method = 'counter' WHERE payment_method = 'paystack';

-- Update taxi_bookings table if it exists
UPDATE taxi_bookings SET payment_method = 'counter' WHERE payment_method = 'paystack';

-- Modify the enum in bookings table to remove 'paystack' and ensure 'counter' is available
ALTER TABLE bookings MODIFY COLUMN payment_method ENUM('mpesa', 'counter') NOT NULL;

-- If taxi_bookings table exists, update it too
-- ALTER TABLE taxi_bookings MODIFY COLUMN payment_method ENUM('mpesa', 'counter') NOT NULL;

-- Verify the changes
SELECT payment_method, COUNT(*) as count FROM bookings GROUP BY payment_method; 