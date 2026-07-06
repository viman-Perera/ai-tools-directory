<?php
// advertise.php — "Promote Your AI on AiZy" public-facing sponsorship page
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Advertise & Sponsor on AiZy — Promote Your AI Tool';
$pageDesc  = 'Reach thousands of AI enthusiasts. Feature your AI tool on AiZy — homepage banners, newsletter sponsorships, tool launches, and more. Get in front of developers, marketers & creators.';

$pdo = db();
$success = '';
$error   = '';

// Load packages
$packages = [];
try {
    $packages = $pdo->query("SELECT * FROM sponsorship_packages WHERE is_active=1 ORDER BY sort_order")->fetchAll();
} catch (Exception $e) { $packages = []; }

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_sponsorship'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Please refresh and try again.';
    } else {
        $company = trim($_POST['company_name'] ?? '');
        $contact = trim($_POST['contact_name'] ?? '');
        $email   = trim($_POST['contact_email'] ?? '');
        $tool    = trim($_POST['tool_name'] ?? '');
        $website = trim($_POST['website_url'] ?? '');
        $package = $_POST['package_type'] ?? 'custom';
        $tagline = trim($_POST['tagline'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $budget  = trim($_POST['budget'] ?? '');
        $cta_url = trim($_POST['cta_url'] ?? '');
        $note    = trim($_POST['custom_note'] ?? '');

        $validPackages = ['featured_listing','homepage_banner','newsletter_sponsor','tool_launch','category_sponsor','blog_sponsored','custom'];
        if (!in_array($package, $validPackages)) $package = 'custom';

        if (!$company || !$contact || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please fill in Company Name, Contact Name, and a valid Email.';
        } else {
            try {
                $pdo->prepare("INSERT INTO sponsorships (company_name,contact_name,contact_email,website_url,tool_name,package_type,tagline,description,budget,cta_url,custom_note,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending')")
                    ->execute([$company,$contact,$email,$website,$tool,$package,$tagline,$desc,$budget ?: null,$cta_url,$note]);

                // Optionally send a confirmation email
                try {
                    require_once __DIR__ . '/includes/mailer.php';
                    $subject = "We received your sponsorship inquiry — AiZy";
                    $body = "<p>Hi $contact,</p><p>Thank you for your interest in promoting <strong>" . htmlspecialchars($tool) . "</strong> on AiZy!</p><p>Our team will review your request and get back to you within 24 hours.</p><p><strong>Package selected:</strong> " . ucwords(str_replace('_',' ',$package)) . "</p><p>Best,<br>The AiZy Team<br>https://aizy.digital/</p>";
                    sendEmail($email, $contact, $subject, $body);
                } catch (Exception $e) {}

                $success = "✅ Your inquiry has been submitted! We'll get back to you within 24 hours.";
            } catch (Exception $e) {
                $error = 'Something went wrong. Please try again or email us directly.';
            }
        }
    }
}

// Active sponsors (public)
$activeSponsors = [];
try {
    $now = date('Y-m-d H:i:s');
    $activeSponsors = $pdo->query("SELECT * FROM sponsorships WHERE is_public=1 AND status='active' AND (ends_at IS NULL OR ends_at>'$now') ORDER BY priority DESC LIMIT 6")->fetchAll();
} catch (Exception $e) {}

require_once __DIR__ . '/includes/header.php';

// Helper: icon per package
function pkgIcon(string $slug): string {
    return match($slug) {
        'featured_listing'  => '⭐',
        'tool_launch'       => '🚀',
        'homepage_banner'   => '📢',
        'newsletter_sponsor'=> '📧',
        'category_sponsor'  => '🏆',
        'blog_sponsored'    => '✍️',
        'custom'            => '🎯',
        default             => '🚀',
    };
}
?>

<!-- ── JSON-LD ────────────────────────────────── -->
<script type="application/ld+json">
{"@context":"https://schema.org","@type":"WebPage","name":"Advertise on AiZy","description":"Promote your AI tool to thousands of developers, marketers and creators on AiZy's AI tools directory.","url":"https://aizy.digital/advertise"}
</script>

<main class="adv-page">

    <!-- ═══ HERO ═══════════════════════════════════════════ -->
    <section class="adv-hero">
        <div class="adv-hero-inner">
            <div class="adv-eyebrow">Partnerships & Sponsorships</div>
            <h1 class="adv-h1">Join early, grow with us,<br><span class="adv-gradient">and get visibility before the crowd.</span></h1>
            <p class="adv-sub">AiZy is focused purely on AI tools. Every visitor is here to discover, explore, and try new AI products. Secure top positions before the platform scales.</p>
            <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:1rem; margin-top:2rem;">
                <a href="#inquiry-form" class="adv-hero-cta" style="margin:0;">Submit Your Tool</a>
                <a href="#packages" class="adv-hero-cta-o" style="margin:0;">Get Featured</a>
            </div>
        </div>
        <div class="adv-blob adv-blob-1"></div>
        <div class="adv-blob adv-blob-2"></div>
    </section>

    <div class="adv-container">

        <!-- ═══ WHY ADVERTISE ══════════════════════════════ -->
        <section class="adv-section">
            <h2 class="adv-section-title">Why Promote on AiZy?</h2>
            <div class="adv-why-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
                <?php foreach ([
                    ['Niche AI Audience','AiZy is focused purely on AI tools. Every visitor is here to discover, explore, and try new AI products.'],
                    ['Early Adopter Advantage','Get featured now and secure top positions before the platform scales. Early tools get more visibility and long-term exposure.'],
                    ['Growing Platform','We’re actively building and promoting AiZy across communities, search engines, and content platforms.'],
                    ['SEO & Visibility','Your tool gets indexed and discoverable through search engines, helping you gain organic traffic over time.']
                ] as [$title,$desc]): ?>
                <div class="adv-why-card">
                    <div class="adv-why-icon" style="opacity:0.8; font-size:1.5rem; color:#A78BFA; margin-bottom:1rem;">❖</div>
                    <h3><?= $title ?></h3>
                    <p><?= $desc ?></p>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:4rem; padding:2.5rem 1.5rem; background:linear-gradient(135deg,rgba(0,229,255,0.04),rgba(123,47,255,0.04)); border:1px solid rgba(0,229,255,0.15); border-radius:16px; text-align:center;">
                <h3 style="color:#fff; font-size:1.4rem; margin-bottom:1rem; font-family:'Syne',sans-serif;">Early Access Offer (Limited Time)</h3>
                <p style="color:var(--muted); max-width:640px; margin:0 auto 1.75rem; line-height:1.6; font-size:0.95rem;">We’re currently in our early growth phase, and we’re offering free and discounted promotion for early adopters. Limited spots available for featured placements.</p>
                <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:1rem; color:#e2e8f0; font-size:0.9rem;">
                    <span style="background:rgba(255,255,255,0.04); padding:0.6rem 1.25rem; border-radius:30px; border:1px solid var(--border);">Free tool submission</span>
                    <span style="background:rgba(255,255,255,0.04); padding:0.6rem 1.25rem; border-radius:30px; border:1px solid var(--border);">Homepage visibility</span>
                    <span style="background:rgba(255,255,255,0.04); padding:0.6rem 1.25rem; border-radius:30px; border:1px solid var(--border);">Exposure through our growing platform</span>
                    <span style="background:rgba(255,255,255,0.04); padding:0.6rem 1.25rem; border-radius:30px; border:1px solid var(--border);">Early access to promotional features</span>
                </div>
            </div>
        </section>

        <!-- ═══ PACKAGES ══════════════════════════════════ -->
        <section class="adv-section" id="packages">
            <h2 class="adv-section-title">Simple Promotion Options</h2>
            <p class="adv-section-sub">Currently offered at early-stage pricing / free for selected tools.</p>

            <div class="adv-pkg-grid">
                <?php foreach ($packages as $pkg):
                    $features = json_decode($pkg['features'] ?? '[]', true) ?: [];
                ?>
                <div class="adv-pkg-card <?= $pkg['is_popular'] ? 'adv-pkg-popular' : '' ?>">
                    <?php if ($pkg['is_popular']): ?>
                    <div class="adv-popular-ribbon">⚡ Most Popular</div>
                    <?php endif; ?>

                    <div class="adv-pkg-icon"><?= e($pkg['icon']) ?></div>
                    <h3 class="adv-pkg-name"><?= e($pkg['name']) ?></h3>
                    <p class="adv-pkg-tagline"><?= e($pkg['tagline']) ?></p>

                    <div class="adv-pkg-price">
                        <?php if ($pkg['price_label']): ?>
                        <?= e($pkg['price_label']) ?>
                        <?php else: ?>
                        Custom
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($features)): ?>
                    <ul class="adv-pkg-features">
                        <?php foreach ($features as $f): ?>
                        <li>✓ <?= htmlspecialchars($f) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <a href="#inquiry-form" onclick="selectPackage('<?= e($pkg['slug']) ?>')" class="adv-pkg-btn <?= $pkg['is_popular'] ? 'adv-pkg-btn-primary' : '' ?>">
                        Get Started →
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ═══ ACTIVE SPONSORS ════════════════════════════ -->
        <?php if (!empty($activeSponsors)): ?>
        <section class="adv-section">
            <h2 class="adv-section-title">Our Current Sponsors</h2>
            <div class="adv-sponsors-row">
                <?php foreach ($activeSponsors as $s): ?>
                <?php
                    $logo = $s['company_logo'] ?: $s['tool_logo'] ?: 'https://ui-avatars.com/api/?name='.urlencode(substr($s['company_name'],0,2)).'&background=0D1526&color=00E5FF&size=80';
                ?>
                <a href="<?= !empty($s['cta_url']) ? htmlspecialchars($s['cta_url']) : '#' ?>" target="_blank" rel="noopener" class="adv-sponsor-chip">
                    <img src="<?= htmlspecialchars($logo) ?>" alt="<?= e($s['company_name']) ?>" onerror="this.style.display='none'">
                    <span><?= e($s['company_name']) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ═══ INQUIRY FORM ══════════════════════════════ -->
        <section class="adv-section" id="inquiry-form">
            <div class="adv-form-card">
                <div class="adv-form-header">
                    <h2>Submit Sponsorship Inquiry</h2>
                    <p>Fill in the form below and our team will get back to you within 24 hours.</p>
                </div>

                <?php if ($success): ?>
                <div class="adv-alert-ok"><?= $success ?></div>
                <?php elseif ($error): ?>
                <div class="adv-alert-err">⚠️ <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" class="adv-form" id="sponsorForm">
                    <input type="hidden" name="submit_sponsorship" value="1">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                    <div class="adv-form-grid">
                        <div class="adv-field">
                            <label>Company / Brand Name *</label>
                            <input type="text" name="company_name" placeholder="e.g. OpenAI, Jasper AI, Runway" required>
                        </div>
                        <div class="adv-field">
                            <label>Your AI Tool Name</label>
                            <input type="text" name="tool_name" id="f-tool" placeholder="e.g. ChatGPT, Jasper, Runway ML">
                        </div>
                        <div class="adv-field">
                            <label>Contact Name *</label>
                            <input type="text" name="contact_name" placeholder="Your full name" required>
                        </div>
                        <div class="adv-field">
                            <label>Contact Email *</label>
                            <input type="email" name="contact_email" placeholder="you@company.com" required>
                        </div>
                        <div class="adv-field">
                            <label>Website / Tool URL</label>
                            <input type="url" name="website_url" placeholder="https://yourtool.com">
                        </div>
                        <div class="adv-field">
                            <label>CTA Destination URL</label>
                            <input type="url" name="cta_url" placeholder="https://yourtool.com/landing-page">
                        </div>
                        <div class="adv-field adv-field-full">
                            <label>Sponsorship Package *</label>
                            <select name="package_type" id="f-package" onchange="updateBudgetHint(this.value)" required>
                                <option value="">— Select a package —</option>
                                <?php foreach ($packages as $pkg): ?>
                                <option value="<?= e($pkg['slug']) ?>" data-price="<?= e($pkg['price_label'] ?? 'Custom pricing') ?>">
                                    <?= pkgIcon($pkg['slug']) ?> <?= e($pkg['name']) ?> — <?= e($pkg['price_label'] ?? 'Custom') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="budget-hint" class="adv-field-hint"></div>
                        </div>
                        <div class="adv-field adv-field-full">
                            <label>Marketing Tagline <span class="adv-optional">(max 150 chars)</span></label>
                            <input type="text" name="tagline" maxlength="150" placeholder="e.g. The #1 AI writing assistant for marketing teams">
                        </div>
                        <div class="adv-field adv-field-full">
                            <label>What would you like to promote? *</label>
                            <textarea name="description" rows="4" placeholder="Tell us about your tool, your goals, target audience, and what makes it unique..." required></textarea>
                        </div>
                        <div class="adv-field">
                            <label>Estimated Monthly Budget (USD)</label>
                            <input type="text" name="budget" placeholder="e.g. $200, $500+, open to discuss">
                        </div>
                        <div class="adv-field">
                            <label>Any Special Requests?</label>
                            <input type="text" name="custom_note" placeholder="e.g. Need a launch on April 1st">
                        </div>
                    </div>

                    <button type="submit" class="adv-submit-btn">
                        Submit Sponsorship Inquiry
                    </button>
                    <p class="adv-form-note">No commitment required. We'll send you a custom proposal within 24 hours.</p>
                </form>
            </div>
        </section>

        <!-- ═══ BUILT FOR FOUNDERS ══════════════════════════ -->
        <section class="adv-section" style="text-align:center; max-width:680px; margin:0 auto 4rem; padding:3rem 1.5rem; background:rgba(255,255,255,0.02); border-radius:24px; border:1px solid var(--border);">
            <h2 class="adv-section-title" style="margin-bottom:1rem;">Built for Founders & Builders</h2>
            <p style="color:var(--muted); font-size:1.05rem; line-height:1.7; margin-bottom:1.5rem;">We’re building AiZy in public, and we want to grow with the community.</p>
            <p style="color:#CBD5E1; font-size:0.95rem; margin-bottom:2.5rem; line-height:1.6;">Whether you're launching your first AI tool, scaling a SaaS product, or testing a new idea — AiZy gives you a place to get discovered early.</p>
            <a href="#inquiry-form" class="adv-hero-cta" style="margin:0;">Submit your AI tool now to secure your spot</a>
        </section>

        <!-- ═══ FAQ ════════════════════════════════════════ -->
        <section class="adv-section">
            <h2 class="adv-section-title">FAQ</h2>
            <div class="adv-faq">
                <?php foreach ([
                    ['Is it free to list my AI tool?', 'Yes. Submitting your tool is completely free during our early stage.'],
                    ['Who should submit?', 'AI startups, indie developers, SaaS founders, and anyone building an AI-powered product.'],
                    ['When will paid plans start?', 'As AiZy grows and traffic increases, we will introduce premium plans. Early users will receive special benefits and priority placement.'],
                    ['How long does approval take?', 'Most submissions are reviewed and listed within a short time.'],
                    ['Can I get featured?', 'Yes — featured placements are currently limited and offered to early adopters.'],
                ] as [$q,$a]): ?>
                <details class="adv-faq-item">
                    <summary><?= $q ?></summary>
                    <p><?= $a ?></p>
                </details>
                <?php endforeach; ?>
            </div>
        </section>

    </div><!-- /adv-container -->
