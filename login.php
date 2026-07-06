<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/chat'); exit;
}

$error    = '';
$formEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']); // Check if "Remember Me" is checked
        $formEmail = $email;

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } else {
            $db   = db();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_name']     = $user['name'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_color']    = $user['avatar_color'] ?? '#00E5FF';
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_verified'] = (int)($user['verified'] ?? 0);
                
                // If "Remember Me" is checked, extend the cookie lifetime to 30 days
                if ($remember) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), session_id(), time() + 2592000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
                }

                $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                if (!$_SESSION['user_verified']) {
                    require_once 'includes/mailer.php';
                    sendVerificationEmail($user['id'], $user['email'], $user['name']);
                    header('Location: ' . SITE_URL . '/verify'); exit;
                }
                $redirect = $_GET['redirect'] ?? SITE_URL . '/chat';
                header('Location: ' . $redirect); exit;
            } else {
                $error = 'Invalid email or password.';
                // Slow down brute force
                sleep(1);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Sign In — <?= SITE_NAME ?></title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com" nonce="<?= getNonce() ?>"></script>
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root { --cyan:#00E5FF; --purple:#7B2FFF; --pink:#FF3CAC; --green:#00FF94; --bg:#050B18; --border:rgba(255,255,255,.08); }
  body { background:var(--bg); font-family:'DM Sans',sans-serif; color:#e2e8f0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem; overflow-x:hidden; }
  .bg-glow { position:fixed; inset:0; pointer-events:none; z-index:0; }
  .bg-glow::before { content:''; position:absolute; top:-20%; left:10%; width:50%; height:60%; background:radial-gradient(ellipse,rgba(0,229,255,.1) 0%,transparent 70%); animation:float1 9s ease-in-out infinite; }
  .bg-glow::after  { content:''; position:absolute; bottom:-10%; right:5%; width:45%; height:55%; background:radial-gradient(ellipse,rgba(123,47,255,.1) 0%,transparent 70%); animation:float2 11s ease-in-out infinite; }
  @keyframes float1 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(-20px,15px)} }
  @keyframes float2 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(20px,-10px)} }
  .bg-grid { position:fixed; inset:0; pointer-events:none; z-index:0; background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px); background-size:40px 40px; }

  .card { position:relative; z-index:1; width:100%; max-width:420px; background:rgba(13,21,38,.95); border:1px solid var(--border); border-radius:24px; padding:2.5rem; backdrop-filter:blur(20px); box-shadow:0 40px 80px rgba(0,0,0,.5); }
  .card::before { content:''; position:absolute; inset:0; border-radius:24px; background:linear-gradient(135deg,rgba(0,229,255,.04),transparent,rgba(123,47,255,.04)); pointer-events:none; }

  h1 { font-family:'Syne',sans-serif; font-size:1.875rem; font-weight:900; color:#fff; margin-bottom:.375rem; }
  .sub { color:#64748b; font-size:.875rem; margin-bottom:2rem; }
  .field-wrap { margin-bottom:1.25rem; }
  .field-label { display:block; font-size:.72rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.06em; margin-bottom:.5rem; }
  .field-input { width:100%; background:rgba(255,255,255,.04); border:1px solid var(--border); color:#e2e8f0; border-radius:12px; padding:.75rem 1rem; font-size:.9rem; transition:all .2s; outline:none; font-family:'DM Sans',sans-serif; }
  .field-input:focus { border-color:rgba(0,229,255,.5); background:rgba(0,229,255,.03); box-shadow:0 0 0 3px rgba(0,229,255,.08); }
  .field-input::placeholder { color:#334155; }

  .error-box { background:rgba(255,60,172,.08); border:1px solid rgba(255,60,172,.25); border-radius:10px; padding:.75rem 1rem; margin-bottom:1.25rem; font-size:.82rem; color:#FF3CAC; display:flex; align-items:center; gap:.5rem; }

  .btn-submit { width:100%; padding:.875rem; background:linear-gradient(135deg,var(--cyan),var(--purple)); border:none; color:#fff; font-family:'Syne',sans-serif; font-size:.95rem; font-weight:800; border-radius:12px; cursor:pointer; transition:all .25s; position:relative; overflow:hidden; }
  .btn-submit::after { content:''; position:absolute; inset:0; background:linear-gradient(135deg,var(--purple),var(--pink)); opacity:0; transition:opacity .25s; }
  .btn-submit:hover::after { opacity:1; }
  .btn-submit span { position:relative; z-index:1; }
  .btn-submit:active { transform:scale(.98); }

  .divider { display:flex; align-items:center; gap:.75rem; margin:1.5rem 0; }
  .divider::before,.divider::after { content:''; flex:1; height:1px; background:var(--border); }
  .divider span { font-size:.72rem; color:#334155; }
</style>
</head>
<body>
<div class="bg-glow"></div>
<div class="bg-grid"></div>

<div class="card">
  <!-- Logo -->
  <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:2rem;">
    <a href="<?= SITE_URL ?>" style="display:flex;align-items:center;gap:.75rem;text-decoration:none;">
      <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" style="width:48px;height:48px;object-fit:contain;">
      <span style="font-family:'Syne',sans-serif;font-weight:800;color:#fff;font-size:1.1rem;"><?= SITE_NAME ?></span>
    </a>
  </div>

  <h1>Welcome back</h1>
  <p class="sub">Sign in to access AI Chat and more. <a href="<?= SITE_URL ?>/signup" style="color:var(--cyan);text-decoration:none;font-weight:600;">Create account →</a></p>

  <?php if ($error): ?>
  <div class="error-box">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <?php if (!empty($_SESSION['oauth_error'])): ?>
  <div class="error-box">⚠️ <?= e($_SESSION['oauth_error']) ?><?php unset($_SESSION['oauth_error']); ?></div>
  <?php endif; ?>

  <?php if (isset($_GET['reset'])): ?>
  <div style="background:rgba(0,255,148,.07);border:1px solid rgba(0,255,148,.2);border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.82rem;color:#00FF94;display:flex;align-items:center;gap:.5rem;">
    ✅ Password reset successfully! Sign in with your new password.
  </div>
  <?php endif; ?>

  <!-- Demo hint -->
  <div style="background:rgba(0,229,255,.06);border:1px solid rgba(0,229,255,.15);border-radius:10px;padding:.75rem 1rem;margin-bottom:1.5rem;font-size:.78rem;color:#64748b;line-height:1.5;">
    💡 <strong style="color:#00E5FF;">New here?</strong> <a href="<?= SITE_URL ?>/signup" style="color:#00E5FF;text-decoration:none;">Create a free account</a> to chat with AI, compare tools, and enter giveaways.
  </div>

  <form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <?php if (isset($_GET['redirect'])): ?>
    <input type="hidden" name="redirect" value="<?= e($_GET['redirect']) ?>">
    <?php endif; ?>

    <div class="field-wrap">
      <label class="field-label">Email Address</label>
      <input type="email" name="email" class="field-input" value="<?= e($formEmail) ?>"
             placeholder="you@example.com" required autocomplete="email" autofocus>
    </div>

    <div class="field-wrap">
      <label class="field-label" style="display:flex;justify-content:space-between;">
        Password
        <a href="<?= SITE_URL ?>/forgot-password" style="color:#475569;font-size:.7rem;text-transform:none;letter-spacing:0;font-weight:500;">Forgot password?</a>
      </label>
      <input type="password" name="password" class="field-input"
             placeholder="Your password" required autocomplete="current-password">
    </div>

    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1.5rem;">
      <input type="checkbox" id="remember" name="remember" style="accent-color:var(--cyan);">
      <label for="remember" style="font-size:.8rem;color:#64748b;cursor:pointer;">Remember me</label>
    </div>

    <button type="submit" class="btn-submit"><span>Sign In →</span></button>
  </form>

  <div class="divider"><span>don't have an account?</span></div>

  <a href="<?= SITE_URL ?>/signup" style="display:flex;align-items:center;justify-content:center;gap:.5rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:12px;padding:.75rem;font-size:.875rem;color:#94a3b8;text-decoration:none;font-weight:600;transition:all .2s;margin-bottom:.75rem;" onmouseover="this.style.borderColor='rgba(0,229,255,.35)';this.style.color='#00E5FF'" onmouseout="this.style.borderColor='var(--border)';this.style.color='#94a3b8'">
    ✨ Create Free Account
  </a>

  <div class="divider"><span>or continue with</span></div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:.625rem;">
    <a href="<?= SITE_URL ?>/oauth-google"
       style="display:flex;align-items:center;justify-content:center;gap:.5rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:12px;padding:.7rem;font-size:.82rem;color:#e2e8f0;text-decoration:none;font-weight:600;transition:all .2s;"
       onmouseover="this.style.borderColor='rgba(66,133,244,.5)';this.style.background='rgba(66,133,244,.08)'"
       onmouseout="this.style.borderColor='var(--border)';this.style.background='rgba(255,255,255,.04)'">
      <svg width="16" height="16" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
      Google
    </a>
    <a href="<?= SITE_URL ?>/oauth-github"
       style="display:flex;align-items:center;justify-content:center;gap:.5rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:12px;padding:.7rem;font-size:.82rem;color:#e2e8f0;text-decoration:none;font-weight:600;transition:all .2s;"
       onmouseover="this.style.borderColor='rgba(255,255,255,.3)';this.style.background='rgba(255,255,255,.08)'"
       onmouseout="this.style.borderColor='var(--border)';this.style.background='rgba(255,255,255,.04)'">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="#e2e8f0"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
      GitHub
    </a>
  </div>

  <p style="text-align:center;margin-top:1.25rem;font-size:.7rem;color:#1e293b;">
    <a href="<?= SITE_URL ?>/terms" style="color:#334155;">Terms</a> ·
    <a href="<?= SITE_URL ?>/privacy" style="color:#334155;">Privacy</a> ·
    <a href="<?= SITE_URL ?>/" style="color:#334155;">← Back to Site</a>
  </p>
</div>
</body>
</html>
