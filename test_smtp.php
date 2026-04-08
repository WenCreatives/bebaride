<?php
// Standalone SMTP test script for DriveNow
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'mail.drivenow.co.ke';
    $mail->SMTPAuth = true;
    $mail->Username = 'info@drivenow.co.ke';
    $mail->Password = 'a0i6IjXj7@;G8W';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = 'html';

    $mail->setFrom('info@drivenow.co.ke', 'DriveNow SMTP Test');
    $mail->addAddress('info@drivenow.co.ke', 'DriveNow Admin'); // Change to your test recipient if needed

    $mail->isHTML(true);
    $mail->Subject = 'SMTP Test Email from DriveNow';
    $mail->Body    = '<h2>This is a test email sent via SMTP from DriveNow server.</h2>';
    $mail->AltBody = 'This is a test email sent via SMTP from DriveNow server.';

    $mail->send();
    echo '<h3>Message has been sent successfully!</h3>';
} catch (Exception $e) {
    echo '<h3>Message could not be sent.</h3>';
    echo 'Mailer Error: ' . $mail->ErrorInfo;
} 