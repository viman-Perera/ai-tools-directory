<?php
require_once 'config.php';
require_once 'db.php';

$db = db();
$stmt = $db->query("SELECT id, email FROM newsletter WHERE unsubscribe_token IS NULL");
$subscribers = $stmt->fetchAll();

echo "Found " . count($subscribers) . " subscribers without tokens.\n";

foreach ($subscribers as $subscriber) {
    $token = bin2hex(random_bytes(16));
    $update = $db->prepare("UPDATE newsletter SET unsubscribe_token = ? WHERE id = ?");
    $update->execute([$token, $subscriber['id']]);
    echo "Updated {$subscriber['email']} with token: $token\n";
}

echo "Done.\n";
