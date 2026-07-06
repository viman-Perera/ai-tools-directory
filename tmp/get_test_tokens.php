<?php
require_once 'config.php';
require_once 'db.php';
$db = db();
$s = $db->query('SELECT email, unsubscribe_token FROM newsletter WHERE is_active = 1 LIMIT 5')->fetchAll();
echo json_encode($s, JSON_PRETTY_PRINT);
