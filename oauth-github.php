<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function oauthError($msg) {
    $_SESSION['oauth_error'] = $msg;
    header('Location: ' . SITE_URL . '/login'); exit;
}

// ---- Step 1: Redirect to GitHub ----
if (!isset($_GET['code'])) {
    if (!GITHUB_CLIENT_ID) oauthError('GitHub OAuth not configured. Add GITHUB_CLIENT_ID to config.php');
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $params = http_build_query([
        'client_id'    => GITHUB_CLIENT_ID,
        'redirect_uri' => GITHUB_REDIRECT_URI,
        'scope'        => 'read:user user:email',
        'state'        => $state,
    ]);
    header('Location: https://github.com/login/oauth/authorize?' . $params); exit;
}

// ---- Step 2: Handle callback ----
if (!isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    oauthError('Invalid OAuth state. Please try again.');
}
unset($_SESSION['oauth_state']);

// Exchange code for token
$tokenResp = file_get_contents('https://github.com/login/oauth/access_token', false, stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
        'content' => http_build_query([
            'client_id'     => GITHUB_CLIENT_ID,
            'client_secret' => GITHUB_CLIENT_SECRET,
            'code'          => $_GET['code'],
            'redirect_uri'  => GITHUB_REDIRECT_URI,
        ]),
    ]
]));
if (!$tokenResp) oauthError('Failed to connect to GitHub.');
$token = json_decode($tokenResp, true);
if (empty($token['access_token'])) oauthError('GitHub did not return an access token.');

$accessToken = $token['access_token'];

// Get user info
$ghResp = file_get_contents('https://api.github.com/user', false, stream_context_create([
    'http' => ['header' => "Authorization: Bearer $accessToken\r\nUser-Agent: " . SITE_NAME . "\r\n"]
]));
if (!$ghResp) oauthError('Failed to get user info from GitHub.');
$ghUser = json_decode($ghResp, true);

// Get primary verified email
$emailResp = file_get_contents('https://api.github.com/user/emails', false, stream_context_create([
    'http' => ['header' => "Authorization: Bearer $accessToken\r\nUser-Agent: " . SITE_NAME . "\r\n"]
]));
$emails = json_decode($emailResp ?: '[]', true);
$email  = null;
foreach ((array)$emails as $e) {
    if ($e['primary'] && $e['verified']) { $email = strtolower($e['email']); break; }
}
if (!$email && !empty($ghUser['email'])) $email = strtolower($ghUser['email']);
if (!$email) oauthError('Could not get a verified email from your GitHub account. Please make your email public in GitHub settings.');

$name       = $ghUser['name'] ?? $ghUser['login'] ?? explode('@',$email)[0];
$providerId = (string)$ghUser['id'];
$avatar     = $ghUser['avatar_url'] ?? null;

$db = db();

// Check existing OAuth link
$oauthStmt = $db->prepare("SELECT user_id FROM oauth_accounts WHERE provider='github' AND provider_id=? LIMIT 1");
$oauthStmt->execute([$providerId]);
$existing = $oauthStmt->fetch();

if ($existing) {
    $userStmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $userStmt->execute([$existing['user_id']]);
    $user = $userStmt->fetch();
    
    if (!$user) {
        // Orphaned link — user was deleted
        $db->prepare("DELETE FROM oauth_accounts WHERE provider='github' AND provider_id=?")->execute([$providerId]);
        $existing = false; 
    } elseif ($user['is_active'] == 0) {
        oauthError('Account disabled. Contact support.');
    }
}

if (!$existing) {
    $emailStmt = $db->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $emailStmt->execute([$email]);
    $user = $emailStmt->fetch();
    if ($user) {
        $db->prepare("INSERT IGNORE INTO oauth_accounts (user_id,provider,provider_id) VALUES (?,?,?)")
           ->execute([$user['id'], 'github', $providerId]);
    } else {
        $colors = ['#00E5FF','#7B2FFF','#FF3CAC','#00FF94','#FF9F1C'];
        $color  = $colors[array_rand($colors)];
        $db->prepare("INSERT INTO users (name,email,password_hash,role,is_active,avatar_color,avatar_url,chat_credits,verified) VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$name, $email, '', 'user', 1, $color, $avatar, 20, 1]);
        $userId = $db->lastInsertId();
        $db->prepare("INSERT INTO oauth_accounts (user_id,provider,provider_id) VALUES (?,?,?)")
           ->execute([$userId, 'github', $providerId]);
        $userStmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
    }
}

if ($avatar) $db->prepare("UPDATE users SET avatar_url=? WHERE id=?")->execute([$avatar, $user['id']]);
$db->prepare("UPDATE users SET last_login=NOW(), verified=1 WHERE id=?")->execute([$user['id']]);

$_SESSION['user_id']       = $user['id'];
$_SESSION['user_name']     = $user['name'];
$_SESSION['user_email']    = $user['email'];
$_SESSION['user_color']    = $user['avatar_color'] ?? '#00E5FF';
$_SESSION['user_avatar']   = $user['avatar_url'] ?? $avatar;
$_SESSION['user_role']     = $user['role'];
$_SESSION['user_verified'] = 1;

header('Location: ' . SITE_URL . '/chat?welcome=1'); exit;
