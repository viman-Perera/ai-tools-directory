<?php
// index.php — Homepage
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'AiZy — Best AI Tools Directory 2026 | 1000+ Free AI Tools';
$pageDesc  = 'Discover 1000+ AI tools on AiZy. Free AI writing tools, image generators, coding assistants & more. Compare AI models, win giveaways, grab exclusive deals.';
$canonicalUrl = SITE_URL . '/';

// Data
$featuredTools  = getTools(['featured' => true], 8, 0);
$trendingTools  = getTools(['trending' => true], 6, 0);
$categories     = getCategories();
$activeGiveaway = getActiveGiveaway();
$totalTools     = countTools();

$schemaData = [
    "@context" => "https://schema.org",
    "@type" => "WebSite",
    "name" => SITE_NAME,
    "url" => SITE_URL,
    "description" => $pageDesc,
    "potentialAction" => [
        "@type" => "SearchAction",
        "target" => SITE_URL . "/tools?search={search_term_string}",
        "query-input" => "required name=search_term_string"
    ]
];
$schemaJson = json_encode($schemaData, JSON_UNESCAPED_SLASHES);

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-content">
<?php
?>

<!-- ============================================================ HERO -->
<section style="padding:5rem 0 4rem;position:relative;overflow:hidden;">
    <!-- Radial glow backgrounds -->
    <div style="position:absolute;top:0;left:50%;transform:translateX(-50%);width:800px;height:400px;background:radial-gradient(ellipse at center,rgba(0,229,255,0.08) 0%,transparent 70%);pointer-events:none;"></div>
    <div style="position:absolute;bottom:0;right:10%;width:400px;height:300px;background:radial-gradient(ellipse at center,rgba(123,47,255,0.07) 0%,transparent 70%);pointer-events:none;"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">

        <!-- Badge -->
        <div class="inline-flex items-center gap-2 mb-6 fade-in-up">
            <span class="mono" style="background:rgba(0,229,255,0.1);border:1px solid rgba(0,229,255,0.25);
                  color:var(--cyan);padding:4px 14px;border-radius:999px;font-size:0.75rem;font-weight:600;">
                🔥 <?= number_format($totalTools) ?>+ AI Tools Indexed
            </span>
        </div>

        <!-- Hero heading -->
        <h1 class="fade-in-up delay-1" style="font-size:clamp(2.5rem,6vw,4.5rem);font-weight:800;line-height:1.1;margin-bottom:1.5rem;font-family:'Syne',sans-serif;">
            Discover the Best<br>
            <span style="background:linear-gradient(135deg,var(--cyan),var(--purple),var(--pink));
                         -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">
                AI Tools on Earth
            </span>
        </h1>

        <p class="fade-in-up delay-2" style="font-size:1.15rem;color:var(--text-muted);max-width:560px;margin:0 auto 2.5rem;line-height:1.7;">
            Search, compare, and find the perfect AI tool for writing, coding, images, video, and more — all in one place.
        </p>

        <!-- Hero search -->
        <div class="fade-in-up delay-3 flex flex-col sm:flex-row gap-3 justify-center max-w-lg mx-auto mb-10">
            <form action="<?= SITE_URL ?>/tools" method="GET" class="flex gap-2 w-full">
                <input type="text" name="search" placeholder="Search 1000+ AI tools..."
                       class="input-dark flex-1" style="font-size:1rem;padding:0.75rem 1.25rem;">
                <button type="submit" class="btn-primary whitespace-nowrap" style="padding:0.75rem 1.5rem;">
                    Search →
                </button>
            </form>
        </div>

        <!-- Quick filter pills -->
        <div class="fade-in-up delay-3 flex flex-wrap justify-center gap-2">
            <?php foreach (array_slice($categories, 0, 7) as $cat): ?>
            <a href="<?= SITE_URL ?>/category/<?= e($cat['slug']) ?>"
               class="tag-pill" style="padding:5px 12px;font-size:0.78rem;">
                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Stats row -->
        <div class="grid grid-cols-3 gap-4 max-w-sm mx-auto mt-14 fade-in-up">
            <?php
            $stats = [
                ['1000+', 'AI Tools'],
                ['50+',   'Categories'],
                ['Free',  'Forever'],
            ];
            foreach ($stats as $s): ?>
            <div style="text-align:center;">
                <div style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:800;color:var(--cyan);"><?= $s[0] ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted);"><?= $s[1] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================ GIVEAWAY BANNER -->
