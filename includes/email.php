<?php
/**
 * Email sending functionality
 */

function send_email($to, $subject, $message) {
    $headers = "From: no-reply@yourdomain.com\r\n";
    $headers .= "Reply-To: no-reply@yourdomain.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    // Uncomment to use PHP's mail() function
    // return mail($to, $subject, $message, $headers);
    
    // For debugging - log instead of sending
    error_log("Email would be sent to: $to\nSubject: $subject\nMessage: $message");
    return true;
}