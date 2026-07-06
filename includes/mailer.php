<?php
// includes/mailer.php — SMTP mailer for XAMPP Windows

// ---- Main send function ----
function sendEmail(string $to, string $toName, string $subject, string $htmlBody): bool {
    if (defined('SMTP_ENABLED') && !SMTP_ENABLED) {
        // Fallback: try PHP mail() — usually fails on XAMPP but worth trying
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
        return @mail($to, $subject, $htmlBody, $headers);
    }
    return smtpSend(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_SECURE,
                    MAIL_FROM, MAIL_FROM_NAME, $to, $toName, $subject, $htmlBody);
}

function sendVerificationEmail(int $userId, string $email, string $name): bool {
    $db   = db();
    $code = generateVerificationCode();

    // Check if valid unexpired code already exists — reuse it
    $existingStmt = $db->prepare("SELECT code FROM email_verifications WHERE user_id=? AND used=0 AND expires_at>NOW() ORDER BY id DESC LIMIT 1");
    $existingStmt->execute([$userId]);
    $existingCode = $existingStmt->fetchColumn();

    if ($existingCode) {
        $code = $existingCode; // reuse valid code
    } else {
        // Only invalidate old codes when generating a new one
        $db->prepare("UPDATE email_verifications SET used = 1 WHERE user_id = ? AND used = 0")->execute([$userId]);

        // Save new code - let MySQL calculate expiry to avoid timezone mismatch
        $db->prepare("INSERT INTO email_verifications (user_id, email, code, expires_at) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
           ->execute([$userId, $email, $code]);
    }

    // DEV MODE — show code on screen, skip email
    if (defined('MAIL_DEV_MODE') && MAIL_DEV_MODE) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['dev_verify_code'] = $code;
        return true;
    }

    $subject = 'Verify your email — ' . SITE_NAME;
    $html    = emailTemplate(
        'Verify Your Email Address',
        "Hi <strong>" . htmlspecialchars($name) . "</strong>,<br><br>
         Use the 6-digit code below to verify your email.<br>
         <strong>This code expires in 15 minutes.</strong>",
        $code
    );

    return smtpSend(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_SECURE,
                    MAIL_FROM, MAIL_FROM_NAME, $email, $name, $subject, $html);
}

function generateVerificationCode(): string {
    return str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
}

// ---- Core SMTP sender (no external library needed) ----
function smtpSend(
    string $host, int $port, string $user, string $pass, string $secure,
    string $fromEmail, string $fromName,
    string $toEmail,   string $toName,
    string $subject,   string $htmlBody
): bool {
    try {
        // Open socket
        $errno = 0; $errstr = '';
        if ($secure === 'ssl') {
            $socket = @fsockopen("ssl://$host", $port, $errno, $errstr, 15);
        } else {
            $socket = @fsockopen($host, $port, $errno, $errstr, 15);
        }

        if (!$socket) {
            error_log("SMTP connect failed: $errstr ($errno)");
            return false;
        }

        stream_set_timeout($socket, 15);

        // Helper: read response
        $read = function() use ($socket) {
            $out = '';
            while ($line = fgets($socket, 512)) {
                $out .= $line;
                if (substr($line, 3, 1) === ' ') break;
            }
            return $out;
        };

        // Helper: send command + read response
        $cmd = function(string $c) use ($socket, $read) {
            fwrite($socket, $c . "\r\n");
            return $read();
        };

        $read(); // Server greeting

        // EHLO
        $ehlo = $cmd("EHLO " . (gethostname() ?: 'localhost'));

        // STARTTLS upgrade
        if ($secure === 'tls') {
            $cmd("STARTTLS");
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                error_log("SMTP TLS failed");
                fclose($socket);
                return false;
            }
            $cmd("EHLO " . (gethostname() ?: 'localhost'));
        }

        // AUTH LOGIN
        $r = $cmd("AUTH LOGIN");
        if (strpos($r, '334') === false) {
            error_log("SMTP AUTH failed: $r");
            fclose($socket);
            return false;
        }
        $cmd(base64_encode($user));
        $r = $cmd(base64_encode($pass));
        if (strpos($r, '235') === false) {
            error_log("SMTP password rejected: $r");
            fclose($socket);
            return false;
        }

        // Envelope
        $cmd("MAIL FROM: <$fromEmail>");
        $cmd("RCPT TO: <$toEmail>");
        $cmd("DATA");

        // Build message
        $boundary = md5(uniqid());
        $msg  = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$fromEmail>\r\n";
        $msg .= "To: =?UTF-8?B?" . base64_encode($toName) . "?= <$toEmail>\r\n";
        $msg .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: text/html; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n";
        $msg .= "\r\n";
        $msg .= chunk_split(base64_encode($htmlBody));
        $msg .= "\r\n.";

        $r = $cmd($msg);
        $cmd("QUIT");
        fclose($socket);

        if (strpos($r, '250') === false) {
            error_log("SMTP send failed: $r");
            return false;
        }
        return true;

    } catch (Exception $e) {
        error_log("SMTP exception: " . $e->getMessage());
        return false;
    }
}

