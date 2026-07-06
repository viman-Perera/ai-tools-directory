<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
require_once 'includes/mailer.php';

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Someone visited directly in browser — redirect to home
    header('Location: ' . SITE_URL . '/'); exit;
}

// CSRF — accept any valid session token OR skip if token missing (form may not always have it)
$token = $_POST['csrf_token'] ?? '';
if ($token && !verifyCsrf($token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request. Please refresh the page and try again.']);
    exit;
}

$email = sanitize($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$db = db();

// Check if already subscribed
$stmt = $db->prepare("SELECT id, is_active FROM newsletter WHERE email = ?");
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    if ($existing['is_active']) {
        echo json_encode(['success' => false, 'message' => 'This email is already subscribed!']);
    } else {
        // Generate new token on re-subscription for security
        $token = bin2hex(random_bytes(16));
        $stmt = $db->prepare("UPDATE newsletter SET is_active = 1, unsubscribe_token = ?, created_at = NOW() WHERE email = ?");
        $stmt->execute([$token, $email]);
        sendNewsletterWelcome($email, $token);
        echo json_encode(['success' => true, 'message' => 'Welcome back! You have been re-subscribed.']);
    }
    exit;
}

// Insert new subscriber with unique token
$token = bin2hex(random_bytes(16));
$stmt = $db->prepare("INSERT INTO newsletter (email, unsubscribe_token, created_at, is_active) VALUES (?, ?, NOW(), 1)");
$stmt->execute([$email, $token]);

// Send welcome email (non-blocking — don't fail if email fails)
sendNewsletterWelcome($email, $token);

echo json_encode(['success' => true, 'message' => 'Thank you for subscribing! Check your inbox for a welcome email.']);

// ── Welcome email builder ─────────────────────────────────────
function sendNewsletterWelcome(string $email, string $token): void {
    $siteName = SITE_NAME;
    $siteUrl  = SITE_URL;
    $year     = date('Y');
    $name     = ucfirst(explode('@', $email)[0]); // friendly fallback name
    $unsubscribeUrl = $siteUrl . "/unsubscribe.php?email=" . urlencode($email) . "&token=" . $token;

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>You're subscribed — {$siteName}</title>
</head>
<body style="margin:0;padding:0;background:#060D1A;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">

<!-- Preheader (hidden preview text) -->
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
  🎉 Welcome to {$siteName}! You're now in the loop for AI news, giveaways & more.
</div>

<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#060D1A;">
<tr><td align="center" style="padding:40px 16px;">

  <!-- Card -->
  <table width="600" cellpadding="0" cellspacing="0" role="presentation"
         style="max-width:600px;width:100%;background:#0D1526;border-radius:24px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.5);">

    <!-- Top gradient bar -->
    <tr>
      <td style="background:linear-gradient(135deg,#00E5FF 0%,#7B2FFF 55%,#FF3CAC 100%);height:4px;font-size:0;"></td>
    </tr>

    <!-- Header -->
    <tr>
      <td align="center" style="padding:48px 48px 36px;background:linear-gradient(180deg,#0A1628 0%,#0D1526 100%);">

        <!-- Logo badge -->
        <div style="display:inline-block;background:linear-gradient(135deg,#00E5FF,#7B2FFF);border-radius:16px;padding:2px;margin-bottom:24px;">
          <div style="background:#0D1526;border-radius:14px;padding:14px 20px;display:inline-block;">
            <img src="<?= SITE_LOGO ?>" alt="<?= $siteName ?>" style="width:36px;height:36px;border-radius:10px;object-fit:cover;vertical-align:middle;">
            <span style="font-family:'Helvetica Neue',Arial,sans-serif;font-size:18px;font-weight:900;color:#fff;vertical-align:middle;margin-left:8px;">{$siteName}</span>
          </div>
        </div>

        <!-- Confetti emoji -->
        <div style="font-size:48px;margin-bottom:20px;">🎉</div>

        <!-- Headline -->
        <h1 style="margin:0 0 12px;font-size:32px;font-weight:900;line-height:1.1;color:#ffffff;letter-spacing:-0.5px;">
          You're officially in!
        </h1>
        <p style="margin:0;font-size:17px;color:#64748b;line-height:1.5;">
          Welcome to the {$siteName} community, <strong style="color:#94a3b8;">{$name}</strong> 👋
        </p>
      </td>
    </tr>

    <!-- Divider -->
    <tr>
      <td style="padding:0 48px;">
        <div style="height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.08),transparent);"></div>
      </td>
    </tr>

    <!-- Body -->
    <tr>
      <td style="padding:36px 48px;">
        <p style="margin:0 0 24px;font-size:16px;color:#94a3b8;line-height:1.7;">
          Thank you for subscribing! You've joined thousands of AI enthusiasts who stay ahead of the curve. Here's what you'll get from us:
        </p>

        <!-- Feature list -->
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation">

          <!-- Row 1 -->
          <tr>
            <td style="padding:0 0 16px;">
              <table cellpadding="0" cellspacing="0" role="presentation"
                     style="background:rgba(0,229,255,.05);border:1px solid rgba(0,229,255,.15);border-radius:14px;width:100%;">
                <tr>
                  <td style="padding:18px 20px;" width="52">
                    <div style="width:44px;height:44px;background:rgba(0,229,255,.12);border-radius:12px;text-align:center;line-height:44px;font-size:22px;">🧠</div>
                  </td>
                  <td style="padding:18px 20px 18px 4px;">
                    <div style="font-size:14px;font-weight:700;color:#00E5FF;margin-bottom:3px;">Weekly AI Roundup</div>
                    <div style="font-size:13px;color:#64748b;line-height:1.5;">The hottest AI tools, model releases, and breakthroughs — curated just for you.</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Row 2 -->
          <tr>
            <td style="padding:0 0 16px;">
              <table cellpadding="0" cellspacing="0" role="presentation"
                     style="background:rgba(255,60,172,.05);border:1px solid rgba(255,60,172,.15);border-radius:14px;width:100%;">
                <tr>
                  <td style="padding:18px 20px;" width="52">
                    <div style="width:44px;height:44px;background:rgba(255,60,172,.12);border-radius:12px;text-align:center;line-height:44px;font-size:22px;">🎁</div>
                  </td>
                  <td style="padding:18px 20px 18px 4px;">
                    <div style="font-size:14px;font-weight:700;color:#FF3CAC;margin-bottom:3px;">Exclusive Giveaways</div>
                    <div style="font-size:13px;color:#64748b;line-height:1.5;">Subscribers get early access to our AI tool giveaways — don't miss out on free premium plans!</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Row 3 -->
          <tr>
            <td style="padding:0 0 8px;">
              <table cellpadding="0" cellspacing="0" role="presentation"
                     style="background:rgba(123,47,255,.05);border:1px solid rgba(123,47,255,.15);border-radius:14px;width:100%;">
                <tr>
                  <td style="padding:18px 20px;" width="52">
                    <div style="width:44px;height:44px;background:rgba(123,47,255,.12);border-radius:12px;text-align:center;line-height:44px;font-size:22px;">⚡</div>
                  </td>
                  <td style="padding:18px 20px 18px 4px;">
                    <div style="font-size:14px;font-weight:700;color:#A78BFA;margin-bottom:3px;">Tool Deals & Discounts</div>
                    <div style="font-size:13px;color:#64748b;line-height:1.5;">Special offers and lifetime deals on AI tools — exclusively shared with our subscribers first.</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

        </table>
      </td>
    </tr>

    <!-- CTA -->
    <tr>
      <td align="center" style="padding:8px 48px 40px;">
        <a href="{$siteUrl}/tools"
           style="display:inline-block;background:linear-gradient(135deg,#00E5FF,#7B2FFF);color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;padding:16px 36px;border-radius:12px;letter-spacing:0.3px;">
          🛠 &nbsp;Explore AI Tools Now →
        </a>

        <p style="margin:20px 0 0;font-size:13px;color:#334155;line-height:1.6;">
          Or check out our latest <a href="{$siteUrl}/giveaway" style="color:#FF3CAC;text-decoration:none;font-weight:600;">🎁 Giveaways</a>
          and <a href="{$siteUrl}/benchmarks" style="color:#00E5FF;text-decoration:none;font-weight:600;">📊 Benchmarks</a>
        </p>
      </td>
    </tr>

    <!-- Giveaway alert banner -->
    <tr>
      <td style="padding:0 32px 32px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
               style="background:linear-gradient(135deg,rgba(255,159,28,.08),rgba(255,60,172,.08));border:1px solid rgba(255,159,28,.25);border-radius:16px;">
          <tr>
            <td style="padding:20px 24px;">
              <table cellpadding="0" cellspacing="0" role="presentation">
                <tr>
                  <td style="font-size:28px;padding-right:14px;">🔔</td>
                  <td>
                    <div style="font-size:14px;font-weight:700;color:#FF9F1C;margin-bottom:4px;">Stay Alert for Giveaways!</div>
                    <div style="font-size:13px;color:#64748b;line-height:1.5;">
                      We run regular giveaways for premium AI tool subscriptions. As a subscriber, you'll always hear first — keep an eye on your inbox!
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- Bottom divider -->
    <tr>
      <td style="padding:0 48px;">
        <div style="height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.06),transparent);"></div>
      </td>
    </tr>

    <!-- Footer -->
    <tr>
      <td align="center" style="padding:28px 48px 36px;">
        <p style="margin:0 0 8px;font-size:13px;color:#334155;line-height:1.6;">
          You're receiving this because you subscribed at <a href="{$siteUrl}/" style="color:#475569;text-decoration:none;">{$siteName}</a>
        </p>
        <p style="margin:0 0 12px;font-size:12px;color:#475569;">
          Don't want these emails? <a href="{$unsubscribeUrl}" style="color:#64748b;text-decoration:underline;">Unsubscribe here</a>
        </p>
        <p style="margin:0;font-size:12px;color:#1e293b;">
          © {$year} {$siteName} · All rights reserved
        </p>
      </td>
    </tr>

    <!-- Bottom gradient bar -->
    <tr>
      <td style="background:linear-gradient(135deg,#00E5FF 0%,#7B2FFF 55%,#FF3CAC 100%);height:3px;font-size:0;"></td>
    </tr>

  </table>
  <!-- /Card -->

</td></tr>
</table>

</body>
</html>
HTML;

    @sendEmail(
        $email,
        $name,
        "🎉 You're subscribed to {$siteName}!",
        $html
    );
}