<?php if ($activeGiveaway): ?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-12">
    <a href="<?= SITE_URL ?>/giveaway"
       class="block rounded-xl overflow-hidden pulse-glow"
       style="background:linear-gradient(135deg,rgba(255,159,28,0.12),rgba(255,60,172,0.12));
              border:1px solid rgba(255,159,28,0.35);padding:1.25rem 2rem;
              display:flex;align-items:center;justify-content:space-between;gap:1rem;">
        <div class="flex items-center gap-3">
            <span style="font-size:1.5rem;">🎁</span>
            <div>
                <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1rem;color:#FF9F1C;">
                    GIVEAWAY LIVE: <?= e($activeGiveaway['title']) ?>
                </div>
                <div style="font-size:0.8rem;color:var(--text-muted);margin-top:2px;">
                    Win: <?= e($activeGiveaway['prize']) ?> · Ends <?= date('M j, Y', strtotime($activeGiveaway['end_date'])) ?>
                </div>
            </div>
        </div>
        <span class="btn-primary" style="background:linear-gradient(135deg,#FF9F1C,#FF3CAC);white-space:nowrap;font-size:0.8rem;">
            Enter Now →
        </span>
    </a>
</section>
<?php endif; ?>

<!-- ============================================================ FEATURED TOOLS -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">⭐ Featured <span>Tools</span></h2>
        <a href="<?= SITE_URL ?>/tools?sort=featured" class="btn-outline text-sm">View All →</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ($featuredTools as $tool): ?>
        <div class="tool-card">
            <!-- Header -->
            <div class="flex items-start justify-between mb-3">
                <div class="flex items-center gap-3">
                    <?= toolLogo($tool) ?>
                    <div>
                        <h3 style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.95rem;color:var(--text-primary);">
                            <?= e($tool['name']) ?>
                        </h3>
                        <div style="font-size:0.72rem;color:var(--text-muted);margin-top:1px;">
                            <?= e($tool['model_type']) ?>
                        </div>
                    </div>
                </div>
                <?= pricingBadge($tool['pricing']) ?>
            </div>

            <!-- Description -->
            <p style="font-size:0.83rem;color:var(--text-muted);line-height:1.55;margin-bottom:0.875rem;
                      display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                <?= e($tool['short_description'] ?: $tool['description']) ?>
            </p>

            <!-- Tags -->
            <div class="flex flex-wrap gap-1 mb-3">
                <?php foreach (array_slice(parseTags($tool['tags'] ?? ''), 0, 3) as $tag): ?>
                <a href="<?= SITE_URL ?>/tools?tag=<?= urlencode(ltrim($tag,'#')) ?>" class="tag-pill"><?= e($tag) ?></a>
                <?php endforeach; ?>
            </div>

            <!-- Actions -->
            <div class="flex gap-2 mt-auto">
                <a href="<?= SITE_URL ?>/tool/<?= e($tool['slug']) ?>"
                   class="btn-cyan flex-1 text-center" style="padding:6px 10px;font-size:0.78rem;">
                    View Details
                </a>
                <a href="<?= SITE_URL ?>/compare?add=<?= $tool['id'] ?>"
                   class="btn-outline text-center" style="padding:6px 10px;font-size:0.78rem;">
                    Compare
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ============================================================ CATEGORIES GRID -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
    <h2 class="section-title mb-6">Browse by <span>Category</span></h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <?php foreach ($categories as $cat): ?>
        <a href="<?= SITE_URL ?>/category/<?= e($cat['slug']) ?>"
           class="tool-card text-center" style="padding:1.25rem 0.875rem;">
            <div style="font-size:2rem;margin-bottom:0.5rem;"><?= e($cat['icon']) ?></div>
            <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.82rem;color:var(--text-primary);margin-bottom:0.25rem;">
                <?= e($cat['name']) ?>
            </div>
            <div class="mono" style="color:var(--cyan);font-size:0.72rem;"><?= $cat['tool_count'] ?> tools</div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ============================================================ TRENDING -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
    <div class="flex items-center justify-between mb-6">
        <h2 class="section-title">🔥 Trending <span>Now</span></h2>
        <a href="<?= SITE_URL ?>/tools?sort=popular" class="btn-outline text-sm">See All →</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($trendingTools as $i => $tool): ?>
        <div class="tool-card flex items-start gap-4">
            <div class="mono" style="font-size:2rem;font-weight:700;color:var(--border);min-width:40px;padding-top:4px;">
                <?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <?= toolLogo($tool) ?>
                    <div>
                        <h3 style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.9rem;">
                            <a href="<?= SITE_URL ?>/tool/<?= e($tool['slug']) ?>"
                               style="color:var(--text-primary);" class="hover:text-cyan transition-colors">
                                <?= e($tool['name']) ?>
                            </a>
                        </h3>
                        <div class="flex items-center gap-1 mt-0.5">
                            <?= pricingBadge($tool['pricing']) ?>
                            <span style="font-size:0.7rem;color:var(--text-muted);">· <?= e($tool['category_name'] ?? '') ?></span>
                        </div>
                    </div>
                </div>
                <p style="font-size:0.82rem;color:var(--text-muted);line-height:1.5;
                          display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                    <?= e($tool['short_description'] ?: $tool['description']) ?>
                </p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ============================================================ COMPARE CTA -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
    <div class="rounded-2xl overflow-hidden"
         style="background:linear-gradient(135deg,rgba(0,229,255,0.07),rgba(123,47,255,0.1));
                border:1px solid rgba(123,47,255,0.3);padding:3rem 2rem;text-align:center;">
        <h2 style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;margin-bottom:0.75rem;">
            Compare AI Models <span style="background:linear-gradient(135deg,var(--cyan),var(--purple));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">Side-by-Side</span>
        </h2>
        <p style="color:var(--text-muted);max-width:480px;margin:0 auto 2rem;font-size:0.95rem;">
            Find the perfect AI model for your needs. Compare speed, accuracy, context length, pricing and more.
        </p>
        <div class="flex justify-center gap-3 flex-wrap">
            <a href="<?= SITE_URL ?>/compare" class="btn-primary">Start Comparing →</a>
            <a href="<?= SITE_URL ?>/chat?q=best+free+AI+for+coding" class="btn-outline">Ask AI for Advice</a>
        </div>
    </div>