// ---- HTML email template ----
function emailTemplate(string $title, string $body, string $code): string {
    $logo = defined('SITE_LOGO') ? SITE_LOGO : '';
    return '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:0;background:#060D1A;font-family:\'Helvetica Neue\',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#060D1A;padding:40px 16px;">
<tr><td align="center">
<table width="520" cellpadding="0" cellspacing="0" style="max-width:520px;width:100%;">

  <!-- Top bar -->
  <tr><td style="background:linear-gradient(135deg,#00E5FF,#7B2FFF,#FF3CAC);height:4px;border-radius:4px 4px 0 0;font-size:0;"></td></tr>

  <!-- Header -->
  <tr><td style="background:#0D1526;text-align:center;padding:32px 40px 24px;">
    <table cellpadding="0" cellspacing="0" style="display:inline-table;">
      <tr>
        <td style="vertical-align:middle;padding-right:10px;">
          ' . ($logo ? '<img src="' . $logo . '" alt="' . SITE_NAME . '" width="36" height="36" style="border-radius:9px;display:block;">' : '') . '
        </td>
        <td style="vertical-align:middle;">
          <span style="font-size:20px;font-weight:900;color:#ffffff;letter-spacing:-0.3px;">' . SITE_NAME . '</span>
        </td>
      </tr>
    </table>
  </td></tr>

  <!-- Body card -->
  <tr><td style="background:#0D1526;border-left:1px solid rgba(255,255,255,.07);border-right:1px solid rgba(255,255,255,.07);padding:0 40px 36px;">
    <h2 style="color:#ffffff;font-size:22px;font-weight:800;margin:0 0 12px;">' . $title . '</h2>
    <p style="color:#94a3b8;font-size:15px;line-height:1.7;margin:0 0 28px;">' . $body . '</p>

    <!-- Code box -->
    <div style="background:rgba(0,229,255,.05);border:2px solid rgba(0,229,255,.25);border-radius:14px;padding:28px;text-align:center;margin-bottom:24px;">
      <p style="font-size:11px;font-weight:700;color:#475569;letter-spacing:.15em;text-transform:uppercase;margin:0 0 14px;">Your verification code</p>
      <p style="font-size:48px;font-weight:800;letter-spacing:12px;color:#00E5FF;font-family:\'Courier New\',monospace;margin:0;">' . $code . '</p>
      <p style="font-size:12px;color:#475569;margin:12px 0 0;">⏱ Expires in 15 minutes</p>
    </div>

    <p style="color:#334155;font-size:13px;margin:0;line-height:1.6;">If you did not request this from ' . SITE_NAME . ', you can safely ignore this email.</p>
  </td></tr>

  <!-- Footer -->
  <tr><td style="background:#080F1E;border:1px solid rgba(255,255,255,.05);border-top:0;border-radius:0 0 16px 16px;text-align:center;padding:20px 40px;">
    <p style="color:#334155;font-size:12px;margin:0;">
      © ' . date('Y') . ' ' . SITE_NAME . ' &nbsp;·&nbsp;
      <a href="' . SITE_URL . '/" style="color:#475569;text-decoration:none;">' . SITE_NAME . '</a>
    </p>
  </td></tr>

  <!-- Bottom bar -->
  <tr><td style="background:linear-gradient(135deg,#00E5FF,#7B2FFF,#FF3CAC);height:3px;border-radius:0 0 4px 4px;font-size:0;"></td></tr>

</table>
</td></tr>
</table>
</body>
</html>';
}

