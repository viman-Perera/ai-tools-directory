<?php
// about.php — Enterprise SEO Optimized Landing Page
// SEO Title: AiZy — Best AI Tools Directory | 1000+ Free AI Tools
// Meta Description: Discover 1000+ AI tools at AiZy. Compare AI writing, image generators, coding assistants & more. Free giveaways, exclusive deals & AI model benchmarks.
// Slug: /about
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About AiZy — Best AI Tools Directory | 1000+ Free AI Tools';
$pageDesc  = 'Discover 1000+ AI tools at AiZy. Compare AI writing, image generators, coding assistants & more. Free giveaways, exclusive deals & AI model benchmarks.';
$canonicalUrl = SITE_URL . '/about';

$pdo = db();
$totalTools  = countTools();
$categories  = getCategories();
$catCount    = count($categories);

// Get active promotions count
$promoCount = 0;
try { $promoCount = $pdo->query("SELECT COUNT(*) FROM promotions WHERE is_active=1")->fetchColumn(); } catch(Exception $e) {}

require_once __DIR__ . '/includes/header.php';
?>

<!-- JSON-LD Structured Data: Organization -->
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "WebSite",
    "name": "AiZy",
    "url": "https://aizy.digital",
    "description": "The most comprehensive AI tools directory. Discover, compare, and find the best AI tools for writing, coding, image generation, video, audio, and more.",
    "potentialAction": {
        "@type": "SearchAction",
        "target": "https://aizy.digital/tools?search={search_term_string}",
        "query-input": "required name=search_term_string"
    },
    "publisher": {
        "@type": "Organization",
        "name": "AiZy",
        "url": "https://aizy.digital",
        "logo": {
            "@type": "ImageObject",
            "url": "https://aizy.digital/uploads/aizy-logo.png"
        }
    }
}
</script>

<!-- Note: FAQPage schema moved to dedicated /faq page to avoid duplicate schema penalties -->

<!-- JSON-LD: BreadcrumbList -->
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "Home", "item": "https://aizy.digital/" },
        { "@type": "ListItem", "position": 2, "name": "About AiZy", "item": "https://aizy.digital/about" }
    ]
}
</script>

