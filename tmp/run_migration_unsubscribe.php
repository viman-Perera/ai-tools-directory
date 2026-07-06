<?php
require_once 'config.php';
require_once 'db.php';

$db = db();

try {
    // Add the column if it doesn't exist
    $db->exec("ALTER TABLE newsletter ADD COLUMN IF NOT EXISTS unsubscribe_token VARCHAR(64) DEFAULT NULL AFTER email");
    echo "Column 'unsubscribe_token' checked/added.\n";

    // Populate tokens for existing records
    $stmt = $db->query("SELECT id, email FROM newsletter WHERE unsubscribe_token IS NULL");
    $subscribers = $stmt->fetchAll();

    echo "Found " . count($subscribers) . " subscribers needing tokens.\n";

    foreach ($subscribers as $subscriber) {
        $token = bin2hex(random_bytes(16));
        $update = $db->prepare("UPDATE newsletter SET unsubscribe_token = ? WHERE id = ?");
        $update->execute([$token, $subscriber['id']]);
        echo "Updated {$subscriber['email']}.\n";
    }

    echo "Migration complete.\n";
} catch (Exception $e) {
    echo "Error during migration: " . $e->getMessage() . "\n";
}
