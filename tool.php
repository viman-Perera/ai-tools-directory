<?php
// tool.php — Tool Detail Page
require_once __DIR__ . '/includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) { header('Location: ' . SITE_URL . '/tools'); exit; }

$tool = getToolBySlug($slug);
if (!$tool) { http_response_code(404); die('Tool not found.'); }

// Increment view count
incrementViewCount($tool['id']);

// Reviews
$reviewStmt = db()->prepare("SELECT * FROM reviews WHERE tool_id = :id AND is_approved = 1 ORDER BY created_at DESC LIMIT 10");
$reviewStmt->execute(['id' => $tool['id']]);
$reviews = $reviewStmt->fetchAll();

// Related tools
$related = getTools(['category' => $tool['category_slug'] ?? ''], 4, 0);
$related = array_filter($related, fn($r) => $r['id'] !== $tool['id']);
$related = array_slice($related, 0, 3);

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    session_start();
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid form submission.');
    } else {
        $rating  = (int)($_POST['rating'] ?? 0);
        $comment = sanitize($_POST['comment'] ?? '');
        $uname   = sanitize($_POST['user_name'] ?? 'Anonymous');
        $uemail  = sanitize($_POST['user_email'] ?? '');

        if ($rating < 1 || $rating > 5) {
            setFlash('error', 'Please select a rating between 1 and 5.');
        } else {
            $stmt = db()->prepare("INSERT INTO reviews (tool_id, user_name, user_email, rating, comment) VALUES (?,?,?,?,?)");
            $stmt->execute([$tool['id'], $uname, $uemail, $rating, $comment]);
            setFlash('success', 'Review submitted! It will appear after moderation.');
        }
    }
    header('Location: ' . SITE_URL . '/tool/' . urlencode($slug));
    exit;
}

$pageTitle = e($tool['name']) . ' — AI Tool';
$pageDesc  = e($tool['short_description'] ?: substr($tool['description'], 0, 160));
$canonicalUrl = SITE_URL . '/tool/' . urlencode($tool['slug']);
$ogImage   = $tool['logo_url'] ?: SITE_LOGO;

$schemaData = [
    "@context" => "https://schema.org",
    "@type" => "SoftwareApplication",
    "name" => $tool['name'],
    "description" => $tool['short_description'] ?: $tool['description'],
    "applicationCategory" => $tool['category_name'] ? $tool['category_name'] . 'Application' : 'UtilitiesApplication',
    "operatingSystem" => "Any",
    "url" => $canonicalUrl,
    "image" => $ogImage,
    "datePublished" => date('c', strtotime($tool['created_at'])),
    "dateModified" => date('c', strtotime($tool['updated_at'] ?? $tool['created_at'])),
    "offers" => [
        "@type" => "Offer",
        "price" => $tool['pricing'] === 'Free' ? '0' : ($tool['pricing'] === 'Paid' ? '9.99' : '0'),
        "priceCurrency" => "USD",
        "availability" => "https://schema.org/OnlineOnly",
        "category" => $tool['pricing']
    ]
];
if ($tool['rating_count'] > 0) {
    $schemaData['aggregateRating'] = [
        "@type" => "AggregateRating",
        "ratingValue" => number_format($tool['rating_avg'], 1),
        "reviewCount" => $tool['rating_count'],
        "bestRating" => "5",
        "worstRating" => "1"
    ];
}

// Breadcrumb schema for tool detail
$breadcrumbItems = [
    ['name' => 'Home', 'url' => SITE_URL],
    ['name' => 'Tools', 'url' => SITE_URL . '/tools'],
];
if ($tool['category_name']) {
    $breadcrumbItems[] = ['name' => $tool['category_name'], 'url' => SITE_URL . '/category/' . urlencode($tool['category_slug'])];
}
$breadcrumbItems[] = ['name' => $tool['name']];
$breadcrumbJson = breadcrumbSchema($breadcrumbItems);

$schemaJson = json_encode($schemaData, JSON_UNESCAPED_SLASHES);

