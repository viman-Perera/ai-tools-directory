<?php
require_once 'config.php';
echo "DB_USER: " . DB_USER . "\n";
echo "DB_HOST: " . DB_HOST . "\n";
echo "DB_NAME: " . DB_NAME . "\n";

require_once 'db.php';
try {
    $db = db();
    echo "Connection successful!\n";
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
