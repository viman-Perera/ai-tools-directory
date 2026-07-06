<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['user_id'])) { header('Location: ' . SITE_URL . '/chat'); exit; }

$step    = $_SESSION['fp_step']  ?? 'email';
$fpEmail = $_SESSION['fp_email'] ?? '';
$error   = '';

// ---- RESEND (must be before any output) ----
if (isset($_GET['resend']) && !empty($fpEmail)) {
    $db   = db();
    $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$fpEmail]);
    $user = $stmt->fetch();
    if ($user) {
        $code = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $db->prepare("UPDATE password_resets SET used=1 WHERE email=?")->execute([$fpEmail]);
        $db->prepare("INSERT INTO password_resets (email,code,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 15 MINUTE))")->execute([$fpEmail, $code]);
        if (defined('MAIL_DEV_MODE') && MAIL_DEV_MODE) { $_SESSION['fp_dev_code'] = $code; }
        else {
            $html = emailTemplate('Reset Your Password', "Use this code to reset your password:", $code);
            sendEmail($fpEmail, $user['name'], 'Reset code — ' . SITE_NAME, $html);
        }
    }
    header('Location: ' . SITE_URL . '/forgot-password?sent=1'); exit;
}
$success = '';

// ---- STEP 1: Submit email ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_code'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $db   = db();
            $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Always show success to prevent email enumeration
            $_SESSION['fp_email'] = $email;
            $_SESSION['fp_step']  = 'code';

            if ($user) {
                // Check if there's already a valid unexpired code — reuse it
                $existingStmt = $db->prepare("SELECT code FROM password_resets WHERE email=? AND used=0 AND expires_at>NOW() ORDER BY id DESC LIMIT 1");
                $existingStmt->execute([$email]);
                $existingCode = $existingStmt->fetchColumn();

                if ($existingCode) {
                    // Valid code already exists — resend the same one
                    $code = $existingCode;
                } else {
                    // Generate new code — now safe to mark old ones used
                    $code = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                    $db->prepare("UPDATE password_resets SET used=1 WHERE email=?")->execute([$email]);
                    $db->prepare("INSERT INTO password_resets (email,code,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 15 MINUTE))")
                       ->execute([$email, $code]);
                }

                if (defined('MAIL_DEV_MODE') && MAIL_DEV_MODE) {
                    $_SESSION['fp_dev_code'] = $code;
                } else {
                    $html = emailTemplate(
                        'Reset Your Password',
                        "Hi <strong>" . htmlspecialchars($user['name']) . "</strong>,<br><br>
                         Use the code below to reset your password.<br><strong>Expires in 15 minutes.</strong>",
                        $code
                    );
                    sendEmail($email, $user['name'], 'Reset your password — ' . SITE_NAME, $html);
                }
            }
            header('Location: ' . SITE_URL . '/forgot-password.php'); exit;
        }
    }
}

// ---- STEP 2: Verify code ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $error = 'Invalid request.'; }
    else {
        $digits = '';
        for ($i = 1; $i <= 6; $i++) $digits .= trim($_POST["d$i"] ?? '');
        if (strlen($digits) !== 6 || !ctype_digit($digits)) {
            $error = 'Please enter all 6 digits.';
        } else {
            $db   = db();
            $stmt = $db->prepare("SELECT id FROM password_resets WHERE email=? AND code=? AND used=0 AND expires_at>NOW() LIMIT 1");
            $stmt->execute([$fpEmail, $digits]);
            $row  = $stmt->fetch();
            if ($row) {
                $db->prepare("UPDATE password_resets SET used=1 WHERE id=?")->execute([$row['id']]);
                $_SESSION['fp_step']     = 'reset';
                $_SESSION['fp_verified'] = 1;
                unset($_SESSION['fp_dev_code']);
                header('Location: ' . SITE_URL . '/forgot-password'); exit;
            } else {
                $anyStmt = $db->prepare("SELECT used, expires_at FROM password_resets WHERE email=? AND code=? LIMIT 1");
                $anyStmt->execute([$fpEmail, $digits]);
                $anyRow  = $anyStmt->fetch();
                if (!$anyRow)              $error = 'Incorrect code — please check the email and try again.';
                elseif ($anyRow['used'])   $error = 'That code was already used. <a href="' . SITE_URL . '/forgot-password?resend=1" style="color:#00E5FF;">Request a new code →</a>';
                else                       $error = 'Code expired. <a href="' . SITE_URL . '/forgot-password?resend=1" style="color:#00E5FF;">Request a new code →</a>';
            }
        }
    }
}

