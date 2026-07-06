<?php
/**
 * sitemap.php — Enterprise XML Sitemap Generator
 * Includes all indexable pages with proper priorities and lastmod dates.
 */
require_once 'config.php';
require_once 'db.php';

header("Content-Type: application/xml; charset=utf-8");

$pdo = db();
$siteUrl = rtrim(SITE_URL, '/');
$today = date('Y-m-d');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Function to output URL node
function addUrl($loc, $lastmod = null, $changefreq = 'weekly', $priority = '0.8') {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($loc) . "</loc>\n";
    if ($lastmod) {
        echo "    <lastmod>" . date('Y-m-d', strtotime($lastmod)) . "</lastmod>\n";
    }
    echo "    <changefreq>$changefreq</changefreq>\n";
    echo "    <priority>$priority</priority>\n";
    echo "  </url>\n";
}

// ═══════════════════════════════════════════════════════
// 1. STATIC PAGES (High Priority)
// ═══════════════════════════════════════════════════════
addUrl($siteUrl . '/',          $today, 'daily',   '1.0');
addUrl($siteUrl . '/tools',     $today, 'daily',   '0.9');
addUrl($siteUrl . '/compare',   $today, 'weekly',  '0.8');
addUrl($siteUrl . '/blog',      $today, 'weekly',  '0.8');
addUrl($siteUrl . '/benchmarks',$today, 'weekly',  '0.8');
addUrl($siteUrl . '/chat',      $today, 'weekly',  '0.7');
addUrl($siteUrl . '/giveaway',  $today, 'weekly',  '0.7');
addUrl($siteUrl . '/deals',     $today, 'daily',   '0.7');

// SEO content pages (previously missing from sitemap!)
addUrl($siteUrl . '/about',     $today, 'monthly', '0.6');
addUrl($siteUrl . '/faq',       $today, 'monthly', '0.6');
addUrl($siteUrl . '/submit',    $today, 'monthly', '0.5');
addUrl($siteUrl . '/advertise', $today, 'monthly', '0.5');
addUrl($siteUrl . '/privacy',   $today, 'yearly',  '0.3');
addUrl($siteUrl . '/terms',     $today, 'yearly',  '0.3');

// ═══════════════════════════════════════════════════════
// 2. CATEGORIES (Only non-empty ones)
// ═══════════════════════════════════════════════════════
$categories = $pdo->query(
    "SELECT c.slug, MAX(t.created_at) as last_tool_date, COUNT(t.id) as tool_count 
     FROM categories c 
     LEFT JOIN tools t ON c.id = t.category_id AND t.is_active = 1
     GROUP BY c.id, c.slug
     HAVING tool_count > 0
     ORDER BY c.name ASC"
)->fetchAll();

foreach ($categories as $cat) {
    addUrl(
        $siteUrl . '/category/' . $cat['slug'],
        $cat['last_tool_date'] ?: $today,
        'daily',
        '0.8'
    );
}

// ═══════════════════════════════════════════════════════
// 3. TOOLS (Individual tool pages)
// ═══════════════════════════════════════════════════════
$tools = $pdo->query(
    "SELECT slug, created_at, updated_at FROM tools WHERE is_active = 1 ORDER BY created_at DESC"
)->fetchAll();

foreach ($tools as $t) {
    addUrl(
        $siteUrl . '/tool/' . $t['slug'],
        $t['updated_at'] ?? $t['created_at'],
        'weekly',
        '0.7'
    );
}

// ═══════════════════════════════════════════════════════
// 4. BLOG POSTS
// ═══════════════════════════════════════════════════════
$posts = $pdo->query(
    "SELECT slug, created_at FROM blog_posts WHERE is_published = 1 ORDER BY created_at DESC"
)->fetchAll();

foreach ($posts as $p) {
    addUrl(
        $siteUrl . '/blog/' . $p['slug'],
        $p['created_at'],
        'monthly',
        '0.6'
    );
}

// ═══════════════════════════════════════════════════════
// 5. TAG PAGES (Only tags with 3+ tools to avoid thin content)
// ═══════════════════════════════════════════════════════
try {
    $tagRows = $pdo->query("SELECT tags FROM tools WHERE is_active = 1 AND tags IS NOT NULL AND tags != ''")->fetchAll(PDO::FETCH_COLUMN);
    $tagCounts = [];
    foreach ($tagRows as $tagStr) {
        $tags = array_filter(array_map('trim', explode(',', $tagStr)));
        foreach ($tags as $tag) {
            $clean = ltrim($tag, '#');
            if ($clean) {
                $tagCounts[$clean] = ($tagCounts[$clean] ?? 0) + 1;
            }
        }
    }
    // Only include tags with 3+ tools
    foreach ($tagCounts as $tag => $count) {
        if ($count >= 3) {
            addUrl($siteUrl . '/tag/' . urlencode($tag), $today, 'weekly', '0.5');
        }
    }
} catch (Exception $e) {
    // Silently skip if tags parsing fails
}

echo '</urlset>';
