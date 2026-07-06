<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/chat'); exit;
}

$errors = [];
$success = false;
$formData = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm'] ?? '';
        $formData = compact('name', 'email');

        if (strlen($name) < 2)          $errors[] = 'Name must be at least 2 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($password) < 8)      $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm)     $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $db = db();
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetchColumn()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $colors = ['#00E5FF','#7B2FFF','#FF3CAC','#00FF94','#FF9F1C','#F472B6'];
                $color  = $colors[array_rand($colors)];
                $hash   = password_hash($password, PASSWORD_BCRYPT);
                $db->prepare("INSERT INTO users (name, email, password_hash, role, is_active, avatar_color, chat_credits) VALUES (?,?,?,'user',1,?,20)")
                   ->execute([$name, $email, $hash, $color]);
                $userId = $db->lastInsertId();
                $_SESSION['user_id']       = $userId;
                $_SESSION['user_name']     = $name;
                $_SESSION['user_email']    = $email;
                $_SESSION['user_color']    = $color;
                $_SESSION['user_role']     = 'user';
                $_SESSION['user_verified'] = 0;
                // Send verification email
                sendVerificationEmail($userId, $email, $name);
                header('Location: ' . SITE_URL . '/verify'); exit;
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
<title>Create Account — <?= SITE_NAME ?></title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com" nonce="<?= getNonce() ?>"></script>
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root {
    --cyan:#00E5FF; --purple:#7B2FFF; --pink:#FF3CAC; --green:#00FF94;
    --bg:#050B18; --card:#0D1526; --border:rgba(255,255,255,.08);
  }
  body { background:var(--bg); font-family:'DM Sans',sans-serif; color:#e2e8f0; min-height:100vh; overflow-x:hidden; }

  /* Animated background */
  .bg-glow { position:fixed; inset:0; pointer-events:none; z-index:0; }
  .bg-glow::before { content:''; position:absolute; top:-20%; left:-10%; width:60%; height:70%; background:radial-gradient(ellipse,rgba(123,47,255,.12) 0%,transparent 70%); animation:float1 8s ease-in-out infinite; }
  .bg-glow::after  { content:''; position:absolute; bottom:-10%; right:-10%; width:50%; height:60%; background:radial-gradient(ellipse,rgba(0,229,255,.1) 0%,transparent 70%); animation:float2 10s ease-in-out infinite; }
  @keyframes float1 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(30px,-20px) scale(1.05)} }
  @keyframes float2 { 0%,100%{transform:translate(0,0) scale(1)} 50%{transform:translate(-20px,15px) scale(1.08)} }

  /* Grid lines */
  .bg-grid { position:fixed; inset:0; pointer-events:none; z-index:0;
    background-image:linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
    background-size:40px 40px; }

  /* Layout */
  .auth-wrap { position:relative; z-index:1; display:flex; min-height:100vh; }
  .auth-left  { display:none; }
  @media(min-width:1024px) {
    .auth-left { display:flex; flex:1; flex-direction:column; justify-content:center; padding:3rem; background:linear-gradient(135deg,rgba(123,47,255,.08),rgba(0,229,255,.06)); border-right:1px solid var(--border); }
  }
  .auth-right { flex:1; display:flex; align-items:center; justify-content:center; padding:2rem 1.5rem; }

  /* Card */
  .auth-card { width:100%; max-width:440px; }
  .auth-logo  { display:flex; align-items:center; gap:.75rem; margin-bottom:2.5rem; }
  .auth-logo-icon { width:44px; height:44px; background:linear-gradient(135deg,var(--cyan),var(--purple)); border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; }

  h1.auth-title { font-family:'Syne',sans-serif; font-size:2rem; font-weight:900; color:#fff; line-height:1.1; margin-bottom:.5rem; }
  .auth-sub { color:#64748b; font-size:.9rem; margin-bottom:2rem; }

  /* Form */
  .field-wrap { margin-bottom:1.25rem; }
  .field-label { display:block; font-size:.72rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.06em; margin-bottom:.5rem; }
  .field-input {
    width:100%; background:rgba(255,255,255,.04); border:1px solid var(--border);
    color:#e2e8f0; border-radius:12px; padding:.75rem 1rem; font-size:.9rem;
    font-family:'DM Sans',sans-serif; transition:all .2s; outline:none;
  }
  .field-input:focus { border-color:rgba(0,229,255,.5); background:rgba(0,229,255,.04); box-shadow:0 0 0 3px rgba(0,229,255,.08); }
  .field-input::placeholder { color:#334155; }
  .field-input.error { border-color:rgba(255,60,172,.5); background:rgba(255,60,172,.04); }

  /* Password strength */
  .pw-strength { display:flex; gap:3px; margin-top:.5rem; }
  .pw-bar { flex:1; height:3px; border-radius:20px; background:#1e293b; transition:background .3s; }

  /* Submit */
  .btn-submit {
    width:100%; padding:.875rem; background:linear-gradient(135deg,var(--cyan),var(--purple));
    border:none; color:#fff; font-family:'Syne',sans-serif; font-size:.95rem; font-weight:800;
    border-radius:12px; cursor:pointer; transition:all .3s; position:relative; overflow:hidden;
  }
  .btn-submit::before { content:''; position:absolute; inset:0; background:linear-gradient(135deg,var(--purple),var(--pink)); opacity:0; transition:opacity .3s; }
  .btn-submit:hover::before { opacity:1; }
  .btn-submit span { position:relative; z-index:1; }
  .btn-submit:active { transform:scale(.98); }

  /* Errors */
  .error-box { background:rgba(255,60,172,.08); border:1px solid rgba(255,60,172,.25); border-radius:10px; padding:.875rem 1rem; margin-bottom:1.5rem; }
  .error-box li { font-size:.82rem; color:#FF3CAC; list-style:none; display:flex; align-items:center; gap:.5rem; }
  .error-box li::before { content:'⚠'; }

  /* Divider */
  .divider { display:flex; align-items:center; gap:.75rem; margin:1.5rem 0; }
  .divider::before,.divider::after { content:''; flex:1; height:1px; background:var(--border); }
  .divider span { font-size:.72rem; color:#334155; }

  /* Benefits list */
  .benefit { display:flex; align-items:flex-start; gap:.75rem; margin-bottom:1.25rem; }
  .benefit-icon { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0; }
</style>
</head>
<body>
<div class="bg-glow"></div>
<div class="bg-grid"></div>

<div class="auth-wrap">
  <!-- Left panel — benefits -->
  <div class="auth-left">
    <a href="<?= SITE_URL ?>/" style="display:flex;align-items:center;gap:.75rem;text-decoration:none;margin-bottom:3rem;">
      <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" style="width:40px;height:40px;border-radius:10px;object-fit:cover;">
      <span style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.1rem;color:#fff;"><?= SITE_NAME ?></span>
    </a>

    <h2 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:900;color:#fff;margin-bottom:.75rem;line-height:1.2;">
      Your AI-powered<br>discovery hub
    </h2>
    <p style="color:#64748b;font-size:.9rem;margin-bottom:2.5rem;">Join thousands discovering the best AI tools every day.</p>

    <div>
      <?php $benefits = [
        ['#00E5FF','💬','Unlimited AI Chat','Chat with our AI assistant about any tool, model, or use case — powered by real AI.'],
        ['#7B2FFF','📊','Benchmark Access','Compare AI models on MMLU, HumanEval, and 8 more industry benchmarks.'],
        ['#FF3CAC','⭐','Save Favorites','Bookmark and organize your favorite AI tools for quick access.'],
        ['#00FF94','🎁','Giveaway Entries','Enter giveaways for ChatGPT Plus, Claude Pro, and more AI subscriptions.'],
      ];
      foreach ($benefits as [$c,$i,$t,$d]): ?>
      <div class="benefit">
        <div class="benefit-icon" style="background:<?= $c ?>15;border:1px solid <?= $c ?>30;"><?= $i ?></div>
        <div>
          <div style="font-weight:700;color:#e2e8f0;font-size:.9rem;margin-bottom:.2rem;"><?= $t ?></div>
          <div style="font-size:.78rem;color:#475569;line-height:1.5;"><?= $d ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Right panel — form -->
  <div class="auth-right">
    <div class="auth-card">
      <div class="auth-logo">
        <div class="auth-logo-icon">🤖</div>
        <a href="<?= SITE_URL ?>/" style="font-family:'Syne',sans-serif;font-weight:800;color:#fff;text-decoration:none;font-size:1rem;"><?= SITE_NAME ?></a>
      </div>

      <h1 class="auth-title">Create your<br>free account</h1>
      <p class="auth-sub">Already have an account? <a href="<?= SITE_URL ?>/login" style="color:var(--cyan);text-decoration:none;font-weight:600;">Sign in →</a></p>

      <?php if (!empty($errors)): ?>
      <ul class="error-box">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <form method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="field-wrap">
          <label class="field-label">Full Name</label>
          <input type="text" name="name" class="field-input <?= in_array('Name must be at least 2 characters.',$errors)?'error':'' ?>"
                 value="<?= e($formData['name']) ?>" placeholder="John Smith" required autocomplete="name">
        </div>

        <div class="field-wrap">
          <label class="field-label">Email Address</label>
          <input type="email" name="email" class="field-input <?= count(array_filter($errors,fn($e)=>str_contains($e,'email')))?'error':'' ?>"
                 value="<?= e($formData['email']) ?>" placeholder="you@example.com" required autocomplete="email">
        </div>

        <div class="field-wrap">
          <label class="field-label">Password</label>
          <input type="password" name="password" id="pw" class="field-input"
                 placeholder="At least 8 characters" required autocomplete="new-password"
                 oninput="checkStrength(this.value)">
          <div class="pw-strength">
            <div class="pw-bar" id="pb1"></div>
            <div class="pw-bar" id="pb2"></div>
            <div class="pw-bar" id="pb3"></div>
            <div class="pw-bar" id="pb4"></div>
          </div>
          <div id="pw-label" style="font-size:.7rem;color:#475569;margin-top:.375rem;"></div>
        </div>

        <div class="field-wrap">
          <label class="field-label">Confirm Password</label>
          <input type="password" name="confirm" class="field-input <?= in_array('Passwords do not match.',$errors)?'error':'' ?>"
                 placeholder="Repeat password" required autocomplete="new-password">
        </div>

        <div style="margin-bottom:1.5rem;">
          <label style="display:flex;align-items:flex-start;gap:.625rem;cursor:pointer;">
            <input type="checkbox" required style="margin-top:3px;accent-color:var(--cyan);">
            <span style="font-size:.78rem;color:#64748b;line-height:1.5;">
              I agree to the <a href="<?= SITE_URL ?>/terms" style="color:var(--cyan);">Terms of Service</a> and
              <a href="<?= SITE_URL ?>/privacy" style="color:var(--cyan);">Privacy Policy</a>
            </span>
          </label>
        </div>

        <button type="submit" class="btn-submit"><span>Create Account →</span></button>
      </form>

      <div class="divider"><span>or sign up with</span></div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.625rem;margin-bottom:.75rem;">
        <a href="<?= SITE_URL ?>/oauth-google"
           style="display:flex;align-items:center;justify-content:center;gap:.5rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:10px;padding:.7rem;font-size:.82rem;color:#e2e8f0;text-decoration:none;font-weight:600;transition:all .2s;"
           onmouseover="this.style.borderColor='rgba(66,133,244,.5)';this.style.background='rgba(66,133,244,.08)'"
           onmouseout="this.style.borderColor='var(--border)';this.style.background='rgba(255,255,255,.04)'">
          <svg width="16" height="16" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
          Google
        </a>
        <a href="<?= SITE_URL ?>/oauth-github"
           style="display:flex;align-items:center;justify-content:center;gap:.5rem;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:10px;padding:.7rem;font-size:.82rem;color:#e2e8f0;text-decoration:none;font-weight:600;transition:all .2s;"
           onmouseover="this.style.borderColor='rgba(255,255,255,.3)';this.style.background='rgba(255,255,255,.08)'"
           onmouseout="this.style.borderColor='var(--border)';this.style.background='rgba(255,255,255,.04)'">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="#e2e8f0"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
          GitHub
        </a>
      </div>

      <p style="text-align:center;margin-top:1rem;font-size:.72rem;color:#334155;">
        By signing up you agree to our <a href="<?= SITE_URL ?>/terms" style="color:#475569;">Terms</a> and <a href="<?= SITE_URL ?>/privacy" style="color:#475569;">Privacy Policy</a>
      </p>
    </div>
  </div>
</div>

<script nonce="<?= getNonce() ?>">
function checkStrength(pw) {
  var bars = ['pb1','pb2','pb3','pb4'];
  var lbl  = document.getElementById('pw-label');
  var score = 0;
  if (pw.length >= 8) score++;
  if (/[A-Z]/.test(pw)) score++;
  if (/[0-9]/.test(pw)) score++;
  if (/[^A-Za-z0-9]/.test(pw)) score++;
  var colors  = ['#FF3CAC','#FF9F1C','#FF9F1C','#00FF94'];
  var labels  = ['Weak','Fair','Good','Strong'];
  bars.forEach(function(id,i) {
    document.getElementById(id).style.background = i < score ? colors[score-1] : '#1e293b';
  });
  lbl.textContent = pw.length ? labels[score-1] || '' : '';
  lbl.style.color = score > 0 ? colors[score-1] : '#475569';
}
</script>
</body>
</html>