// ── Giveaway winner email ─────────────────────────────────────
function sendGiveawayWinnerEmail(string $email, string $name, string $giveawayTitle, string $prize, string $sponsor): void {
    $siteName    = SITE_NAME;
    $siteUrl     = SITE_URL;
    $logo        = defined('SITE_LOGO') ? SITE_LOGO : '';
    $year        = date('Y');
    // Pre-compute to avoid ternary inside heredoc
    $logoHtml    = $logo ? '<img src="'.$logo.'" alt="'.$siteName.'" width="36" height="36" style="border-radius:9px;display:block;">' : '';
    $safeName = htmlspecialchars($name, ENT_QUOTES);
    $safeTitle= htmlspecialchars($giveawayTitle, ENT_QUOTES);
    $safePrize= htmlspecialchars($prize, ENT_QUOTES);
    $safeSponsor = htmlspecialchars($sponsor, ENT_QUOTES);

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>🎉 You Won! — {$siteName}</title>
</head>
<body style="margin:0;padding:0;background:#060D1A;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">

<!-- Hidden preheader -->
<div style="display:none;max-height:0;overflow:hidden;">
  🎉 Congratulations {$safeName}! You've won the {$safeTitle} giveaway on {$siteName}!
</div>

<table width="100%" cellpadding="0" cellspacing="0" style="background:#060D1A;">
<tr><td align="center" style="padding:40px 16px;">

<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

  <!-- Gold top bar -->
  <tr><td style="background:linear-gradient(135deg,#FF9F1C,#FF3CAC,#7B2FFF);height:5px;border-radius:5px 5px 0 0;font-size:0;"></td></tr>

  <!-- Header with confetti feel -->
  <tr>
    <td align="center" style="background:#0D1526;padding:48px 40px 36px;border-left:1px solid rgba(255,255,255,.06);border-right:1px solid rgba(255,255,255,.06);">
      <!-- Logo -->
      <table cellpadding="0" cellspacing="0" style="display:inline-table;margin-bottom:32px;">
        <tr>
          <td style="vertical-align:middle;padding-right:10px;">
            {$logoHtml}
          </td>
          <td style="vertical-align:middle;">
            <span style="font-size:20px;font-weight:900;color:#fff;">{$siteName}</span>
          </td>
        </tr>
      </table>

      <!-- Trophy -->
      <div style="font-size:72px;line-height:1;margin-bottom:20px;">🏆</div>

      <!-- Headline -->
      <h1 style="margin:0 0 10px;font-size:36px;font-weight:900;color:#fff;letter-spacing:-0.5px;line-height:1.1;">
        You Won!
      </h1>
      <p style="margin:0;font-size:17px;color:#64748b;line-height:1.5;">
        Congratulations <strong style="color:#FF9F1C;">{$safeName}</strong> 🎊
      </p>
    </td>
  </tr>

  <!-- Prize reveal card -->
  <tr>
    <td style="background:#0D1526;padding:0 40px 36px;border-left:1px solid rgba(255,255,255,.06);border-right:1px solid rgba(255,255,255,.06);">

      <table width="100%" cellpadding="0" cellspacing="0"
             style="background:linear-gradient(135deg,rgba(255,159,28,.08),rgba(255,60,172,.08));border:2px solid rgba(255,159,28,.3);border-radius:18px;">
        <tr>
          <td style="padding:28px 32px;text-align:center;">
            <div style="font-size:11px;font-weight:700;color:#64748b;letter-spacing:.15em;text-transform:uppercase;margin-bottom:12px;">You've Won</div>
            <div style="font-size:28px;font-weight:900;color:#FF9F1C;line-height:1.2;margin-bottom:10px;">{$safePrize}</div>
            <div style="font-size:13px;color:#475569;">from the <strong style="color:#94a3b8;">{$safeTitle}</strong> giveaway</div>
            <div style="margin-top:14px;font-size:12px;color:#334155;">Sponsored by {$safeSponsor}</div>
          </td>
        </tr>
      </table>
    </td>
  </tr>

  <!-- Contact message -->
  <tr>
    <td style="background:#0D1526;padding:0 40px 36px;border-left:1px solid rgba(255,255,255,.06);border-right:1px solid rgba(255,255,255,.06);">

      <div style="background:rgba(0,229,255,.04);border:1px solid rgba(0,229,255,.15);border-radius:14px;padding:24px 28px;">
        <div style="font-size:20px;margin-bottom:12px;">📬</div>
        <div style="font-size:15px;font-weight:700;color:#00E5FF;margin-bottom:10px;">We'll contact you shortly!</div>
        <p style="margin:0;font-size:14px;color:#64748b;line-height:1.7;">
          Our team at <strong style="color:#94a3b8;">{$siteName}</strong> will reach out to you at this email address within <strong style="color:#e2e8f0;">24–48 hours</strong> with instructions on how to claim your prize.
        </p>
        <p style="margin:14px 0 0;font-size:13px;color:#475569;line-height:1.6;">
          Please keep an eye on your inbox (and spam folder, just in case). If you don't hear from us within 48 hours, visit us at <a href="{$siteUrl}/" style="color:#00E5FF;text-decoration:none;">{$siteUrl}</a>
        </p>
      </div>

      <!-- What to do next -->
      <div style="margin-top:24px;">
        <div style="font-size:13px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em;margin-bottom:14px;">In the meantime</div>
        <table width="100%" cellpadding="0" cellspacing="0">
          <tr>
            <td style="padding:0 8px 0 0;" width="50%">
              <div style="background:rgba(123,47,255,.06);border:1px solid rgba(123,47,255,.15);border-radius:12px;padding:16px 18px;">
                <div style="font-size:18px;margin-bottom:6px;">🛠</div>
                <div style="font-size:13px;font-weight:700;color:#A78BFA;margin-bottom:4px;">Explore More Tools</div>
                <div style="font-size:12px;color:#475569;">Discover 1000+ AI tools on {$siteName}</div>
              </div>
            </td>
            <td style="padding:0 0 0 8px;" width="50%">
              <div style="background:rgba(255,60,172,.06);border:1px solid rgba(255,60,172,.15);border-radius:12px;padding:16px 18px;">
                <div style="font-size:18px;margin-bottom:6px;">🎁</div>
                <div style="font-size:13px;font-weight:700;color:#FF3CAC;margin-bottom:4px;">More Giveaways</div>
                <div style="font-size:12px;color:#475569;">Stay subscribed for the next one!</div>
              </div>
            </td>
          </tr>
        </table>
      </div>
    </td>
  </tr>

  <!-- CTA -->
  <tr>
    <td align="center" style="background:#0D1526;padding:0 40px 40px;border-left:1px solid rgba(255,255,255,.06);border-right:1px solid rgba(255,255,255,.06);">
      <a href="{$siteUrl}/tools"
         style="display:inline-block;background:linear-gradient(135deg,#FF9F1C,#FF3CAC);color:#fff;font-size:15px;font-weight:700;text-decoration:none;padding:16px 36px;border-radius:12px;">
        🛠 &nbsp;Visit {$siteName} →
      </a>
    </td>
  </tr>

  <!-- Footer -->
  <tr>
    <td align="center" style="background:#080F1E;border:1px solid rgba(255,255,255,.05);border-top:0;border-radius:0 0 16px 16px;padding:24px 40px;">
      <p style="margin:0 0 6px;font-size:13px;color:#334155;">
        © {$year} {$siteName} · <a href="{$siteUrl}/" style="color:#475569;text-decoration:none;">{$siteUrl}</a>
      </p>
      <p style="margin:0;font-size:11px;color:#1e293b;">
        You received this because you entered our giveaway. This is not spam.
      </p>
    </td>
  </tr>

  <!-- Bottom bar -->
  <tr><td style="background:linear-gradient(135deg,#FF9F1C,#FF3CAC,#7B2FFF);height:3px;border-radius:0 0 5px 5px;font-size:0;"></td></tr>

</table>
</td></tr>
</table>
</body>
</html>
HTML;

    @sendEmail(
        $email,
        $name,
        "🏆 Congratulations! You won the {$giveawayTitle} on {$siteName}!",
        $html
    );
}

