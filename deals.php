<?php
// deals.php — Public AI Promotions & Deals page
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/header.php';

$pdo = db();
$now = date('Y-m-d H:i:s');

// Filter
$type   = htmlspecialchars($_GET['type'] ?? '', ENT_QUOTES, 'UTF-8');
$search = htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES, 'UTF-8');

$where  = ["p.is_active = 1", "(p.expires_at IS NULL OR p.expires_at > '$now')"];
$params = [];

if ($type) {
    $where[]  = "p.deal_type = ?";
    $params[] = $type;
}
if ($search) {
    $where[]  = "(p.title LIKE ? OR p.tool_name LIKE ? OR p.short_desc LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term);
}

$whereSql = "WHERE " . implode(' AND ', $where);

// Featured promos
$featuredStmt = $pdo->prepare("SELECT * FROM promotions p $whereSql AND p.is_featured = 1 ORDER BY p.sort_order DESC LIMIT 3");
$featuredStmt->execute($params);
$featured = $featuredStmt->fetchAll();

// All promos
$allStmt = $pdo->prepare("SELECT * FROM promotions p $whereSql ORDER BY p.is_featured DESC, p.sort_order DESC, p.created_at DESC");
$allStmt->execute($params);
$all = $allStmt->fetchAll();

// Deal type counts for filter
$typesStmt = $pdo->query("SELECT deal_type, COUNT(*) as cnt FROM promotions WHERE is_active=1 AND (expires_at IS NULL OR expires_at>'$now') GROUP BY deal_type");
$dealTypes = $typesStmt->fetchAll();

// Click tracking endpoint
function promoClickUrl(int $id, string $url): string {
    return htmlspecialchars(SITE_URL . "/api/promo-click?id=$id&redirect=" . urlencode($url));
}
?>

