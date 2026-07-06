<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

function oauthError($msg) {
    $_SESSION['oauth_error'] = $msg;
    header('Location: ' . SITE_URL . '/login'); exit;
}

// ---- Step 1: Redirect to Google ----
if (!isset($_GET['code'])) {
    if (!GOOGLE_CLIENT_ID) oauthError('Google OAuth not configured. Add GOOGLE_CLIENT_ID to config.php');
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $params = http_build_query([
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params); exit;
}

// ---- Step 2: Handle callback ----
if (!isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    oauthError('Invalid OAuth state. Please try again.');
}
unset($_SESSION['oauth_state']);

// Exchange code for access token
$tokenResp = file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query([
            'code'          => $_GET['code'],
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'grant_type'    => 'authorization_code',
        ]),
    ]
]));

if (!$tokenResp) oauthError('Failed to connect to Google. Please try again.');
$token = json_decode($tokenResp, true);
if (empty($token['access_token'])) oauthError('Google did not return an access token.');

// Get user info
$userResp = file_get_contents('https://www.googleapis.com/oauth2/v3/userinfo', false, stream_context_create([
    'http' => ['header' => "Authorization: Bearer {$token['access_token']}\r\n"]
]));
if (!$userResp) oauthError('Failed to get user info from Google.');
$gUser = json_decode($userResp, true);

if (empty($gUser['email'])) oauthError('Could not get email from Google account.');

$db         = db();
$email      = strtolower(trim($gUser['email']));
$name       = $gUser['name'] ?? $gUser['given_name'] ?? explode('@',$email)[0];
$providerId = $gUser['sub'];
$avatar     = $gUser['picture'] ?? null;

// Check if OAuth account exists
$oauthStmt = $db->prepare("SELECT oa.user_id FROM oauth_accounts oa WHERE oa.provider='google' AND oa.provider_id=? LIMIT 1");
$oauthStmt->execute([$providerId]);
$existing = $oauthStmt->fetch();

if ($existing) {
    // Existing OAuth user — log in
    $userStmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $userStmt->execute([$existing['user_id']]);
    $user = $userStmt->fetch();
    
    if (!$user) {
        // Linked user is GONE (deleted from users table) — clean up orphan
        $db->prepare("DELETE FROM oauth_accounts WHERE provider='google' AND provider_id=?")->execute([$providerId]);
        $existing = false; // Treat as new user from here
    } elseif ($user['is_active'] == 0) {
        // User exists but is explicitly disabled
        oauthError('Account disabled. Contact support.');
    }
}

if (!$existing) {
    // Check if email already registered
    $emailStmt = $db->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $emailStmt->execute([$email]);
    $user = $emailStmt->fetch();

    if ($user) {
        // Link OAuth to existing account
        $db->prepare("INSERT IGNORE INTO oauth_accounts (user_id,provider,provider_id) VALUES (?,?,?)")
           ->execute([$user['id'], 'google', $providerId]);
    } else {
        // Create new account
        $colors = ['#00E5FF','#7B2FFF','#FF3CAC','#00FF94','#FF9F1C'];
        $color  = $colors[array_rand($colors)];
        $db->prepare("INSERT INTO users (name,email,password_hash,role,is_active,avatar_color,avatar_url,chat_credits,verified) VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$name, $email, '', 'user', 1, $color, $avatar, 20, 1]);
        $userId = $db->lastInsertId();
        $db->prepare("INSERT INTO oauth_accounts (user_id,provider,provider_id) VALUES (?,?,?)")
           ->execute([$userId, 'google', $providerId]);
        $userStmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();
    }
}

// Update avatar if changed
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
