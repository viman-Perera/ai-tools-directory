<?php
// api/favorites.php — Toggle and fetch favorites
ob_start(); // Buffer ALL output so PHP warnings don't break JSON
error_reporting(0); // Suppress warnings from appearing in response

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

ob_clean(); // Discard any output from includes (warnings etc.)

$userId = $_SESSION['user_id'] ?? null;

// Support both JSON body and FormData
$input = [];
$raw = file_get_contents('php://input');
if ($raw) {
    $decoded = json_decode($raw, true);
    if ($decoded) $input = $decoded;
}
// Merge with $_POST (FormData)
$input = array_merge($input, $_POST);

$action = $input['action'] ?? $_GET['action'] ?? '';
$db     = db();

// ---- TOGGLE ----
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) {
        echo json_encode(['error' => 'login_required']);
        exit;
    }
    $toolId = (int)($input['tool_id'] ?? 0);
    $folder = trim($input['folder'] ?? 'General') ?: 'General';

    if (!$toolId) {
        echo json_encode(['error' => 'invalid', 'msg' => 'no tool_id']);
        exit;
    }

    try {
        $check = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND tool_id = ? LIMIT 1");
        $check->execute([$userId, $toolId]);
        $existing = $check->fetch();

        if ($existing) {
            $db->prepare("DELETE FROM favorites WHERE id = ?")->execute([$existing['id']]);
            echo json_encode(['status' => 'removed', 'tool_id' => $toolId]);
        } else {
            $db->prepare("INSERT INTO favorites (user_id, tool_id, folder) VALUES (?,?,?)")
               ->execute([$userId, $toolId, $folder]);
            echo json_encode(['status' => 'added', 'tool_id' => $toolId, 'folder' => $folder]);
        }
    } catch (Exception $e) {
        echo json_encode(['error' => 'db_error', 'msg' => $e->getMessage()]);
    }
    exit;
}

// ---- MOVE TO FOLDER ----
if ($action === 'move' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) { echo json_encode(['error' => 'login_required']); exit; }
    $toolId    = (int)($input['tool_id'] ?? 0);
    $newFolder = trim($input['folder'] ?? 'General');
    $db->prepare("UPDATE favorites SET folder = ? WHERE user_id = ? AND tool_id = ?")
       ->execute([$newFolder, $userId, $toolId]);
    echo json_encode(['status' => 'moved', 'folder' => $newFolder]);
    exit;
}

// ---- CHECK if favorited ----
if ($action === 'check') {
    if (!$userId) { echo json_encode(['favorited' => false]); exit; }
    $toolId = (int)($_GET['tool_id'] ?? 0);
    $check  = $db->prepare("SELECT folder FROM favorites WHERE user_id = ? AND tool_id = ? LIMIT 1");
    $check->execute([$userId, $toolId]);
    $row = $check->fetch();
    echo json_encode(['favorited' => !!$row, 'folder' => $row['folder'] ?? null]);
    exit;
}

// ---- GET all favorites ----
if ($action === 'list') {
    if (!$userId) { echo json_encode(['favorites' => []]); exit; }
    $stmt = $db->prepare("SELECT f.*, t.name, t.slug, t.short_description, t.logo_url, t.model_type, t.pricing, t.rating_avg, t.website_url, c.name as category_name
        FROM favorites f
        JOIN tools t ON f.tool_id = t.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE f.user_id = ? AND t.is_active = 1
        ORDER BY f.folder, f.created_at DESC");
    $stmt->execute([$userId]);
    echo json_encode(['favorites' => $stmt->fetchAll()]);
    exit;
}

echo json_encode(['error' => 'unknown_action', 'received' => $action]);


// ---- TOGGLE ----
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) { echo json_encode(['error' => 'login_required']); exit; }
    $toolId = (int)($_POST['tool_id'] ?? 0);
    $folder = trim($_POST['folder'] ?? 'General');
    $folder = $folder ?: 'General';
    if (!$toolId) { echo json_encode(['error' => 'invalid']); exit; }

    // Check if already favorited
    $check = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND tool_id = ? LIMIT 1");
    $check->execute([$userId, $toolId]);
    $existing = $check->fetch();

    if ($existing) {
        $db->prepare("DELETE FROM favorites WHERE id = ?")->execute([$existing['id']]);
        echo json_encode(['status' => 'removed', 'tool_id' => $toolId]);
    } else {
        $db->prepare("INSERT INTO favorites (user_id, tool_id, folder) VALUES (?,?,?)")
           ->execute([$userId, $toolId, $folder]);
        echo json_encode(['status' => 'added', 'tool_id' => $toolId, 'folder' => $folder]);
    }
    exit;
}

// ---- MOVE TO FOLDER ----
if ($action === 'move' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) { echo json_encode(['error' => 'login_required']); exit; }
    $toolId    = (int)($_POST['tool_id'] ?? 0);
    $newFolder = trim($_POST['folder'] ?? 'General');
    $db->prepare("UPDATE favorites SET folder = ? WHERE user_id = ? AND tool_id = ?")
       ->execute([$newFolder, $userId, $toolId]);
    echo json_encode(['status' => 'moved', 'folder' => $newFolder]);
    exit;
}

// ---- CHECK if favorited ----
if ($action === 'check') {
    if (!$userId) { echo json_encode(['favorited' => false]); exit; }
    $toolId = (int)($_GET['tool_id'] ?? 0);
    $check  = $db->prepare("SELECT folder FROM favorites WHERE user_id = ? AND tool_id = ? LIMIT 1");
    $check->execute([$userId, $toolId]);
    $row = $check->fetch();
    echo json_encode(['favorited' => !!$row, 'folder' => $row['folder'] ?? null]);
    exit;
}

// ---- GET all favorites ----
if ($action === 'list') {
    if (!$userId) { echo json_encode(['favorites' => []]); exit; }
    $stmt = $db->prepare("SELECT f.*, t.name, t.slug, t.short_description, t.logo_url, t.model_type, t.pricing, t.rating_avg, t.website_url, c.name as category_name
        FROM favorites f
        JOIN tools t ON f.tool_id = t.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE f.user_id = ? AND t.is_active = 1
        ORDER BY f.folder, f.created_at DESC");
    $stmt->execute([$userId]);
    echo json_encode(['favorites' => $stmt->fetchAll()]);
    exit;
}

echo json_encode(['error' => 'unknown action']);
