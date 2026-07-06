<?php
// giveaway.php — Giveaway Page
require_once __DIR__ . '/includes/functions.php';
session_start();

$giveaway = getActiveGiveaway();

// Handle entry form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enter_giveaway'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid submission. Please refresh and try again.');
    } elseif (!$giveaway) {
        setFlash('error', 'No active giveaway right now. Stay tuned!');
    } else {
        $name  = sanitize($_POST['name'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $share = isset($_POST['shared']) ? 1 : 0;
        $chat  = isset($_POST['used_chat']) ? 1 : 0;
        $ip    = $_SERVER['REMOTE_ADDR'];

        if (!$name || !$email) {
            setFlash('error', 'Please enter your name and a valid email address.');
        } else {
            $bonus = 1 + $share + $chat;
            try {
                $stmt = db()->prepare("INSERT INTO giveaway_entries
                    (giveaway_id, name, email, bonus_points, shared_site, used_chat, ip_address)
                    VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$giveaway['id'], $name, $email, $bonus, $share, $chat, $ip]);
                setFlash('success', "🎉 You're entered! You got $bonus entry point" . ($bonus > 1 ? 's' : '') . ". Good luck, $name!");
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlash('info', "✅ You're already entered with this email! Check back for the winner announcement.");
                } else {
                    setFlash('error', 'Something went wrong. Please try again.');
                }
            }
        }
    }
    header('Location: ' . SITE_URL . '/giveaway');
    exit;
}

