<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/mailer.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>📧 External Email Test (Gmail)</h2><pre>";

// Sending to the Gmail you mentioned
$to = 'vimann4@gmail.com'; 

echo "Sending from: " . MAIL_FROM . "\n";
echo "Sending to: $to\n";
echo "Using SMTP: " . SMTP_HOST . ":" . SMTP_PORT . "\n";
echo "-----\n";

// Force a raw SMTP test so we see the exact server response
$result = smtpSend(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_SECURE,
                   MAIL_FROM, MAIL_FROM_NAME, $to, 'Viman', 'Test to Gmail', 'Testing external delivery');

if ($result) {
    echo "\n<strong style='color:green;'>✅ Namecheap ACCEPTED the email for delivery!</strong>\n";
    echo "If it's not in your Gmail inbox or Spam folder, Gmail is silently dropping it due to DNS reputation.\n";
} else {
    echo "\n<strong style='color:red;'>❌ Namecheap REJECTED the email!</strong>\n";
    echo "Check your PHP error log (logs/php_errors.log) for the exact reason (e.g., Relay Denied).\n";
}
echo "</pre>";