// ── Blog post notification email ─────────────────────────────
function sendBlogNotificationEmail(string $email, string $blogTitle, string $blogExcerpt, string $blogSlug, string $blogImage, string $token = ''): void {
    $siteName = SITE_NAME;
    $siteUrl  = SITE_URL;
    $logo     = defined('SITE_LOGO') ? SITE_LOGO : '';
    $year     = date('Y');
    $name     = ucfirst(explode('@', $email)[0]);
    $postUrl  = $siteUrl . '/blog/' . $blogSlug;
    $unsubscribeUrl = $siteUrl . "/unsubscribe.php?email=" . urlencode($email) . "&token=" . $token;

    $safeTitle   = htmlspecialchars($blogTitle, ENT_QUOTES);
    $safeExcerpt = htmlspecialchars($blogExcerpt, ENT_QUOTES);
    $safeImage   = htmlspecialchars($blogImage, ENT_QUOTES);
    $logoHtml    = $logo ? '<img src="'.$logo.'" alt="'.$siteName.'" width="36" height="36" style="border-radius:9px;display:block;">' : '';

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>New Post — {$siteName}</title>
</head>
<body style="margin:0;padding:0;background:#060D1A;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">

<!-- Hidden preheader -->
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
  📝 New on {$siteName}: {$safeTitle} — {$safeExcerpt}
</div>

<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#060D1A;">
<tr><td align="center" style="padding:40px 16px;">

  <table width="600" cellpadding="0" cellspacing="0" role="presentation"
         style="max-width:600px;width:100%;background:#0D1526;border-radius:24px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.5);">

    <!-- Top gradient bar -->
    <tr>
      <td style="background:linear-gradient(135deg,#00E5FF 0%,#7B2FFF 55%,#FF3CAC 100%);height:4px;font-size:0;"></td>
    </tr>

    <!-- Header -->
    <tr>
      <td align="center" style="padding:40px 48px 28px;background:linear-gradient(180deg,#0A1628 0%,#0D1526 100%);">
        <!-- Logo badge -->
        <div style="display:inline-block;background:linear-gradient(135deg,#00E5FF,#7B2FFF);border-radius:16px;padding:2px;margin-bottom:20px;">
          <div style="background:#0D1526;border-radius:14px;padding:14px 20px;display:inline-block;">
            {$logoHtml}
            <span style="font-family:'Helvetica Neue',Arial,sans-serif;font-size:18px;font-weight:900;color:#fff;vertical-align:middle;margin-left:8px;">{$siteName}</span>
          </div>
        </div>

        <!-- Emoji -->
        <div style="font-size:42px;margin-bottom:16px;">📝</div>

        <!-- Headline -->
        <h1 style="margin:0 0 8px;font-size:26px;font-weight:900;line-height:1.15;color:#ffffff;letter-spacing:-0.3px;">
          New Blog Post
        </h1>
        <p style="margin:0;font-size:15px;color:#64748b;line-height:1.5;">
          Fresh content just published on {$siteName}
        </p>
      </td>
    </tr>

    <!-- Divider -->
    <tr>
      <td style="padding:0 48px;">
        <div style="height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.08),transparent);"></div>
      </td>
    </tr>

    <!-- Blog Preview Card -->
    <tr>
      <td style="padding:28px 40px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
               style="background:rgba(0,229,255,.04);border:1px solid rgba(0,229,255,.15);border-radius:18px;overflow:hidden;">
          <!-- Image -->
          <tr>
            <td>
              <img src="{$safeImage}" alt="{$safeTitle}"
                   style="width:100%;height:200px;object-fit:cover;display:block;">
            </td>
          </tr>
          <!-- Content -->
          <tr>
            <td style="padding:24px 28px;">
              <h2 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#ffffff;line-height:1.25;">
                {$safeTitle}
              </h2>
              <p style="margin:0 0 20px;font-size:14px;color:#94a3b8;line-height:1.7;">
                {$safeExcerpt}
              </p>
              <a href="{$postUrl}"
                 style="display:inline-block;background:linear-gradient(135deg,#00E5FF,#7B2FFF);color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 28px;border-radius:10px;letter-spacing:0.2px;">
                📖 &nbsp;Read Full Article →
              </a>
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <!-- Browse more -->
    <tr>
      <td align="center" style="padding:0 48px 32px;">
        <p style="margin:0;font-size:13px;color:#334155;line-height:1.6;">
          Explore more on our
          <a href="{$siteUrl}/blog" style="color:#00E5FF;text-decoration:none;font-weight:600;">Blog</a> or
          <a href="{$siteUrl}/tools" style="color:#A78BFA;text-decoration:none;font-weight:600;">AI Tools Directory</a>
        </p>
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
      <td align="center" style="padding:24px 48px 28px;">
        <p style="margin:0 0 6px;font-size:13px;color:#334155;line-height:1.6;">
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

</td></tr>
</table>
</body>
</html>
HTML;

    @sendEmail(
        $email,
        $name,
        "📝 New Post: {$blogTitle} — {$siteName}",
        $html
    );
}