</main>

<style>
:root { --cyan:#00E5FF; --purple:#7B2FFF; --pink:#FF3CAC; --green:#00FF94; --amber:#FF9F1C; --bg:#050B18; --card:#0D1526; --border:#1A2540; --muted:#64748B; }

.adv-page { background:var(--bg); min-height:100vh; }
.adv-container { max-width:1200px; margin:0 auto; padding:0 1.5rem 5rem; }

/* Hero */
.adv-hero { position:relative; overflow:hidden; background:radial-gradient(ellipse at 55% 0%,#0D1D3A 0%,#050B18 65%); padding:5rem 1.5rem 4rem; text-align:center; }
.adv-hero-inner { position:relative; z-index:2; max-width:800px; margin:0 auto; }
.adv-eyebrow { display:inline-block; background:rgba(123,47,255,.15); border:1px solid rgba(123,47,255,.3); color:#A78BFA; font-size:.78rem; font-weight:700; padding:5px 18px; border-radius:20px; letter-spacing:.06em; margin-bottom:1.5rem; }
.adv-h1 { font-size:clamp(2.2rem,5vw,3.75rem); font-weight:900; line-height:1.1; color:#fff; margin-bottom:1.25rem; font-family:'Syne',sans-serif; }
.adv-gradient { background:linear-gradient(135deg,var(--cyan),var(--purple),var(--pink)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
.adv-sub { color:var(--muted); font-size:1.05rem; line-height:1.7; margin-bottom:2rem; max-width:680px; margin-left:auto; margin-right:auto; }
.adv-blob { position:absolute; border-radius:50%; filter:blur(90px); pointer-events:none; }
.adv-blob-1 { width:500px; height:500px; background:rgba(123,47,255,.06); top:-150px; right:-150px; }
.adv-blob-2 { width:400px; height:400px; background:rgba(0,229,255,.05); bottom:-120px; left:-80px; }

.adv-hero-cta { display:inline-block; background:linear-gradient(135deg,var(--purple),var(--pink)); color:#fff; padding:.9rem 2rem; border-radius:10px; font-weight:700; font-size:.95rem; text-decoration:none; margin:.375rem; transition:opacity .2s; }
.adv-hero-cta:hover { opacity:.88; }
.adv-hero-cta-o { display:inline-block; background:rgba(255,255,255,.05); border:1px solid var(--border); color:#e2e8f0; padding:.9rem 2rem; border-radius:10px; font-weight:600; font-size:.95rem; text-decoration:none; margin:.375rem; transition:all .2s; }
.adv-hero-cta-o:hover { border-color:var(--cyan); color:var(--cyan); }

/* Trust stats */
.adv-trust-row { display:flex; justify-content:center; gap:2.5rem; flex-wrap:wrap; margin-top:2.5rem; }
.adv-trust-stat { text-align:center; }
.adv-stat-n { display:block; font-family:'Syne',sans-serif; font-size:1.75rem; font-weight:900; color:var(--cyan); }
.adv-stat-l { font-size:.72rem; color:var(--muted); text-transform:uppercase; letter-spacing:.06em; }

/* Sections */
.adv-section { margin-bottom:4rem; }
.adv-section-title { font-family:'Syne',sans-serif; font-size:1.8rem; font-weight:800; color:#fff; margin-bottom:.75rem; text-align:center; }
.adv-section-sub { color:var(--muted); text-align:center; max-width:680px; margin:0 auto 2rem; font-size:.95rem; line-height:1.7; }

/* Why grid */
.adv-why-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:1.25rem; }
.adv-why-card { background:var(--card); border:1px solid var(--border); border-radius:14px; padding:1.5rem; transition:transform .2s,box-shadow .2s; }
.adv-why-card:hover { transform:translateY(-3px); box-shadow:0 10px 35px rgba(0,0,0,.3); }
.adv-why-icon { font-size:2rem; margin-bottom:.75rem; }
.adv-why-card h3 { font-size:.95rem; font-weight:700; color:#fff; margin-bottom:.5rem; }
.adv-why-card p { font-size:.85rem; color:var(--muted); line-height:1.6; margin:0; }

/* Packages */
.adv-pkg-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:1.5rem; align-items:start; }
.adv-pkg-card { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:1.75rem; position:relative; overflow:hidden; transition:transform .2s,box-shadow .2s; }
.adv-pkg-card:hover { transform:translateY(-4px); box-shadow:0 16px 48px rgba(0,0,0,.3); }
.adv-pkg-popular { border-color:rgba(0,229,255,.35); background:linear-gradient(135deg,rgba(0,229,255,.04),rgba(123,47,255,.04)); }
.adv-popular-ribbon { position:absolute; top:16px; right:-28px; background:linear-gradient(135deg,var(--cyan),var(--purple)); color:#fff; font-size:.65rem; font-weight:800; padding:4px 40px; transform:rotate(30deg); letter-spacing:.05em; }
.adv-pkg-icon { font-size:2.5rem; margin-bottom:.75rem; }
.adv-pkg-name { font-family:'Syne',sans-serif; font-size:1.1rem; font-weight:800; color:#fff; margin-bottom:.375rem; }
.adv-pkg-tagline { font-size:.85rem; color:var(--muted); margin-bottom:1rem; line-height:1.5; }
.adv-pkg-price { font-family:'Syne',sans-serif; font-size:1.35rem; font-weight:900; color:var(--cyan); margin-bottom:1.25rem; }
.adv-pkg-features { list-style:none; padding:0; margin:0 0 1.5rem; display:flex; flex-direction:column; gap:.5rem; }
.adv-pkg-features li { font-size:.82rem; color:#CBD5E1; }
.adv-pkg-btn { display:block; text-align:center; background:rgba(255,255,255,.06); border:1px solid var(--border); color:#e2e8f0; padding:.75rem; border-radius:10px; font-weight:700; font-size:.88rem; text-decoration:none; transition:all .2s; }
.adv-pkg-btn:hover { border-color:var(--cyan); color:var(--cyan); }
.adv-pkg-btn-primary { background:linear-gradient(135deg,var(--cyan),var(--purple)); border-color:transparent; color:#fff; }
.adv-pkg-btn-primary:hover { opacity:.88; color:#fff; }

/* Active sponsors */
.adv-sponsors-row { display:flex; flex-wrap:wrap; gap:1rem; justify-content:center; }
.adv-sponsor-chip { display:inline-flex; align-items:center; gap:.625rem; background:rgba(255,255,255,.04); border:1px solid var(--border); border-radius:10px; padding:.625rem 1rem; text-decoration:none; color:#e2e8f0; font-size:.85rem; font-weight:600; transition:all .2s; }
.adv-sponsor-chip:hover { border-color:var(--cyan); color:var(--cyan); }
.adv-sponsor-chip img { width:28px; height:28px; border-radius:6px; object-fit:contain; background:#fff; padding:2px; }

/* Form */
.adv-form-card { background:var(--card); border:1px solid rgba(0,229,255,.2); border-radius:20px; padding:2.5rem; max-width:760px; margin:0 auto; }
.adv-form-header { margin-bottom:2rem; }
.adv-form-header h2 { font-family:'Syne',sans-serif; font-size:1.5rem; font-weight:800; color:#fff; margin-bottom:.5rem; }
.adv-form-header p { color:var(--muted); font-size:.9rem; }
.adv-form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1.5rem; }
.adv-field { display:flex; flex-direction:column; gap:.375rem; }
.adv-field-full { grid-column:1/-1; }
.adv-field label { font-size:.72rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }
.adv-optional { text-transform:none; font-weight:400; color:#334155; }
.adv-field input, .adv-field select, .adv-field textarea { background:rgba(255,255,255,.04); border:1px solid var(--border); color:#e2e8f0; border-radius:10px; padding:.75rem 1rem; font-size:.9rem; font-family:'DM Sans',sans-serif; transition:border-color .2s; outline:none; resize:vertical; }
.adv-field input:focus, .adv-field select:focus, .adv-field textarea:focus { border-color:rgba(0,229,255,.5); background:rgba(0,229,255,.03); }
.adv-field input::placeholder, .adv-field textarea::placeholder { color:#334155; }
.adv-field-hint { font-size:.75rem; color:var(--cyan); margin-top:.25rem; height:1rem; }
.adv-submit-btn { width:100%; padding:1rem; background:linear-gradient(135deg,var(--purple),var(--pink)); border:none; color:#fff; font-family:'Syne',sans-serif; font-size:1rem; font-weight:800; border-radius:12px; cursor:pointer; transition:opacity .2s; }
.adv-submit-btn:hover { opacity:.88; }
.adv-form-note { text-align:center; font-size:.78rem; color:var(--muted); margin-top:.875rem; margin-bottom:0; }

/* Alerts */
.adv-alert-ok { background:rgba(0,255,148,.08); border:1px solid rgba(0,255,148,.25); border-radius:10px; padding:.875rem 1.25rem; color:var(--green); margin-bottom:1.5rem; font-size:.9rem; }
.adv-alert-err { background:rgba(255,60,172,.08); border:1px solid rgba(255,60,172,.25); border-radius:10px; padding:.875rem 1.25rem; color:var(--pink); margin-bottom:1.5rem; font-size:.9rem; }

/* FAQ */
.adv-faq { max-width:720px; margin:0 auto; display:flex; flex-direction:column; gap:.75rem; }
.adv-faq-item { background:var(--card); border:1px solid var(--border); border-radius:12px; overflow:hidden; }
.adv-faq-item summary { padding:1rem 1.25rem; font-weight:700; font-size:.95rem; color:#fff; cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center; }
.adv-faq-item summary::after { content:'▼'; font-size:.7rem; color:var(--muted); flex-shrink:0; }
.adv-faq-item[open] summary::after { transform:rotate(180deg); }
.adv-faq-item p { padding:.25rem 1.25rem 1rem; font-size:.88rem; color:var(--muted); line-height:1.7; margin:0; }

/* Responsive */
@media(max-width:640px) {
    .adv-form-grid { grid-template-columns:1fr; }
    .adv-pkg-grid { grid-template-columns:1fr; }
    .adv-why-grid { grid-template-columns:1fr; }
    .adv-trust-row { gap:1.5rem; }
}
</style>

<script>
function selectPackage(slug) {
    var sel = document.getElementById('f-package');
    if (sel) {
        for (var i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value === slug) {
                sel.selectedIndex = i;
                updateBudgetHint(slug);
                break;
            }
        }
    }
    document.getElementById('inquiry-form').scrollIntoView({behavior:'smooth'});
}

function updateBudgetHint(val) {
    var sel = document.getElementById('f-package');
    var hint = document.getElementById('budget-hint');
    if (!sel || !hint) return;
    var opt = sel.options[sel.selectedIndex];
    hint.textContent = opt && opt.dataset.price ? '💡 Price: ' + opt.dataset.price : '';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
