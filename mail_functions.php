<?php
// Start output buffering to prevent any output issues
ob_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function sendBookingConfirmation($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $payment_method = 'Counter Payment') {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - cPanel SMTP (Updated credentials)
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Thank you for renting a car - DriveNow';
        
        // Calculate number of days
        $pickup = new DateTime($pickup_date);
        $return = new DateTime($return_date);
        $days = $pickup->diff($return)->days;
        
        $mail->Body = getProfessionalEmailTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $days, $payment_method);
        
        $mail->AltBody = "Thank you for renting a car!\n\n" .
                         "Hi $to_name,\n\n" .
                         "Thanks for renting a car with us. Your booking is on-hold until we confirm that payment has been received.\n\n" .
                         "Car Rental Booking #$booking_id (" . date('Y-m-d') . ")\n\n" .
                         "Vehicle: {$vehicle['make']} {$vehicle['model']}\n" .
                         "From date: " . date('F j, Y', strtotime($pickup_date)) . "\n" .
                         "To date: " . date('F j, Y', strtotime($return_date)) . "\n" .
                         "Total: KES " . number_format($total_amount, 2) . "\n\n" .
                         "We look forward to providing you with your rental car soon.";
        
        $mail->send();
        
        // Log successful email
        error_log("Booking confirmation email sent successfully to: $to_email, Booking ID: $booking_id");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Booking confirmation email failed to: $to_email, Booking ID: $booking_id, Error: " . $e->getMessage());
        return false;
    }
}