// ── Giveaway notification email ─────────────────────────────
function sendGiveawayNotificationEmail(string $email, string $giveawayTitle, string $prize, string $sponsor, string $endDate, string $token = ''): void {
    $siteName = SITE_NAME;
    $siteUrl  = SITE_URL;
    $logo     = defined('SITE_LOGO') ? SITE_LOGO : '';
    $year     = date('Y');
    $name     = ucfirst(explode('@', $email)[0]);
    $giveawayUrl = $siteUrl . '/giveaway'; 
    $unsubscribeUrl = $siteUrl . "/unsubscribe.php?email=" . urlencode($email) . "&token=" . $token;

    $safeTitle   = htmlspecialchars($giveawayTitle, ENT_QUOTES);
    $safePrize   = htmlspecialchars($prize, ENT_QUOTES);
    $safeSponsor = htmlspecialchars($sponsor, ENT_QUOTES);
    $safeDate    = date('F j, Y', strtotime($endDate));
    $logoHtml    = $logo ? '<img src="'.$logo.'" alt="'.$siteName.'" width="36" height="36" style="border-radius:9px;display:block;">' : '';

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>New Giveaway — {$siteName}</title>
</head>
<body style="margin:0;padding:0;background:#060D1A;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#060D1A;">
<tr><td align="center" style="padding:40px 16px;">

  <table width="600" cellpadding="0" cellspacing="0" role="presentation"
         style="max-width:600px;width:100%;background:#0D1526;border-radius:24px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.5);">

    <tr><td style="background:linear-gradient(135deg,#00E5FF 0%,#7B2FFF 55%,#FF3CAC 100%);height:4px;font-size:0;"></td></tr>

    <tr>
      <td align="center" style="padding:40px 48px 28px;background:linear-gradient(180deg,#0A1628 0%,#0D1526 100%);">
        <div style="font-size:42px;margin-bottom:16px;">🎁</div>
        <h1 style="margin:0 0 8px;font-size:26px;font-weight:900;line-height:1.15;color:#ffffff;letter-spacing:-0.3px;">New Giveaway Alert!</h1>
        <p style="margin:0;font-size:15px;color:#64748b;line-height:1.5;">Win amazing prizes on {$siteName}</p>
      </td>
    </tr>

    <tr>
      <td style="padding:28px 40px;">
        <table width="100%" cellpadding="0" cellspacing="0" role="presentation"
               style="background:rgba(0,229,255,.04);border:1px solid rgba(0,229,255,.15);border-radius:18px;overflow:hidden;text-align:center;">
          <tr>
            <td style="padding:24px 28px;">
              <h2 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#ffffff;line-height:1.25;">{$safeTitle}</h2>
              <p style="margin:0 0 10px;font-size:16px;color:#FF9F1C;font-weight:bold;">Prize: {$safePrize}</p>
              <p style="margin:0 0 5px;font-size:14px;color:#94a3b8;">Sponsored by: {$safeSponsor}</p>
              <p style="margin:0 0 20px;font-size:14px;color:#94a3b8;">Ends on: {$safeDate}</p>
              <a href="{$giveawayUrl}"
                 style="display:inline-block;background:linear-gradient(135deg,#00E5FF,#7B2FFF);color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 28px;border-radius:10px;letter-spacing:0.2px;">
                🎉 &nbsp;Enter Giveaway Now →
              </a>
            </td>
          </tr>
        </table>
      </td>
    </tr>

    <tr>
      <td align="center" style="padding:24px 48px 28px;">
        <p style="margin:0 0 6px;font-size:13px;color:#334155;line-height:1.6;">You're receiving this because you subscribed at <a href="{$siteUrl}/" style="color:#475569;text-decoration:none;">{$siteName}</a></p>
        <p style="margin:0 0 12px;font-size:12px;color:#475569;">
          Don't want these emails? <a href="{$unsubscribeUrl}" style="color:#64748b;text-decoration:underline;">Unsubscribe here</a>
        </p>
      </td>
    </tr>
    <tr><td style="background:linear-gradient(135deg,#00E5FF 0%,#7B2FFF 55%,#FF3CAC 100%);height:3px;font-size:0;"></td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
HTML;

    @sendEmail(
        $email,
        $name,
        "🎁 New Giveaway: Win {$safePrize} on {$siteName}!",
        $html
    );
}

