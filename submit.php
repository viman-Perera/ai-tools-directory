<?php
// submit.php — Advanced AI Tool Submission Page
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

$pageTitle = 'Submit Your AI Tool — AiZy.digital';
$pageDesc  = 'Get your AI product featured on AiZy. Reach thousands of users and boost your growth.';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tool'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Please refresh the page.';
    } else {
        $name    = sanitize($_POST['tool_name'] ?? '');
        $website = sanitize($_POST['website_url'] ?? '');
        $email   = sanitize($_POST['contact_email'] ?? '');
        $desc    = sanitize($_POST['description'] ?? '');
        $pricing = sanitize($_POST['pricing'] ?? 'Freemium');
        $tagline = sanitize($_POST['tagline'] ?? '');

        if (!$name || !$website || !$email || !$desc) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            try {
                $pdo = db();
                $stmt = $pdo->prepare("INSERT INTO sponsorships
                    (company_name, contact_name, contact_email, website_url, tool_name, package_type, tagline, description, status)
                    VALUES (?, 'Founder', ?, ?, ?, 'free_submission', ?, ?, 'pending')");
                $stmt->execute([$name, $email, $website, $name, $tagline, $desc]);
                sendSubmissionStatusEmail($email, $name, 'pending');
                $success = "🚀 Your tool has been submitted! Check your email for confirmation.";
            } catch (Exception $e) {
                $error = 'An error occurred. Please try again later.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ═══════════════════════════════════════════════════════════
   SUBMIT PAGE — Premium Dark Luxury
   Split-layout with live preview, vertical timeline steps
   ═══════════════════════════════════════════════════════════ */

/* Animated background mesh */
.sub-bg {
  position:fixed; inset:0; z-index:0; pointer-events:none; overflow:hidden;
}
.sub-bg-grid {
  position:absolute; inset:0;
  background-image:
    linear-gradient(rgba(0,229,255,.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(0,229,255,.03) 1px, transparent 1px);
  background-size:52px 52px;
}
.sub-bg-orb {
  position:absolute; border-radius:50%; filter:blur(90px); opacity:.55;
  animation:orbFloat 14s ease-in-out infinite;
}
.sub-bg-orb-1 { width:600px; height:600px; background:#00E5FF18; top:-160px; left:-100px; animation-delay:0s; }
.sub-bg-orb-2 { width:500px; height:500px; background:#7B2FFF14; bottom:-100px; right:-120px; animation-delay:-6s; }
.sub-bg-orb-3 { width:360px; height:360px; background:#FF3CAC0d; top:40%; left:55%; animation-delay:-3s; }
@keyframes orbFloat {
  0%,100% { transform:translate(0,0) scale(1); }
  33%      { transform:translate(20px,-30px) scale(1.04); }
  66%      { transform:translate(-15px,20px) scale(.97); }
}

.sub-wrap {
  position:relative; z-index:1;
  min-height:100vh; display:flex; align-items:flex-start;
}
.sub-inner {
  width:100%; max-width:1280px; margin:0 auto;
  padding:5rem 2rem 5rem;
  display:grid; grid-template-columns:1fr 420px;
  gap:3.5rem; align-items:start;
}
@media(max-width:960px) { .sub-inner { grid-template-columns:1fr; } }

/* ── Left: Form column ── */
.sub-left {}

/* Eyebrow badge */
.sub-eyebrow {
  display:inline-flex; align-items:center; gap:.5rem;
  background:rgba(0,229,255,.07); border:1px solid rgba(0,229,255,.18);
  color:#00E5FF; font-size:.68rem; font-weight:800; letter-spacing:.12em;
  text-transform:uppercase; padding:.35rem 1rem; border-radius:20px;
  margin-bottom:1.5rem;
}
.sub-eyebrow-dot {
  width:6px; height:6px; border-radius:50%; background:#00E5FF;
  animation:blink 1.8s ease-in-out infinite;
}
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.25} }

.sub-headline {
  font-family:'Syne',sans-serif;
  font-size:clamp(2.2rem,4.5vw,3.25rem);
  font-weight:900; line-height:1.08; color:#fff;
  margin-bottom:1rem; letter-spacing:-.03em;
}
.sub-headline em {
  font-style:normal;
  background:linear-gradient(130deg,#00E5FF 0%,#7B2FFF 55%,#FF3CAC 100%);
  -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
}
.sub-sub {
  color:#475569; font-size:.95rem; line-height:1.7; margin-bottom:2.5rem;
  max-width:480px;
}

/* Trust bar */
.trust-bar {
  display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap;
  margin-bottom:3rem; padding-bottom:2.5rem;
  border-bottom:1px solid rgba(255,255,255,.06);
}
.trust-stat { display:flex; flex-direction:column; }
.trust-val { font-family:'JetBrains Mono',monospace; font-size:1.1rem; font-weight:800; color:#fff; }
.trust-lbl { font-size:.68rem; color:#334155; text-transform:uppercase; letter-spacing:.06em; }
.trust-sep { width:1px; height:28px; background:rgba(255,255,255,.08); }

/* Step timeline */
.step-timeline {
  display:flex; gap:0; margin-bottom:2.5rem;
}
.step-item {
  display:flex; flex-direction:column; align-items:center; flex:1; position:relative;
}
.step-item:not(:last-child)::after {
  content:''; position:absolute; top:15px; left:calc(50% + 16px); right:calc(-50% + 16px);
  height:2px; background:rgba(255,255,255,.08); transition:background .4s;
  z-index:0;
}
.step-item.passed:not(:last-child)::after { background:rgba(0,229,255,.4); }
.step-circle {
  width:32px; height:32px; border-radius:50%; border:2px solid;
  display:flex; align-items:center; justify-content:center;
  font-size:.75rem; font-weight:800; transition:all .35s;
  position:relative; z-index:1;
}
.step-circle.pending  { border-color:#1A2540; background:#0A1628; color:#334155; }
.step-circle.active   { border-color:#00E5FF; background:rgba(0,229,255,.1); color:#00E5FF; box-shadow:0 0 20px rgba(0,229,255,.3); }
.step-circle.done     { border-color:#00E5FF; background:#00E5FF; color:#000; }
.step-label { font-size:.65rem; color:#334155; margin-top:.5rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; text-align:center; transition:color .3s; }
.step-item.active .step-label { color:#00E5FF; }
.step-item.done .step-label   { color:#64748b; }

/* Form card */
.sub-card {
  background:rgba(13,21,38,.85);
  border:1px solid rgba(255,255,255,.08);
  border-radius:24px;
  padding:2.5rem;
  backdrop-filter:blur(20px);
  box-shadow:0 32px 80px rgba(0,0,0,.4), 0 0 0 1px rgba(255,255,255,.04) inset;
  position:relative; overflow:hidden;
}
.sub-card::before {
  content:''; position:absolute; top:0; left:0; right:0; height:1px;
  background:linear-gradient(90deg,transparent,rgba(0,229,255,.35),transparent);
}

/* Step panels */
.form-step { display:none; animation:stepIn .35s cubic-bezier(.2,.8,.3,1) both; }
.form-step.active { display:block; }
@keyframes stepIn {
  from { opacity:0; transform:translateX(16px); }
  to   { opacity:1; transform:translateX(0); }
}

.step-heading {
  display:flex; align-items:center; gap:.75rem; margin-bottom:2rem;
}
.step-heading-icon {
  width:40px; height:40px; border-radius:12px;
  background:rgba(0,229,255,.08); border:1px solid rgba(0,229,255,.2);
  display:flex; align-items:center; justify-content:center; font-size:1.1rem;
  flex-shrink:0;
}
.step-heading h3 {
  font-family:'Syne',sans-serif; font-size:1.1rem; font-weight:800; color:#fff; margin:0;
}
.step-heading p { font-size:.75rem; color:#475569; margin:2px 0 0; }

/* Floating label inputs */
.field-wrap { position:relative; margin-bottom:1.375rem; }
.field-label {
  display:block; font-size:.68rem; font-weight:800; color:#475569;
  text-transform:uppercase; letter-spacing:.09em; margin-bottom:.5rem;
}
.field-required { color:#FF3CAC; margin-left:2px; }
.field-input {
  width:100%; background:rgba(255,255,255,.04);
  border:1px solid rgba(255,255,255,.08);
  color:#e2e8f0; border-radius:14px; padding:.875rem 1.125rem;
  font-size:.9rem; font-family:'DM Sans',sans-serif;
  transition:all .25s; outline:none;
}
.field-input:focus {
  border-color:rgba(0,229,255,.45);
  background:rgba(0,229,255,.03);
  box-shadow:0 0 0 4px rgba(0,229,255,.07);
}
.field-input::placeholder { color:#1e293b; }
.field-input.has-val { border-color:rgba(0,229,255,.25); }
.field-hint { font-size:.7rem; color:#334155; margin-top:.4rem; padding-left:.25rem; }

/* Textarea */
textarea.field-input { resize:vertical; min-height:110px; line-height:1.65; }

/* Select */
select.field-input {
  appearance:none; cursor:pointer;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m4 6 4 4 4-4'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 1rem center; background-size:16px;
  padding-right:2.5rem;
}
select.field-input option { background:#0D1526; color:#e2e8f0; }

/* Pricing radio cards */
.pricing-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:.75rem; }
.pricing-card {
  position:relative; cursor:pointer;
}
.pricing-card input { position:absolute; opacity:0; width:0; height:0; }
.pricing-card-body {
  display:flex; flex-direction:column; align-items:center; gap:.375rem;
  padding:.875rem .5rem; border-radius:14px;
  border:2px solid rgba(255,255,255,.08); background:rgba(255,255,255,.03);
  transition:all .2s; text-align:center;
}
.pricing-card-body:hover { border-color:rgba(255,255,255,.15); background:rgba(255,255,255,.05); }
.pricing-card input:checked ~ .pricing-card-body {
  border-color:#00E5FF; background:rgba(0,229,255,.07);
  box-shadow:0 0 20px rgba(0,229,255,.1);
}
.pricing-card-emoji { font-size:1.25rem; }
.pricing-card-name  { font-size:.78rem; font-weight:700; color:#e2e8f0; }
.pricing-card-desc  { font-size:.63rem; color:#475569; }

/* Char counter */
.char-counter {
  font-family:'JetBrains Mono',monospace; font-size:.65rem; color:#334155;
  text-align:right; margin-top:.3rem;
}

/* Buttons */
.btn-next {
  width:100%; padding:1rem 1.5rem;
  background:linear-gradient(135deg,#00E5FF,#7B2FFF);
  border:none; border-radius:14px; color:#fff;
  font-family:'Syne',sans-serif; font-size:.95rem; font-weight:800;
  cursor:pointer; transition:all .25s; letter-spacing:.02em;
  position:relative; overflow:hidden;
}
.btn-next::after {
  content:''; position:absolute; inset:0;
  background:linear-gradient(135deg,#fff2,transparent);
  opacity:0; transition:opacity .2s;
}
.btn-next:hover::after { opacity:1; }
.btn-next:hover { transform:translateY(-2px); box-shadow:0 16px 40px rgba(0,229,255,.25); }
.btn-back {
  flex:1; padding:1rem; border:1px solid rgba(255,255,255,.1);
  border-radius:14px; color:#64748b; background:rgba(255,255,255,.04);
  font-size:.875rem; font-weight:600; cursor:pointer; transition:all .2s;
}
.btn-back:hover { border-color:rgba(255,255,255,.2); color:#94a3b8; }
.btn-submit {
  flex:2; padding:1rem 1.5rem;
  background:linear-gradient(135deg,#FF3CAC,#7B2FFF);
  border:none; border-radius:14px; color:#fff;
  font-family:'Syne',sans-serif; font-size:.95rem; font-weight:800;
  cursor:pointer; transition:all .25s;
  position:relative; overflow:hidden;
}
.btn-submit::after { content:''; position:absolute; inset:0; background:linear-gradient(135deg,#fff2,transparent); opacity:0; transition:opacity .2s; }
.btn-submit:hover::after { opacity:1; }
.btn-submit:hover { transform:translateY(-2px); box-shadow:0 16px 40px rgba(255,60,172,.3); }

/* ── Right: Preview panel ── */
.sub-right { position:sticky; top:6rem; }
.preview-panel {
  background:rgba(10,16,30,.92);
  border:1px solid rgba(255,255,255,.07);
  border-radius:24px; overflow:hidden;
  box-shadow:0 24px 60px rgba(0,0,0,.5);
}
.preview-header {
  padding:1.125rem 1.5rem;
  border-bottom:1px solid rgba(255,255,255,.06);
  display:flex; align-items:center; gap:.875rem;
}
.preview-dots { display:flex; gap:.375rem; }
.preview-dot { width:10px; height:10px; border-radius:50%; }
.preview-title-bar { font-size:.72rem; color:#334155; font-family:'JetBrains Mono',monospace; }
.preview-body { padding:1.5rem; }
.preview-label {
  font-size:.62rem; font-weight:800; color:#334155; text-transform:uppercase;
  letter-spacing:.1em; margin-bottom:1rem; display:flex; align-items:center; gap:.5rem;
}
.preview-label::after { content:''; flex:1; height:1px; background:rgba(255,255,255,.05); }
.live-card {
  background:#0D1526; border:1px solid rgba(255,255,255,.08);
  border-radius:16px; padding:1.25rem; transition:border-color .3s;
}
.live-card:has(.lc-name:not(:empty)) { border-color:rgba(0,229,255,.2); }
.lc-top { display:flex; align-items:flex-start; gap:.875rem; margin-bottom:.875rem; }
.lc-logo {
  width:44px; height:44px; border-radius:12px;
  background:linear-gradient(135deg,#00E5FF22,#7B2FFF22);
  border:1px solid rgba(0,229,255,.2); display:flex;
  align-items:center; justify-content:center; flex-shrink:0;
  font-size:1.1rem;
}
.lc-info { flex:1; min-width:0; }
.lc-name { font-family:'Syne',sans-serif; font-weight:800; font-size:.9rem; color:#fff; min-height:18px; }
.lc-name:empty::before { content:'Your Tool Name'; color:#1e293b; }
.lc-tagline { font-size:.72rem; color:#475569; margin-top:2px; min-height:16px; }
.lc-tagline:empty::before { content:'Add a catchy tagline…'; color:#1e293b; }
.lc-badge {
  font-size:.6rem; font-weight:800; padding:3px 8px; border-radius:5px; flex-shrink:0;
  background:rgba(0,229,255,.1); border:1px solid rgba(0,229,255,.25); color:#00E5FF;
}
.lc-desc {
  font-size:.77rem; color:#475569; line-height:1.6; margin-bottom:.875rem; min-height:36px;
}
.lc-desc:empty::before { content:'Your tool description will appear here…'; color:#1e293b; }
.lc-footer {
  display:flex; align-items:center; justify-content:space-between;
  padding-top:.75rem; border-top:1px solid rgba(255,255,255,.05);
}
.lc-url { font-size:.65rem; color:#334155; font-family:'JetBrains Mono',monospace; }
.lc-btn {
  font-size:.68rem; font-weight:700; color:#00E5FF;
  background:rgba(0,229,255,.08); border:1px solid rgba(0,229,255,.2);
  border-radius:7px; padding:4px 10px;
}

/* Review info below card */
.review-info {
  margin-top:1.25rem; padding:1rem 1.25rem;
  background:rgba(255,159,28,.06); border:1px solid rgba(255,159,28,.15);
  border-radius:12px;
}
.review-info-title { font-size:.72rem; font-weight:700; color:#FF9F1C; margin-bottom:.375rem; }
.review-info-text  { font-size:.68rem; color:#475569; line-height:1.6; }

/* What happens next */
.next-steps { margin-top:1.25rem; }
.next-step-row {
  display:flex; align-items:flex-start; gap:.75rem; padding:.625rem 0;
  border-bottom:1px solid rgba(255,255,255,.04);
}
.next-step-row:last-child { border-bottom:none; }
.ns-num {
  width:22px; height:22px; border-radius:6px; background:rgba(0,229,255,.08);
  border:1px solid rgba(0,229,255,.15); color:#00E5FF; font-size:.65rem; font-weight:800;
  display:flex; align-items:center; justify-content:center; flex-shrink:0; margin-top:1px;
}
.ns-text { font-size:.72rem; color:#64748b; line-height:1.5; }
.ns-text strong { color:#94a3b8; }

/* Error / success */
.err-box {
  display:flex; align-items:flex-start; gap:.75rem;
  background:rgba(255,60,172,.07); border:1px solid rgba(255,60,172,.25);
  border-radius:14px; padding:1rem 1.25rem; margin-bottom:1.5rem;
  font-size:.82rem; color:#FF3CAC;
}
.success-wrap {
  background:rgba(13,21,38,.85); border:1px solid rgba(255,255,255,.08);
  border-radius:24px; padding:4rem 2.5rem; text-align:center;
  backdrop-filter:blur(20px); max-width:560px; margin:0 auto;
  box-shadow:0 32px 80px rgba(0,0,0,.4);
  position:relative; overflow:hidden;
}
.success-wrap::before {
  content:''; position:absolute; top:0; left:0; right:0; height:1px;
  background:linear-gradient(90deg,transparent,rgba(0,255,148,.5),transparent);
}
.success-ring {
  width:80px; height:80px; border-radius:50%; margin:0 auto 1.75rem;
  background:rgba(0,255,148,.08); border:2px solid rgba(0,255,148,.3);
  display:flex; align-items:center; justify-content:center; font-size:2rem;
  animation:successPop .5s cubic-bezier(.2,1.4,.4,1) both;
}
@keyframes successPop { from{transform:scale(.4);opacity:0} to{transform:scale(1);opacity:1} }
.success-h2 { font-family:'Syne',sans-serif; font-size:1.75rem; font-weight:900; color:#fff; margin-bottom:.75rem; }
.success-p  { color:#475569; font-size:.875rem; line-height:1.7; margin-bottom:2rem; }
.success-btns { display:flex; gap:.75rem; justify-content:center; flex-wrap:wrap; }
.s-btn-primary {
  padding:.75rem 1.75rem; background:linear-gradient(135deg,#00E5FF,#7B2FFF);
  border:none; border-radius:12px; color:#fff; font-weight:700; font-size:.875rem;
  text-decoration:none; cursor:pointer; transition:opacity .2s;
}
.s-btn-primary:hover { opacity:.85; }
.s-btn-outline {
  padding:.75rem 1.75rem; background:transparent;
  border:1px solid rgba(255,255,255,.1); border-radius:12px;
  color:#64748b; font-size:.875rem; font-weight:600; text-decoration:none; transition:all .2s;
}
.s-btn-outline:hover { border-color:rgba(255,255,255,.2); color:#94a3b8; }
</style>

<div class="sub-bg">
  <div class="sub-bg-grid"></div>
  <div class="sub-bg-orb sub-bg-orb-1"></div>
  <div class="sub-bg-orb sub-bg-orb-2"></div>
  <div class="sub-bg-orb sub-bg-orb-3"></div>
</div>

<div class="sub-wrap page-content">
<div class="sub-inner">

  <?php if ($success): ?>
  <!-- ══ SUCCESS ══════════════════════════════════════════════ -->
  <div style="grid-column:1/-1;display:flex;align-items:center;justify-content:center;min-height:70vh;">
    <div class="success-wrap">
      <div class="success-ring">🚀</div>
      <h2 class="success-h2">You're in the queue!</h2>
      <p class="success-p">
        <?= $success ?><br><br>
        Our team reviews every submission carefully. We'll notify you within <strong style="color:#e2e8f0;">2–5 business days</strong> with the outcome.
      </p>
      <div class="next-steps" style="text-align:left;max-width:340px;margin:0 auto 2rem;">
        <div class="next-step-row"><div class="ns-num">1</div><div class="ns-text"><strong>Check your inbox</strong> — confirmation email sent</div></div>
        <div class="next-step-row"><div class="ns-num">2</div><div class="ns-text"><strong>Review period</strong> — 2–5 business days</div></div>
        <div class="next-step-row"><div class="ns-num">3</div><div class="ns-text"><strong>Go live</strong> — appear in the directory</div></div>
      </div>
      <div class="success-btns">
        <a href="<?= SITE_URL ?>/" class="s-btn-primary">Back to Home</a>
        <a href="<?= SITE_URL ?>/tools" class="s-btn-outline">Browse Directory</a>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- ══ FORM LEFT ════════════════════════════════════════════ -->
  <div class="sub-left">

    <!-- Hero text -->
    <div class="sub-eyebrow"><div class="sub-eyebrow-dot"></div>Free Submission · No credit card</div>
    <h1 class="sub-headline">List Your<br><em>AI Tool</em></h1>
    <p class="sub-sub">Join 752+ tools in the most curated AI directory. Reach founders, creators, and developers actively searching for solutions.</p>

    <!-- Trust bar -->
    <div class="trust-bar">
      <div class="trust-stat"><span class="trust-val">752+</span><span class="trust-lbl">Tools Listed</span></div>
      <div class="trust-sep"></div>
      <div class="trust-stat"><span class="trust-val">6</span><span class="trust-lbl">Categories</span></div>
      <div class="trust-sep"></div>
      <div class="trust-stat"><span class="trust-val">Free</span><span class="trust-lbl">Submission</span></div>
      <div class="trust-sep"></div>
      <div class="trust-stat"><span class="trust-val">48h</span><span class="trust-lbl">Review Time</span></div>
    </div>

    <!-- Step indicators -->
    <div class="step-timeline" id="stepTimeline">
      <div class="step-item active" id="si-1">
        <div class="step-circle active" id="sc-1">1</div>
        <div class="step-label">Basics</div>
      </div>
      <div class="step-item" id="si-2">
        <div class="step-circle pending" id="sc-2">2</div>
        <div class="step-label">Details</div>
      </div>
      <div class="step-item" id="si-3">
        <div class="step-circle pending" id="sc-3">3</div>
        <div class="step-label">Contact</div>
      </div>
    </div>

    <!-- Form card -->
    <div class="sub-card">

      <?php if ($error): ?>
      <div class="err-box">
        <span style="flex-shrink:0;font-size:1rem;">⚠️</span>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <form id="submissionForm" method="POST">
        <input type="hidden" name="submit_tool" value="1">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- ── STEP 1: Basic Info ── -->
        <div class="form-step active" data-step="1">
          <div class="step-heading">
            <div class="step-heading-icon">🏷️</div>
            <div>
              <h3>Basic Information</h3>
              <p>What's your tool and where can we find it?</p>
            </div>
          </div>

          <div class="field-wrap">
            <label class="field-label" for="tool_name">Tool Name <span class="field-required">*</span></label>
            <input type="text" name="tool_name" id="tool_name"
                   placeholder="e.g. AiZy Studio"
                   class="field-input"
                   oninput="liveUpdate('name',this.value); toggleVal(this)"
                   required>
          </div>

          <div class="field-wrap">
            <label class="field-label" for="website_url">Website URL <span class="field-required">*</span></label>
            <input type="url" name="website_url" id="website_url"
                   placeholder="https://yourtool.com"
                   class="field-input"
                   oninput="liveUpdate('url',this.value); toggleVal(this)"
                   required>
            <div class="field-hint">Must include https://</div>
          </div>

          <div style="margin-top:2rem;">
            <button type="button" onclick="nextStep(2)" class="btn-next">
              Continue to Details &nbsp;→
            </button>
          </div>
        </div>

        <!-- ── STEP 2: Details ── -->
        <div class="form-step" data-step="2">
          <div class="step-heading">
            <div class="step-heading-icon">✨</div>
            <div>
              <h3>Tool Details</h3>
              <p>Help us understand what makes your tool special.</p>
            </div>
          </div>

          <div class="field-wrap">
            <label class="field-label" for="tagline">One-liner Tagline</label>
            <input type="text" name="tagline" id="tagline"
                   placeholder="e.g. The world's fastest AI content generator"
                   class="field-input"
                   maxlength="100"
                   oninput="liveUpdate('tagline',this.value); updateCounter('tagline','taglineCount',100); toggleVal(this)">
            <div class="char-counter"><span id="taglineCount">0</span>/100</div>
          </div>

          <div class="field-wrap">
            <label class="field-label">Pricing Model <span class="field-required">*</span></label>
            <div class="pricing-grid">
              <label class="pricing-card">
                <input type="radio" name="pricing" value="Free">
                <div class="pricing-card-body">
                  <div class="pricing-card-emoji">🆓</div>
                  <div class="pricing-card-name">Free</div>
                  <div class="pricing-card-desc">No cost ever</div>
                </div>
              </label>
              <label class="pricing-card">
                <input type="radio" name="pricing" value="Freemium" checked>
                <div class="pricing-card-body">
                  <div class="pricing-card-emoji">⚡</div>
                  <div class="pricing-card-name">Freemium</div>
                  <div class="pricing-card-desc">Free + paid tiers</div>
                </div>
              </label>
              <label class="pricing-card">
                <input type="radio" name="pricing" value="Paid" onchange="liveUpdate('pricing','Paid')">
                <div class="pricing-card-body">
                  <div class="pricing-card-emoji">💎</div>
                  <div class="pricing-card-name">Paid</div>
                  <div class="pricing-card-desc">Subscription only</div>
                </div>
              </label>
            </div>
          </div>

          <div class="field-wrap">
            <label class="field-label" for="description">Short Description <span class="field-required">*</span></label>
            <textarea name="description" id="description"
                      placeholder="What does your tool do? Who is it for? What problem does it solve?"
                      class="field-input" rows="4" maxlength="400"
                      oninput="liveUpdate('desc',this.value); updateCounter('description','descCount',400); toggleVal(this)"
                      required></textarea>
            <div class="char-counter"><span id="descCount">0</span>/400</div>
          </div>

          <div style="display:flex;gap:.75rem;margin-top:2rem;">
            <button type="button" onclick="nextStep(1)" class="btn-back">← Back</button>
            <button type="button" onclick="nextStep(3)" class="btn-next" style="flex:2;">Final Step &nbsp;→</button>
          </div>
        </div>

        <!-- ── STEP 3: Contact ── -->
        <div class="form-step" data-step="3">
          <div class="step-heading">
            <div class="step-heading-icon">📧</div>
            <div>
              <h3>Founder Contact</h3>
              <p>Where should we send the review result?</p>
            </div>
          </div>

          <div class="field-wrap">
            <label class="field-label" for="contact_email">Your Email <span class="field-required">*</span></label>
            <input type="email" name="contact_email" id="contact_email"
                   placeholder="founder@yourtool.com"
                   class="field-input"
                   oninput="toggleVal(this)"
                   required>
            <div class="field-hint">We'll send confirmation + review result here. Never used for marketing.</div>
          </div>

          <!-- Summary review -->
          <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:14px;padding:1.125rem 1.25rem;margin-bottom:1.5rem;">
            <div style="font-size:.68rem;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:.09em;margin-bottom:.75rem;">Submission Summary</div>
            <div style="display:flex;flex-direction:column;gap:.5rem;">
              <div style="display:flex;justify-content:space-between;font-size:.78rem;">
                <span style="color:#475569;">Tool</span>
                <span id="sum-name" style="color:#e2e8f0;font-weight:600;text-align:right;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">—</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:.78rem;">
                <span style="color:#475569;">Website</span>
                <span id="sum-url" style="color:#00E5FF;font-family:'JetBrains Mono',monospace;font-size:.72rem;">—</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:.78rem;">
                <span style="color:#475569;">Pricing</span>
                <span id="sum-pricing" style="color:#e2e8f0;font-weight:600;">Freemium</span>
              </div>
            </div>
          </div>

          <div style="display:flex;gap:.75rem;margin-top:1rem;">
            <button type="button" onclick="nextStep(2)" class="btn-back">← Back</button>
            <button type="submit" class="btn-submit">Submit for Review 🚀</button>
          </div>

          <p style="text-align:center;font-size:.7rem;color:#1e293b;margin-top:1.25rem;">
            By submitting you agree to our <a href="<?= SITE_URL ?>/terms" style="color:#334155;">Terms</a>. Spam or irrelevant tools will be rejected.
          </p>
        </div>

      </form>
    </div>
  </div>

  <!-- ══ RIGHT: Preview panel ════════════════════════════════ -->
  <div class="sub-right">
    <div class="preview-panel">
      <!-- Fake browser chrome -->
      <div class="preview-header">
        <div class="preview-dots">
          <div class="preview-dot" style="background:#FF5F57;"></div>
          <div class="preview-dot" style="background:#FFBD2E;"></div>
          <div class="preview-dot" style="background:#28CA41;"></div>
        </div>
        <div class="preview-title-bar">aizy.digital/tools</div>
      </div>

      <div class="preview-body">
        <div class="preview-label">Live Preview</div>

        <!-- Live card -->
        <div class="live-card" id="liveCard">
          <div class="lc-top">
            <div class="lc-logo" id="lc-logo">🤖</div>
            <div class="lc-info">
              <div class="lc-name" id="lc-name"></div>
              <div class="lc-tagline" id="lc-tagline"></div>
            </div>
            <div class="lc-badge" id="lc-badge">Freemium</div>
          </div>
          <div class="lc-desc" id="lc-desc"></div>
          <div class="lc-footer">
            <div class="lc-url" id="lc-url">yourtool.com</div>
            <div class="lc-btn">View Tool →</div>
          </div>
        </div>

        <!-- Review timeline -->
        <div class="review-info">
          <div class="review-info-title">🕐 What happens next?</div>
          <div class="review-info-text">Our editorial team reviews every submission for quality, relevance, and accuracy before going live.</div>
        </div>

        <div class="next-steps">
          <div class="next-step-row">
            <div class="ns-num">1</div>
            <div class="ns-text"><strong>Instant confirmation</strong> email sent to you</div>
          </div>
          <div class="next-step-row">
            <div class="ns-num">2</div>
            <div class="ns-text"><strong>Editorial review</strong> within 2–5 business days</div>
          </div>
          <div class="next-step-row">
            <div class="ns-num">3</div>
            <div class="ns-text"><strong>Go live</strong> and reach people instantly</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div><!-- sub-inner -->
</div><!-- sub-wrap -->

<script>
// ── Live preview updater ──────────────────────────────────────
var previewData = { name:'', tagline:'', desc:'', url:'', pricing:'Freemium' };

function liveUpdate(field, val) {
    previewData[field] = val;
    document.getElementById('lc-name').textContent    = previewData.name;
    document.getElementById('lc-tagline').textContent = previewData.tagline;
    document.getElementById('lc-desc').textContent    = previewData.desc.substring(0,120) + (previewData.desc.length>120?'…':'');
    var rawUrl = previewData.url.replace(/https?:\/\//,'').replace(/\/$/,'');
    document.getElementById('lc-url').textContent     = rawUrl || 'yourtool.com';
    document.getElementById('sum-name').textContent    = previewData.name || '—';
    document.getElementById('sum-url').textContent     = rawUrl || '—';
    // Pricing badge
    var badge = document.getElementById('lc-badge');
    var colors = {Free:'rgba(0,255,148,.1)',Freemium:'rgba(0,229,255,.1)',Paid:'rgba(123,47,255,.1)'};
    var borders= {Free:'rgba(0,255,148,.25)',Freemium:'rgba(0,229,255,.25)',Paid:'rgba(123,47,255,.25)'};
    var texts  = {Free:'#00FF94',Freemium:'#00E5FF',Paid:'#A78BFA'};
    badge.textContent = previewData.pricing;
    badge.style.background = colors[previewData.pricing]||colors.Freemium;
    badge.style.borderColor= borders[previewData.pricing]||borders.Freemium;
    badge.style.color      = texts[previewData.pricing]||texts.Freemium;
    // Logo initial
    if (previewData.name) {
        document.getElementById('lc-logo').textContent = previewData.name.charAt(0).toUpperCase();
        document.getElementById('lc-logo').style.fontSize = '1.3rem';
        document.getElementById('lc-logo').style.fontFamily = "'Syne',sans-serif";
        document.getElementById('lc-logo').style.fontWeight = '900';
        document.getElementById('lc-logo').style.color = '#00E5FF';
    } else {
        document.getElementById('lc-logo').textContent = '🤖';
        document.getElementById('lc-logo').style.fontSize = '1.1rem';
    }
}

// Pricing radio sync
document.querySelectorAll('input[name="pricing"]').forEach(function(r) {
    r.addEventListener('change', function() {
        previewData.pricing = this.value;
        document.getElementById('sum-pricing').textContent = this.value;
        liveUpdate('pricing', this.value);
    });
});

// Char counter
function updateCounter(inputId, counterId, max) {
    var len = document.getElementById(inputId).value.length;
    var el  = document.getElementById(counterId);
    el.textContent = len;
    el.style.color = len > max * .85 ? '#FF9F1C' : '#334155';
    if (len >= max) el.style.color = '#FF3CAC';
}

// Input value indicator
function toggleVal(inp) { inp.classList.toggle('has-val', !!inp.value); }

// ── Step navigation ───────────────────────────────────────────
function nextStep(step) {
    // Validate step 1
    if (step === 2) {
        var n = document.getElementById('tool_name').value;
        var u = document.getElementById('website_url').value;
        if (!n || !u) { shakeField(!n ? 'tool_name' : 'website_url'); return; }
    }
    // Validate step 2
    if (step === 3) {
        var d = document.getElementById('description').value;
        if (!d) { shakeField('description'); return; }
    }

    // Hide all
    document.querySelectorAll('.form-step').forEach(function(s){ s.classList.remove('active'); });
    document.querySelector('.form-step[data-step="'+step+'"]').classList.add('active');

    // Update indicators
    for (var i=1; i<=3; i++) {
        var sc = document.getElementById('sc-'+i);
        var si = document.getElementById('si-'+i);
        si.classList.remove('active','passed','done');
        sc.classList.remove('active','pending','done');
        if (i < step) {
            sc.classList.add('done'); sc.innerHTML='✓'; si.classList.add('passed');
        } else if (i === step) {
            sc.classList.add('active'); sc.innerHTML=i; si.classList.add('active');
        } else {
            sc.classList.add('pending'); sc.innerHTML=i;
        }
    }

    window.scrollTo({ top: 0, behavior:'smooth' });
}

function shakeField(id) {
    var el = document.getElementById(id);
    el.style.borderColor = '#FF3CAC';
    el.style.boxShadow   = '0 0 0 4px rgba(255,60,172,.12)';
    el.focus();
    setTimeout(function(){ el.style.borderColor=''; el.style.boxShadow=''; }, 2000);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>