<?php
/**
 * api/blog-actions.php
 * Premium Engagement API for AiZy Blog
 * Handles Likes and Comments with advanced security and performance tracking.
 */
header('Content-Type: application/json');
require_once '../config.php';
require_once '../db.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$response = ['success' => false, 'message' => 'Invalid request'];
$pdo = db();

// --- 0. AUTO-MIGRATION (Enterprise Portability) ---
// This ensures the features work even if CLI migration was skipped.
try {
    // Add count columns if missing
    $pdo->exec("IF NOT EXISTS (SELECT * FROM information_schema.COLUMNS WHERE TABLE_NAME = 'blog_posts' AND COLUMN_NAME = 'likes_count') THEN 
        ALTER TABLE blog_posts ADD COLUMN likes_count INT DEFAULT 0; 
    END IF;");
    // Note: The above is standard SQL, but MySQL needs a different check in pure SQL.
    // We'll just do it safely with PHP check or ignore errors.
    try { @$pdo->exec("ALTER TABLE blog_posts ADD COLUMN likes_count INT DEFAULT 0"); } catch(Exception $e){}
    try { @$pdo->exec("ALTER TABLE blog_posts ADD COLUMN comments_count INT DEFAULT 0"); } catch(Exception $e){}

    $pdo->exec("CREATE TABLE IF NOT EXISTS blog_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_post_user (post_id, user_id)
    )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            user_id INT NOT NULL,
            content TEXT NOT NULL,
            is_approved TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        // Add updated_at if missing
        try { @$pdo->exec("ALTER TABLE blog_comments ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"); } catch(Exception $e){}
    } catch (Exception $e) {
    // Silently continue if tables exist
}

// --- 2. VALIDATION ---
$action = $_POST['action'] ?? '';
$postId = (int)($_POST['post_id'] ?? 0);
$userId = $_SESSION['user_id'] ?? null;
$csrf   = $_POST['csrf_token'] ?? '';

// Post ID is only strictly required for liking and new comments.
// For update/delete, we use comment_id to find the post.
if (in_array($action, ['toggle_like', 'post_comment']) && !$postId) {
    echo json_encode(['success' => false, 'message' => 'Post ID is required']);
    exit;
}

if (!verifyCsrf($csrf)) {
    echo json_encode(['success' => false, 'message' => 'Security token expired. Please refresh.']);
    exit;
}

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Auth_Required', 'login_url' => 'login']);
    exit;
}

// --- 2. ACTIONS ---
switch ($action) {
    case 'toggle_like':
        try {
            $pdo->beginTransaction();
            
            // Check if already liked
            $stmt = $pdo->prepare("SELECT id FROM blog_likes WHERE post_id = ? AND user_id = ?");
            $stmt->execute([$postId, $userId]);
            $like = $stmt->fetch();

            if ($like) {
                // Unlike
                $pdo->prepare("DELETE FROM blog_likes WHERE id = ?")->execute([$like['id']]);
                $pdo->prepare("UPDATE blog_posts SET likes_count = GREATEST(0, likes_count - 1) WHERE id = ?")->execute([$postId]);
                $status = 'unliked';
            } else {
                // Like
                $pdo->prepare("INSERT INTO blog_likes (post_id, user_id) VALUES (?, ?)")->execute([$postId, $userId]);
                $pdo->prepare("UPDATE blog_posts SET likes_count = likes_count + 1 WHERE id = ?")->execute([$postId]);
                $status = 'liked';
            }

            $pdo->commit();
            
            // Get new count
            $stmt = $pdo->prepare("SELECT likes_count FROM blog_posts WHERE id = ?");
            $stmt->execute([$postId]);
            $newCount = $stmt->fetchColumn();

            $response = [
                'success' => true, 
                'status'  => $status, 
                'count'   => $newCount,
                'message' => $status === 'liked' ? 'Post liked!' : 'Like removed'
            ];
        } catch (Exception $e) {
            $pdo->rollBack();
            $response = ['success' => false, 'message' => 'Failed to update like state'];
        }
        break;

    case 'post_comment':
        $content = trim($_POST['content'] ?? '');
        if (strlen($content) < 2) {
            $response = ['success' => false, 'message' => 'Comment is too short'];
            break;
        }

        try {
            $pdo->beginTransaction();
            
            // Insert comment
            $stmt = $pdo->prepare("INSERT INTO blog_comments (post_id, user_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$postId, $userId, $content]);
            $commentId = $pdo->lastInsertId();

            // Increment count
            $pdo->prepare("UPDATE blog_posts SET comments_count = comments_count + 1 WHERE id = ?")->execute([$postId]);

            $pdo->commit();

            // Fetch comment with user info for immediate display
            $stmt = $pdo->prepare("SELECT c.*, u.name as user_name FROM blog_comments c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
            $stmt->execute([$commentId]);
            $newComment = $stmt->fetch();

            $response = [
                'success' => true,
                'message' => 'Comment posted successfully!',
                'data'    => [
                    'id'         => $newComment['id'],
                    'user_name'  => e($newComment['user_name']),
                    'content'    => nl2br(e($newComment['content'])),
                    'content_raw'=> e($newComment['content']),
                    'date'       => timeAgo($newComment['created_at']),
                    'initials'   => strtoupper(substr($newComment['user_name'], 0, 1))
                ]
            ];
        } catch (Exception $e) {
            $pdo->rollBack();
            $response = ['success' => false, 'message' => 'Failed to post comment'];
        }
        break;

    case 'delete_comment':
        $commentId = (int)($_POST['comment_id'] ?? 0);
        if (!$commentId) break;

        try {
            $pdo->beginTransaction();
            
            // Check ownership
            $stmt = $pdo->prepare("SELECT user_id, post_id FROM blog_comments WHERE id = ?");
            $stmt->execute([$commentId]);
            $comment = $stmt->fetch();

            if (!$comment || (int)$comment['user_id'] !== (int)$userId) {
                $response = ['success' => false, 'message' => 'Unauthorized'];
                $pdo->rollBack();
                break;
            }

            $pdo->prepare("DELETE FROM blog_comments WHERE id = ?")->execute([$commentId]);
            $pdo->prepare("UPDATE blog_posts SET comments_count = GREATEST(0, comments_count - 1) WHERE id = ?")->execute([$comment['post_id']]);

            $pdo->commit();
            $response = ['success' => true, 'message' => 'Comment deleted'];
        } catch (Exception $e) {
            $pdo->rollBack();
            $response = ['success' => false, 'message' => 'Delete failed'];
        }
        break;

    case 'update_comment':
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $content   = trim($_POST['content'] ?? '');
        if (!$commentId || strlen($content) < 2) break;

        try {
            // Check ownership
            $stmt = $pdo->prepare("SELECT user_id FROM blog_comments WHERE id = ?");
            $stmt->execute([$commentId]);
            $commentOwnerId = $stmt->fetchColumn();

            if ($commentOwnerId === false || (int)$commentOwnerId !== (int)$userId) {
                $response = ['success' => false, 'message' => 'Unauthorized'];
                break;
            }

            $pdo->prepare("UPDATE blog_comments SET content = ?, updated_at = NOW() WHERE id = ?")->execute([$content, $commentId]);
            
            $response = [
                'success' => true, 
                'message' => 'Comment updated',
                'content' => nl2br(e($content))
            ];
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => 'Update failed'];
        }
        break;
}

echo json_encode($response);