// ── Tool Submission Status email ─────────────────────────────
function sendSubmissionStatusEmail(string $email, string $toolName, string $status): void {
    $siteName = SITE_NAME;
    $siteUrl  = SITE_URL;
    $logo     = defined('SITE_LOGO') ? SITE_LOGO : '';
    $year     = date('Y');
    
    $isApproved = ($status === 'approved' || $status === 'active');
    $title      = $isApproved ? "🎉 Congratulations! {$toolName} is Live" : "⏳ Submission Received: {$toolName}";
    $headline   = $isApproved ? "Your AI tool is now live on AiZy!" : "We've received your submission!";
    $safeName   = htmlspecialchars($toolName);
    $bodyText   = $isApproved 
        ? "Great news! Our team has reviewed and approved <strong>{$safeName}</strong>. It is now visible to thousands of AI enthusiasts on our directory." 
        : "Thank you for submitting <strong>{$safeName}</strong> to AiZy. Our team will review your tool within 24-48 hours to ensure it meets our quality standards.";
    
    $ctaText    = $isApproved ? "🚀 View Your Listing" : "🔍 Browse AI Tools";
    $ctaUrl     = $isApproved ? $siteUrl . "/tools?search=" . urlencode($toolName) : $siteUrl . "/tools";
    $statusIcon = $isApproved ? '🚀' : '⏳';
    
    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
</head>
<body style="margin:0;padding:0;background:#060D1A;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#060D1A;padding:40px 16px;">
<tr><td align="center">
  <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#0D1526;border-radius:24px;overflow:hidden;border:1px solid rgba(0,229,255,.1);">
    <tr><td style="background:linear-gradient(135deg,#00E5FF,#7B2FFF);height:4px;"></td></tr>
    <tr>
      <td align="center" style="padding:48px 40px 32px;">
        <div style="font-size:48px;margin-bottom:20px;">{$statusIcon}</div>
        <h1 style="color:#ffffff;font-size:28px;font-weight:900;margin:0 0 10px;letter-spacing:-0.5px;">{$title}</h1>
        <p style="color:#64748b;font-size:16px;margin:0;">{$headline}</p>
      </td>
    </tr>
    <tr>
      <td style="padding:0 48px 40px;">
        <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:18px;padding:32px;text-align:center;">
          <p style="color:#e2e8f0;font-size:15px;line-height:1.7;margin:0 0 28px;">{$bodyText}</p>
          <a href="{$ctaUrl}" style="display:inline-block;background:linear-gradient(135deg,#00E5FF,#7B2FFF);color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;padding:16px 36px;border-radius:12px;box-shadow:0 10px 20px rgba(0,229,255,.2);">
            {$ctaText} →
          </a>
        </div>
      </td>
    </tr>
    <tr>
      <td align="center" style="background:#080F1E;padding:24px 40px;border-top:1px solid rgba(255,255,255,.05);">
        <p style="color:#334155;font-size:12px;margin:0;">© {$year} {$siteName} · <a href="{$siteUrl}/" style="color:#475569;text-decoration:none;">{$siteUrl}</a></p>
      </td>
    </tr>
  </table>
</td></tr>
</table>
</body>
</html>
HTML;

    @sendEmail($email, 'AI Founder', $title, $htmlBody);
}