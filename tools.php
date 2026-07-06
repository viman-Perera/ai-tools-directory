<?php
// tools.php — AiZy
require_once __DIR__ . '/includes/functions.php';

// ---- Input Handling ----
$search    = sanitize($_GET['search']    ?? '');
$category  = sanitize($_GET['category'] ?? '');
$pricing   = in_array($_GET['pricing'] ?? '', ['Free','Freemium','Paid']) ? $_GET['pricing'] : '';
$modelType = in_array($_GET['model_type'] ?? '', ['LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI']) ? $_GET['model_type'] : '';
$tag       = sanitize($_GET['tag']       ?? '');
$sort      = sanitize($_GET['sort']      ?? '');
$page      = max(1, (int)($_GET['page']  ?? 1));

$filters = array_filter(compact('search','category','pricing','modelType','tag','sort'));
if ($modelType) $filters['model_type'] = $modelType;

$total      = countTools($filters);
$pagination = paginate($total, TOOLS_PER_PAGE, $page);
$tools      = getTools($filters, TOOLS_PER_PAGE, $pagination['offset']);
$categories = getCategories();

// Load favorites for logged-in user
if (session_status() === PHP_SESSION_NONE) session_start();
$userFavIds = [];
if (!empty($_SESSION['user_id'])) {
    $favStmt = db()->prepare("SELECT tool_id FROM favorites WHERE user_id = ?");
    $favStmt->execute([$_SESSION['user_id']]);
    $userFavIds = array_column($favStmt->fetchAll(), 'tool_id');
}
$favMsg = $_SESSION['fav_msg'] ?? '';
unset($_SESSION['fav_msg']);

$pageTitle = SITE_NAME . ($search ? " — $search" : '') . ($category ? " — $category" : '');
$pageDesc  = 'Browse 1000+ AI tools. Filter by category, pricing, and use case.';

$canonicalUrl = SITE_URL . '/tools';
if ($category) {
    $canonicalUrl = SITE_URL . '/category/' . urlencode($category);
}
if ($tag) {
    $canonicalUrl = SITE_URL . '/tag/' . urlencode($tag);
}
// Paginated pages self-reference with page param
if ($page > 1) {
    $canonicalUrl .= (strpos($canonicalUrl, '?') !== false ? '&' : '?') . 'page=' . $page;
}

// Pagination prev/next signals for search engines
$paginationBaseUrl = SITE_URL . '/tools';
if ($category) $paginationBaseUrl = SITE_URL . '/category/' . urlencode($category);
if ($tag) $paginationBaseUrl = SITE_URL . '/tag/' . urlencode($tag);

$paginationPrev = null;
$paginationNext = null;
if ($page > 1) {
    $paginationPrev = $paginationBaseUrl . ($page > 2 ? '?page=' . ($page - 1) : '');
}
if ($page < $pagination['total_pages']) {
    $paginationNext = $paginationBaseUrl . '?page=' . ($page + 1);
}

