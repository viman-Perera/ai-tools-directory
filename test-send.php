<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/mailer.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>📧 Real Email Send Test</h2><pre>";

$to      = SMTP_USER; // Send to yourself
$toName  = 'AiZy Test';
$subject = 'AiZy SMTP Test - ' . date('H:i:s');
$body    = '<h2>Hello from AiZy!</h2><p>If you received this email, your SMTP is working perfectly on your live server.</p><p>Sent at: ' . date('Y-m-d H:i:s') . '</p>';

echo "Sending test email to: $to\n";
echo "Subject: $subject\n";
echo "SMTP: " . SMTP_HOST . ":" . SMTP_PORT . " (" . SMTP_SECURE . ")\n";
echo "-----\n\n";

$result = sendEmail($to, $toName, $subject, $body);

if ($result) {
    echo "\n<strong style='color:green;'>✅ EMAIL SENT SUCCESSFULLY!</strong>\n";
    echo "Check the inbox of: $to\n";
} else {
    echo "\n<strong style='color:red;'>❌ EMAIL FAILED TO SEND</strong>\n";
    echo "Check PHP error log for details.\n";
    
    // Show last error
    $lastError = error_get_last();
    if ($lastError) {
        echo "\nLast PHP Error:\n";
        echo "  Type: " . $lastError['type'] . "\n";
        echo "  Message: " . $lastError['message'] . "\n";
        echo "  File: " . $lastError['file'] . "\n";
        echo "  Line: " . $lastError['line'] . "\n";
    }
}
echo "</pre>";