<main class="about-seo-page">

    <!-- ═══════════════════ HERO ═══════════════════ -->
    <section class="about-hero">
        <div class="about-hero-inner">
            <div class="about-badge">🚀 The #1 AI Tools Directory — Free Forever</div>
            <h1 class="about-h1">
                AiZy — Discover, Compare & Use<br>
                <span class="gradient-text">1000+ AI Tools in One Place</span>
            </h1>
            <p class="about-sub">
                Stop wasting hours searching for the right AI tool. AiZy is the world's most comprehensive AI tools directory — 
                with <strong><?= number_format($totalTools) ?>+ tools</strong> across <strong><?= $catCount ?>+ categories</strong>, 
                live AI model benchmarks, free giveaways, exclusive deals, and an AI-powered recommendation engine. 
                All completely free.
            </p>

            <div class="about-cta-row">
                <a href="<?= SITE_URL ?>/tools" class="about-cta-primary">🔍 Explore All Tools</a>
                <a href="<?= SITE_URL ?>/deals" class="about-cta-secondary">🏷️ View Deals & Offers</a>
                <a href="<?= SITE_URL ?>/giveaway" class="about-cta-giveaway">🎁 Enter Giveaway</a>
            </div>

            <!-- Trust stats -->
            <div class="about-stats-row">
                <div class="about-stat"><span class="about-stat-num"><?= number_format($totalTools) ?>+</span><span class="about-stat-label">AI Tools</span></div>
                <div class="about-stat"><span class="about-stat-num"><?= $catCount ?>+</span><span class="about-stat-label">Categories</span></div>
                <div class="about-stat"><span class="about-stat-num"><?= $promoCount ?>+</span><span class="about-stat-label">Live Deals</span></div>
                <div class="about-stat"><span class="about-stat-num">100%</span><span class="about-stat-label">Free</span></div>
            </div>
        </div>
        <div class="hero-glow hero-glow-1"></div>
        <div class="hero-glow hero-glow-2"></div>
    </section>

    <div class="about-container">

        <!-- ═══════════════════ ARTICLE ═══════════════════ -->
        <article class="seo-article" itemscope itemtype="https://schema.org/Article">
            <meta itemprop="headline" content="AiZy — Best AI Tools Directory with 1000+ Free AI Tools">
            <meta itemprop="author" content="AiZy Team">
            <meta itemprop="datePublished" content="2026-01-01">
            <meta itemprop="dateModified" content="<?= date('Y-m-d') ?>">

            <!-- ── INTRODUCTION ── -->
            <section class="seo-section">
                <h2>The AI Tool Overload Problem</h2>
                <p>
                    In 2026, there are <strong>tens of thousands of AI tools</strong> available — and that number grows every single day. 
                    New AI writing assistants, image generators, video editors, coding copilots, and marketing automation platforms launch every week. 
                    For students, developers, content creators, marketers, and business owners, finding the <em>right</em> tool for their specific 
                    needs has become a full-time job.
                </p>
                <p>
                    That's exactly why <strong>AiZy</strong> exists.
                </p>
                <p>
                    Instead of spending hours Googling, reading scattered reviews, and testing free trials that don't deliver — 
                    AiZy puts <strong>every AI tool you'll ever need</strong> in one beautifully organized, searchable, and completely free directory.
                </p>
            </section>

            <!-- ── WHAT IS AIZY ── -->
            <section class="seo-section">
                <h2>What is AiZy?</h2>
                <p>
                    <a href="https://aizy.digital" rel="noopener"><strong>AiZy</strong></a> (aizy.digital) is an <strong>all-in-one AI platform</strong> 
                    and tools directory designed to help you discover, compare, and use the best artificial intelligence tools available. 
                    Whether you're a student writing a research paper, a developer building an app, a designer creating visuals, or a marketer 
                    scaling content — AiZy has you covered.
                </p>
                <p>
                    Think of it as <strong>Product Hunt meets G2 — but exclusively for AI</strong>. We index over 
                    <strong><?= number_format($totalTools) ?> AI tools</strong> across <?= $catCount ?>+ categories, updated daily. 
                    Every listing includes pricing info, feature breakdowns, user reviews, and direct links.
                </p>
            </section>

            <!-- ── KEY FEATURES ── -->
            <section class="seo-section">
                <h2>Key Features of AiZy</h2>
                <div class="features-grid">
                    <?php
                    $features = [
                        ['🔍','AI Tool Search & Discovery','Search through 1000+ AI tools with advanced filters by category, pricing, model type, and tags. Find exactly what you need in seconds.'],
                        ['⚔️','Side-by-Side Model Comparison','Compare AI models like GPT-4o, Claude 3.5, Gemini Pro, and LLaMA 3 on speed, accuracy, context window, and pricing.'],
                        ['📊','Live AI Benchmarks','Real-time benchmark leaderboards with independently verified scores from Epoch AI and Scale AI.'],
                        ['🤖','AI Chat Assistant','Not sure which tool to use? Ask our built-in AI chatbot and get personalized recommendations instantly.'],
                        ['🎁','Free Giveaways','Win free subscriptions to premium AI tools like ChatGPT Plus, Midjourney, GitHub Copilot, and more.'],
                        ['🏷️','Exclusive Deals & Promotions','Hand-picked discounts, coupon codes, free trials, and lifetime deals from top AI companies.'],
                        ['✍️','AI Industry Blog','In-depth articles, tutorials, and news about the latest developments in artificial intelligence.'],
                        ['📧','Newsletter','Weekly curated list of new tools, deals, and AI industry updates delivered to your inbox.'],
                    ];
                    foreach ($features as $f): ?>
                    <div class="feature-card">
                        <div class="feature-icon"><?= $f[0] ?></div>
                        <h3><?= $f[1] ?></h3>
                        <p><?= $f[2] ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ── USE CASES ── -->
            <section class="seo-section">
                <h2>Who is AiZy For?</h2>
                <div class="usecases-grid">
                    <?php
                    $usecases = [
                        ['👩‍💻','Developers & Engineers','Find the best coding assistants, API tools, and AI-powered IDEs.'],
                        ['✍️','Writers & Content Creators','Discover AI writing tools for blogs, social media, SEO content, and copywriting.'],
                        ['🎨','Designers & Creatives','Browse AI image generators, design assistants, and creative tools.'],
                        ['📈','Marketers & Growth Teams','Find AI marketing tools for email, ads, social media, and analytics.'],
                        ['🎓','Students & Researchers','Access free AI tools for research, writing, studying, and presentations.'],
                        ['🏢','Business Owners','Compare enterprise AI solutions for customer support, automation, and data analysis.'],
                    ];
                    foreach ($usecases as $uc): ?>
                    <div class="usecase-card">
                        <div class="usecase-icon"><?= $uc[0] ?></div>
                        <h3><?= $uc[1] ?></h3>
                        <p><?= $uc[2] ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ── CATEGORIES (SEO Internal Links) ── -->
            <section class="seo-section">
                <h2>Browse AI Tools by Category</h2>
                <p>AiZy organizes tools into <?= $catCount ?>+ categories so you can find exactly what you need:</p>
                <div class="cat-pills-seo">
                    <?php foreach ($categories as $cat_item): ?>
                    <a href="<?= SITE_URL ?>/category/<?= e($cat_item['slug']) ?>" class="cat-pill-seo">
                        <?= e($cat_item['icon']) ?> <?= e($cat_item['name']) ?>
                        <span class="cat-pill-count"><?= $cat_item['tool_count'] ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ── PROS & CONS ── -->
            <section class="seo-section">
                <h2>Why Choose AiZy Over Alternatives?</h2>
                <div class="proscons-grid">
                    <div class="pros-card">
                        <h3>✅ Pros</h3>
                        <ul>
                            <li>1000+ real AI tools with verified information</li>
                            <li>100% free — no registration required to browse</li>
                            <li>Side-by-side AI model comparisons with live benchmarks</li>
                            <li>Built-in AI chat assistant for personalized recommendations</li>
                            <li>Regular giveaways for premium AI tool subscriptions</li>
                            <li>Curated deals, coupons, and free trial offers</li>
                            <li>Weekly newsletter with latest AI tool updates</li>
                            <li>Mobile-responsive dark mode UI with fast loading</li>
                        </ul>
                    </div>
                    <div class="cons-card">
                        <h3>⚠️ Cons</h3>
                        <ul>
                            <li>Some niche AI tools may not be listed yet</li>
                            <li>Pricing data may change — always verify on the tool's site</li>
                            <li>AI chat assistant has limited daily usage for free users</li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- ── PRICING ── -->
            <section class="seo-section">
                <h2>AiZy Pricing</h2>
                <div class="pricing-callout">
                    <div class="pricing-free-badge">🆓 FREE</div>
                    <h3>AiZy is completely free to use.</h3>
                    <p>
                        Browse all AI tools, compare models, use the AI chat assistant, enter giveaways, and access exclusive deals — 
                        all at <strong>zero cost</strong>. No credit card required. No hidden fees. No premium tier.
                    </p>
                    <p class="pricing-note">
                        AiZy is supported by affiliate partnerships and advertising. We may earn a commission when you sign up 
                        for a tool through our links — at no extra cost to you.
                    </p>
                </div>
            </section>

            <!-- ── ALTERNATIVES ── -->
            <section class="seo-section">
                <h2>AiZy vs. Alternatives</h2>
                <div class="comparison-table-wrap">
                    <table class="comparison-table">
                        <thead>
                            <tr>
                                <th>Feature</th>
                                <th class="highlight-col">AiZy</th>
                                <th>There's An AI For That</th>
                                <th>Futurepedia</th>
                                <th>Toolify.ai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Total AI Tools</td><td class="highlight-col"><strong>1000+</strong></td><td>5000+</td><td>2000+</td><td>3000+</td></tr>
                            <tr><td>Free to Use</td><td class="highlight-col">✅ Yes</td><td>✅ Yes</td><td>✅ Yes</td><td>✅ Yes</td></tr>
                            <tr><td>AI Model Comparison</td><td class="highlight-col">✅ Yes</td><td>❌ No</td><td>❌ No</td><td>❌ No</td></tr>
                            <tr><td>Live Benchmarks</td><td class="highlight-col">✅ Yes</td><td>❌ No</td><td>❌ No</td><td>❌ No</td></tr>
                            <tr><td>AI Chat Assistant</td><td class="highlight-col">✅ Built-in</td><td>❌ No</td><td>❌ No</td><td>❌ No</td></tr>
                            <tr><td>Giveaways</td><td class="highlight-col">✅ Regular</td><td>❌ No</td><td>❌ No</td><td>❌ No</td></tr>
                            <tr><td>Deals & Coupons</td><td class="highlight-col">✅ Curated</td><td>❌ No</td><td>✅ Some</td><td>❌ No</td></tr>
                            <tr><td>Dark Mode UI</td><td class="highlight-col">✅ Yes</td><td>❌ No</td><td>❌ No</td><td>✅ Yes</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ── FAQ ── -->
            <section class="seo-section">
                <h2>Frequently Asked Questions</h2>
                <div class="faq-list">
                    <?php
                    $faqs = [
                        ['What is AiZy and what does it offer?', 'AiZy is the most comprehensive AI tools directory on the web. It aggregates over 1,000 AI tools across 50+ categories including AI writing, image generation, video editing, coding assistants, and more. You can search, compare, and discover the best AI tools — all completely free.'],
                        ['Is AiZy free to use?', 'Yes, AiZy is 100% free to use. You can browse all tools, compare AI models side by side, use the AI chat assistant, enter giveaways, and access exclusive deals without paying anything.'],
                        ['How many AI tools does AiZy have?', 'AiZy currently indexes over '.number_format($totalTools).' AI tools across '.$catCount.'+ categories. New tools are added daily as new AI products and updates are released.'],
                        ['Does AiZy offer giveaways and free subscriptions?', 'Yes! AiZy regularly runs giveaways for premium AI tool subscriptions. Users can enter for a chance to win free access to tools like ChatGPT Plus, Midjourney, GitHub Copilot, and more.'],
                        ['Can I compare AI models on AiZy?', 'Absolutely. AiZy features a dedicated AI Model Comparison tool where you can compare models like GPT-4, Claude, Gemini, and LLaMA side by side on speed, accuracy, context length, and pricing.'],
                        ['What categories of AI tools are available?', 'AiZy covers 50+ categories including AI Writing, Image Generators, Video AI, Audio AI, Coding Assistants, Chatbots, Marketing AI, Design AI, Data Analytics, Education AI, Productivity, and many more.'],
                        ['Does AiZy have AI tool deals and promotions?', 'Yes, AiZy curates exclusive deals, discount codes, and free trial offers from top AI tools. Visit the Deals page to find limited-time promotions updated daily.'],
                    ];
                    foreach ($faqs as $i => $faq): ?>
                    <details class="faq-item" <?= $i === 0 ? 'open' : '' ?>>
                        <summary class="faq-q"><?= $faq[0] ?></summary>
                        <div class="faq-a"><?= $faq[1] ?></div>
                    </details>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ── FINAL VERDICT ── -->
            <section class="seo-section">
                <h2>Final Verdict: Is AiZy Worth It?</h2>
                <div class="verdict-box">
                    <p>
                        If you're looking for a <strong>single platform to discover, compare, and evaluate AI tools</strong>, 
                        AiZy is hands-down the best free option available in 2026. With <?= number_format($totalTools) ?>+ tools indexed, 
                        live model benchmarks, an AI recommendation chatbot, regular giveaways, and exclusive deals — 
                        there's simply no reason not to bookmark it.
                    </p>
                    <p>
                        Whether you're a student looking for free AI writing help, a developer evaluating coding assistants, 
                        or a marketer scaling content production — <strong>AiZy saves you time, money, and effort</strong>.
                    </p>
                    <div class="verdict-score">
                        <div class="verdict-grade">9.5<span>/10</span></div>
                        <div class="verdict-label">Overall Rating</div>
                    </div>
                </div>
            </section>

            <!-- ── CTA ── -->
            <section class="seo-section seo-cta-section">
                <div class="seo-cta-box">
                    <h2>Start Discovering AI Tools Now</h2>
                    <p>Join thousands of users who save hours every week finding the perfect AI tools for their workflow.</p>
                    <div class="seo-cta-buttons">
                        <a href="<?= SITE_URL ?>/tools" class="about-cta-primary">🔍 Explore 1000+ AI Tools</a>
                        <a href="<?= SITE_URL ?>/signup" class="about-cta-secondary">✨ Create Free Account</a>
                        <a href="<?= SITE_URL ?>/deals" class="about-cta-giveaway">🏷️ View Live Deals</a>
                    </div>
                </div>
            </section>

        </article>
    </div>