// Past winners
$pastWinners = db()->query("SELECT ge.name, ge.email, g.prize, g.title
    FROM giveaway_entries ge JOIN giveaways g ON ge.giveaway_id = g.id
    WHERE ge.is_winner = 1 ORDER BY ge.created_at DESC LIMIT 5")->fetchAll();

// Entry count
$entryCount = $giveaway
    ? (int)db()->prepare("SELECT COUNT(*) FROM giveaway_entries WHERE giveaway_id = ?")->execute([$giveaway['id']] + [0]) ?? 0
    : 0;
if ($giveaway) {
    $entryStmt = db()->prepare("SELECT COUNT(*) FROM giveaway_entries WHERE giveaway_id = ?");
    $entryStmt->execute([$giveaway['id']]);
    $entryCount = (int)$entryStmt->fetchColumn();
}

$pageTitle = 'AI Tools Giveaway — Win Premium AI Subscriptions';
$pageDesc  = 'Enter our giveaway and win premium AI tool subscriptions for free!';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-content">
<?php
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

<?php if ($giveaway): ?>

    <!-- Hero banner -->
    <div class="text-center mb-10 rounded-2xl overflow-hidden" style="background:linear-gradient(135deg,rgba(255,159,28,0.1),rgba(255,60,172,0.1));border:1px solid rgba(255,159,28,0.3);padding:3rem 2rem;">
        <div style="font-size:3.5rem;margin-bottom:1rem;">🎁</div>
        <div class="mono" style="color:#FF9F1C;font-size:0.75rem;letter-spacing:.12em;margin-bottom:0.75rem;">
            GIVEAWAY LIVE NOW
        </div>
        <h1 style="font-family:'Syne',sans-serif;font-size:clamp(1.75rem,4vw,2.5rem);font-weight:800;margin-bottom:0.75rem;line-height:1.2;">
            <?= e($giveaway['title']) ?>
        </h1>
        <p style="color:var(--text-muted);font-size:0.95rem;max-width:480px;margin:0 auto 1.5rem;line-height:1.7;">
            <?= e($giveaway['description']) ?>
        </p>

        <!-- Prize -->
        <div style="display:inline-flex;align-items:center;gap:0.75rem;background:rgba(255,159,28,0.12);border:1px solid rgba(255,159,28,0.3);border-radius:12px;padding:0.75rem 1.5rem;margin-bottom:2rem;">
            <span style="font-size:1.25rem;">🏆</span>
            <div style="text-align:left;">
                <div style="font-size:0.7rem;color:#FF9F1C;font-family:'JetBrains Mono',monospace;margin-bottom:2px;">PRIZE</div>
                <div style="font-weight:700;font-size:0.95rem;color:var(--text-primary);"><?= e($giveaway['prize']) ?></div>
            </div>
        </div>

        <!-- Countdown timer -->
        <div>
            <div style="font-size:0.75rem;color:var(--text-muted);margin-bottom:0.75rem;" class="mono">GIVEAWAY ENDS IN</div>
            <div class="flex justify-center gap-3" id="countdown">
                <?php foreach (['days' => '00', 'hours' => '00', 'mins' => '00', 'secs' => '00'] as $unit => $val): ?>
                <div style="text-align:center;">
                    <div class="mono" style="font-size:2.25rem;font-weight:700;font-family:'Syne',sans-serif;color:#FF9F1C;
                                background:rgba(255,159,28,0.08);border:1px solid rgba(255,159,28,0.2);
                                border-radius:10px;padding:0.5rem 1rem;min-width:72px;" id="cd-<?= $unit ?>">
                        <?= $val ?>
                    </div>
                    <div style="font-size:0.7rem;color:var(--text-muted);margin-top:4px;text-transform:uppercase;"><?= $unit ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Entry count -->
        <div style="margin-top:1.5rem;font-size:0.82rem;color:var(--text-muted);">
            🎟️ <strong style="color:var(--text-primary);"><?= number_format($entryCount) ?></strong> entries so far — <strong style="color:#FF9F1C;">be one of them!</strong>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

        <!-- ============================================================ ENTRY FORM -->
        <div>
            <div class="tool-card" style="padding:2rem;">
                <h2 style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.2rem;margin-bottom:0.5rem;">
                    Enter the Giveaway
                </h2>
                <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:1.5rem;">
                    Complete the form and optional bonus actions to earn more entries!
                </p>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="enter_giveaway" value="1">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                    <div>
                        <label style="display:block;font-size:0.78rem;font-weight:600;color:var(--text-muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.05em;">
                            Your Name *
                        </label>
                        <input type="text" name="name" required
                               class="input-dark" placeholder="Jane Smith"
                               style="font-size:0.9rem;">
                    </div>

                    <div>
                        <label style="display:block;font-size:0.78rem;font-weight:600;color:var(--text-muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.05em;">
                            Email Address *
                        </label>
                        <input type="email" name="email" required
                               class="input-dark" placeholder="you@example.com"
                               style="font-size:0.9rem;">
                        <div style="font-size:0.72rem;color:var(--dim);margin-top:4px;">
                            Only used to contact you if you win. Never shared.
                        </div>
                    </div>

                    <!-- Bonus actions -->
                    <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:10px;padding:1.25rem;">
                        <div style="font-size:0.78rem;font-weight:700;color:#FF9F1C;margin-bottom:0.875rem;text-transform:uppercase;letter-spacing:.05em;">
                            ⚡ Bonus Entries
                        </div>
                        <div class="space-y-3">
                            <label style="display:flex;align-items:center;gap-3;cursor:pointer;">
                                <input type="checkbox" name="shared" value="1" class="accent-orange w-4 h-4">
                                <div>
                                    <div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);">Share this site</div>
                                    <div style="font-size:0.72rem;color:var(--text-muted);">+1 extra entry</div>
                                </div>
                            </label>
                            <label style="display:flex;align-items:center;gap-3;cursor:pointer;">
                                <input type="checkbox" name="used_chat" value="1" class="accent-orange w-4 h-4">
                                <div>
                                    <div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);">Used AI Chat today</div>
                                    <div style="font-size:0.72rem;color:var(--text-muted);">+1 extra entry</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary w-full" style="padding:0.875rem;font-size:1rem;background:linear-gradient(135deg,#FF9F1C,#FF3CAC);">
                        🎁 Enter Now — It's Free!
                    </button>
                </form>
            </div>
        </div>

        <!-- ============================================================ HOW IT WORKS -->
        <div class="space-y-5">
            <div class="tool-card" style="padding:1.5rem;">
                <h2 style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.05rem;margin-bottom:1rem;">How It Works</h2>
                <ol class="space-y-4">
                    <?php
                    $steps = [
                        ['1', '#FF9F1C', 'Enter Your Details', 'Fill in your name and email. Takes 30 seconds.'],
                        ['2', '#00E5FF', 'Earn Bonus Entries', 'Share the site or use AI Chat to earn extra entries.'],
                        ['3', '#7B2FFF', 'Winner Selected', 'We randomly pick a winner on ' . date('M j, Y', strtotime($giveaway['end_date'])) . '.'],
                        ['4', '#FF3CAC', 'Claim Your Prize', 'The winner is contacted via email to claim the prize.'],
                    ];
                    foreach ($steps as [$num, $color, $title, $desc]):
                    ?>
                    <li class="flex gap-3">
                        <div class="flex-shrink-0 w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold"
                             style="background:<?= $color ?>20;border:1px solid <?= $color ?>40;color:<?= $color ?>;">
                            <?= $num ?>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:0.875rem;color:var(--text-primary);"><?= $title ?></div>
                            <div style="font-size:0.78rem;color:var(--text-muted);margin-top:2px;"><?= $desc ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <!-- Disclaimer -->
            <div style="background:rgba(100,116,139,0.08);border:1px solid var(--border);border-radius:10px;padding:1.25rem;">
                <div style="font-size:0.72rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:0.5rem;">
                    ⚠️ DISCLAIMER
                </div>
                <p style="font-size:0.78rem;color:var(--dim);line-height:1.6;">
                    <?= e($giveaway['disclaimer']) ?>
                    This is an independent giveaway by AI Tools Directory.
                    One entry per email. Winner contacted within 48 hours of draw.
                </p>
            </div>

            <!-- Share buttons -->
            <div class="tool-card" style="padding:1.25rem;">
                <div style="font-size:0.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:0.75rem;">
                    Share & Earn Extra Entries
                </div>
                <div class="flex gap-2 flex-wrap">
                    <a href="https://twitter.com/intent/tweet?text=<?= urlencode('🎁 Win a FREE AI subscription! Enter the giveaway at ' . SITE_URL . '/giveaway') ?>"
                       target="_blank" class="btn-outline text-xs" style="padding:6px 12px;">
                        𝕏 Share on X
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(SITE_URL . '/giveaway') ?>"
                       target="_blank" class="btn-outline text-xs" style="padding:6px 12px;">
                        Facebook
                    </a>
                    <button onclick="navigator.clipboard.writeText('<?= SITE_URL ?>/giveaway').then(()=>alert('Link copied!'))"
                            class="btn-outline text-xs" style="padding:6px 12px;cursor:pointer;">
                        📋 Copy Link
                    </button>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- No active giveaway -->
    <div class="text-center py-20">
        <div style="font-size:4rem;margin-bottom:1rem;">🎁</div>
        <h1 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:0.75rem;">
            No Active Giveaway Right Now
        </h1>
        <p style="color:var(--text-muted);font-size:0.95rem;margin-bottom:2rem;">
            Subscribe to our newsletter to be the first to know when the next giveaway goes live!
        </p>
        <form action="<?= SITE_URL ?>/newsletter" method="POST" class="flex gap-2 justify-center">
            <input type="email" name="email" placeholder="your@email.com" class="input-dark" style="max-width:300px;">
            <button type="submit" class="btn-primary">Notify Me</button>
        </form>
    </div>
<?php endif; ?>

    <!-- ============================================================ PAST WINNERS -->
    <?php if (!empty($pastWinners)): ?>
    <div class="mt-14">
        <h2 class="section-title mb-5">🏆 Past <span>Winners</span></h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <?php foreach ($pastWinners as $w): ?>
            <div class="tool-card text-center" style="padding:1.25rem;">
                <div style="width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,#FF9F1C,#FF3CAC);
                            display:flex;align-items:center;justify-content:center;margin:0 auto 0.75rem;font-size:1.25rem;">
                    🏆
                </div>
                <div style="font-weight:700;font-size:0.9rem;color:var(--text-primary);"><?= e($w['name']) ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:4px;">Won: <?= e($w['prize']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Countdown Script -->
<script>
const endDate = new Date("<?= $giveaway ? date('c', strtotime($giveaway['end_date'])) : '' ?>");

function updateCountdown() {
    if (!endDate || isNaN(endDate.getTime())) return;
    const diff = Math.max(0, endDate - new Date());
    const d = Math.floor(diff / 86400000);
    const h = Math.floor((diff % 86400000) / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);

    const pad = n => String(n).padStart(2, '0');
    document.getElementById('cd-days').textContent = pad(d);
    document.getElementById('cd-hours').textContent = pad(h);
    document.getElementById('cd-mins').textContent = pad(m);
    document.getElementById('cd-secs').textContent = pad(s);
}

<?php if ($giveaway): ?>
updateCountdown();
setInterval(updateCountdown, 1000);
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
