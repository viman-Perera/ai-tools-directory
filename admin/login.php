<?php
<?php
// admin/login.php — Hardened Admin Login
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';  // ← ADD THIS LINE

// Secure session
initSecureSession(ADMIN_SESSION_NAME);
sendSecurityHeaders();

// Already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php'); exit;
}

$error = '';
$blocked = false;
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Check if IP is currently blocked
if (isLoginBlocked($ip)) {
    $remaining = getRemainingLockoutTime($ip);
    $minutes = ceil($remaining / 60);
    $blocked = true;
    $error = "Too many failed attempts. Please try again in {$minutes} minute(s).";
    logSecurityEvent('login_blocked', ['ip' => $ip]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blocked) {
    // CSRF validation
    $csrfToken = $_POST['_csrf'] ?? '';
    if (!validateCsrf($csrfToken)) {
        $error = 'Security token expired. Please try again.';
        logSecurityEvent('csrf_failed', ['ip' => $ip, 'page' => 'admin_login']);
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate email format
        if (!validateEmail($email)) {
            $error = 'Invalid email format.';
        } else {
            $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND is_active = 1 LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Success — clear rate limit, regenerate session
                clearLoginAttempts($ip);
                session_regenerate_id(true);

                $_SESSION['admin_id']    = $admin['id'];
                $_SESSION['admin_name']  = $admin['name'];
                $_SESSION['_admin_ip']   = $ip;
                $_SESSION['_admin_ua']   = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
                $_SESSION['_created']    = time();
                $_SESSION['_last_activity'] = time();

                // Update last login
                db()->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);

                logSecurityEvent('admin_login_success', ['email' => $email, 'ip' => $ip]);
                header('Location: index.php');
                exit;
            } else {
                // Failed login
                recordFailedLogin($ip);
                $error = 'Invalid email or password.';
                logSecurityEvent('admin_login_failed', ['email' => $email, 'ip' => $ip]);

                // Add artificial delay to slow brute-force
                usleep(random_int(500000, 1500000)); // 500ms–1.5s
            }
        }
    }

    // Regenerate CSRF after each POST
    unset($_SESSION['_csrf']);
}

$reason = $_GET['reason'] ?? '';
if ($reason === 'ip_changed') $error = 'Session expired due to IP change. Please log in again.';
if ($reason === 'ua_changed') $error = 'Session expired due to browser change. Please log in again.';
if ($reason === 'timeout') $error = 'Session expired due to inactivity. Please log in again.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login — <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com" nonce="<?= getNonce() ?>"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { background:#050B18; font-family:'DM Sans',sans-serif; color:#E2E8F0; }
        .input-dark { background:#0D1526; border:1px solid #1A2540; color:#E2E8F0; border-radius:8px; padding:.625rem 1rem; width:100%; transition:border-color .2s; font-size:.9rem; }
        .input-dark:focus { outline:none; border-color:#00E5FF; box-shadow:0 0 0 3px rgba(0,229,255,.1); }
        .input-dark::placeholder { color:#64748B; }
        .btn-primary { background:linear-gradient(135deg,#00E5FF,#7B2FFF); color:#fff; padding:.75rem 1.5rem; border-radius:8px; font-weight:600; border:none; cursor:pointer; width:100%; font-size:1rem; transition:opacity .2s; }
        .btn-primary:hover { opacity:.9; }
        .btn-primary:disabled { opacity:.5; cursor:not-allowed; }
        .shake { animation: shake .4s ease-in-out; }
        @keyframes shake { 0%,100%{transform:translateX(0)} 25%{transform:translateX(-8px)} 75%{transform:translateX(8px)} }
    </style>
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <div style="width:100%;max-width:400px;padding:1rem;">
        <div style="text-align:center;margin-bottom:2rem;">
            <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" style="width:64px;height:64px;object-fit:contain;margin:0 auto 1rem;display:block;" onerror="this.outerHTML='<div style=\'width:64px;height:64px;background:linear-gradient(135deg,#00E5FF,#7B2FFF);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.75rem;margin:0 auto 1rem;\'>A</div>'">
            <h1 style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:800;">Admin Login</h1>
            <p style="color:#64748B;font-size:.85rem;margin-top:4px;"><?= SITE_NAME ?></p>
        </div>

        <?php if ($error): ?>
        <div class="shake" style="background:rgba(255,60,172,.12);border:1px solid rgba(255,60,172,.3);color:#FF3CAC;padding:.75rem 1rem;border-radius:8px;font-size:.875rem;margin-bottom:1.25rem;">
            🔒 <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off" style="background:#0D1526;border:1px solid #1A2540;border-radius:16px;padding:2rem;" class="space-y-4" id="loginForm">
            <?= csrfField() ?>

            <div>
                <label style="display:block;font-size:.78rem;font-weight:600;color:#64748B;margin-bottom:6px;text-transform:uppercase;letter-spacing:.05em;">Email</label>
                <input type="email" name="email" class="input-dark" placeholder="admin@example.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       <?= $blocked ? 'disabled' : '' ?>>
            </div>
            <div>
                <label style="display:block;font-size:.78rem;font-weight:600;color:#64748B;margin-bottom:6px;text-transform:uppercase;letter-spacing:.05em;">Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="loginPassword" class="input-dark" placeholder="••••••••" required
                           <?= $blocked ? 'disabled' : '' ?>>
                    <button type="button" onclick="togglePw()" id="pwToggle"
                            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:#64748B;cursor:pointer;font-size:1rem;">👁</button>
                </div>
            </div>
            <div style="padding-top:.5rem;">
                <button type="submit" class="btn-primary" <?= $blocked ? 'disabled' : '' ?>>
                    <?= $blocked ? '🔒 Account Locked' : 'Sign In →' ?>
                </button>
            </div>
        </form>

        <!-- Security info -->
        <div style="margin-top:1.5rem;padding:.75rem 1rem;background:rgba(0,229,255,.04);border:1px solid rgba(0,229,255,.1);border-radius:10px;">
            <div style="font-size:.7rem;color:#334155;line-height:1.6;">
                🛡️ Protected by rate limiting, CSRF tokens, and session security.<br>
                <?= $blocked ? '⏳ Account temporarily locked after too many failed attempts.' : 'Max 5 attempts per 15 minutes.' ?>
            </div>
        </div>

        <p style="text-align:center;margin-top:1.25rem;font-size:.78rem;color:#334155;">
            <a href="../index.php" style="color:#64748B;">← Back to Site</a>
        </p>
    </div>

    <script nonce="<?= getNonce() ?>">
    function togglePw() {
        var pw = document.getElementById('loginPassword');
        var btn = document.getElementById('pwToggle');
        if (pw.type === 'password') { pw.type = 'text'; btn.textContent = '🙈'; }
        else { pw.type = 'password'; btn.textContent = '👁'; }
    }
    // Prevent double submit
    document.getElementById('loginForm').addEventListener('submit', function() {
        var btn = this.querySelector('button[type="submit"]');
        if (btn) { btn.disabled = true; btn.textContent = 'Signing in…'; }
    });
    </script>
</body>
</html>