<main class="deals-page">

    <!-- ═══ HERO ═════════════════════════════════════════════ -->
    <section class="deals-hero">
        <div class="deals-hero-inner">
            <div class="deals-hero-badge">🔥 Live Deals</div>
            <h1 class="deals-hero-title">AI Tools Promotions<br><span class="gradient-text">& Exclusive Deals</span></h1>
            <p class="deals-hero-sub">Hand-picked discounts, free trials, and coupon codes for the best AI tools. Updated daily.</p>

            <!-- Search -->
            <form method="GET" class="deals-search-form">
                <input type="text" name="q" value="<?= $search ?>" placeholder="Search deals, e.g. ChatGPT, Jasper, Midjourney…" class="deals-search-input">
                <?php if ($type): ?><input type="hidden" name="type" value="<?= $type ?>"><?php endif; ?>
                <button type="submit" class="deals-search-btn">🔍 Search</button>
            </form>
        </div>
        <!-- Animated blobs -->
        <div class="hero-blob hero-blob-1"></div>
        <div class="hero-blob hero-blob-2"></div>
    </section>

    <div class="deals-container">

        <!-- ═══ FILTER PILLS ══════════════════════════════════ -->
        <div class="filter-pills">
            <a href="deals<?= $search ? '?q='.urlencode($search) : '' ?>" class="pill<?= !$type ? ' pill-active' : '' ?>">✨ All Deals</a>
            <?php foreach ($dealTypes as $dt): ?>
            <a href="deals?type=<?= urlencode($dt['deal_type']) ?><?= $search ? '&q='.urlencode($search) : '' ?>" class="pill<?= $type === $dt['deal_type'] ? ' pill-active' : '' ?>">
                <?= htmlspecialchars($dt['deal_type']) ?>
                <span class="pill-count"><?= $dt['cnt'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- ═══ FEATURED DEALS ════════════════════════════════ -->
        <?php if ($featured && !$search && !$type): ?>
        <section class="mb-10">
            <h2 class="section-heading">⭐ Featured Deals</h2>
            <div class="featured-grid">
                <?php foreach ($featured as $p): ?>
                <?php
                    $logoFallback = 'https://ui-avatars.com/api/?name=' . urlencode(substr($p['tool_name'],0,2)) . '&background=0D1526&color=00E5FF&size=80';
                    $logo = $p['tool_logo'] ?: $logoFallback;
                    $isExpiring = $p['expires_at'] && strtotime($p['expires_at']) - time() < 86400 * 3;
                ?>
                <div class="featured-card">
                    <?php if ($isExpiring): ?><div class="expiring-ribbon">⚡ Expiring Soon</div><?php endif; ?>
                    <div class="featured-card-top">
                        <img src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars($p['tool_name']) ?>" class="deal-logo" onerror="this.src='<?= $logoFallback ?>'">
                        <div>
                            <div class="deal-badge" style="background:<?= htmlspecialchars($p['badge_color']) ?>22;color:<?= htmlspecialchars($p['badge_color']) ?>;border-color:<?= htmlspecialchars($p['badge_color']) ?>44;">
                                <?= htmlspecialchars($p['badge'] ?: $p['deal_type']) ?>
                            </div>
                            <div class="deal-tool-name"><?= htmlspecialchars($p['tool_name']) ?></div>
                        </div>
                    </div>
                    <h3 class="deal-title"><?= htmlspecialchars($p['title']) ?></h3>
                    <p class="deal-desc"><?= htmlspecialchars($p['short_desc']) ?></p>

                    <?php if ($p['promo_code']): ?>
                    <div class="promo-code-box" onclick="copyCode('<?= htmlspecialchars($p['promo_code']) ?>', this)">
                        <span class="promo-code-label">Promo Code:</span>
                        <span class="promo-code-value"><?= htmlspecialchars($p['promo_code']) ?></span>
                        <span class="copy-hint">📋 Click to copy</span>
                    </div>
                    <?php endif; ?>

                    <div class="deal-footer">
                        <?php if ($p['expires_at']): ?>
                        <div class="deal-expiry">⏰ Expires <?= date('M d, Y', strtotime($p['expires_at'])) ?></div>
                        <?php else: ?>
                        <div class="deal-expiry" style="color:#00FF94;">✅ No Expiry</div>
                        <?php endif; ?>
                        <?php if ($p['tool_url']): ?>
                        <a href="<?= promoClickUrl((int)$p['id'], $p['tool_url']) ?>" target="_blank" rel="noopener" class="deal-cta-btn">
                            Get Deal →
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ═══ ALL DEALS GRID ════════════════════════════════ -->
        <?php if (empty($all)): ?>
        <div class="empty-state">
            <div style="font-size:3rem;">🤔</div>
            <h3>No deals found</h3>
            <p>Try a different search or filter.</p>
            <a href="deals" class="deal-cta-btn" style="margin-top:1rem;">View All Deals</a>
        </div>
        <?php else: ?>
        <h2 class="section-heading"><?= $type ? htmlspecialchars($type) . ' Deals' : ($search ? 'Search Results' : '🎯 All Active Deals') ?> <span class="count-badge"><?= count($all) ?></span></h2>
        <div class="deals-grid">
            <?php foreach ($all as $p): ?>
            <?php
                $logoFallback = 'https://ui-avatars.com/api/?name=' . urlencode(substr($p['tool_name'],0,2)) . '&background=0D1526&color=00E5FF&size=80';
                $logo = $p['tool_logo'] ?: $logoFallback;
                $isExpiring = $p['expires_at'] && strtotime($p['expires_at']) - time() < 86400 * 3;
                $daysLeft = $p['expires_at'] ? max(0, (int)((strtotime($p['expires_at']) - time()) / 86400)) : null;
            ?>
            <article class="deal-card<?= $p['is_featured'] ? ' deal-card-featured' : '' ?>">
                <?php if ($isExpiring): ?><div class="deal-urgency-bar">⚡ Expiring in <?= $daysLeft ?> day<?= $daysLeft != 1 ? 's' : '' ?>!</div><?php endif; ?>

                <div class="deal-card-header">
                    <img src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars($p['tool_name']) ?>" class="deal-logo-sm" onerror="this.src='<?= $logoFallback ?>'">
                    <div style="flex:1;min-width:0;">
                        <div class="deal-tool-name-sm"><?= htmlspecialchars($p['tool_name']) ?></div>
                        <div class="deal-type-tag"><?= htmlspecialchars($p['deal_type']) ?></div>
                    </div>
                    <?php if ($p['badge']): ?>
                    <div class="deal-badge-sm" style="background:<?= htmlspecialchars($p['badge_color']) ?>22;color:<?= htmlspecialchars($p['badge_color']) ?>;border-color:<?= htmlspecialchars($p['badge_color']) ?>44;">
                        <?= htmlspecialchars($p['badge']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <h3 class="deal-card-title"><?= htmlspecialchars($p['title']) ?></h3>
                <p class="deal-card-desc"><?= htmlspecialchars($p['short_desc']) ?></p>

                <?php if ($p['promo_code']): ?>
                <div class="promo-code-box-sm" onclick="copyCode('<?= htmlspecialchars($p['promo_code']) ?>', this)">
                    <span><?= htmlspecialchars($p['promo_code']) ?></span>
                    <span class="copy-hint-sm">📋</span>
                </div>
                <?php endif; ?>

                <div class="deal-card-footer">
                    <div class="deal-expiry-sm">
                        <?php if ($p['expires_at']): ?>
                        ⏰ <?= date('M d, Y', strtotime($p['expires_at'])) ?>
                        <?php else: ?>
                        <span style="color:#00FF94;">✅ Always On</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($p['tool_url']): ?>
                    <a href="<?= promoClickUrl((int)$p['id'], $p['tool_url']) ?>" target="_blank" rel="noopener" class="deal-btn-sm">
                        Get Deal ↗
                    </a>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div><!-- /deals-container -->
</main>

<!-- ═══ STYLES ════════════════════════════════════════════════ -->
<style>
/* ── Variables ─────────────────────────────────── */
:root {
    --cyan:#00E5FF; --pink:#FF3CAC; --purple:#A78BFA; --green:#00FF94;
    --bg:#050B18; --card:#0D1526; --border:#1A2540; --muted:#64748B;
}

/* ── Page Layout ───────────────────────────────── */
.deals-page { background:var(--bg); min-height:100vh; }
.deals-container { max-width:1280px; margin:0 auto; padding:0 1.5rem 4rem; }

/* ── Hero ──────────────────────────────────────── */
.deals-hero {
    position:relative; overflow:hidden;
    background:radial-gradient(ellipse at 60% 0%, #0D1D3A 0%, #050B18 70%);
    padding:5rem 1.5rem 4rem; text-align:center;
}
.deals-hero-inner { position:relative; z-index:2; max-width:700px; margin:0 auto; }
.deals-hero-badge {
    display:inline-block; background:rgba(255,60,172,.15);
    border:1px solid rgba(255,60,172,.3); color:var(--pink);
    font-size:.78rem; font-weight:700; letter-spacing:.08em;
    padding:5px 16px; border-radius:20px; text-transform:uppercase; margin-bottom:1.5rem;
}
.deals-hero-title { font-size:clamp(2rem,5vw,3.5rem); font-weight:900; line-height:1.1; margin-bottom:1rem; color:#fff; }
.gradient-text { background:linear-gradient(135deg,var(--cyan),var(--purple)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
.deals-hero-sub { color:var(--muted); font-size:1.05rem; margin-bottom:2rem; }
.hero-blob { position:absolute; border-radius:50%; filter:blur(80px); pointer-events:none; }
.hero-blob-1 { width:400px; height:400px; background:rgba(0,229,255,.07); top:-100px; right:-100px; }
.hero-blob-2 { width:350px; height:350px; background:rgba(255,60,172,.06); bottom:-100px; left:-50px; }

/* ── Search ────────────────────────────────────── */
.deals-search-form { display:flex; gap:.5rem; max-width:560px; margin:0 auto; }
.deals-search-input {
    flex:1; background:rgba(255,255,255,.05); border:1px solid var(--border);
    color:#fff; border-radius:10px; padding:.75rem 1.25rem; font-size:.95rem;
    transition:border-color .2s;
}
.deals-search-input:focus { outline:none; border-color:var(--cyan); }
.deals-search-btn {
    background:linear-gradient(135deg,var(--cyan),var(--purple)); color:#fff; border:none;
    border-radius:10px; padding:.75rem 1.25rem; font-weight:700; cursor:pointer; white-space:nowrap;
    transition:opacity .2s;
}
.deals-search-btn:hover { opacity:.85; }

/* ── Filter Pills ──────────────────────────────── */
.filter-pills { display:flex; flex-wrap:wrap; gap:.5rem; margin:2rem 0 1.5rem; }
.pill {
    padding:6px 16px; border-radius:20px; font-size:.82rem; font-weight:600;
    background:rgba(255,255,255,.04); border:1px solid var(--border); color:var(--muted);
    text-decoration:none; display:flex; align-items:center; gap:6px;
    transition:all .2s;
}
.pill:hover { border-color:var(--cyan); color:var(--cyan); }
.pill-active { background:rgba(0,229,255,.12); border-color:var(--cyan); color:var(--cyan); }
.pill-count { background:rgba(0,229,255,.2); border-radius:10px; padding:0 7px; font-size:.75rem; }

/* ── Section Heading ───────────────────────────── */
.section-heading { font-size:1.2rem; font-weight:800; color:#fff; margin-bottom:1.25rem; display:flex; align-items:center; gap:.5rem; }
.count-badge { background:rgba(0,229,255,.15); color:var(--cyan); font-size:.75rem; padding:2px 10px; border-radius:20px; font-weight:700; }

/* ── Featured Grid ─────────────────────────────── */
.featured-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(340px,1fr)); gap:1.5rem; }
.featured-card {
    position:relative; background:linear-gradient(135deg,rgba(0,229,255,.04),rgba(123,47,255,.04));
    border:1px solid rgba(0,229,255,.2); border-radius:16px; padding:1.75rem;
    transition:transform .25s,box-shadow .25s; overflow:hidden;
}
.featured-card:hover { transform:translateY(-4px); box-shadow:0 12px 40px rgba(0,229,255,.12); }
.featured-card-top { display:flex; align-items:center; gap:1rem; margin-bottom:1.25rem; }
.deal-logo { width:56px; height:56px; border-radius:12px; object-fit:contain; background:#fff; padding:4px; }

/* ── Deal Badge ────────────────────────────────── */
.deal-badge {
    display:inline-block; font-size:.72rem; font-weight:800; letter-spacing:.06em;
    padding:3px 12px; border-radius:20px; border:1px solid; margin-bottom:4px; text-transform:uppercase;
}
.deal-tool-name { font-size:1rem; font-weight:700; color:#fff; }

/* ── Deal Content ──────────────────────────────── */
.deal-title { font-size:1.1rem; font-weight:800; color:#fff; margin:0 0 .5rem; line-height:1.3; }
.deal-desc { color:var(--muted); font-size:.88rem; line-height:1.6; margin-bottom:1rem; }

/* ── Promo Code ────────────────────────────────── */
.promo-code-box {
    background:rgba(0,229,255,.06); border:1.5px dashed rgba(0,229,255,.3);
    border-radius:8px; padding:.625rem 1rem; margin-bottom:1rem;
    display:flex; align-items:center; gap:.75rem; cursor:pointer;
    transition:background .2s;
}
.promo-code-box:hover { background:rgba(0,229,255,.12); }
.promo-code-label { font-size:.72rem; color:var(--muted); }
.promo-code-value { font-family:monospace; font-weight:800; font-size:.95rem; color:var(--cyan); flex:1; }
.copy-hint { font-size:.72rem; color:var(--muted); }

/* ── Deal Footer ───────────────────────────────── */
.deal-footer { display:flex; align-items:center; justify-content:space-between; gap:.5rem; margin-top:1rem; }
.deal-expiry { font-size:.78rem; color:var(--muted); }
.deal-cta-btn {
    display:inline-block; background:linear-gradient(135deg,var(--cyan),var(--purple));
    color:#fff; text-decoration:none; font-weight:700; font-size:.88rem;
    padding:.5rem 1.25rem; border-radius:8px; transition:opacity .2s,transform .15s; white-space:nowrap;
}
.deal-cta-btn:hover { opacity:.88; transform:scale(1.02); }

/* ── Expiring/Ribbon ───────────────────────────── */
.expiring-ribbon {
    position:absolute; top:14px; right:-32px;
    background:var(--pink); color:#fff; font-size:.65rem; font-weight:800;
    padding:3px 40px; transform:rotate(30deg); letter-spacing:.05em;
}
.deal-urgency-bar { background:rgba(255,60,172,.12); border-bottom:1px solid rgba(255,60,172,.2); color:var(--pink); font-size:.75rem; font-weight:700; padding:5px 1rem; letter-spacing:.04em; }

/* ── All Deals Grid ────────────────────────────── */
.deals-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:1.25rem; }
.deal-card {
    background:var(--card); border:1px solid var(--border); border-radius:14px;
    overflow:hidden; transition:transform .2s,box-shadow .2s;
}
.deal-card:hover { transform:translateY(-3px); box-shadow:0 8px 30px rgba(0,0,0,.3); }
.deal-card-featured { border-color:rgba(0,229,255,.25); }

.deal-card-header { display:flex; align-items:center; gap:.75rem; padding:1rem 1rem .5rem; }
.deal-logo-sm { width:42px; height:42px; border-radius:10px; object-fit:contain; background:#fff; padding:3px; flex-shrink:0; }
.deal-tool-name-sm { font-weight:700; font-size:.88rem; color:#fff; }
.deal-type-tag { font-size:.68rem; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }
.deal-badge-sm {
    font-size:.65rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em;
    padding:3px 9px; border-radius:20px; border:1px solid; flex-shrink:0;
}

.deal-card-title { font-size:.95rem; font-weight:700; color:#fff; margin:0 1rem .375rem; line-height:1.35; }
.deal-card-desc { font-size:.8rem; color:var(--muted); margin:0 1rem .75rem; line-height:1.55; }

.promo-code-box-sm {
    background:rgba(0,229,255,.06); border:1.5px dashed rgba(0,229,255,.3);
    border-radius:7px; padding:.5rem .875rem; margin:.25rem 1rem .75rem;
    display:flex; justify-content:space-between; align-items:center;
    font-family:monospace; font-weight:800; font-size:.88rem; color:var(--cyan);
    cursor:pointer; transition:background .2s;
}
.promo-code-box-sm:hover { background:rgba(0,229,255,.12); }
.copy-hint-sm { font-size:.9rem; }

.deal-card-footer { display:flex; align-items:center; justify-content:space-between; padding:.75rem 1rem 1rem; border-top:1px solid var(--border); }
.deal-expiry-sm { font-size:.75rem; color:var(--muted); }
.deal-btn-sm {
    background:rgba(0,229,255,.12); color:var(--cyan); border:1px solid rgba(0,229,255,.25);
    border-radius:8px; padding:.375rem .875rem; font-size:.78rem; font-weight:700;
    text-decoration:none; transition:all .2s;
}
.deal-btn-sm:hover { background:rgba(0,229,255,.22); transform:scale(1.02); }

/* ── Empty State ───────────────────────────────── */
.empty-state { text-align:center; padding:5rem 1rem; color:var(--muted); }
.empty-state h3 { color:#fff; font-size:1.25rem; margin:.5rem 0; }

/* ── Responsive ─────────────────────────────────── */
@media(max-width:640px) {
    .featured-grid { grid-template-columns:1fr; }
    .deals-grid { grid-template-columns:1fr; }
    .deals-search-form { flex-direction:column; }
    .deals-hero-title { font-size:2rem; }
}
</style>

<script>
function copyCode(code, el) {
    navigator.clipboard.writeText(code).then(function() {
        var hint = el.querySelector('.copy-hint, .copy-hint-sm');
        if (hint) { var old = hint.textContent; hint.textContent = '✅ Copied!'; setTimeout(function(){ hint.textContent = old; }, 2000); }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
