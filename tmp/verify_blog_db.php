<?php
require_once 'config.php';
require_once 'db.php';
$db = db();
$tables = ['blog_likes', 'blog_comments'];
$results = [];
foreach ($tables as $t) {
    try {
        $db->query("SELECT 1 FROM $t LIMIT 1");
        $results[$t] = "Exists";
    } catch (Exception $e) {
        $results[$t] = "Missing: " . $e->getMessage();
    }
}

// Check columns in blog_posts
try {
    $db->query("SELECT likes_count, comments_count FROM blog_posts LIMIT 1");
    $results['blog_posts_columns'] = "Exists";
} catch (Exception $e) {
    $results['blog_posts_columns'] = "Missing: " . $e->getMessage();
}

file_put_contents('tmp/check_blog_db.json', json_encode($results, JSON_PRETTY_PRINT));
echo "Check complete. See tmp/check_blog_db.json";
