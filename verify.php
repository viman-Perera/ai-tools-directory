<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Must be logged in but not yet verified
if (empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/login'); exit;
}
if (!empty($_SESSION['user_verified'])) {
    header('Location: ' . SITE_URL . '/chat'); exit;
}

$userId    = $_SESSION['user_id'];
$userEmail = $_SESSION['user_email'] ?? '';
$userName  = $_SESSION['user_name'] ?? 'User';
$db        = db();

$error   = '';
$success = '';
$verified = false;

// ---- Resend code ----
if (isset($_GET['resend'])) {
    $sent = sendVerificationEmail($userId, $userEmail, $userName);
    $_SESSION['verify_sent'] = time();
    header('Location: ' . SITE_URL . '/verify?sent=1'); exit;
}

// ---- Auto-send on first visit ----
if (!isset($_SESSION['verify_sent'])) {
    sendVerificationEmail($userId, $userEmail, $userName);
    $_SESSION['verify_sent'] = time();
}

// ---- Handle code submission ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        // Join the 6 digit inputs
        $digits = [];
        for ($i = 1; $i <= 6; $i++) {
            $digits[] = trim($_POST["d$i"] ?? '');
        }
        $code = implode('', $digits);

        if (strlen($code) !== 6 || !ctype_digit($code)) {
            $error = 'Please enter all 6 digits of your code.';
        } else {
            $stmt = $db->prepare("SELECT id FROM email_verifications
                WHERE user_id = ? AND code = ? AND used = 0 AND expires_at > NOW()
                LIMIT 1");
            $stmt->execute([$userId, $code]);
            $row = $stmt->fetch();

            if (!$row) {
                // Try without expiry check to see if code itself is wrong
                $codeCheck = $db->prepare("SELECT id, expires_at, used FROM email_verifications WHERE user_id = ? AND code = ? LIMIT 1");
                $codeCheck->execute([$userId, $code]);
                $codeRow = $codeCheck->fetch();
                if (!$codeRow)         $error = 'Incorrect code. Please check and try again.';
                elseif ($codeRow['used']) $error = 'This code has already been used. Request a new one.';
                else                   $error = 'Code expired. Please request a new one.';
            } else {
                $db->prepare("UPDATE email_verifications SET used = 1 WHERE id = ?")->execute([$row['id']]);
                $db->prepare("UPDATE users SET verified = 1 WHERE id = ?")->execute([$userId]);
                $_SESSION['user_verified'] = 1;
                $verified = true;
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
<title>Verify Email — <?= SITE_NAME ?></title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:wght@400;500;600&family=JetBrains+Mono:wght@600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
:root { --cyan:#00E5FF; --purple:#7B2FFF; --pink:#FF3CAC; --bg:#050B18; --border:rgba(255,255,255,.08); }
body { background:var(--bg); font-family:'DM Sans',sans-serif; color:#e2e8f0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem; }
.bg-glow { position:fixed; inset:0; pointer-events:none; z-index:0; }
.bg-glow::before { content:''; position:absolute; top:-10%; left:20%; width:50%; height:60%; background:radial-gradient(ellipse,rgba(0,229,255,.1) 0%,transparent 70%); animation:f1 9s ease-in-out infinite; }
.bg-glow::after  { content:''; position:absolute; bottom:-5%; right:15%; width:40%; height:50%; background:radial-gradient(ellipse,rgba(123,47,255,.1) 0%,transparent 70%); animation:f2 11s ease-in-out infinite; }
@keyframes f1 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(-20px,15px)} }
@keyframes f2 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(20px,-10px)} }
.bg-grid { position:fixed; inset:0; pointer-events:none; z-index:0; background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px); background-size:40px 40px; }
.card { position:relative; z-index:1; width:100%; max-width:420px; background:rgba(13,21,38,.97); border:1px solid var(--border); border-radius:24px; padding:2.5rem; box-shadow:0 40px 80px rgba(0,0,0,.5); }
.otp-wrap { display:flex; gap:.75rem; justify-content:center; margin:1.5rem 0; }
.otp-input { width:52px; height:64px; background:rgba(255,255,255,.04); border:2px solid rgba(255,255,255,.1); color:#fff; border-radius:14px; font-family:'JetBrains Mono',monospace; font-size:1.75rem; font-weight:700; text-align:center; outline:none; transition:all .2s; caret-color:var(--cyan); }
.otp-input:focus { border-color:var(--cyan); background:rgba(0,229,255,.06); box-shadow:0 0 0 3px rgba(0,229,255,.1); }
.otp-input.filled { border-color:rgba(0,229,255,.4); }
.otp-input.error-state { border-color:rgba(255,60,172,.5); background:rgba(255,60,172,.04); }
.btn-verify { width:100%; padding:.875rem; background:linear-gradient(135deg,var(--cyan),var(--purple)); border:none; color:#fff; font-family:'Syne',sans-serif; font-size:.95rem; font-weight:800; border-radius:12px; cursor:pointer; transition:all .25s; }
.btn-verify:hover { opacity:.88; transform:translateY(-1px); }
.btn-verify:active { transform:scale(.98); }
.error-msg { background:rgba(255,60,172,.08); border:1px solid rgba(255,60,172,.25); border-radius:10px; padding:.75rem 1rem; margin-bottom:1.25rem; font-size:.82rem; color:#FF3CAC; display:flex; align-items:center; gap:.5rem; }
.success-card { text-align:center; }
.success-icon { width:80px; height:80px; background:rgba(0,255,148,.1); border:2px solid rgba(0,255,148,.3); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:2rem; margin:0 auto 1.5rem; animation:pop .4s ease; }
@keyframes pop { 0%{transform:scale(.5);opacity:0} 70%{transform:scale(1.1)} 100%{transform:scale(1);opacity:1} }
</style>
</head>
<body>
<div class="bg-glow"></div>
<div class="bg-grid"></div>

<div class="card">
<?php if ($verified): ?>
  <!-- SUCCESS STATE -->
  <div class="success-card">
    <div class="success-icon">✓</div>
    <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:900;color:#fff;margin-bottom:.5rem;">Email Verified!</h1>
    <p style="color:#64748b;font-size:.9rem;margin-bottom:2rem;">Your account is now fully verified. You can start chatting with AI.</p>
    <a href="<?= SITE_URL ?>/chat" style="display:block;padding:.875rem;background:linear-gradient(135deg,var(--cyan),var(--purple));color:#fff;font-family:'Syne',sans-serif;font-weight:800;font-size:.95rem;border-radius:12px;text-decoration:none;text-align:center;">
      Start AI Chat →
    </a>
  </div>

<?php else: ?>
  <!-- VERIFY FORM -->
  <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:2rem;">
    <a href="<?= SITE_URL ?>/" style="display:flex;align-items:center;gap:.75rem;text-decoration:none;">
      <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" style="width:40px;height:40px;border-radius:10px;object-fit:cover;">
      <span style="font-family:'Syne',sans-serif;font-weight:800;color:#fff;font-size:1rem;"><?= SITE_NAME ?></span>
    </a>
  </div>

  <div style="text-align:center;margin-bottom:1.75rem;">
    <div style="width:64px;height:64px;background:rgba(0,229,255,.08);border:1px solid rgba(0,229,255,.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.75rem;margin:0 auto 1rem;">📧</div>
    <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:900;color:#fff;margin-bottom:.5rem;">Check your email</h1>
    <p style="color:#64748b;font-size:.85rem;line-height:1.6;">
      We sent a 6-digit code to<br>
      <strong style="color:#00E5FF;"><?= e($userEmail) ?></strong>
    </p>
  </div>

  <?php if (isset($_GET['sent'])): ?>
  <div style="background:rgba(0,255,148,.07);border:1px solid rgba(0,255,148,.2);border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.82rem;color:#00FF94;display:flex;align-items:center;gap:.5rem;">
    ✅ New code sent! Check your inbox.
  </div>
  <?php endif; ?>

  <?php if (defined('MAIL_DEV_MODE') && MAIL_DEV_MODE && !empty($_SESSION['dev_verify_code'])): ?>
  <div style="background:rgba(255,159,28,.08);border:2px dashed rgba(255,159,28,.4);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;text-align:center;">
    <div style="font-size:.68rem;font-weight:700;color:#FF9F1C;text-transform:uppercase;letter-spacing:.1em;margin-bottom:.5rem;">🛠 Dev Mode — Your Code</div>
    <div style="font-family:'JetBrains Mono',monospace;font-size:2rem;font-weight:800;letter-spacing:.4em;color:#FF9F1C;"><?= $_SESSION['dev_verify_code'] ?></div>
    <div style="font-size:.7rem;color:#64748b;margin-top:.4rem;">This banner only shows when MAIL_DEV_MODE = true in config.php</div>
  </div>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="error-msg">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" id="otpForm">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <!-- 6-digit OTP inputs -->
    <div class="otp-wrap">
      <?php for ($i = 1; $i <= 6; $i++): ?>
      <input type="text" name="d<?= $i ?>" id="d<?= $i ?>" class="otp-input <?= $error ? 'error-state' : '' ?>"
             maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="<?= $i===1?'one-time-code':'off' ?>">
      <?php endfor; ?>
    </div>

    <button type="submit" class="btn-verify" id="verifyBtn">Verify Email →</button>
  </form>

  <div style="text-align:center;margin-top:1.5rem;">
    <p style="font-size:.8rem;color:#475569;margin-bottom:.75rem;">Didn't receive it? Check spam folder or</p>
    <a href="<?= SITE_URL ?>/verify?resend=1" style="font-size:.82rem;color:var(--cyan);text-decoration:none;font-weight:600;">
      Resend verification code →
    </a>
  </div>

  <div style="border-top:1px solid var(--border);margin-top:1.5rem;padding-top:1.25rem;text-align:center;">
    <p style="font-size:.75rem;color:#334155;">
      Wrong email? <a href="<?= SITE_URL ?>/logout" style="color:#64748b;">Sign out</a> and create a new account.
    </p>
  </div>
<?php endif; ?>
</div>

<script nonce="<?= getNonce() ?>">
// OTP input auto-advance
const inputs = document.querySelectorAll('.otp-input');
inputs.forEach(function(input, i) {
    input.addEventListener('input', function(e) {
        var val = this.value.replace(/[^0-9]/g,'');
        this.value = val.slice(-1); // keep only last char
        if (val && i < inputs.length - 1) inputs[i+1].focus();
        this.classList.toggle('filled', !!this.value);
    });
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && !this.value && i > 0) {
            inputs[i-1].focus();
            inputs[i-1].value = '';
            inputs[i-1].classList.remove('filled');
        }
        if (e.key === 'ArrowLeft' && i > 0)              inputs[i-1].focus();
        if (e.key === 'ArrowRight' && i < inputs.length-1) inputs[i+1].focus();
    });
    input.addEventListener('paste', function(e) {
        e.preventDefault();
        var paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'');
        paste.split('').forEach(function(ch, j) {
            if (inputs[i+j]) { inputs[i+j].value = ch; inputs[i+j].classList.add('filled'); }
        });
        var next = Math.min(i + paste.length, inputs.length - 1);
        inputs[next].focus();
    });
});
// Focus first input
if (inputs.length) inputs[0].focus();
</script>
</body>
</html>