</main>

<style>
:root { --cyan:#00E5FF; --purple:#7B2FFF; --pink:#FF3CAC; --green:#00FF94; --bg:#050B18; --card:#0D1526; --border:#1A2540; --muted:#64748B; }

.about-seo-page { background:var(--bg); }
.about-container { max-width:900px; margin:0 auto; padding:0 1.5rem 5rem; }

/* Hero */
.about-hero { position:relative; overflow:hidden; background:radial-gradient(ellipse at 60% 0%,#0D1D3A 0%,#050B18 70%); padding:5rem 1.5rem 4rem; text-align:center; }
.about-hero-inner { position:relative; z-index:2; max-width:800px; margin:0 auto; }
.about-badge { display:inline-block; background:rgba(0,229,255,.1); border:1px solid rgba(0,229,255,.25); color:var(--cyan); font-size:.78rem; font-weight:700; padding:5px 18px; border-radius:20px; letter-spacing:.05em; margin-bottom:1.5rem; }
.about-h1 { font-size:clamp(2rem,5vw,3.5rem); font-weight:900; line-height:1.1; color:#fff; margin-bottom:1.25rem; font-family:'Syne',sans-serif; }
.gradient-text { background:linear-gradient(135deg,var(--cyan),var(--purple)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
.about-sub { color:var(--muted); font-size:1.05rem; line-height:1.7; margin-bottom:2rem; max-width:700px; margin-left:auto; margin-right:auto; }
.about-sub strong { color:#e2e8f0; }
.hero-glow { position:absolute; border-radius:50%; filter:blur(80px); pointer-events:none; }
.hero-glow-1 { width:400px; height:400px; background:rgba(0,229,255,.07); top:-100px; right:-100px; }
.hero-glow-2 { width:350px; height:350px; background:rgba(123,47,255,.06); bottom:-100px; left:-50px; }

/* CTA buttons */
.about-cta-row { display:flex; flex-wrap:wrap; gap:.75rem; justify-content:center; margin-bottom:2.5rem; }
.about-cta-primary { background:linear-gradient(135deg,var(--cyan),var(--purple)); color:#fff; padding:.875rem 1.75rem; border-radius:10px; font-weight:700; font-size:.95rem; text-decoration:none; transition:opacity .2s; }
.about-cta-primary:hover { opacity:.88; }
.about-cta-secondary { background:rgba(255,255,255,.05); border:1px solid var(--border); color:#e2e8f0; padding:.875rem 1.75rem; border-radius:10px; font-weight:600; font-size:.95rem; text-decoration:none; transition:all .2s; }
.about-cta-secondary:hover { border-color:var(--cyan); color:var(--cyan); }
.about-cta-giveaway { background:rgba(255,159,28,.1); border:1px solid rgba(255,159,28,.3); color:#FF9F1C; padding:.875rem 1.75rem; border-radius:10px; font-weight:700; font-size:.95rem; text-decoration:none; transition:opacity .2s; }
.about-cta-giveaway:hover { opacity:.85; }

/* Stats */
.about-stats-row { display:flex; justify-content:center; gap:2.5rem; flex-wrap:wrap; }
.about-stat { text-align:center; }
.about-stat-num { display:block; font-family:'Syne',sans-serif; font-size:1.75rem; font-weight:900; color:var(--cyan); }
.about-stat-label { font-size:.75rem; color:var(--muted); text-transform:uppercase; letter-spacing:.06em; }

/* Article */
.seo-article { color:#CBD5E1; font-size:.95rem; line-height:1.8; }
.seo-section { margin-bottom:3rem; }
.seo-section h2 { font-family:'Syne',sans-serif; font-size:1.6rem; font-weight:800; color:#fff; margin-bottom:1rem; }
.seo-section h3 { font-size:1.05rem; font-weight:700; color:#e2e8f0; margin-bottom:.5rem; }
.seo-section p { margin-bottom:1rem; }
.seo-section a { color:var(--cyan); text-decoration:none; }
.seo-section a:hover { text-decoration:underline; }
.seo-section strong { color:#e2e8f0; }

/* Features grid */
.features-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:1.25rem; }
.feature-card { background:var(--card); border:1px solid var(--border); border-radius:14px; padding:1.5rem; transition:transform .2s,box-shadow .2s; }
.feature-card:hover { transform:translateY(-3px); box-shadow:0 8px 30px rgba(0,0,0,.3); }
.feature-icon { font-size:2rem; margin-bottom:.75rem; }
.feature-card h3 { font-size:.95rem; font-weight:700; color:#fff; margin-bottom:.5rem; }
.feature-card p { font-size:.85rem; color:var(--muted); line-height:1.6; margin:0; }

/* Use cases grid */
.usecases-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:1rem; }
.usecase-card { background:rgba(0,229,255,.03); border:1px solid rgba(0,229,255,.1); border-radius:12px; padding:1.25rem; }
.usecase-icon { font-size:1.5rem; margin-bottom:.5rem; }
.usecase-card h3 { font-size:.9rem; font-weight:700; color:#fff; margin-bottom:.375rem; }
.usecase-card p { font-size:.82rem; color:var(--muted); margin:0; line-height:1.5; }

/* Category pills (SEO internal links) */
.cat-pills-seo { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:1rem; }
.cat-pill-seo { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:20px; font-size:.82rem; font-weight:600; background:rgba(255,255,255,.04); border:1px solid var(--border); color:var(--muted); text-decoration:none; transition:all .2s; }
.cat-pill-seo:hover { border-color:var(--cyan); color:var(--cyan); text-decoration:none; }
.cat-pill-count { background:rgba(0,229,255,.2); color:var(--cyan); font-size:.7rem; padding:0 6px; border-radius:10px; }

/* Pros/Cons */
.proscons-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; }
.pros-card,.cons-card { border-radius:14px; padding:1.5rem; }
.pros-card { background:rgba(0,255,148,.04); border:1px solid rgba(0,255,148,.15); }
.cons-card { background:rgba(255,60,172,.04); border:1px solid rgba(255,60,172,.15); }
.pros-card h3 { color:var(--green); margin-bottom:1rem; }
.cons-card h3 { color:var(--pink); margin-bottom:1rem; }
.proscons-grid ul { list-style:none; padding:0; margin:0; }
.proscons-grid li { font-size:.88rem; color:#CBD5E1; padding:.375rem 0; border-bottom:1px solid rgba(255,255,255,.04); line-height:1.5; }
.proscons-grid li:last-child { border:none; }

/* Pricing */
.pricing-callout { background:linear-gradient(135deg,rgba(0,229,255,.05),rgba(123,47,255,.05)); border:1px solid rgba(0,229,255,.2); border-radius:16px; padding:2rem; text-align:center; }
.pricing-free-badge { display:inline-block; background:rgba(0,255,148,.15); border:1px solid rgba(0,255,148,.3); color:var(--green); font-size:1.25rem; font-weight:900; padding:.5rem 2rem; border-radius:12px; margin-bottom:1rem; letter-spacing:.1em; }
.pricing-callout h3 { font-size:1.3rem; font-weight:800; color:#fff; margin-bottom:.75rem; }
.pricing-note { font-size:.8rem; color:#475569; font-style:italic; margin-top:1rem; margin-bottom:0; }

/* Comparison table */
.comparison-table-wrap { overflow-x:auto; margin-top:1rem; }
.comparison-table { width:100%; border-collapse:collapse; font-size:.85rem; }
.comparison-table th,.comparison-table td { padding:.75rem 1rem; border-bottom:1px solid var(--border); text-align:left; white-space:nowrap; }
.comparison-table th { background:var(--card); color:#fff; font-weight:700; }
.comparison-table td { color:#CBD5E1; }
.highlight-col { background:rgba(0,229,255,.06) !important; color:var(--cyan) !important; font-weight:600; }

/* FAQ */
.faq-list { display:flex; flex-direction:column; gap:.75rem; }
.faq-item { background:var(--card); border:1px solid var(--border); border-radius:12px; overflow:hidden; }
.faq-q { padding:1rem 1.25rem; font-weight:700; font-size:.95rem; color:#fff; cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center; }
.faq-q::after { content:'▼'; font-size:.7rem; color:var(--muted); transition:transform .2s; }
.faq-item[open] .faq-q::after { transform:rotate(180deg); }
.faq-a { padding:0 1.25rem 1rem; font-size:.88rem; color:var(--muted); line-height:1.7; }

/* Verdict */
.verdict-box { background:linear-gradient(135deg,rgba(0,229,255,.04),rgba(123,47,255,.04)); border:1px solid rgba(0,229,255,.2); border-radius:16px; padding:2rem; }
.verdict-score { display:flex; align-items:center; gap:1rem; margin-top:1.5rem; padding-top:1rem; border-top:1px solid rgba(255,255,255,.06); }
.verdict-grade { font-family:'Syne',sans-serif; font-size:2.5rem; font-weight:900; color:var(--cyan); }
.verdict-grade span { font-size:1rem; color:var(--muted); }
.verdict-label { font-size:.85rem; color:var(--muted); font-weight:600; }

/* CTA Section */
.seo-cta-box { background:linear-gradient(135deg,rgba(0,229,255,.08),rgba(123,47,255,.1)); border:2px solid rgba(0,229,255,.25); border-radius:20px; padding:3rem 2rem; text-align:center; }
.seo-cta-box h2 { font-family:'Syne',sans-serif; font-size:1.75rem; font-weight:900; color:#fff; margin-bottom:.75rem; }
.seo-cta-box p { color:var(--muted); font-size:1rem; margin-bottom:2rem; }
.seo-cta-buttons { display:flex; flex-wrap:wrap; gap:.75rem; justify-content:center; }

/* Responsive */
@media(max-width:640px) {
    .proscons-grid { grid-template-columns:1fr; }
    .about-stats-row { gap:1.5rem; }
    .features-grid { grid-template-columns:1fr; }
    .about-cta-row { flex-direction:column; align-items:center; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
