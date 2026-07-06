<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect back to where user came from
$back = $_GET['back'] ?? SITE_URL . '/tools';

// Must be logged in
if (empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/login?redirect=' . urlencode($back)); exit;
}

$toolId = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if ($toolId) {
    $db  = db();
    $chk = $db->prepare("SELECT id FROM favorites WHERE user_id=? AND tool_id=? LIMIT 1");
    $chk->execute([$userId, $toolId]);
    $existing = $chk->fetch();

    if ($existing) {
        $db->prepare("DELETE FROM favorites WHERE id=?")->execute([$existing['id']]);
        $_SESSION['fav_msg'] = 'removed';
    } else {
        $db->prepare("INSERT INTO favorites (user_id, tool_id, folder) VALUES (?,?,'General')")->execute([$userId, $toolId]);
        $_SESSION['fav_msg'] = 'added';
    }
}

header('Location: ' . $back);
exit;


// ---- TOGGLE ----
if ($action === 'toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) { echo json_encode(['error'=>'login_required']); exit; }
    $toolId = (int)($input['tool_id'] ?? 0);
    $folder = trim($input['folder'] ?? 'General') ?: 'General';
    if (!$toolId) { echo json_encode(['error'=>'no_tool_id']); exit; }
    try {
        $chk = $db->prepare("SELECT id FROM favorites WHERE user_id=? AND tool_id=? LIMIT 1");
        $chk->execute([$userId, $toolId]);
        $existing = $chk->fetch();
        if ($existing) {
            $db->prepare("DELETE FROM favorites WHERE id=?")->execute([$existing['id']]);
            echo json_encode(['status'=>'removed','tool_id'=>$toolId]);
        } else {
            $db->prepare("INSERT INTO favorites (user_id,tool_id,folder) VALUES (?,?,?)")->execute([$userId,$toolId,$folder]);
            echo json_encode(['status'=>'added','tool_id'=>$toolId,'folder'=>$folder]);
        }
    } catch (Exception $e) {
        echo json_encode(['error'=>'db_error','msg'=>$e->getMessage()]);
    }
    exit;
}

// ---- MOVE ----
if ($action === 'move' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$userId) { echo json_encode(['error'=>'login_required']); exit; }
    $toolId = (int)($input['tool_id'] ?? 0);
    $folder = trim($input['folder'] ?? 'General');
    $db->prepare("UPDATE favorites SET folder=? WHERE user_id=? AND tool_id=?")->execute([$folder,$userId,$toolId]);
    echo json_encode(['status'=>'moved','folder'=>$folder]);
    exit;
}

// ---- LIST ----
if ($action === 'list') {
    if (!$userId) { echo json_encode(['favorites',[]]); exit; }
    $stmt = $db->prepare("SELECT f.*,t.name,t.slug,t.short_description,t.logo_url,t.model_type,t.pricing,t.rating_avg,t.website_url,c.name as category_name
        FROM favorites f JOIN tools t ON f.tool_id=t.id LEFT JOIN categories c ON t.category_id=c.id
        WHERE f.user_id=? AND t.is_active=1 ORDER BY f.folder,f.created_at DESC");
    $stmt->execute([$userId]);
    echo json_encode(['favorites'=>$stmt->fetchAll()]);
    exit;
}

echo json_encode(['error'=>'unknown','action'=>$action,'user'=>$userId]);
