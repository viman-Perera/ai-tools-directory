<?php
require 'config.php';
require 'db.php';
$pdo = db();
$sql = file_get_contents('promotions-setup.sql');
$queries = array_filter(array_map('trim', explode(';', $sql)));
foreach ($queries as $q) {
    if ($q) {
        try { $pdo->exec($q); } catch (Exception $e) { echo "Error: " . $e->getMessage() . "\n"; }
    }
}
echo "Promotions table created and seed data inserted successfully.\n";