function getProfessionalEmailTemplate($customer_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $days, $payment_method) {
    $pickup_formatted = date('F j, Y', strtotime($pickup_date));
    $return_formatted = date('F j, Y', strtotime($return_date));
    $order_date = date('F j, Y');
    
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DriveNow - Order Confirmation</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            
            .header {
                background-color: #ffffff;
                padding: 30px 40px;
                text-align: center;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .logo {
                font-size: 28px;
                font-weight: 700;
                color: #000000;
                margin-bottom: 5px;
            }
            
            .tagline {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .order-banner {
                background-color: #1570ef;
                color: #ffffff;
                padding: 20px 40px;
                text-align: center;
                font-size: 24px;
                font-weight: 600;
            }
            
            .content {
                padding: 40px;
            }
            
            .greeting {
                font-size: 18px;
                margin-bottom: 20px;
                color: #333;
            }
            
            .message {
                font-size: 16px;
                margin-bottom: 30px;
                color: #555;
            }
            
            .order-number {
                background-color: #1570ef;
                color: #ffffff;
                padding: 10px 20px;
                display: inline-block;
                border-radius: 4px;
                font-weight: 600;
                margin-bottom: 30px;
            }
            
            .order-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
                border: 1px solid #e0e0e0;
            }
            
            .order-table th {
                background-color: #f8f9fa;
                padding: 15px;
                text-align: left;
                font-weight: 600;
                border-bottom: 1px solid #e0e0e0;
                color: #333;
            }
            
            .order-table td {
                padding: 15px;
                border-bottom: 1px solid #e0e0e0;
                vertical-align: top;
            }
            
            .vehicle-details {
                line-height: 1.8;
                color: #555;
            }
            
            .price {
                font-weight: 600;
                color: #1570ef;
            }
            
            .total-row {
                background-color: #f8f9fa;
                font-weight: 600;
            }
            
            .billing-section {
                margin-top: 40px;
            }
            
            .billing-title {
                color: #1570ef;
                font-size: 18px;
                font-weight: 600;
                margin-bottom: 15px;
            }
            
            .billing-info {
                line-height: 1.8;
                color: #555;
            }
            
            .contact-link {
                color: #1570ef;
                text-decoration: none;
            }
            
            .footer {
                background-color: #f8f9fa;
                padding: 30px 40px;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
            
            .powered-by {
                margin-top: 20px;
                font-size: 12px;
                color: #999;
            }
            
            @media (max-width: 600px) {
                .email-container {
                    margin: 0;
                }
                
                .header, .content {
                    padding: 20px;
                }
                
                .order-banner {
                    padding: 15px 20px;
                    font-size: 20px;
                }
                
                .order-table {
                    font-size: 14px;
                }
                
                .order-table th,
                .order-table td {
                    padding: 10px;
                }
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <!-- Header -->
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">BOOK YOUR TRAVEL</div>
            </div>
            
            <!-- Order Banner -->
            <div class="order-banner">
                Thank you for renting a car
            </div>
            
            <!-- Content -->
            <div class="content">
                <div class="greeting">Hi ' . htmlspecialchars($customer_name) . ',</div>
                
                <div class="message">
                    Thanks for renting a car with us. Your booking is on-hold until we confirm that payment has been received.
                </div>
                
                <div class="order-number">
                    [Car Rental Booking #' . $booking_id . '] (' . $order_date . ')
                </div>
                
                <!-- Order Details Table -->
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="vehicle-details">
                                    <strong>' . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) . '</strong><br>
                                    From date: ' . $pickup_formatted . '<br>
                                    To date: ' . $return_formatted . '<br>
                                    Pick up: DriveNow Location<br>
                                    Drop off: DriveNow Location
                                </div>
                            </td>
                            <td>1</td>
                            <td class="price">KES ' . number_format($total_amount, 2) . '</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="2"><strong>Subtotal</strong></td>
                            <td class="price">KES ' . number_format($total_amount, 2) . '</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="2"><strong>Payment method</strong></td>
                            <td>' . htmlspecialchars($payment_method) . '</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="2"><strong>Total</strong></td>
                            <td class="price">KES ' . number_format($total_amount, 2) . '</td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Billing Address -->
                <div class="billing-section">
                    <div class="billing-title">Billing address</div>
                    <div class="billing-info">
                        ' . htmlspecialchars($customer_name) . '<br>
                        Kenya<br>
                        <a href="tel:+254721459378" class="contact-link">+254721459378</a><br>
                        <a href="mailto:info@drivenow.co.ke" class="contact-link">info@drivenow.co.ke</a>
                    </div>
                </div>
                
                <div style="margin-top: 30px; text-align: center; color: #555;">
                    We look forward to providing you with your rental car soon.
                </div>
            </div>
            
            <!-- Footer -->
            <div class="footer">
                <div class="powered-by">Powered by DriveNow</div>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Professional HTML email template for Taxi bookings
 */
function getProfessionalTaxiEmailTemplate($customer_name, $booking_id, $pickup_location, $dropoff_location, $pickup_date, $pickup_time, $total_amount, $distance_km, $duration_minutes) {
    $pickup_formatted = date('F j, Y', strtotime($pickup_date));
    $order_date = date('F j, Y');
    $time_formatted = date('H:i', strtotime($pickup_time));
    $distance_text = is_numeric($distance_km) ? number_format((float)$distance_km, 1) . ' km' : htmlspecialchars((string)$distance_km);
    $duration_text = is_numeric($duration_minutes) ? number_format((float)$duration_minutes) . ' mins' : htmlspecialchars((string)$duration_minutes);
    
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DriveNow - Taxi Booking Confirmation</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
            .email-container { max-width: 600px; margin: 0 auto; background-color: #ffffff; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
            .header { background-color: #ffffff; padding: 30px 40px; text-align: center; border-bottom: 1px solid #e0e0e0; }
            .logo { font-size: 28px; font-weight: 700; color: #000000; margin-bottom: 5px; }
            .tagline { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px; }
            .order-banner { background-color: #28a745; color: #ffffff; padding: 20px 40px; text-align: center; font-size: 24px; font-weight: 600; }
            .content { padding: 40px; }
            .greeting { font-size: 18px; margin-bottom: 20px; color: #333; }
            .message { font-size: 16px; margin-bottom: 30px; color: #555; }
            .order-number { background-color: #1570ef; color: #ffffff; padding: 10px 20px; display: inline-block; border-radius: 4px; font-weight: 600; margin-bottom: 30px; }
            .order-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; border: 1px solid #e0e0e0; }
            .order-table th { background-color: #f8f9fa; padding: 15px; text-align: left; font-weight: 600; border-bottom: 1px solid #e0e0e0; color: #333; }
            .order-table td { padding: 15px; border-bottom: 1px solid #e0e0e0; vertical-align: top; }
            .price { font-weight: 600; color: #1570ef; }
            .total-row { background-color: #f8f9fa; font-weight: 600; }
            .footer { background-color: #f8f9fa; padding: 30px 40px; text-align: center; color: #666; font-size: 14px; }
            @media (max-width: 600px) { .content { padding: 20px; } .order-banner { padding: 15px 20px; font-size: 20px; } .order-table { font-size: 14px; } .order-table th, .order-table td { padding: 10px; } }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">YOUR TRUSTED RIDE</div>
            </div>
            
            <div class="order-banner">Taxi Booking Confirmed</div>
            
            <div class="content">
                <div class="greeting">Hi ' . htmlspecialchars($customer_name) . ',</div>
                <div class="message">Your taxi booking is confirmed. Our team will contact you shortly to coordinate pickup.</div>
                <div class="order-number">[Taxi Booking #' . $booking_id . '] (' . $order_date . ')</div>
                
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Trip Details</th>
                            <th>Info</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Pickup</td>
                            <td>' . htmlspecialchars($pickup_location) . '</td>
                        </tr>
                        <tr>
                            <td>Drop-off</td>
                            <td>' . htmlspecialchars($dropoff_location) . '</td>
                        </tr>
                        <tr>
                            <td>Date & Time</td>
                            <td>' . $pickup_formatted . ' at ' . $time_formatted . '</td>
                        </tr>
                        <tr>
                            <td>Distance & Duration</td>
                            <td>' . $distance_text . ' • ' . $duration_text . '</td>
                        </tr>
                        <tr class="total-row">
                            <td>Total Amount</td>
                            <td class="price">KES ' . number_format($total_amount, 2) . '</td>
                        </tr>
                    </tbody>
                </table>
                
                <div style="margin-top: 30px; text-align: center; color: #555;">If you have any questions, reply to this email or contact our support team.</div>
            </div>
            
            <div class="footer">Thank you for choosing DriveNow</div>
        </div>
    </body>
    </html>';
}

function sendAdminNotification($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - cPanel SMTP (Updated credentials)
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress('info@drivenow.co.ke', 'Admin');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'New Car Rental Booking Notification #' . $booking_id;
        
        $mail->Body = getAdminNotificationTemplate($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone);
        
        $mail->send();
        
        // Log successful email
        error_log("Admin notification email sent successfully for Booking ID: $booking_id");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Admin notification email failed for Booking ID: $booking_id, Error: " . $e->getMessage());
        return false;
    }
}

function getAdminNotificationTemplate($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>New Booking - DriveNow Admin</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            
            .header {
                background-color: #1570ef;
                color: #ffffff;
                padding: 30px 40px;
                text-align: center;
            }
            
            .logo {
                font-size: 28px;
                font-weight: 700;
                margin-bottom: 5px;
            }
            
            .tagline {
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 1px;
                opacity: 0.9;
            }
            
            .content {
                padding: 40px;
            }
            
            .title {
                font-size: 24px;
                font-weight: 600;
                color: #1570ef;
                margin-bottom: 20px;
            }
            
            .booking-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                border: 1px solid #e0e0e0;
            }
            
            .booking-table th {
                background-color: #f8f9fa;
                padding: 15px;
                text-align: left;
                font-weight: 600;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .booking-table td {
                padding: 15px;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .footer {
                background-color: #f8f9fa;
                padding: 20px 40px;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">ADMIN NOTIFICATION</div>
            </div>
            
            <div class="content">
                <div class="title">New Car Rental Booking Received</div>
                
                <table class="booking-table">
                    <tr>
                        <th>Booking ID</th>
                        <td>#' . $booking_id . '</td>
                    </tr>
                    <tr>
                        <th>Customer Name</th>
                        <td>' . htmlspecialchars($customer_name) . '</td>
                    </tr>
                    <tr>
                        <th>Customer Email</th>
                        <td>' . htmlspecialchars($customer_email) . '</td>
                    </tr>
                    <tr>
                        <th>Customer Phone</th>
                        <td>' . htmlspecialchars($customer_phone) . '</td>
                    </tr>
                    <tr>
                        <th>Vehicle</th>
                        <td>' . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') . '</td>
                    </tr>
                    <tr>
                        <th>Pickup Date</th>
                        <td>' . date('F j, Y', strtotime($pickup_date)) . '</td>
                    </tr>
                    <tr>
                        <th>Return Date</th>
                        <td>' . date('F j, Y', strtotime($return_date)) . '</td>
                    </tr>
                </table>
                
                <p style="margin-top: 20px; color: #555;">
                    Please review this car rental booking in the admin panel and take necessary action.
                </p>
            </div>
            
            <div class="footer">
                <div>Powered by DriveNow</div>
            </div>
        </div>
    </body>
    </html>';
}

function sendPaymentInstructions($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - cPanel SMTP (Updated credentials)
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Payment Instructions - Booking #' . $booking_id;
        
        $mail->Body = getPaymentInstructionsTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount);
        
        $mail->AltBody = "Payment Instructions for Booking #$booking_id\n\n" .
                         "Dear $to_name,\n\n" .
                         "Your booking has been approved! Payment options:\n" .
                         "- M-Pesa payment\n" .
                         "- Counter payment at pickup\n\n" .
                         "Booking ID: $booking_id\n" .
                         "Vehicle: {$vehicle['make']} {$vehicle['model']} ({$vehicle['year']})\n" .
                         "Total Amount: KES " . number_format($total_amount, 2) . "\n\n" .
                         "Contact: +254721459378";
        
        $mail->send();
        
        // Log successful email
        error_log("Payment instructions email sent successfully to: $to_email, Booking ID: $booking_id");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Payment instructions email failed to: $to_email, Booking ID: $booking_id, Error: " . $e->getMessage());
        return false;
    }
}

function getPaymentInstructionsTemplate($customer_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Payment Instructions - DriveNow</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            
            .header {
                background-color: #ffffff;
                padding: 30px 40px;
                text-align: center;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .logo {
                font-size: 28px;
                font-weight: 700;
                color: #000000;
                margin-bottom: 5px;
            }
            
            .tagline {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .content {
                padding: 40px;
            }
            
            .title {
                font-size: 24px;
                font-weight: 600;
                color: #1570ef;
                margin-bottom: 20px;
            }
            
            .greeting {
                font-size: 18px;
                margin-bottom: 20px;
                color: #333;
            }
            
            .payment-methods {
                background-color: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin: 20px 0;
            }
            
            .payment-methods h3 {
                color: #1570ef;
                margin-bottom: 15px;
            }
            
            .payment-methods ul {
                list-style: none;
                padding-left: 0;
            }
            
            .payment-methods li {
                padding: 8px 0;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .payment-methods li:last-child {
                border-bottom: none;
            }
            
            .booking-details {
                margin: 30px 0;
            }
            
            .booking-table {
                width: 100%;
                border-collapse: collapse;
                border: 1px solid #e0e0e0;
            }
            
            .booking-table th {
                background-color: #f8f9fa;
                padding: 15px;
                text-align: left;
                font-weight: 600;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .booking-table td {
                padding: 15px;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .footer {
                background-color: #f8f9fa;
                padding: 30px 40px;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
            
            .contact-info {
                margin-top: 20px;
                padding: 20px;
                background-color: #f8f9fa;
                border-radius: 8px;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">BOOK YOUR TRAVEL</div>
            </div>
            
            <div class="content">
                <div class="title">Payment Instructions</div>
                
                <div class="greeting">Dear ' . htmlspecialchars($customer_name) . ',</div>
                
                <p style="margin-bottom: 20px; color: #555;">
                    Your booking has been approved! Here are your payment options:
                </p>
                
                <div class="payment-methods">
                    <h3>Payment Methods:</h3>
                    <ul>
                        <li><strong>M-Pesa Payment:</strong> You will receive an SMS to complete payment</li>
                        <li><strong>Counter Payment:</strong> Pay when you pick up your vehicle</li>
                    </ul>
                </div>
                
                <div class="booking-details">
                    <h3>Booking Details:</h3>
                    <table class="booking-table">
                        <tr>
                            <th>Booking ID</th>
                            <td>#' . $booking_id . '</td>
                        </tr>
                        <tr>
                            <th>Vehicle</th>
                            <td>' . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') . '</td>
                        </tr>
                        <tr>
                            <th>Pickup Date</th>
                            <td>' . date('F j, Y', strtotime($pickup_date)) . '</td>
                        </tr>
                        <tr>
                            <th>Return Date</th>
                            <td>' . date('F j, Y', strtotime($return_date)) . '</td>
                        </tr>
                        <tr>
                            <th>Total Amount</th>
                            <td style="font-weight: 600; color: #1570ef;">KES ' . number_format($total_amount, 2) . '</td>
                        </tr>
                    </table>
                </div>
                
                <div class="contact-info">
                    <p style="margin-bottom: 10px;"><strong>Important:</strong></p>
                    <ul style="margin-left: 20px; color: #555;">
                        <li>Please present your driving license at pickup time</li>
                        <li>For any questions, contact us at +254721459378</li>
                        <li>Email: info@drivenow.co.ke</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer">
                <div>Powered by DriveNow</div>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Taxi Booking - Customer email (mirrors vehicle booking look & feel)
 */
function getTaxiBookingEmailTemplate(
    $customer_name,
    $booking_id,
    $pickup_location,
    $dropoff_location,
    $pickup_date,
    $pickup_time,
    $distance_km,
    $duration_minutes,
    $total_amount
) {
    $order_date = date('F j, Y');
    $distance_clean = number_format((float)$distance_km, 1);
    $duration_clean = number_format((float)$duration_minutes, 0);
    $pickup_formatted = date('F j, Y', strtotime($pickup_date)) . ' ' . date('H:i', strtotime($pickup_time));
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DriveNow - Taxi Booking Confirmation</title>
        <style>
            *{margin:0;padding:0;box-sizing:border-box}
            body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;line-height:1.6;color:#333;background:#f4f4f4}
            .email-container{max-width:600px;margin:0 auto;background:#fff;box-shadow:0 0 10px rgba(0,0,0,.1)}
            .header{background:#fff;padding:30px 40px;text-align:center;border-bottom:1px solid #e0e0e0}
            .logo{font-size:28px;font-weight:700;color:#000;margin-bottom:5px}
            .tagline{font-size:12px;color:#666;text-transform:uppercase;letter-spacing:1px}
            .order-banner{background:#1570ef;color:#fff;padding:20px 40px;text-align:center;font-size:24px;font-weight:600}
            .content{padding:40px}
            .greeting{font-size:18px;margin-bottom:20px;color:#333}
            .message{font-size:16px;margin-bottom:30px;color:#555}
            .order-number{background:#1570ef;color:#fff;padding:10px 20px;display:inline-block;border-radius:4px;font-weight:600;margin-bottom:30px}
            .details-table{width:100%;border-collapse:collapse;margin-bottom:30px;border:1px solid #e0e0e0}
            .details-table th{background:#f8f9fa;padding:15px;text-align:left;font-weight:600;border-bottom:1px solid #e0e0e0;color:#333}
            .details-table td{padding:15px;border-bottom:1px solid #e0e0e0;vertical-align:top}
            .price{font-weight:700;color:#1570ef}
            .footer{background:#f8f9fa;padding:30px 40px;text-align:center;color:#666;font-size:14px}
            @media(max-width:600px){.content{padding:20px}.order-banner{padding:15px 20px;font-size:20px}.details-table th,.details-table td{padding:10px}}
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">BOOK YOUR TRAVEL</div>
            </div>
            <div class="order-banner">Taxi Booking Confirmed</div>
            <div class="content">
                <div class="greeting">Hi ' . htmlspecialchars($customer_name) . ',</div>
                <div class="message">Thanks for booking a taxi with us. Your booking details are below.</div>
                <div class="order-number">[Taxi Booking #' . $booking_id . '] (' . $order_date . ')</div>
                <table class="details-table">
                    <tr><th>Pickup</th><td>' . htmlspecialchars($pickup_location) . '</td></tr>
                    <tr><th>Drop-off</th><td>' . htmlspecialchars($dropoff_location) . '</td></tr>
                    <tr><th>Date & Time</th><td>' . htmlspecialchars($pickup_formatted) . '</td></tr>
                    <tr><th>Distance</th><td>' . $distance_clean . ' km</td></tr>
                    <tr><th>Duration</th><td>' . $duration_clean . ' min</td></tr>
                    <tr><th>Total</th><td class="price">KES ' . number_format($total_amount, 2) . '</td></tr>
                </table>
                <div style="text-align:center;color:#555;">We will contact you shortly to confirm your pickup.</div>
            </div>
            <div class="footer">Powered by DriveNow</div>
        </div>
    </body>
    </html>';
}

/**
 * Taxi Booking - Admin notification email
 */
function getTaxiAdminNotificationTemplate(
    $booking_id,
    $customer_name,
    $customer_email,
    $customer_phone,
    $pickup_location,
    $dropoff_location,
    $pickup_date,
    $pickup_time,
    $distance_km,
    $duration_minutes,
    $total_amount
) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>New Taxi Booking - Admin</title>
        <style>
            body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;line-height:1.6;color:#333;background:#f4f4f4}
            .email-container{max-width:600px;margin:0 auto;background:#fff;box-shadow:0 0 10px rgba(0,0,0,.1)}
            .header{background:#1570ef;color:#fff;padding:20px 30px;text-align:center}
            table{width:100%;border-collapse:collapse;border:1px solid #e0e0e0}
            th,td{padding:12px;border-bottom:1px solid #e0e0e0;text-align:left}
            th{background:#f8f9fa}
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">New Taxi Booking Received</div>
            <div style="padding:20px;">
                <table>
                    <tr><th>Booking ID</th><td>#' . $booking_id . '</td></tr>
                    <tr><th>Customer</th><td>' . htmlspecialchars($customer_name) . ' (' . htmlspecialchars($customer_email) . ', ' . htmlspecialchars($customer_phone) . ')</td></tr>
                    <tr><th>Pickup</th><td>' . htmlspecialchars($pickup_location) . '</td></tr>
                    <tr><th>Drop-off</th><td>' . htmlspecialchars($dropoff_location) . '</td></tr>
                    <tr><th>Date</th><td>' . date('F j, Y', strtotime($pickup_date)) . ' ' . date('H:i', strtotime($pickup_time)) . '</td></tr>
                    <tr><th>Distance</th><td>' . number_format((float)$distance_km, 1) . ' km</td></tr>
                    <tr><th>Duration</th><td>' . number_format((float)$duration_minutes, 0) . ' min</td></tr>
                    <tr><th>Total</th><td>KES ' . number_format($total_amount, 2) . '</td></tr>
                </table>
            </div>
        </div>
    </body>
    </html>';
}

function sendSimpleMail($to_email, $to_name, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - cPanel SMTP (Updated credentials)
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        
        // Log successful email
        error_log("Email sent successfully to: $to_email, Subject: $subject");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Email sending failed to: $to_email, Subject: $subject, Error: " . $e->getMessage());
        return false;
    }
}

function getCancellationEmailTemplate($customer_name, $booking_id, $vehicle) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Booking Cancelled - DriveNow</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            
            .header {
                background-color: #ffffff;
                padding: 30px 40px;
                text-align: center;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .logo {
                font-size: 28px;
                font-weight: 700;
                color: #000000;
                margin-bottom: 5px;
            }
            
            .tagline {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .cancellation-banner {
                background-color: #dc3545;
                color: #ffffff;
                padding: 20px 40px;
                text-align: center;
                font-size: 24px;
                font-weight: 600;
            }
            
            .content {
                padding: 40px;
            }
            
            .greeting {
                font-size: 18px;
                margin-bottom: 20px;
                color: #333;
            }
            
            .message {
                font-size: 16px;
                margin-bottom: 30px;
                color: #555;
            }
            
            .booking-details {
                background-color: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin: 20px 0;
            }
            
            .booking-details h3 {
                color: #dc3545;
                margin-bottom: 15px;
            }
            
            .contact-info {
                margin-top: 30px;
                padding: 20px;
                background-color: #f8f9fa;
                border-radius: 8px;
            }
            
            .footer {
                background-color: #f8f9fa;
                padding: 30px 40px;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">BOOK YOUR TRAVEL</div>
            </div>
            
            <div class="cancellation-banner">
                Booking Cancelled
            </div>
            
            <div class="content">
                <div class="greeting">Dear ' . htmlspecialchars($customer_name) . ',</div>
                
                <div class="message">
                    We regret to inform you that your car rental booking has been cancelled. 
                    This may be due to vehicle unavailability or other operational reasons.
                </div>
                
                <div class="booking-details">
                    <h3>Cancelled Booking Details:</h3>
                    <p><strong>Booking ID:</strong> #' . $booking_id . '</p>
                    <p><strong>Vehicle:</strong> ' . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') . '</p>
                    <p><strong>Cancellation Date:</strong> ' . date('F j, Y') . '</p>
                </div>
                
                <div class="message">
                    If you have already made any payments, please contact us for a refund. 
                    We apologize for any inconvenience this may have caused.
                </div>
                
                <div class="contact-info">
                    <h3>Need Help?</h3>
                    <p>If you have any questions or would like to make a new booking, please contact us:</p>
                    <ul style="margin-left: 20px; color: #555;">
                        <li>Phone: +254721459378</li>
                        <li>Email: info@drivenow.co.ke</li>
                        <li>Website: www.drivenow.co.ke</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer">
                <div>Powered by DriveNow</div>
            </div>
        </div>
    </body>
    </html>';
}

function getRejectionEmailTemplate($customer_name, $booking_id, $vehicle) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Booking Rejected - DriveNow</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            
            .header {
                background-color: #ffffff;
                padding: 30px 40px;
                text-align: center;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .logo {
                font-size: 28px;
                font-weight: 700;
                color: #000000;
                margin-bottom: 5px;
            }
            
            .tagline {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .rejection-banner {
                background-color: #dc3545;
                color: #ffffff;
                padding: 20px 40px;
                text-align: center;
                font-size: 24px;
                font-weight: 600;
            }
            
            .content {
                padding: 40px;
            }
            
            .greeting {
                font-size: 18px;
                margin-bottom: 20px;
                color: #333;
            }
            
            .message {
                font-size: 16px;
                margin-bottom: 30px;
                color: #555;
            }
            
            .booking-details {
                background-color: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin: 20px 0;
            }
            
            .booking-details h3 {
                color: #dc3545;
                margin-bottom: 15px;
            }
            
            .contact-info {
                margin-top: 30px;
                padding: 20px;
                background-color: #f8f9fa;
                border-radius: 8px;
            }
            
            .footer {
                background-color: #f8f9fa;
                padding: 30px 40px;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">BOOK YOUR TRAVEL</div>
            </div>
            
            <div class="rejection-banner">
                Booking Rejected
            </div>
            
            <div class="content">
                <div class="greeting">Dear ' . htmlspecialchars($customer_name) . ',</div>
                
                <div class="message">
                    We regret to inform you that your car rental booking has been rejected. 
                    This may be due to incomplete information, documentation issues, or other administrative reasons.
                </div>
                
                <div class="booking-details">
                    <h3>Rejected Booking Details:</h3>
                    <p><strong>Booking ID:</strong> #' . $booking_id . '</p>
                    <p><strong>Vehicle:</strong> ' . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') . '</p>
                    <p><strong>Rejection Date:</strong> ' . date('F j, Y') . '</p>
                </div>
                
                <div class="message">
                    If you have already made any payments, please contact us for a refund. 
                    You may submit a new booking with complete information if needed.
                </div>
                
                <div class="contact-info">
                    <h3>Need Help?</h3>
                    <p>If you have any questions or would like to make a new booking, please contact us:</p>
                    <ul style="margin-left: 20px; color: #555;">
                        <li>Phone: +254721459378</li>
                        <li>Email: info@drivenow.co.ke</li>
                        <li>Website: www.drivenow.co.ke</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer">
                <div>Powered by DriveNow</div>
            </div>
        </div>
    </body>
    </html>';
}

function getCompletionEmailTemplate($customer_name, $booking_id, $vehicle) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Booking Completed - DriveNow</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            
            .header {
                background-color: #ffffff;
                padding: 30px 40px;
                text-align: center;
                border-bottom: 1px solid #e0e0e0;
            }
            
            .logo {
                font-size: 28px;
                font-weight: 700;
                color: #000000;
                margin-bottom: 5px;
            }
            
            .tagline {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .completion-banner {
                background-color: #28a745;
                color: #ffffff;
                padding: 20px 40px;
                text-align: center;
                font-size: 24px;
                font-weight: 600;
            }
            
            .content {
                padding: 40px;
            }
            
            .greeting {
                font-size: 18px;
                margin-bottom: 20px;
                color: #333;
            }
            
            .message {
                font-size: 16px;
                margin-bottom: 30px;
                color: #555;
            }
            
            .booking-details {
                background-color: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin: 20px 0;
            }
            
            .booking-details h3 {
                color: #28a745;
                margin-bottom: 15px;
            }
            
            .contact-info {
                margin-top: 30px;
                padding: 20px;
                background-color: #f8f9fa;
                border-radius: 8px;
            }
            
            .footer {
                background-color: #f8f9fa;
                padding: 30px 40px;
                text-align: center;
                color: #666;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">DriveNow</div>
                <div class="tagline">BOOK YOUR TRAVEL</div>
            </div>
            
            <div class="completion-banner">
                Booking Completed
            </div>
            
            <div class="content">
                <div class="greeting">Dear ' . htmlspecialchars($customer_name) . ',</div>
                
                <div class="message">
                    Thank you for choosing DriveNow! Your car rental booking has been successfully completed. 
                    We hope you had a great experience with our service.
                </div>
                
                <div class="booking-details">
                    <h3>Completed Booking Details:</h3>
                    <p><strong>Booking ID:</strong> #' . $booking_id . '</p>
                    <p><strong>Vehicle:</strong> ' . htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') . '</p>
                    <p><strong>Completion Date:</strong> ' . date('F j, Y') . '</p>
                </div>
                
                <div class="message">
                    We appreciate your business and hope to serve you again in the future. 
                    If you enjoyed our service, please consider leaving us a review.
                </div>
                
                <div class="contact-info">
                    <h3>Need Help?</h3>
                    <p>If you have any questions or would like to make another booking, please contact us:</p>
                    <ul style="margin-left: 20px; color: #555;">
                        <li>Phone: +254721459378</li>
                        <li>Email: info@drivenow.co.ke</li>
                        <li>Website: www.drivenow.co.ke</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer">
                <div>Powered by DriveNow</div>
            </div>
        </div>
    </body>
    </html>';
}

// Clean up output buffer
ob_end_clean();
?> 