$schemaData = [
    "@context" => "https://schema.org",
    "@type" => "BreadcrumbList",
    "itemListElement" => [
        [
            "@type" => "ListItem",
            "position" => 1,
            "name" => "Home",
            "item" => SITE_URL
        ],
        [
            "@type" => "ListItem",
            "position" => 2,
            "name" => "Tools",
            "item" => SITE_URL . "/tools"
        ]
    ]
];
if ($category) {
    $schemaData["itemListElement"][] = [
        "@type" => "ListItem",
        "position" => 3,
        "name" => $category,
        "item" => SITE_URL . '/category/' . urlencode($category)
    ];
}
if ($tag) {
    $schemaData["itemListElement"][] = [
        "@type" => "ListItem",
        "position" => $category ? 4 : 3,
        "name" => '#' . $tag,
        "item" => SITE_URL . '/tag/' . urlencode($tag)
    ];
}
$schemaJson = json_encode($schemaData, JSON_UNESCAPED_SLASHES);

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-content">
<?php
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Page heading -->
    <div class="mb-8">
        <h1 class="section-title text-3xl mb-2">AI Tools <span>Directory</span></h1>
        <p style="color:var(--text-muted);font-size:0.9rem;">
            <?= number_format($total) ?> tools found
            <?php if ($search): ?> for "<strong style="color:var(--cyan);"><?= e($search) ?></strong>"<?php endif; ?>
            <?php if ($category): ?> in <strong style="color:var(--purple);"><?= e($category) ?></strong><?php endif; ?>
        </p>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">

        <!-- ============================================================ SIDEBAR FILTERS -->
        <aside style="width:100%;max-width:240px;flex-shrink:0;">
            <form method="GET" id="filter-form">
                <?php if ($search): ?><input type="hidden" name="search" value="<?= e($search) ?>"><?php endif; ?>

                <!-- Search (in sidebar for desktop) -->
                <div class="hidden lg:block mb-5">
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:var(--text-muted);margin-bottom:6px;font-family:'Syne',sans-serif;text-transform:uppercase;letter-spacing:.05em;">
                        Search
                    </label>
                    <input type="text" name="search" value="<?= e($search) ?>"
                           placeholder="Search tools..."
                           class="input-dark" style="font-size:0.875rem;">
                </div>

                <!-- Category filter -->
                <div class="mb-5">
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:var(--text-muted);margin-bottom:8px;font-family:'Syne',sans-serif;text-transform:uppercase;letter-spacing:.05em;">
                        Category
                    </label>
                    <div class="space-y-1" style="max-height:280px;overflow-y:auto;">
                        <label class="flex items-center gap-2 cursor-pointer" style="font-size:0.83rem;padding:4px 0;">
                            <input type="radio" name="category" value="" <?= !$category ? 'checked' : '' ?>
                                   class="accent-cyan" onchange="this.form.submit()">
                            <span style="color:var(--text-muted);">All Categories</span>
                        </label>
                        <?php foreach ($categories as $cat): ?>
                        <label class="flex items-center gap-2 cursor-pointer" style="font-size:0.83rem;padding:4px 0;">
                            <input type="radio" name="category" value="<?= e($cat['slug']) ?>"
                                   <?= $category === $cat['slug'] ? 'checked' : '' ?>
                                   class="accent-cyan" onchange="this.form.submit()">
                            <span style="color:var(--text-muted);">
                                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                                <span class="mono" style="color:var(--dim);font-size:0.7rem;">(<?= $cat['tool_count'] ?>)</span>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Pricing filter -->
                <div class="mb-5">
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:var(--text-muted);margin-bottom:8px;font-family:'Syne',sans-serif;text-transform:uppercase;letter-spacing:.05em;">
                        Pricing
                    </label>
                    <?php foreach (['', 'Free', 'Freemium', 'Paid'] as $p): ?>
                    <label class="flex items-center gap-2 cursor-pointer" style="font-size:0.83rem;padding:4px 0;">
                        <input type="radio" name="pricing" value="<?= $p ?>"
                               <?= $pricing === $p ? 'checked' : '' ?>
                               class="accent-cyan" onchange="this.form.submit()">
                        <span style="color:var(--text-muted);"><?= $p ?: 'All Pricing' ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>

                <!-- Model type filter -->
                <div class="mb-5">
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:var(--text-muted);margin-bottom:8px;font-family:'Syne',sans-serif;text-transform:uppercase;letter-spacing:.05em;">
                        Model Type
                    </label>
                    <?php foreach (['', 'LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI'] as $mt): ?>
                    <label class="flex items-center gap-2 cursor-pointer" style="font-size:0.83rem;padding:4px 0;">
                        <input type="radio" name="model_type" value="<?= $mt ?>"
                               <?= $modelType === $mt ? 'checked' : '' ?>
                               class="accent-cyan" onchange="this.form.submit()">
                        <span style="color:var(--text-muted);"><?= $mt ?: 'All Types' ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>

                <!-- Sort -->
                <div class="mb-5">
                    <label style="display:block;font-size:0.75rem;font-weight:600;color:var(--text-muted);margin-bottom:8px;font-family:'Syne',sans-serif;text-transform:uppercase;letter-spacing:.05em;">
                        Sort By
                    </label>
                    <select name="sort" class="input-dark" style="font-size:0.83rem;" onchange="this.form.submit()">
                        <option value=""       <?= !$sort ? 'selected' : '' ?>>Featured First</option>
                        <option value="newest" <?= $sort==='newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="popular"<?= $sort==='popular' ? 'selected' : '' ?>>Most Popular</option>
                        <option value="rating" <?= $sort==='rating' ? 'selected' : '' ?>>Top Rated</option>
                        <option value="name"   <?= $sort==='name' ? 'selected' : '' ?>>A → Z</option>
                    </select>
                </div>

                <?php if ($search || $category || $pricing || $modelType || $tag): ?>
                <a href="<?= SITE_URL ?>/tools" class="btn-outline w-full text-center block text-sm" style="margin-top:0.5rem;">
                    Clear Filters ×
                </a>
                <?php endif; ?>
            </form>

            <!-- Sidebar Ad -->
            <div class="mt-6">
                <?php renderAds('sidebar'); ?>
                <?php if (empty(getAds('sidebar'))): ?>
                <div class="rounded-xl overflow-hidden" style="border:1px dashed var(--border);">
                    <div class="p-4 text-center" style="background:var(--bg-card);">
                        <div style="font-size:0.7rem;color:var(--text-muted);font-family:'JetBrains Mono',monospace;margin-bottom:8px;">SPONSORED</div>
                        <div style="font-size:0.8rem;color:var(--text-muted);">
                            Advertise your AI tool here.<br>
                            <a href="mailto:<?= ADMIN_EMAIL ?>" style="color:var(--cyan);">Contact us →</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- ============================================================ TOOLS GRID -->
        <div class="flex-1 min-w-0">

            <!-- Mobile search bar -->
            <div class="lg:hidden mb-4">
                <form method="GET" class="flex gap-2">
                    <input type="text" name="search" value="<?= e($search) ?>"
                           placeholder="Search AI tools..."
                           class="input-dark flex-1">
                    <button type="submit" class="btn-primary px-4">→</button>
                </form>
            </div>

            <?php if (empty($tools)): ?>
            <!-- Empty state -->
            <div class="text-center py-20">
                <div style="font-size:3rem;margin-bottom:1rem;">🔍</div>
                <h3 style="font-family:'Syne',sans-serif;font-size:1.25rem;font-weight:700;margin-bottom:0.5rem;">No tools found</h3>
                <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:1.5rem;">
                    Try a different search term or clear the filters.
                </p>
                <a href="<?= SITE_URL ?>/tools" class="btn-outline">Clear All Filters</a>
            </div>

            <?php else: ?>

            <!-- Tools grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($tools as $i => $tool): ?>

                <?php if ($i > 0 && $i % 9 === 0): ?>
                <div class="sm:col-span-2 xl:col-span-3">
                    <?php renderAds('between_cards'); ?>
                </div>
                <?php endif; ?>

                <div class="tool-card flex flex-col">
                    <!-- Card header -->
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <?= toolLogo($tool) ?>
                            <div>
                                <h3 style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.95rem;color:var(--text-primary);">
                                    <?= e($tool['name']) ?>
                                </h3>
                                <div style="font-size:0.72rem;color:var(--text-muted);">
                                    <?= e($tool['model_type']) ?> · <?= e($tool['category_name'] ?? '') ?>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <?= pricingBadge($tool['pricing']) ?>
                            <?php if ($tool['is_trending']): ?>
                            <span style="background:rgba(255,159,28,0.12);border:1px solid rgba(255,159,28,0.3);color:#FF9F1C;padding:1px 6px;border-radius:3px;font-size:0.65rem;font-family:'JetBrains Mono',monospace;">HOT</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Description -->
                    <p style="font-size:0.83rem;color:var(--text-muted);line-height:1.55;flex:1;margin-bottom:0.875rem;
                              display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
                        <?= e($tool['short_description'] ?: $tool['description']) ?>
                    </p>

                    <!-- Tags -->
                    <div class="flex flex-wrap gap-1 mb-3">
                        <?php foreach (array_slice(parseTags($tool['tags'] ?? ''), 0, 4) as $tag_item): ?>
                        <a href="<?= SITE_URL ?>/tag/<?= urlencode(ltrim($tag_item,'#')) ?>"
                           class="tag-pill"><?= e($tag_item) ?></a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Rating row -->
                    <?php if ($tool['rating_count'] > 0): ?>
                    <div class="flex items-center gap-1 mb-3">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                        <span style="color:<?= $s <= round($tool['rating_avg']) ? '#FF9F1C' : 'var(--border)' ?>;font-size:0.75rem;">★</span>
                        <?php endfor; ?>
                        <span style="font-size:0.72rem;color:var(--text-muted);"><?= number_format($tool['rating_avg'],1) ?> (<?= $tool['rating_count'] ?>)</span>
                    </div>
                    <?php endif; ?>

                    <!-- Actions -->
                    <div class="flex gap-2 pt-2" style="border-top:1px solid var(--border);">
                        <a href="<?= SITE_URL ?>/tool/<?= e($tool['slug']) ?>"
                           class="btn-cyan flex-1 text-center" style="font-size:0.78rem;">
                            View Details
                        </a>
                        <a href="<?= $tool['affiliate_url'] ?: $tool['website_url'] ?>" target="_blank" rel="noopener"
                           class="btn-outline text-center" style="font-size:0.78rem;padding:6px 10px;">
                            Visit →
                        </a>
                        <a href="<?= SITE_URL ?>/compare?add=<?= $tool['id'] ?>"
                           title="Add to Compare"
                           class="btn-outline" style="font-size:0.78rem;padding:6px 10px;">⚖️</a>
                        <a href="<?= SITE_URL ?>/fav?id=<?= $tool['id'] ?>&back=<?= urlencode(SITE_URL . '/tools?' . http_build_query(array_filter(['s'=>$search,'category'=>$category,'pricing'=>$pricing,'page'=>$page]))) ?>"
                           title="<?= in_array($tool['id'], $userFavIds) ? 'Remove from favorites' : 'Save to favorites' ?>"
                           class="btn-outline" style="font-size:0.85rem;padding:6px 10px;<?= in_array($tool['id'], $userFavIds) ? 'border-color:rgba(255,60,172,.5);color:#FF3CAC;' : '' ?>">
                            <?= in_array($tool['id'], $userFavIds) ? '❤️' : '🤍' ?>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- ============================================================ PAGINATION -->
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="flex justify-center items-center gap-2 mt-10">
                <?php
                $baseUrl = SITE_URL . '/tools?' . http_build_query(array_filter(compact('search','category','pricing','tag','sort')));
                $cur = $pagination['current'];
                $tot = $pagination['total_pages'];
                ?>

                <?php if ($cur > 1): ?>
                <a href="<?= $baseUrl ?>&page=<?= $cur - 1 ?>" class="btn-outline" style="padding:8px 14px;font-size:0.82rem;">← Prev</a>
                <?php endif; ?>

                <?php for ($p = max(1, $cur - 2); $p <= min($tot, $cur + 2); $p++): ?>
                <a href="<?= $baseUrl ?>&page=<?= $p ?>"
                   class="<?= $p === $cur ? 'btn-primary' : 'btn-outline' ?>"
                   style="padding:8px 14px;font-size:0.82rem;"><?= $p ?></a>
                <?php endfor; ?>

                <?php if ($cur < $tot): ?>
                <a href="<?= $baseUrl ?>&page=<?= $cur + 1 ?>" class="btn-outline" style="padding:8px 14px;font-size:0.82rem;">Next →</a>
                <?php endif; ?>

                <span style="font-size:0.78rem;color:var(--text-muted);margin-left:0.5rem;" class="mono">
                    Page <?= $cur ?>/<?= $tot ?>
                </span>
            </div>
            <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($favMsg): ?>
<div id="fav-toast" style="position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;background:#0D1526;border:1px solid rgba(255,60,172,.4);color:#e2e8f0;padding:.75rem 1.25rem;border-radius:12px;font-size:.85rem;font-weight:600;box-shadow:0 8px 30px rgba(0,0,0,.5);display:flex;align-items:center;gap:.625rem;">
    <?= $favMsg === 'added' ? '❤️ Saved to favorites! <a href="'.SITE_URL.'/favorites" style="color:#FF3CAC;margin-left:.5rem;">View →</a>' : '🗑 Removed from favorites' ?>
</div>
<script>setTimeout(function(){var t=document.getElementById('fav-toast');if(t)t.style.opacity='0';},3000);</script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
