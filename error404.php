<?php
// error404.php — Enterprise 404 Page with internal linking for SEO recovery
http_response_code(404);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Page Not Found — ' . SITE_NAME;
$pageDesc  = 'The page you are looking for does not exist. Browse our AI tools directory or use search to find what you need.';
$robotsMeta = 'noindex, follow';
$canonicalUrl = SITE_URL . '/';

// Get some featured tools for internal linking
$featuredTools = getTools(['featured' => true], 6, 0);
$categories = getCategories();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-content">
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center">

    <!-- 404 Hero -->
    <div style="margin-bottom:3rem;">
        <div style="font-size:6rem;margin-bottom:1.5rem;opacity:.6;">🔍</div>
        <h1 style="font-family:'Syne',sans-serif;font-size:clamp(2rem,5vw,3.5rem);font-weight:900;color:#fff;margin-bottom:1rem;">
            Page <span style="background:linear-gradient(135deg,var(--cyan),var(--purple));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Not Found</span>
        </h1>
        <p style="color:var(--text-muted);font-size:1.05rem;line-height:1.7;max-width:480px;margin:0 auto 2rem;">
            The page you're looking for doesn't exist or has been moved. Don't worry — we've got plenty of AI tools for you to explore.
        </p>

        <!-- Search -->
        <form action="<?= SITE_URL ?>/tools" method="GET" class="flex gap-2 max-w-md mx-auto mb-6">
            <input type="text" name="search" placeholder="Search AI tools..."
                   class="input-dark flex-1" style="font-size:1rem;padding:.75rem 1.25rem;">
            <button type="submit" class="btn-primary whitespace-nowrap" style="padding:.75rem 1.5rem;">
                Search →
            </button>
        </form>

        <!-- Quick Links -->
        <div class="flex flex-wrap justify-center gap-3">
            <a href="<?= SITE_URL ?>/" class="btn-outline" style="font-size:.85rem;">🏠 Home</a>
            <a href="<?= SITE_URL ?>/tools" class="btn-cyan" style="font-size:.85rem;">🔍 Browse Tools</a>
            <a href="<?= SITE_URL ?>/compare" class="btn-outline" style="font-size:.85rem;">⚖️ Compare</a>
            <a href="<?= SITE_URL ?>/blog" class="btn-outline" style="font-size:.85rem;">📝 Blog</a>
            <a href="<?= SITE_URL ?>/chat" class="btn-outline" style="font-size:.85rem;">🤖 AI Chat</a>
        </div>
    </div>

    <!-- Categories for Internal Linking -->
    <div style="border-top:1px solid var(--border);padding-top:2.5rem;">
        <h2 style="font-family:'Syne',sans-serif;font-size:1.25rem;font-weight:800;color:#fff;margin-bottom:1.25rem;">
            Browse by Category
        </h2>
        <div class="flex flex-wrap justify-center gap-2 mb-8">
            <?php foreach ($categories as $cat): ?>
            <a href="<?= SITE_URL ?>/category/<?= e($cat['slug']) ?>"
               class="tag-pill" style="padding:6px 14px;font-size:.82rem;">
                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                <span class="mono" style="color:var(--cyan);font-size:.65rem;margin-left:4px;"><?= $cat['tool_count'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Featured Tools for Link Equity -->
    <?php if (!empty($featuredTools)): ?>
    <div style="border-top:1px solid var(--border);padding-top:2.5rem;">
        <h2 style="font-family:'Syne',sans-serif;font-size:1.25rem;font-weight:800;color:#fff;margin-bottom:1.25rem;">
            Popular AI Tools
        </h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php foreach ($featuredTools as $ft): ?>
            <a href="<?= SITE_URL ?>/tool/<?= e($ft['slug']) ?>"
               class="tool-card no-animate text-left" style="padding:1rem;">
                <div class="flex items-center gap-2 mb-1">
                    <?= toolLogo($ft) ?>
                    <div>
                        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.85rem;color:var(--text-primary);">
                            <?= e($ft['name']) ?>
                        </div>
                        <div style="font-size:.68rem;color:var(--text-muted);"><?= e($ft['model_type']) ?></div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
