<?php
require_once 'config.php';
require_once 'db.php';
$db = db();
$s = $db->query('SELECT id, email, unsubscribe_token, is_active FROM newsletter LIMIT 10')->fetchAll();
file_put_contents('tmp/check_newsletter.json', json_encode($s, JSON_PRETTY_PRINT));
echo "Data written to tmp/check_newsletter.json";
