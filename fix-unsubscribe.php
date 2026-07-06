<?php
require_once 'config.php';
require_once 'db.php';

$db = db();

echo "<h2>Unsubscribe System Migration</h2><pre>";

try {
    // 1. Add column if it doesn't exist
    try {
        $db->exec("ALTER TABLE newsletter ADD COLUMN unsubscribe_token VARCHAR(64) DEFAULT NULL AFTER email");
        echo "✅ Column 'unsubscribe_token' added.\n";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "ℹ️ Column 'unsubscribe_token' already exists.\n";
        } else {
            throw $e;
        }
    }

    // 2. Populate tokens for existing records
    $stmt = $db->query("SELECT id, email FROM newsletter WHERE unsubscribe_token IS NULL OR unsubscribe_token = ''");
    $subscribers = $stmt->fetchAll();

    echo "📊 Found " . count($subscribers) . " subscribers needing tokens.\n";

    $count = 0;
    foreach ($subscribers as $subscriber) {
        $token = bin2hex(random_bytes(16));
        $update = $db->prepare("UPDATE newsletter SET unsubscribe_token = ? WHERE id = ?");
        $update->execute([$token, $subscriber['id']]);
        $count++;
    }
    echo "✅ Successfully generated tokens for $count subscribers.\n";

    echo "\n🚀 Migration complete! Your unsubscribe system is now fully active.";
    echo "\n\n<a href='" . SITE_URL . "' style='padding:10px 20px; background:#7B2FFF; color:#fff; text-decoration:none; border-radius:8px;'>Return to Site</a>";

} catch (Exception $e) {
    echo "❌ Error during migration: " . $e->getMessage() . "\n";
    echo "If you saw 'Duplicate column', it means the column is already there. The tokens might still need to be generated if they are empty.";
}
echo "</pre>";
