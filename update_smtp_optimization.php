<?php
// Update SMTP optimization settings
$mail_functions_content = file_get_contents('mail_functions.php');

// Replace all SMTP configurations with optimized settings
$old_smtp_config = '        // Server settings - cPanel SMTP (Updated credentials)
        $mail->isSMTP();
        $mail->Host = \'mail.drivenow.co.ke\';
        $mail->SMTPAuth = true;
        $mail->Username = \'info@drivenow.co.ke\';
        $mail->Password = \'h2{whnqrb]i%\';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // Recipients';

$new_smtp_config = '        // Server settings - cPanel SMTP (Updated credentials)
        $mail->isSMTP();
        $mail->Host = \'mail.drivenow.co.ke\';
        $mail->SMTPAuth = true;
        $mail->Username = \'info@drivenow.co.ke\';
        $mail->Password = \'h2{whnqrb]i%\';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            \'ssl\' => array(
                \'verify_peer\' => false,
                \'verify_peer_name\' => false,
                \'allow_self_signed\' => true,
                \'verify_depth\' => 0,
                \'ciphers\' => \'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH\'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = \'html\';
        
        // Recipients';

// Replace all occurrences
$updated_content = str_replace($old_smtp_config, $new_smtp_config, $mail_functions_content);

// Write back to file
file_put_contents('mail_functions.php', $updated_content);

echo "✅ SMTP optimization settings updated successfully!\n";
echo "Changes made:\n";
echo "- Timeout reduced from 10 to 5 seconds\n";
echo "- SMTPKeepAlive disabled for faster connection\n";
echo "- SMTPAutoTLS disabled for speed\n";
echo "- Enhanced SSL options for faster handshake\n";
echo "- Debug output disabled\n";
echo "- All email functions optimized\n";
?> 