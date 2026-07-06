<?php
// Creates the newsletter table on the live server if it doesn't exist
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Newsletter Table Fix</h2><pre>";

$pdo = db();

// Check both possible names
foreach (['newsletter', 'newsletter_subscribers'] as $t) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        echo "✅ Table '$t' exists ($count rows)\n";
    } catch (Exception $e) {
        echo "❌ Table '$t' — MISSING\n";
    }
}

// Create the correct table if missing
echo "\nCreating 'newsletter' table (if not exists)...\n";
$pdo->exec("CREATE TABLE IF NOT EXISTS newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(200) NOT NULL UNIQUE,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

$count = $pdo->query("SELECT COUNT(*) FROM newsletter")->fetchColumn();
echo "✅ 'newsletter' table ready ($count rows)\n";

echo "\nDone!</pre>";