</section>

<!-- ============================================================ AI CHAT CTA -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center rounded-2xl overflow-hidden"
         style="background:var(--bg-card);border:1px solid var(--border);padding:2.5rem;">
        <div>
            <div class="mono text-xs mb-2" style="color:var(--cyan);">AI-POWERED</div>
            <h2 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:800;margin-bottom:0.75rem;">
                Not sure which tool to use?<br>
                <span style="color:var(--cyan);">Ask our AI assistant.</span>
            </h2>
            <p style="color:var(--text-muted);font-size:0.9rem;line-height:1.7;margin-bottom:1.5rem;">
                Describe your use case and our AI will recommend the best tools and models for you — completely free.
            </p>
            <a href="<?= SITE_URL ?>/chat" class="btn-primary">Open AI Chat →</a>
        </div>
        <!-- Chat preview -->
        <div class="rounded-xl p-4" style="background:var(--bg-secondary);border:1px solid var(--border);">
            <div class="space-y-3">
                <div class="flex justify-end">
                    <div class="rounded-xl px-3 py-2 text-sm" style="background:rgba(0,229,255,0.12);border:1px solid rgba(0,229,255,0.2);color:var(--text-primary);max-width:80%;">
                        Best free AI for coding?
                    </div>
                </div>
                <div class="flex gap-2">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs flex-shrink-0"
                         style="background:linear-gradient(135deg,var(--cyan),var(--purple));">🤖</div>
                    <div class="rounded-xl px-3 py-2 text-sm" style="background:var(--bg-card);border:1px solid var(--border);color:var(--text-muted);max-width:85%;">
                        Here are the top free coding AI tools:<br>
                        <strong style="color:var(--cyan);">1. Codeium</strong> — Free, 70+ languages<br>
                        <strong style="color:var(--purple);">2. GitHub Copilot</strong> — Free tier for students<br>
                        <strong style="color:var(--pink);">3. Replit AI</strong> — Free in browser
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