require_once __DIR__ . '/includes/header.php';
?>
<!-- Breadcrumb Schema -->
<script type="application/ld+json"><?= $breadcrumbJson ?></script>
<div class="page-content">
<?php
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- Breadcrumb -->
    <nav style="font-size:0.8rem;color:var(--text-muted);margin-bottom:1.5rem;">
        <a href="<?= SITE_URL ?>/" style="color:var(--text-muted);" class="hover:text-cyan transition-colors">Home</a>
        <span style="margin:0 8px;color:var(--dim);">/</span>
        <a href="<?= SITE_URL ?>/tools" style="color:var(--text-muted);" class="hover:text-cyan transition-colors">Tools</a>
        <?php if ($tool['category_name']): ?>
        <span style="margin:0 8px;color:var(--dim);">/</span>
        <a href="<?= SITE_URL ?>/category/<?= e($tool['category_slug']) ?>"
           style="color:var(--text-muted);" class="hover:text-cyan transition-colors">
            <?= e($tool['category_name']) ?>
        </a>
        <?php endif; ?>
        <span style="margin:0 8px;color:var(--dim);">/</span>
        <span style="color:var(--text-primary);"><?= e($tool['name']) ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- ============================================================ MAIN CONTENT -->
        <div class="lg:col-span-2">

            <!-- Tool header -->
            <div class="tool-card mb-6" style="padding:2rem;">
                <div class="flex items-start gap-5 mb-5">
                    <?= toolLogo($tool) ?>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-3 flex-wrap">
                            <div>
                                <h1 style="font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:800;line-height:1.2;">
                                    <?= e($tool['name']) ?>
                                </h1>
                                <div style="font-size:0.85rem;color:var(--text-muted);margin-top:4px;">
                                    <?= e($tool['model_type']) ?>
                                    <?php if ($tool['category_name']): ?>
                                    · <a href="<?= SITE_URL ?>/category/<?= e($tool['category_slug']) ?>"
                                         style="color:var(--purple);"><?= e($tool['category_name']) ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <?= pricingBadge($tool['pricing']) ?>
                                <?php if ($tool['is_trending']): ?>
                                <span style="background:rgba(255,159,28,0.12);border:1px solid rgba(255,159,28,0.3);color:#FF9F1C;padding:2px 8px;border-radius:4px;font-size:0.7rem;font-family:'JetBrains Mono',monospace;">🔥 TRENDING</span>
                                <?php endif; ?>
                                <?php if ($tool['is_featured']): ?>
                                <span style="background:rgba(0,229,255,0.1);border:1px solid rgba(0,229,255,0.3);color:var(--cyan);padding:2px 8px;border-radius:4px;font-size:0.7rem;font-family:'JetBrains Mono',monospace;">⭐ FEATURED</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tags -->
                <div class="flex flex-wrap gap-2 mb-5">
                    <?php foreach (parseTags($tool['tags'] ?? '') as $t_item): ?>
                    <a href="<?= SITE_URL ?>/tag/<?= urlencode(ltrim($t_item,'#')) ?>"
                       class="tag-pill" style="font-size:0.78rem;padding:4px 10px;"><?= e($t_item) ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Description -->
                <div style="color:var(--text-muted);line-height:1.8;font-size:0.95rem;">
                    <?= nl2br(e($tool['description'])) ?>
                </div>

                <!-- Rating -->
                <?php if ($tool['rating_count'] > 0): ?>
                <div class="flex items-center gap-3 mt-5 pt-5" style="border-top:1px solid var(--border);">
                    <div style="font-size:2rem;font-family:'Syne',sans-serif;font-weight:800;color:var(--orange);">
                        <?= number_format($tool['rating_avg'], 1) ?>
                    </div>
                    <div>
                        <div class="flex gap-0.5">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                            <span style="color:<?= $s <= round($tool['rating_avg']) ? '#FF9F1C' : 'var(--border)' ?>;font-size:1rem;">★</span>
                            <?php endfor; ?>
                        </div>
                        <div style="font-size:0.78rem;color:var(--text-muted);"><?= $tool['rating_count'] ?> reviews</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- ============================================================ REVIEWS -->
            <div class="tool-card mb-6">
                <h2 style="font-family:'Syne',sans-serif;font-weight:700;font-size:1.1rem;margin-bottom:1.25rem;">
                    User Reviews
                </h2>

                <?php if (empty($reviews)): ?>
                <p style="color:var(--text-muted);font-size:0.875rem;">No reviews yet. Be the first to leave a review!</p>
                <?php else: ?>
                <div class="space-y-4 mb-6">
                    <?php foreach ($reviews as $rev): ?>
                    <div style="padding:1rem;background:var(--bg-secondary);border-radius:8px;border:1px solid var(--border);">
                        <div class="flex items-center justify-between mb-2">
                            <div style="font-weight:600;font-size:0.875rem;color:var(--text-primary);">
                                <?= e($rev['user_name'] ?? 'Anonymous') ?>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <span style="color:<?= $s <= $rev['rating'] ? '#FF9F1C' : 'var(--border)' ?>;font-size:0.8rem;">★</span>
                                    <?php endfor; ?>
                                </div>
                                <span style="font-size:0.72rem;color:var(--dim);"><?= timeAgo($rev['created_at']) ?></span>
                            </div>
                        </div>
                        <?php if ($rev['comment']): ?>
                        <p style="font-size:0.85rem;color:var(--text-muted);line-height:1.6;"><?= e($rev['comment']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Review form -->
                <div style="border-top:1px solid var(--border);padding-top:1.25rem;">
                    <h3 style="font-family:'Syne',sans-serif;font-weight:600;font-size:0.95rem;margin-bottom:1rem;">Leave a Review</h3>
                    <form method="POST">
                        <input type="hidden" name="submit_review" value="1">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                        <!-- Star rating -->
                        <div class="flex gap-2 mb-4">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                            <label style="cursor:pointer;">
                                <input type="radio" name="rating" value="<?= $s ?>" style="display:none;" required>
                                <span class="star-btn" data-val="<?= $s ?>"
                                      style="font-size:1.5rem;color:var(--border);transition:color 0.15s;cursor:pointer;">★</span>
                            </label>
                            <?php endfor; ?>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <input type="text" name="user_name" placeholder="Your name"
                                   class="input-dark" style="font-size:0.875rem;">
                            <input type="email" name="user_email" placeholder="Email (private)"
                                   class="input-dark" style="font-size:0.875rem;">
                        </div>
                        <textarea name="comment" placeholder="Share your experience with <?= e($tool['name']) ?>..."
                                  rows="3" class="input-dark mb-3" style="font-size:0.875rem;resize:vertical;"></textarea>
                        <button type="submit" class="btn-primary text-sm">Submit Review</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ============================================================ SIDEBAR -->
        <div class="space-y-5">

            <!-- CTA card -->
            <div class="tool-card text-center" style="padding:1.75rem;">
                <div style="font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;margin-bottom:0.5rem;">
                    Try <?= e($tool['name']) ?>
                </div>
                <div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:1.25rem;">
                    <?= $tool['pricing'] === 'Free' ? '✅ Free to use' : ($tool['pricing'] === 'Freemium' ? '⚡ Free tier available' : '💰 Paid tool') ?>
                </div>
                <a href="<?= e($tool['affiliate_url'] ?: $tool['website_url']) ?>"
                   onclick="trackEvent('tool_visit','<?= e(addslashes($tool['name'])) ?>','<?= e($tool['affiliate_url'] ? 'affiliate' : 'direct') ?>')"
                   target="_blank" rel="noopener sponsored"
                   class="btn-primary block w-full text-center mb-2" style="padding:0.75rem;">
                    Visit <?= e($tool['name']) ?> →
                </a>
                <!-- Favorite button -->
                <?php
                $isFaved = false;
                if (!empty($_SESSION['user_id'])) {
                    $fchk = db()->prepare("SELECT id FROM favorites WHERE user_id = ? AND tool_id = ? LIMIT 1");
                    $fchk->execute([$_SESSION['user_id'], $tool['id']]);
                    $isFaved = !!$fchk->fetch();
                }
                $favBack = urlencode(SITE_URL . '/tool/' . $tool['slug']);
                ?>
                <a href="<?= SITE_URL ?>/fav?id=<?= $tool['id'] ?>&back=<?= $favBack ?>"
                   style="width:100%;padding:.65rem;display:block;text-align:center;background:<?= $isFaved?'rgba(255,60,172,.12)':'rgba(255,255,255,.04)' ?>;border:1px solid <?= $isFaved?'rgba(255,60,172,.4)':'rgba(255,255,255,.1)' ?>;color:<?= $isFaved?'#FF3CAC':'#94a3b8' ?>;border-radius:10px;font-size:.875rem;font-weight:600;text-decoration:none;margin-bottom:.5rem;transition:all .2s;">
                    <?= $isFaved ? '❤️ Saved to Favorites' : '🤍 Save to Favorites' ?>
                </a>
                <a href="<?= SITE_URL ?>/compare?add=<?= $tool['id'] ?>"
                   class="btn-outline block w-full text-center" style="font-size:0.85rem;">
                    ⚖️ Compare Tool
                </a>
                <a href="<?= SITE_URL ?>/chat?q=Tell+me+about+<?= urlencode($tool['name']) ?>"
                   class="btn-outline block w-full text-center mt-2" style="font-size:0.85rem;">
                    🤖 Ask AI About This
                </a>
            </div>

            <!-- Share Buttons -->
            <div class="tool-card">
                <h3 style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.9rem;margin-bottom:1rem;color:var(--text-muted);">SHARE THIS TOOL</h3>
                <div class="grid grid-cols-2 gap-2">
                    <!-- X (Twitter) -->
                    <button onclick="openSharePicker('X', 'https://twitter.com/intent/tweet?text=Check out <?= urlencode($tool['name']) ?> on AiZy! &url=<?= urlencode($canonicalUrl) ?>')"
                       class="flex items-center justify-center gap-2 p-2 rounded-lg bg-[#1DA1F215] border border-[#1DA1F230] text-[#1DA1F2] hover:bg-[#1DA1F225] transition-all text-sm font-semibold">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/></svg>
                        X
                    </button>
                    <!-- LinkedIn -->
                    <button onclick="openSharePicker('LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonicalUrl) ?>')"
                       class="flex items-center justify-center gap-2 p-2 rounded-lg bg-[#0077b515] border border-[#0077b530] text-[#0077b5] hover:bg-[#0077b525] transition-all text-sm font-semibold">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
                        Linkedin
                    </button>
                    <!-- WhatsApp -->
                    <button onclick="openSharePicker('WhatsApp', 'https://api.whatsapp.com/send?text=Check out <?= urlencode($tool['name']) ?> on AiZy! <?= urlencode($canonicalUrl) ?>')"
                       class="flex items-center justify-center gap-2 p-2 rounded-lg bg-[#25D36615] border border-[#25D36630] text-[#25D366] hover:bg-[#25D36625] transition-all text-sm font-semibold">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        WhatsApp
                    </button>
                    <button onclick="navigator.clipboard.writeText('<?= $canonicalUrl ?>');alert('Link copied!')"
                       class="flex items-center justify-center gap-2 p-2 rounded-lg bg-[#94a3b815] border border-[#94a3b830] text-[#94a3b8] hover:bg-[#94a3b825] transition-all text-sm font-semibold">
                        🔗 Copy
                    </button>
                    <!-- Small QR Shortcut (Optional but keeping clean) -->
                    <button onclick="toggleQRModal()"
                       class="col-span-2 flex items-center justify-center gap-2 p-2 rounded-lg bg-[#00e5ff10] border border-[#00e5ff20] text-[#00e5ff] hover:bg-[#00e5ff20] transition-all text-sm font-bold mt-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2m4-4H8m13 4a9 9 0 11-18 0 9 9 0 0118 0zM7 10h4v4H7v-4zM13 10h4v4h-4v-4zM7 16h4v4H7v-4z"/></svg>
                        Show Main QR Code
                    </button>
                </div>
            </div>

            <!-- Share Picker Modal -->
            <div id="sharePickerModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.85);backdrop-filter:blur(10px);z-index:9999;align-items:center;justify-content:center;padding:1.5rem;">
                <div class="tool-card" style="max-width:360px;width:100%;padding:2rem;text-align:center;position:relative;animation:popIn 0.3s cubic-bezier(0.2, 1.3, 0.3, 1) both; border:1px solid var(--cyan-border);">
                    <button onclick="closeSharePicker()" style="position:absolute;top:1rem;right:1rem;background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.5rem;">&times;</button>
                    
                    <div id="sp-icon" style="width:60px;height:60px;border-radius:14px;margin:0 auto 1.25rem;display:flex;align-items:center;justify-content:center;font-size:1.75rem;"></div>
                    
                    <h3 style="font-family:'Syne',sans-serif;font-weight:800;margin-bottom:0.5rem;font-size:1.2rem;">Share on <span id="sp-name"></span></h3>
                    <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1.75rem;line-height:1.5;">How would you like to share this tool with your network?</p>
                    
                    <div class="space-y-3">
                        <a id="sp-standard-btn" href="#" target="_blank" onclick="closeSharePicker()" 
                           class="btn-primary w-full flex items-center justify-center gap-3" style="padding:0.875rem;">
                            <span>🚀</span> Open Official App
                        </a>
                        <button onclick="switchToQR()" 
                                class="btn-outline w-full flex items-center justify-center gap-3" style="padding:0.875rem;">
                            <span>📱</span> Show QR Code
                        </button>
                    </div>
                </div>
            </div>

            <!-- QR Code Modal (Global for all methods) -->
            <div id="qrModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.85);backdrop-filter:blur(8px);z-index:9999;align-items:center;justify-content:center;padding:1.5rem;">
                <div class="tool-card" style="max-width:380px;width:100%;padding:0;text-align:center;position:relative;animation:popIn 0.3s cubic-bezier(0.2, 1.3, 0.3, 1) both; border:none; background:linear-gradient(180deg, #111d2e 0%, #0a111a 100%);">
                    
                    <!-- Branded Header -->
                    <div style="padding:1.5rem 1rem 1rem; background:rgba(0,229,255,0.03); border-bottom:1px solid rgba(255,255,255,0.05);">
                        <div style="display:flex; align-items:center; justify-content:center; gap:0.5rem; margin-bottom:0.25rem;">
                            <img src="<?= SITE_LOGO ?>" style="width:24px; height:24px; object-fit:contain;">
                            <span style="font-family:'Syne',sans-serif; font-weight:800; font-size:1.1rem; color:#fff; letter-spacing:-0.02em;"><?= SITE_NAME ?></span>
                        </div>
                        <p style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.1em; font-weight:600;">Standard Verification QR</p>
                    </div>

                    <div style="padding:2.5rem 2rem;">
                        <!-- QR Image Container -->
                        <div id="qr-export-area" style="background:#fff; padding:1.25rem; border-radius:18px; display:inline-block; margin-bottom:1.5rem; box-shadow:0 20px 40px rgba(0,0,0,0.4);">
                            <img id="qr-image-main" 
                                 src="https://quickchart.io/qr?text=<?= urlencode($canonicalUrl) ?>&size=250&margin=1&centerImageUrl=<?= urlencode(SITE_LOGO) ?>&centerImageSize=50" 
                                 alt="QR Code" style="display:block; width:220px; height:220px;">
                        </div>

                        <h4 style="font-family:'Syne',sans-serif; font-weight:700; color:#fff; margin-bottom:0.25rem; font-size:1rem;"><?= e($tool['name']) ?></h4>
                        <p style="font-size:0.78rem; color:var(--cyan); margin-bottom:1.5rem; font-family:'JetBrains Mono',monospace;"><?= e(str_replace(['https://','http://'], '', SITE_URL)) ?></p>

                        <!-- QR Actions -->
                        <div class="grid grid-cols-2 gap-3">
                            <button onclick="downloadQRImage()" class="btn-primary" style="padding:0.75rem; font-size:0.85rem; background:linear-gradient(135deg,#00E5FF,#7B2FFF);">
                                📥 Download
                            </button>
                            <button onclick="shareQRMobile()" class="btn-outline" style="padding:0.75rem; font-size:0.85rem;">
                                📤 Share Image
                            </button>
                        </div>
                        
                        <button onclick="toggleQRModal()" class="w-full mt-4 text-xs font-bold uppercase tracking-widest text-[#475569] hover:text-white transition-colors">
                            Close Preview
                        </button>
                    </div>
                </div>
            </div>

            <style>
                @keyframes popIn { from { opacity:0; transform:scale(0.9); } to { opacity:1; transform:scale(1); } }
            </style>

            <!-- Info card -->
            <div class="tool-card">
                <h3 style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.9rem;margin-bottom:1rem;color:var(--text-muted);">TOOL INFO</h3>
                <dl class="space-y-3" style="font-size:0.85rem;">
                    <div class="flex justify-between">
                        <dt style="color:var(--text-muted);">Category</dt>
                        <dd style="color:var(--text-primary);font-weight:600;"><?= e($tool['category_name'] ?? '—') ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt style="color:var(--text-muted);">Model Type</dt>
                        <dd style="color:var(--text-primary);font-weight:600;"><?= e($tool['model_type']) ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt style="color:var(--text-muted);">Pricing</dt>
                        <dd><?= pricingBadge($tool['pricing']) ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt style="color:var(--text-muted);">Views</dt>
                        <dd class="mono" style="color:var(--cyan);"><?= number_format($tool['view_count']) ?></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt style="color:var(--text-muted);">Added</dt>
                        <dd style="color:var(--text-primary);"><?= date('M j, Y', strtotime($tool['created_at'])) ?></dd>
                    </div>
                </dl>
            </div>

            <!-- Content ad slot -->
            <?php $_contentAds = getAds('content'); if (!empty($_contentAds)): ?>
            <div style="text-align:center;padding:1rem;background:var(--bg-card);border:1px solid var(--border);border-radius:12px;">
                <div style="font-size:.65rem;color:#4a5568;font-family:'JetBrains Mono',monospace;margin-bottom:6px;">ADVERTISEMENT</div>
                <?php foreach ($_contentAds as $_ad):
                    if ($_ad['ad_type'] === 'custom_image' && !empty($_ad['image_url'])):
                        $_link = !empty($_ad['redirect_url']) ? $_ad['redirect_url'] : '#'; ?>
                        <a href="<?= e($_link) ?>" target="_blank" rel="noopener sponsored">
                            <img src="<?= e($_ad['image_url']) ?>" alt="Advertisement" style="max-width:100%;border-radius:8px;" />
                        </a>
                    <?php elseif (!empty($_ad['adsense_code'])): ?>
                        <?= $_ad['adsense_code'] ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Related tools -->
            <?php if (!empty($related)): ?>
            <div class="tool-card">
                <h3 style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.9rem;margin-bottom:1rem;color:var(--text-muted);">RELATED TOOLS</h3>
                <div class="space-y-3">
                    <?php foreach ($related as $r): ?>
                    <a href="<?= SITE_URL ?>/tool/<?= e($r['slug']) ?>"
                       class="flex items-center gap-3 p-2 rounded-lg hover:bg-bg-secondary transition-colors" style="border-radius:8px;">
                        <?= toolLogo($r) ?>
                        <div class="flex-1 min-w-0">
                            <div style="font-weight:600;font-size:0.85rem;color:var(--text-primary);"><?= e($r['name']) ?></div>
                            <div><?= pricingBadge($r['pricing']) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Star rating interactivity
const stars = document.querySelectorAll('.star-btn');
stars.forEach((star, i) => {
    star.addEventListener('mouseover', () => {
        stars.forEach((s, j) => s.style.color = j <= i ? '#FF9F1C' : 'var(--border)');
    });
    star.addEventListener('click', () => {
        star.previousElementSibling.checked = true;
        stars.forEach((s, j) => s.style.color = j <= i ? '#FF9F1C' : 'var(--border)');
    });
});
document.querySelector('.flex.gap-2.mb-4')?.addEventListener('mouseleave', () => {
    const checked = document.querySelector('input[name="rating"]:checked');
    if (checked) {
        const val = parseInt(checked.value);
        stars.forEach((s, j) => s.style.color = j < val ? '#FF9F1C' : 'var(--border)');
    }
});

// QR Modal Toggle
function toggleQRModal() {
    const modal = document.getElementById('qrModal');
    if (modal.style.display === 'none') {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    } else {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Interactive Share Picker
function openSharePicker(platform, url) {
    const pModal = document.getElementById('sharePickerModal');
    const pName  = document.getElementById('sp-name');
    const pIcon  = document.getElementById('sp-icon');
    const pBtn   = document.getElementById('sp-standard-btn');
    
    pName.textContent = platform;
    pBtn.href = url;
    
    // Customize icon style per platform
    const styles = {
        'X': { bg: 'rgba(29, 161, 242, 0.1)', color: '#1DA1F2', icon: '𝕏' },
        'LinkedIn': { bg: 'rgba(0, 119, 181, 0.1)', color: '#0077B5', icon: 'in' },
        'WhatsApp': { bg: 'rgba(37, 211, 102, 0.1)', color: '#25D366', icon: '💬' }
    };
    
    const s = styles[platform] || styles['X'];
    pIcon.style.background = s.bg;
    pIcon.style.color      = s.color;
    pIcon.innerHTML        = s.icon;
    
    pModal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeSharePicker() {
    document.getElementById('sharePickerModal').style.display = 'none';
    document.body.style.overflow = '';
}

function switchToQR() {
    closeSharePicker();
    setTimeout(toggleQRModal, 100);
}

// QR Branding & Sharing Logic
async function downloadQRImage() {
    const url = document.getElementById('qr-image-main').src;
    try {
        const response = await fetch(url);
        const blob = await response.blob();
        const link = document.createElement('a');
        link.href = window.URL.createObjectURL(blob);
        link.download = 'AiZy-QR-<?= e($tool['slug']) ?>.png';
        link.click();
    } catch (e) {
        alert('Could not download image. Please try right-clicking and saving.');
    }
}

async function shareQRMobile() {
    const url = document.getElementById('qr-image-main').src;
    if (navigator.share && navigator.canShare) {
        try {
            const response = await fetch(url);
            const blob = await response.blob();
            const file = new File([blob], 'AiZy-QR.png', { type: 'image/png' });
            
            await navigator.share({
                files: [file],
                title: 'Share <?= e($tool['name']) ?> on AiZy',
                text: 'Check out this amazing AI tool on AiZy!'
            });
        } catch (e) {
            console.log('Share failed', e);
            downloadQRImage(); // Fallback
        }
    } else {
        alert('Web Share not supported on this device. Downloading image instead...');
        downloadQRImage();
    }
}

// Close on background click
document.getElementById('qrModal').addEventListener('click', function(e) {
    if (e.target === this) toggleQRModal();
});
document.getElementById('sharePickerModal').addEventListener('click', function(e) {
    if (e.target === this) closeSharePicker();
});
</script>

<?php
$favMsg = $_SESSION['fav_msg'] ?? '';
unset($_SESSION['fav_msg']);
?>
<?php if ($favMsg): ?>
<div id="fav-toast" style="position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;background:#0D1526;border:1px solid rgba(255,60,172,.4);color:#e2e8f0;padding:.75rem 1.25rem;border-radius:12px;font-size:.85rem;font-weight:600;box-shadow:0 8px 30px rgba(0,0,0,.5);">
    <?= $favMsg === 'added' ? '❤️ Saved! <a href="'.SITE_URL.'/favorites" style="color:#FF3CAC;margin-left:.5rem;">View →</a>' : '🗑 Removed from favorites' ?>
</div>
<script>setTimeout(function(){var t=document.getElementById('fav-toast');if(t)t.style.opacity='0';},3000);</script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
