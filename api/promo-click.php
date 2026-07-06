<?php
// api/promo-click.php — tracks promo clicks and redirects
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

$id  = (int)($_GET['id'] ?? 0);
$url = $_GET['redirect'] ?? '';

if ($id > 0) {
    db()->prepare("UPDATE promotions SET click_count = click_count + 1 WHERE id = ?")->execute([$id]);
}

if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
    header('Location: ' . $url, true, 302);
} else {
    header('Location: ../deals.php');
}
exit;
