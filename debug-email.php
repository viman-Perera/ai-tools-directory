<?php
// Email Debug — upload this to your live server and visit it in browser
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

echo "<h2>🔍 Email System Debug</h2><pre>";

// 1. Check SMTP config
echo "=== SMTP CONFIG ===\n";
echo "SMTP_HOST:    " . SMTP_HOST . "\n";
echo "SMTP_PORT:    " . SMTP_PORT . "\n";
echo "SMTP_SECURE:  " . SMTP_SECURE . "\n";
echo "SMTP_USER:    " . SMTP_USER . "\n";
echo "MAIL_DEV_MODE: " . (MAIL_DEV_MODE ? 'TRUE (EMAILS DISABLED!)' : 'false (sending real emails)') . "\n";
echo "SMTP_ENABLED:  " . (defined('SMTP_ENABLED') ? (SMTP_ENABLED ? 'true' : 'FALSE (EMAILS DISABLED!)') : 'NOT DEFINED (defaults to enabled)') . "\n";
echo "\n";

// 2. Check required tables
echo "=== DATABASE TABLES ===\n";
$pdo = db();
$tables = ['users', 'password_resets', 'email_verifications', 'newsletter_subscribers', 'sponsorships', 'sponsorship_packages'];
foreach ($tables as $t) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        echo "✅ $t — exists ($count rows)\n";
    } catch (Exception $e) {
        echo "❌ $t — MISSING! Error: " . $e->getMessage() . "\n";
    }
}
echo "\n";

// 3. Test sending a real email
echo "=== SEND TEST EMAIL ===\n";
$testTo = SMTP_USER;
$result = sendEmail($testTo, 'Debug Test', 'AiZy Debug Test ' . date('H:i:s'), '<p>Debug test email sent at ' . date('Y-m-d H:i:s') . '</p>');
echo "sendEmail() returned: " . ($result ? '✅ TRUE (sent!)' : '❌ FALSE (failed!)') . "\n";

// 4. Check PHP error log
echo "\n=== RECENT PHP ERRORS ===\n";
$logFile = __DIR__ . '/logs/php_errors.log';
if (file_exists($logFile)) {
    $lines = file($logFile);
    $last10 = array_slice($lines, -10);
    foreach ($last10 as $line) {
        echo htmlspecialchars(trim($line)) . "\n";
    }
} else {
    echo "No error log found at: $logFile\n";
}

echo "</pre>";
