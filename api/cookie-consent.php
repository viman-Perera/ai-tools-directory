<?php
// api/cookie-consent.php — Save cookie consent to DB
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}

session_start();
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

$sessionId   = session_id() ?: bin2hex(random_bytes(16));
$ip          = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$ip          = explode(',', $ip)[0];
$userAgent   = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
$necessary   = 1; // always required
$analytics   = (int)(bool)($input['analytics']   ?? false);
$marketing   = (int)(bool)($input['marketing']   ?? false);
$preferences = (int)(bool)($input['preferences'] ?? false);
$action      = in_array($input['action'] ?? '', ['accepted_all','rejected_all','custom','updated'])
               ? $input['action'] : 'custom';
$version     = '1.0';

$pdo = db();

// Check if session already has a consent record
$existing = $pdo->prepare("SELECT id FROM cookie_consents WHERE session_id = ? LIMIT 1");
$existing->execute([$sessionId]);
$existingId = $existing->fetchColumn();

if ($existingId) {
    // Update existing
    $pdo->prepare("UPDATE cookie_consents SET necessary=?,analytics=?,marketing=?,preferences=?,action=?,consent_version=?,updated_at=NOW() WHERE id=?")
        ->execute([$necessary, $analytics, $marketing, $preferences, 'updated', $version, $existingId]);
} else {
    // Insert new
    $pdo->prepare("INSERT INTO cookie_consents (session_id, ip_address, user_agent, necessary, analytics, marketing, preferences, action, consent_version) VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute([$sessionId, $ip, $userAgent, $necessary, $analytics, $marketing, $preferences, $action, $version]);
}

echo json_encode(['success' => true, 'session' => $sessionId]);
