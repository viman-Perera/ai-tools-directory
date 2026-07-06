<?php
// api/ad-click.php — Track ad clicks via beacon
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    try {
        db()->prepare("UPDATE ads SET clicks = clicks + 1 WHERE id = ?")->execute([$id]);
    } catch (Exception $e) {
        // silently fail
    }
}

http_response_code(204);
exit;