// ---- STEP 3: Set new password ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_pass'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '') || empty($_SESSION['fp_verified'])) { $error = 'Invalid request.'; }
    else {
        $pw  = $_POST['password'] ?? '';
        $pw2 = $_POST['confirm']  ?? '';
        if (strlen($pw) < 8)   $error = 'Password must be at least 8 characters.';
        elseif ($pw !== $pw2)  $error = 'Passwords do not match.';
        else {
            $db   = db();
            $hash = password_hash($pw, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET password_hash=? WHERE email=?")->execute([$hash, $fpEmail]);
            unset($_SESSION['fp_step'], $_SESSION['fp_email'], $_SESSION['fp_verified'], $_SESSION['fp_dev_code']);
            $_SESSION['reset_success'] = 1;
            header('Location: ' . SITE_URL . '/login?reset=1'); exit;
        }
    }
}

$step = $_SESSION['fp_step'] ?? 'email';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Forgot Password — <?= SITE_NAME ?></title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800;900&family=DM+Sans:wght@400;500;600&family=JetBrains+Mono:wght@600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--cyan:#00E5FF;--purple:#7B2FFF;--pink:#FF3CAC;--bg:#050B18;--border:rgba(255,255,255,.08)}
body{background:var(--bg);font-family:'DM Sans',sans-serif;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;overflow-x:hidden}
.bg-glow{position:fixed;inset:0;pointer-events:none;z-index:0}
.bg-glow::before{content:'';position:absolute;top:-15%;left:15%;width:50%;height:55%;background:radial-gradient(ellipse,rgba(0,229,255,.09) 0%,transparent 70%);animation:f1 9s ease-in-out infinite}
.bg-glow::after{content:'';position:absolute;bottom:-5%;right:10%;width:40%;height:50%;background:radial-gradient(ellipse,rgba(123,47,255,.09) 0%,transparent 70%);animation:f2 11s ease-in-out infinite}
@keyframes f1{0%,100%{transform:translate(0,0)}50%{transform:translate(-20px,15px)}}
@keyframes f2{0%,100%{transform:translate(0,0)}50%{transform:translate(20px,-10px)}}
.bg-grid{position:fixed;inset:0;pointer-events:none;z-index:0;background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:40px 40px}
.card{position:relative;z-index:1;width:100%;max-width:420px;background:rgba(13,21,38,.97);border:1px solid var(--border);border-radius:24px;padding:2.5rem;box-shadow:0 40px 80px rgba(0,0,0,.5)}
.field-label{display:block;font-size:.72rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.06em;margin-bottom:.5rem}
.field-input{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--border);color:#e2e8f0;border-radius:12px;padding:.75rem 1rem;font-size:.9rem;transition:all .2s;outline:none;font-family:'DM Sans',sans-serif}
.field-input:focus{border-color:rgba(0,229,255,.5);background:rgba(0,229,255,.03);box-shadow:0 0 0 3px rgba(0,229,255,.08)}
.field-input::placeholder{color:#334155}
.btn{width:100%;padding:.875rem;background:linear-gradient(135deg,var(--cyan),var(--purple));border:none;color:#fff;font-family:'Syne',sans-serif;font-size:.95rem;font-weight:800;border-radius:12px;cursor:pointer;transition:all .25s}
.btn:hover{opacity:.88;transform:translateY(-1px)}
.error-box{background:rgba(255,60,172,.08);border:1px solid rgba(255,60,172,.25);border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.82rem;color:#FF3CAC;display:flex;align-items:center;gap:.5rem}
.otp-wrap{display:flex;gap:.625rem;justify-content:center;margin:1.25rem 0}
.otp-input{width:50px;height:60px;background:rgba(255,255,255,.04);border:2px solid rgba(255,255,255,.1);color:#fff;border-radius:12px;font-family:'JetBrains Mono',monospace;font-size:1.6rem;font-weight:700;text-align:center;outline:none;transition:all .2s;caret-color:var(--cyan)}
.otp-input:focus{border-color:var(--cyan);background:rgba(0,229,255,.06);box-shadow:0 0 0 3px rgba(0,229,255,.1)}
.otp-input.filled{border-color:rgba(0,229,255,.4)}
.step-bar{display:flex;align-items:center;gap:.375rem;margin-bottom:1.5rem}
.step-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.1);transition:all .3s}
.step-dot.active{background:var(--cyan);box-shadow:0 0 8px rgba(0,229,255,.5)}
.step-dot.done{background:rgba(0,229,255,.4)}
.pw-strength{display:flex;gap:3px;margin-top:.5rem}
.pw-bar{flex:1;height:3px;border-radius:20px;background:#1e293b;transition:background .3s}
</style>
</head>
<body>
<div class="bg-glow"></div>
<div class="bg-grid"></div>

<div class="card">
    <!-- Logo -->
    <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:2rem;">
        <a href="<?= SITE_URL ?>/" style="display:flex;align-items:center;gap:.75rem;text-decoration:none;">
            <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" style="width:40px;height:40px;border-radius:10px;object-fit:cover;">
            <span style="font-family:'Syne',sans-serif;font-weight:800;color:#fff;font-size:1rem;"><?= SITE_NAME ?></span>
        </a>
    </div>

    <!-- Step indicator -->
    <div class="step-bar">
        <div class="step-dot <?= $step==='email'?'active':($step!=='email'?'done':'') ?>"></div>
        <div style="flex:1;height:1px;background:rgba(255,255,255,.08);"></div>
        <div class="step-dot <?= $step==='code'?'active':($step==='reset'?'done':'') ?>"></div>
        <div style="flex:1;height:1px;background:rgba(255,255,255,.08);"></div>
        <div class="step-dot <?= $step==='reset'?'active':'' ?>"></div>
    </div>

    <?php if ($error): ?>
    <div class="error-box">⚠️ <?= e($error) ?></div>
    <?php endif; ?>

    <!-- ===== STEP 1: EMAIL ===== -->
    <?php if ($step === 'email'): ?>
    <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:900;color:#fff;margin-bottom:.375rem;">Forgot password?</h1>
    <p style="color:#64748b;font-size:.875rem;margin-bottom:1.75rem;">Enter your email and we'll send a 6-digit reset code.</p>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div style="margin-bottom:1.25rem;">
            <label class="field-label">Email Address</label>
            <input type="email" name="email" class="field-input" placeholder="you@example.com" required autofocus>
        </div>
        <button type="submit" name="send_code" class="btn">Send Reset Code →</button>
    </form>

    <!-- ===== STEP 2: CODE ===== -->
    <?php elseif ($step === 'code'): ?>
    <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:900;color:#fff;margin-bottom:.375rem;">Check your inbox</h1>
    <p style="color:#64748b;font-size:.875rem;margin-bottom:.5rem;">We sent a 6-digit code to:</p>
    <p style="color:#00E5FF;font-size:.9rem;font-weight:600;margin-bottom:1.5rem;"><?= e($fpEmail) ?></p>

    <?php if (defined('MAIL_DEV_MODE') && MAIL_DEV_MODE && !empty($_SESSION['fp_dev_code'])): ?>
    <div style="background:rgba(255,159,28,.08);border:2px dashed rgba(255,159,28,.4);border-radius:10px;padding:.875rem;text-align:center;margin-bottom:1.25rem;">
        <div style="font-size:.68rem;font-weight:700;color:#FF9F1C;text-transform:uppercase;letter-spacing:.1em;margin-bottom:.4rem;">🛠 Dev Mode Code</div>
        <div style="font-family:'JetBrains Mono',monospace;font-size:2rem;font-weight:800;letter-spacing:.4em;color:#FF9F1C;"><?= $_SESSION['fp_dev_code'] ?></div>
    </div>
    <?php endif; ?>

    <form method="POST" id="codeForm">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="otp-wrap">
            <?php for ($i = 1; $i <= 6; $i++): ?>
            <input type="text" name="d<?= $i ?>" id="d<?= $i ?>" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="<?= $i===1?'one-time-code':'off' ?>">
            <?php endfor; ?>
        </div>
        <button type="submit" name="verify_code" class="btn">Verify Code →</button>
    </form>
    <div style="text-align:center;margin-top:1.25rem;">
        <a href="<?= SITE_URL ?>/forgot-password?resend=1" style="font-size:.8rem;color:#475569;text-decoration:none;" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='#475569'">Resend code →</a>
    </div>

    <!-- ===== STEP 3: NEW PASSWORD ===== -->
    <?php elseif ($step === 'reset'): ?>
    <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:900;color:#fff;margin-bottom:.375rem;">Set new password</h1>
    <p style="color:#64748b;font-size:.875rem;margin-bottom:1.75rem;">Choose a strong password for your account.</p>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div style="margin-bottom:1.25rem;">
            <label class="field-label">New Password</label>
            <input type="password" name="password" id="pw" class="field-input" placeholder="At least 8 characters" required oninput="checkStr(this.value)">
            <div class="pw-strength"><div class="pw-bar" id="pb1"></div><div class="pw-bar" id="pb2"></div><div class="pw-bar" id="pb3"></div><div class="pw-bar" id="pb4"></div></div>
        </div>
        <div style="margin-bottom:1.5rem;">
            <label class="field-label">Confirm Password</label>
            <input type="password" name="confirm" class="field-input" placeholder="Repeat password" required>
        </div>
        <button type="submit" name="reset_pass" class="btn">Reset Password →</button>
    </form>
    <?php endif; ?>

    <p style="text-align:center;margin-top:1.5rem;font-size:.8rem;color:#334155;">
        <a href="<?= SITE_URL ?>/login" style="color:#475569;text-decoration:none;" onmouseover="this.style.color='var(--cyan)'" onmouseout="this.style.color='#475569'">← Back to Sign In</a>
    </p>
</div>

<script nonce="<?= getNonce() ?>">
// OTP input behaviour
var inputs = document.querySelectorAll('.otp-input');
inputs.forEach(function(inp,i){
    inp.addEventListener('input',function(){
        this.value=this.value.replace(/[^0-9]/g,'').slice(-1);
        this.classList.toggle('filled',!!this.value);
        if(this.value && i<inputs.length-1) inputs[i+1].focus();
    });
    inp.addEventListener('keydown',function(e){
        if(e.key==='Backspace'&&!this.value&&i>0){inputs[i-1].focus();inputs[i-1].value='';inputs[i-1].classList.remove('filled');}
        if(e.key==='ArrowLeft'&&i>0) inputs[i-1].focus();
        if(e.key==='ArrowRight'&&i<inputs.length-1) inputs[i+1].focus();
    });
    inp.addEventListener('paste',function(e){
        e.preventDefault();
        var p=(e.clipboardData||window.clipboardData).getData('text').replace(/\D/g,'');
        p.split('').forEach(function(c,j){ if(inputs[i+j]){inputs[i+j].value=c;inputs[i+j].classList.add('filled');} });
        inputs[Math.min(i+p.length,inputs.length-1)].focus();
    });
});
if(inputs.length) inputs[0].focus();

// Password strength
function checkStr(pw){
    var s=0;
    if(pw.length>=8)s++; if(/[A-Z]/.test(pw))s++; if(/[0-9]/.test(pw))s++; if(/[^A-Za-z0-9]/.test(pw))s++;
    var c=['#FF3CAC','#FF9F1C','#FF9F1C','#00FF94'];
    [1,2,3,4].forEach(function(n){ document.getElementById('pb'+n).style.background=n<=s?c[s-1]:'#1e293b'; });
}
</script>
</body>
</html>
