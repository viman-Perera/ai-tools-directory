<?php
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// ---- Handle add / remove / clear ----
if (isset($_GET['add'])) {
    $addId = (int)$_GET['add'];
    $_SESSION['compare_ids'] = $_SESSION['compare_ids'] ?? [];
    if (count($_SESSION['compare_ids']) < 4 && !in_array($addId, $_SESSION['compare_ids']))
        $_SESSION['compare_ids'][] = $addId;
    $back = $_SERVER['HTTP_REFERER'] ?? SITE_URL . '/compare';
    header('Location: ' . $back); exit;
}
if (isset($_GET['remove'])) {
    $removeId = (int)$_GET['remove'];
    $_SESSION['compare_ids'] = array_values(array_filter($_SESSION['compare_ids'] ?? [], fn($id) => $id !== $removeId));
    header('Location: ' . SITE_URL . '/compare'); exit;
}
if (isset($_GET['clear'])) {
    $_SESSION['compare_ids'] = [];
    header('Location: ' . SITE_URL . '/compare'); exit;
}

$db = db();
$search        = sanitize($_GET['s'] ?? '');
$filterType    = sanitize($_GET['type'] ?? '');
$filterPricing = sanitize($_GET['pricing'] ?? '');
$sort          = sanitize($_GET['sort'] ?? '');

$filters = [
    'search'     => $search,
    'model_type' => $filterType,
    'pricing'    => $filterPricing,
    'sort'       => $sort
];

$allTools = getTools($filters, 80, 0);

$selectedIds  = $_SESSION['compare_ids'] ?? [];
$compareTools = [];
if (!empty($selectedIds)) {
    $ph    = implode(',', array_fill(0, count($selectedIds), '?'));
    $stmt2 = $db->prepare("SELECT t.*, c.name AS category_name FROM tools t LEFT JOIN categories c ON t.category_id = c.id WHERE t.id IN ($ph) AND t.is_active = 1");
    $stmt2->execute($selectedIds);
    $compareTools = $stmt2->fetchAll();
    usort($compareTools, fn($a,$b) => array_search($a['id'], $selectedIds) - array_search($b['id'], $selectedIds));
}

$types = [
    'LLM (Large Language Model)',
    'Image Generation',
    'Video Generation',
    'Audio / Speech AI',
    'Multimodal AI',
    'Code Generation AI',
    'Chatbot AI',
    'Productivity AI',
    'Search AI'
];
$typeIcons = [
    'LLM (Large Language Model)' => '🤖',
    'Image Generation'           => '🎨',
    'Video Generation'           => '🎬',
    'Audio / Speech AI'          => '🎵',
    'Code Generation AI'         => '💻',
    'Multimodal AI'              => '⚡',
    'Chatbot AI'                 => '💬',
    'Productivity AI'            => '📈',
    'Search AI'                  => '🔍'
];
$typeShort = [
    'LLM (Large Language Model)' => 'LLM',
    'Image Generation'           => 'Image',
    'Video Generation'           => 'Video',
    'Audio / Speech AI'          => 'Audio',
    'Code Generation AI'         => 'Code',
    'Multimodal AI'              => 'Multimodal',
    'Chatbot AI'                 => 'Chatbot',
    'Productivity AI'            => 'Prod',
    'Search AI'                  => 'Search'
];
$typeColors = [
    'LLM (Large Language Model)' => '#00E5FF',
    'Image Generation'           => '#A78BFA',
    'Video Generation'           => '#FF3CAC',
    'Audio / Speech AI'          => '#00FF94',
    'Code Generation AI'         => '#FF9F1C',
    'Multimodal AI'              => '#F472B6',
    'Chatbot AI'                 => '#00E5FF',
    'Productivity AI'            => '#7B2FFF',
    'Search AI'                  => '#FF3CAC'
];
$pricingColors = ['Free'=>'#00FF94','Freemium'=>'#FF9F1C','Paid'=>'#FF3CAC'];

$pageTitle = 'Compare AI Tools — ' . SITE_NAME;
$pageDesc  = 'Compare AI tools side-by-side. Filter, search, and pick the best tool for your use case.';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-content">
<?php ?>

<style>
/* ===== COMPARE PAGE STYLES ===== */
.cmp-hero { text-align:center; padding:3.5rem 1rem 2rem; position:relative; }
.cmp-hero h1 { font-family:'Syne',sans-serif; font-size:clamp(2rem,5vw,3.5rem); font-weight:900; line-height:1.1; color:#fff; margin-bottom:.75rem; }
.cmp-hero h1 span { background:linear-gradient(135deg,#00E5FF 0%,#7B2FFF 50%,#FF3CAC 100%); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
.cmp-hero p { color:#64748b; font-size:1rem; max-width:500px; margin:0 auto; }

/* Selected bar */
.selected-bar { display:flex; align-items:center; gap:.625rem; flex-wrap:wrap; background:rgba(0,229,255,.06); border:1px solid rgba(0,229,255,.2); border-radius:14px; padding:.875rem 1.25rem; margin:0 1rem 1.5rem; }
.sel-chip { display:flex; align-items:center; gap:.5rem; background:rgba(0,229,255,.1); border:1px solid rgba(0,229,255,.3); border-radius:8px; padding:.35rem .75rem; font-size:.8rem; font-weight:600; color:#00E5FF; }
.sel-chip button { background:none; border:none; color:#FF3CAC; cursor:pointer; font-size:1rem; line-height:1; padding:0; margin-left:2px; }
.sel-count { font-size:.72rem; font-weight:700; color:#475569; white-space:nowrap; margin-right:auto; }
.cmp-btn-clear { background:transparent; border:1px solid rgba(255,60,172,.3); color:#FF3CAC; padding:.35rem .875rem; border-radius:8px; font-size:.75rem; font-weight:600; cursor:pointer; transition:all .2s; white-space:nowrap; }
.cmp-btn-clear:hover { background:rgba(255,60,172,.1); }
.cmp-btn-go { background:linear-gradient(135deg,#00E5FF,#7B2FFF); border:none; color:#fff; padding:.4rem 1.25rem; border-radius:8px; font-size:.8rem; font-weight:700; cursor:pointer; transition:opacity .2s; white-space:nowrap; }
.cmp-btn-go:hover { opacity:.85; }

/* Filters */
.filter-bar { display:flex; gap:.625rem; flex-wrap:wrap; align-items:center; margin:0 1rem 1.5rem; }
.filter-input { background:#0D1526; border:1px solid rgba(255,255,255,.1); color:#e2e8f0; border-radius:10px; padding:.55rem 1rem; font-size:.83rem; transition:border-color .2s; outline:none; }
.filter-input:focus { border-color:rgba(0,229,255,.5); }
.filter-input::placeholder { color:#475569; }
.filter-select { background:#0D1526; border:1px solid rgba(255,255,255,.1); color:#e2e8f0; border-radius:10px; padding:.55rem 1rem; font-size:.83rem; cursor:pointer; }
.type-pill { display:inline-flex; align-items:center; gap:.35rem; padding:.4rem .875rem; border-radius:20px; font-size:.75rem; font-weight:600; cursor:pointer; border:1px solid rgba(255,255,255,.12); background:rgba(255,255,255,.05); color:#64748b; transition:all .2s; white-space:nowrap; }
.type-pill.active { color:#fff; }
.cmp-search-btn { background:linear-gradient(135deg,#00E5FF,#7B2FFF); border:none; color:#fff; padding:.55rem 1.25rem; border-radius:10px; font-size:.83rem; font-weight:600; cursor:pointer; }

/* Tool grid */
.tools-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:.875rem; padding:0 1rem; }
.tool-pick-card { background:#0D1526; border:1px solid rgba(255,255,255,.07); border-radius:14px; padding:1rem; cursor:pointer; transition:all .25s; position:relative; overflow:hidden; }
.tool-pick-card::before { content:''; position:absolute; inset:0; background:linear-gradient(135deg,rgba(0,229,255,.04),transparent); opacity:0; transition:opacity .25s; pointer-events:none; }
.tool-pick-card:hover { border-color:rgba(0,229,255,.35); transform:translateY(-2px); box-shadow:0 8px 24px rgba(0,229,255,.08); }
.tool-pick-card:hover::before { opacity:1; }
.tool-pick-card.selected { border-color:rgba(0,229,255,.6); background:rgba(0,229,255,.05); box-shadow:0 0 20px rgba(0,229,255,.12); }
.tool-pick-card.selected::before { opacity:1; }
.tool-logo-sm { width:36px; height:36px; border-radius:8px; object-fit:contain; background:#fff; padding:3px; flex-shrink:0; }
.tool-logo-init { width:36px; height:36px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:.7rem; font-weight:800; flex-shrink:0; }
.price-dot { width:7px; height:7px; border-radius:50%; flex-shrink:0; }
.add-btn { width:100%; padding:.4rem; border-radius:8px; font-size:.72rem; font-weight:700; cursor:pointer; transition:all .2s; border:1px solid; margin-top:.75rem; }
.add-btn.add { background:rgba(0,229,255,.08); border-color:rgba(0,229,255,.3); color:#00E5FF; }
.add-btn.add:hover { background:rgba(0,229,255,.18); }
.add-btn.remove { background:rgba(255,60,172,.08); border-color:rgba(255,60,172,.3); color:#FF3CAC; }
.add-btn.remove:hover { background:rgba(255,60,172,.18); }
.add-btn.maxed { background:rgba(255,255,255,.03); border-color:rgba(255,255,255,.06); color:#334155; cursor:not-allowed; }

/* Comparison table */
.cmp-table-wrap { background:#0D1526; border:1px solid rgba(255,255,255,.08); border-radius:20px; overflow:hidden; margin:0 1rem; }
.cmp-table-header { display:grid; border-bottom:1px solid rgba(255,255,255,.08); }
.cmp-table-row { display:grid; border-bottom:1px solid rgba(255,255,255,.05); transition:background .15s; }
.cmp-table-row:hover { background:rgba(255,255,255,.02); }
.cmp-table-row:last-child { border-bottom:none; }
.cmp-label { padding:.875rem 1.25rem; font-size:.75rem; font-weight:700; color:#475569; text-transform:uppercase; letter-spacing:.06em; display:flex; align-items:center; background:rgba(0,0,0,.2); }
.cmp-cell { padding:.875rem 1rem; display:flex; align-items:center; justify-content:center; border-left:1px solid rgba(255,255,255,.05); }
.rating-stars { color:#FF9F1C; font-size:.85rem; }
.tag-pill { display:inline-block; background:rgba(0,229,255,.07); border:1px solid rgba(0,229,255,.15); color:#64748b; font-size:.62rem; padding:2px 7px; border-radius:4px; margin:1px; }

/* Empty state */
.empty-compare { text-align:center; padding:4rem 2rem; color:#475569; }
.empty-compare .big-icon { font-size:4rem; margin-bottom:1rem; filter:grayscale(0.5); }

/* No results */
.no-results { text-align:center; padding:3rem; color:#475569; grid-column:1/-1; }

@media(max-width:640px) {
    .tools-grid { grid-template-columns:repeat(auto-fill,minmax(155px,1fr)); gap:.625rem; }
    .filter-bar { flex-direction:column; align-items:stretch; }
    .filter-input,.filter-select,.cmp-search-btn { width:100%; }
}
</style>

<div style="max-width:1400px;margin:0 auto;">

<!-- ===== HERO ===== -->
<div class="cmp-hero">
    <div style="display:inline-flex;align-items:center;gap:.5rem;background:rgba(0,229,255,.08);border:1px solid rgba(0,229,255,.2);border-radius:20px;padding:.3rem .875rem;font-size:.7rem;font-weight:700;color:#00E5FF;letter-spacing:.08em;margin-bottom:1rem;">⚖️ COMPARE TOOLS</div>
    <h1>Pick & Compare<br><span>AI Tools Side-by-Side</span></h1>
    <p>Select up to 4 tools from <?= number_format(count($allTools)) ?>+ options. Filter by type, pricing, or search by name.</p>
</div>

<!-- ===== SELECTED BAR ===== -->
<div class="selected-bar" id="selectedBar" style="<?= empty($selectedIds) ? 'display:none;' : '' ?>">
    <span class="sel-count"><?= count($compareTools) ?>/4 selected</span>
    <?php foreach ($compareTools as $ct): ?>
    <div class="sel-chip">
        <?php if (!empty($ct['logo_url'])): ?>
        <img src="<?= e($ct['logo_url']) ?>" style="width:16px;height:16px;border-radius:3px;object-fit:contain;background:#fff;">
        <?php endif; ?>
        <?= e($ct['name']) ?>
        <button onclick="window.location='<?= SITE_URL ?>/compare?remove=<?= $ct['id'] ?>'" title="Remove">×</button>
    </div>
    <?php endforeach; ?>
    <a href="<?= SITE_URL ?>/compare?clear=1" class="cmp-btn-clear">Clear all</a>
    <?php if (count($compareTools) >= 2): ?>
    <a href="#cmp-table" class="cmp-btn-go">⚖️ Compare Now ↓</a>
    <?php endif; ?>
</div>

<!-- ===== FILTERS ===== -->
<form method="GET" style="margin-bottom:0;">
<div class="filter-bar">
    <!-- Type pills -->
    <div style="display:flex;gap:.375rem;flex-wrap:wrap;">
        <a href="<?= SITE_URL ?>/compare?<?= http_build_query(array_merge($_GET,['type'=>''])) ?>"
           class="type-pill <?= !$filterType?'active':'' ?>" style="<?= !$filterType?'background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.25);':'' ?>">
           All
        </a>
        <?php foreach ($types as $t):
            $tc = $typeColors[$t] ?? '#00E5FF';
            $active = $filterType === $t;
            $display = $typeShort[$t] ?? $t;
        ?>
        <a href="<?= SITE_URL ?>/compare?<?= http_build_query(array_merge($_GET,['type'=>$t])) ?>"
           class="type-pill <?= $active?'active':'' ?>"
           style="<?= $active ? "background:{$tc}18;border-color:{$tc}55;color:{$tc};" : '' ?>">
           <?= $typeIcons[$t] ?? '' ?> <?= $display ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Pricing filter -->
    <select name="pricing" class="filter-select" onchange="this.form.submit()">
        <option value="" <?= !$filterPricing?'selected':'' ?>>💰 All Pricing</option>
        <option value="Free" <?= $filterPricing==='Free'?'selected':'' ?>>✅ Free</option>
        <option value="Freemium" <?= $filterPricing==='Freemium'?'selected':'' ?>>⭐ Freemium</option>
        <option value="Paid" <?= $filterPricing==='Paid'?'selected':'' ?>>💳 Paid</option>
    </select>

    <!-- Sort Dropdown -->
    <select name="sort" class="filter-select" onchange="this.form.submit()">
        <option value=""       <?= !$sort ? 'selected' : '' ?>>🔥 Featured First</option>
        <option value="newest" <?= $sort==='newest' ? 'selected' : '' ?>>📅 Newest</option>
        <option value="popular"<?= $sort==='popular' ? 'selected' : '' ?>>👁️ Most Popular</option>
        <option value="rating" <?= $sort==='rating' ? 'selected' : '' ?>>⭐ Top Rated</option>
        <option value="name"   <?= $sort==='name' ? 'selected' : '' ?>>A → Z</option>
    </select>

    <!-- Search -->
    <input type="hidden" name="type" value="<?= e($filterType) ?>">
    <input type="text" name="s" value="<?= e($search) ?>" placeholder="🔍 Search tools..." class="filter-input" style="flex:1;min-width:180px;">
    <button type="submit" class="cmp-search-btn">Search</button>
    <?php if ($search || $filterType || $filterPricing): ?>
    <a href="<?= SITE_URL ?>/compare" style="color:#64748b;font-size:.8rem;white-space:nowrap;text-decoration:none;">✕ Reset</a>
    <?php endif; ?>
</div>
</form>

<!-- ===== TOOL GRID ===== -->
<div style="padding:0 1rem .625rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem;">
    <div style="font-size:.78rem;color:#475569;">
        Showing <strong style="color:#94a3b8;"><?= count($allTools) ?></strong> tools
        <?php if ($search || $filterType || $filterPricing): ?>
        <span style="color:#64748b;"> — filtered</span>
        <?php endif; ?>
    </div>
    <div style="font-size:.72rem;color:#334155;">Click a tool to add it to comparison</div>
</div>

<div class="tools-grid" id="toolsGrid">
<?php if (empty($allTools)): ?>
<div class="no-results">
    <div style="font-size:2rem;margin-bottom:.5rem;">🔍</div>
    No tools found. <a href="<?= SITE_URL ?>/compare" style="color:#00E5FF;">Clear filters</a>
</div>
<?php endif; ?>

<?php foreach ($allTools as $t):
    $isSelected = in_array($t['id'], $selectedIds);
    $maxReached = count($selectedIds) >= 4 && !$isSelected;
    $tc = $typeColors[$t['model_type']] ?? '#64748b';
    $pc = $pricingColors[$t['pricing']] ?? '#64748b';
    $colors = ['#00E5FF','#7B2FFF','#FF3CAC','#00FF94','#FF9F1C','#F472B6'];
    $initColor = $colors[abs(crc32($t['name'])) % count($colors)];
?>
<div class="tool-pick-card <?= $isSelected?'selected':'' ?>" id="tcard-<?= $t['id'] ?>">
    <!-- Top row: logo + name + price dot -->
    <div style="display:flex;align-items:flex-start;gap:.625rem;margin-bottom:.625rem;">
        <?php if (!empty($t['logo_url'])): ?>
        <img src="<?= e($t['logo_url']) ?>" alt="<?= e($t['name']) ?>" class="tool-logo-sm">
        <?php else: ?>
        <div class="tool-logo-init" style="background:<?= $initColor ?>18;border:1px solid <?= $initColor ?>33;color:<?= $initColor ?>;">
            <?= strtoupper(substr($t['name'],0,2)) ?>
        </div>
        <?php endif; ?>
        <div style="flex:1;min-width:0;">
            <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:.85rem;color:#e2e8f0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;line-height:1.2;" title="<?= e($t['name']) ?>">
                <?= e($t['name']) ?>
            </div>
            <div style="font-size:.65rem;color:#475569;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?= e($t['category_name'] ?? $t['model_type']) ?>
            </div>
        </div>
        <div class="price-dot" style="background:<?= $pc ?>;margin-top:4px;" title="<?= e($t['pricing']) ?>"></div>
    </div>

    <!-- Type badge + rating -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.625rem;">
        <span style="font-size:.6rem;font-weight:700;color:<?= $tc ?>;background:<?= $tc ?>12;border:1px solid <?= $tc ?>25;border-radius:4px;padding:2px 6px;">
            <?= $typeIcons[$t['model_type']] ?? '' ?> <?= e($t['model_type']) ?>
        </span>
        <?php if ($t['rating_avg'] > 0): ?>
        <span style="font-size:.65rem;color:#FF9F1C;">★ <?= number_format($t['rating_avg'],1) ?></span>
        <?php elseif ($t['is_featured']): ?>
        <span style="font-size:.6rem;color:#00E5FF;background:rgba(0,229,255,.08);border:1px solid rgba(0,229,255,.2);border-radius:4px;padding:1px 5px;">⭐ TOP</span>
        <?php endif; ?>
    </div>

    <!-- Action button -->
    <?php if ($isSelected): ?>
    <a href="<?= SITE_URL ?>/compare?remove=<?= $t['id'] ?>" class="add-btn remove">✓ Remove</a>
    <?php elseif ($maxReached): ?>
    <div class="add-btn maxed">Max 4 reached</div>
    <?php else: ?>
    <a href="<?= SITE_URL ?>/compare?add=<?= $t['id'] ?>" class="add-btn add">+ Add to Compare</a>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<!-- ===== COMPARISON TABLE ===== -->
<?php if (count($compareTools) >= 2): ?>
<div id="cmp-table" style="margin-top:3rem;padding:0 1rem;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h2 style="font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:800;color:#fff;margin:0;">⚖️ Side-by-Side Comparison</h2>
            <p style="font-size:.8rem;color:#475569;margin:.25rem 0 0;">Comparing <?= count($compareTools) ?> tools</p>
        </div>
        <a href="<?= SITE_URL ?>/compare?clear=1" class="cmp-btn-clear">Clear all ×</a>
    </div>

    <div class="cmp-table-wrap">
        <?php
        $cols = count($compareTools);
        $gridCols = "140px " . implode(' ', array_fill(0, $cols, '1fr'));
        ?>

        <!-- Header -->
        <div class="cmp-table-header" style="grid-template-columns:<?= $gridCols ?>;">
            <div class="cmp-label" style="border-bottom:none;">Tool</div>
            <?php foreach ($compareTools as $ct):
                $tc2 = $typeColors[$ct['model_type']] ?? '#64748b';
                $initColor2 = $colors[abs(crc32($ct['name'])) % count($colors)];
            ?>
            <div style="padding:1.25rem 1rem;border-left:1px solid rgba(255,255,255,.06);text-align:center;background:rgba(0,0,0,.15);">
                <?php if (!empty($ct['logo_url'])): ?>
                <img src="<?= e($ct['logo_url']) ?>" style="width:44px;height:44px;border-radius:10px;object-fit:contain;background:#fff;padding:4px;margin:0 auto .625rem;display:block;">
                <?php else: ?>
                <div style="width:44px;height:44px;border-radius:10px;background:<?= $initColor2 ?>18;border:1px solid <?= $initColor2 ?>33;color:<?= $initColor2 ?>;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:800;margin:0 auto .625rem;">
                    <?= strtoupper(substr($ct['name'],0,2)) ?>
                </div>
                <?php endif; ?>
                <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:.95rem;color:#fff;margin-bottom:.2rem;"><?= e($ct['name']) ?></div>
                <div style="font-size:.7rem;color:#475569;"><?= e($ct['category_name'] ?? '') ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php
        $rows = [
            ['icon'=>'💰','label'=>'Pricing',     'key'=>'pricing',           'type'=>'pricing'],
            ['icon'=>'🏷️','label'=>'Type',        'key'=>'model_type',        'type'=>'type'],
            ['icon'=>'⭐','label'=>'Rating',       'key'=>'rating_avg',        'type'=>'rating'],
            ['icon'=>'👁️','label'=>'Views',        'key'=>'view_count',        'type'=>'number'],
            ['icon'=>'💬','label'=>'Reviews',      'key'=>'rating_count',      'type'=>'number'],
            ['icon'=>'🏆','label'=>'Featured',     'key'=>'is_featured',       'type'=>'bool'],
            ['icon'=>'🔥','label'=>'Trending',     'key'=>'is_trending',       'type'=>'bool'],
            ['icon'=>'📝','label'=>'Description',  'key'=>'short_description', 'type'=>'text'],
            ['icon'=>'🏷','label'=>'Tags',         'key'=>'tags',              'type'=>'tags'],
            ['icon'=>'🌐','label'=>'Website',      'key'=>'website_url',       'type'=>'link'],
        ];
        foreach ($rows as $ri => $row):
            $rowBg = $ri % 2 === 0 ? 'transparent' : 'rgba(255,255,255,.015)';
        ?>
        <div class="cmp-table-row" style="grid-template-columns:<?= $gridCols ?>;background:<?= $rowBg ?>;">
            <div class="cmp-label"><?= $row['icon'] ?> <?= $row['label'] ?></div>
            <?php foreach ($compareTools as $ct):
                $val = $ct[$row['key']] ?? '';
                $tc3 = $typeColors[$ct['model_type']] ?? '#64748b';
                $pc3 = $pricingColors[$ct['pricing']] ?? '#64748b';
            ?>
            <div class="cmp-cell" style="flex-direction:column;gap:4px;">
                <?php if ($row['type'] === 'pricing'): ?>
                    <span style="background:<?= $pc3 ?>18;border:1px solid <?= $pc3 ?>44;color:<?= $pc3 ?>;font-size:.75rem;font-weight:700;padding:3px 10px;border-radius:20px;">
                        <?= e($val) ?>
                    </span>
                <?php elseif ($row['type'] === 'type'): ?>
                    <span style="background:<?= $tc3 ?>15;border:1px solid <?= $tc3 ?>40;color:<?= $tc3 ?>;font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;">
                        <?= ($typeIcons[$val]??'') ?> <?= e($val) ?>
                    </span>
                <?php elseif ($row['type'] === 'rating'): ?>
                    <?php $r = (float)$val; if ($r > 0): ?>
                    <div class="rating-stars"><?= str_repeat('★', round($r)) ?><?= str_repeat('☆', 5-round($r)) ?></div>
                    <span style="font-family:'JetBrains Mono',monospace;font-size:.8rem;color:#FF9F1C;font-weight:700;"><?= number_format($r,1) ?>/5</span>
                    <?php else: ?><span style="color:#334155;font-size:.78rem;">No reviews</span><?php endif; ?>
                <?php elseif ($row['type'] === 'number'): ?>
                    <span style="font-family:'JetBrains Mono',monospace;font-size:.9rem;font-weight:700;color:#00E5FF;"><?= number_format((int)$val) ?></span>
                <?php elseif ($row['type'] === 'bool'): ?>
                    <?= $val ? '<div style="width:24px;height:24px;background:rgba(0,255,148,.15);border:1px solid rgba(0,255,148,.4);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;">✓</div>' : '<div style="color:#334155;font-size:1.2rem;">—</div>' ?>
                <?php elseif ($row['type'] === 'text'): ?>
                    <span style="color:#64748b;font-size:.75rem;line-height:1.5;text-align:left;max-width:100%;"><?= e($val ?: '—') ?></span>
                <?php elseif ($row['type'] === 'tags'): ?>
                    <div style="display:flex;flex-wrap:wrap;gap:2px;justify-content:center;">
                        <?php foreach (array_slice(array_filter(array_map('trim', explode(',', $val ?? ''))), 0, 4) as $tag): ?>
                        <span class="tag-pill"><?= e(ltrim($tag,'#')) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($row['type'] === 'link'): ?>
                    <?php if ($val): ?>
                    <a href="<?= e($val) ?>" target="_blank" rel="noopener" style="color:#00E5FF;font-size:.8rem;text-decoration:none;display:flex;align-items:center;gap:.25rem;">
                        Visit <span style="font-size:.65rem;">↗</span>
                    </a>
                    <?php else: ?><span style="color:#334155;">—</span><?php endif; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <!-- Action row -->
        <div class="cmp-table-row" style="grid-template-columns:<?= $gridCols ?>;background:rgba(0,229,255,.03);">
            <div class="cmp-label">🔗 Details</div>
            <?php foreach ($compareTools as $ct): ?>
            <div class="cmp-cell">
                <a href="<?= SITE_URL ?>/tool/<?= e($ct['slug']) ?>"
                   style="background:linear-gradient(135deg,#00E5FF,#7B2FFF);color:#fff;font-size:.78rem;font-weight:600;padding:.45rem 1.125rem;border-radius:8px;text-decoration:none;transition:opacity .2s;"
                   onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                    View Details →
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php elseif (count($compareTools) === 1): ?>
<div class="empty-compare" style="margin-top:3rem;">
    <div class="big-icon">➕</div>
    <div style="font-family:'Syne',sans-serif;font-size:1.15rem;font-weight:700;color:#e2e8f0;margin-bottom:.5rem;">Add one more tool</div>
    <div style="font-size:.85rem;">Select at least 2 tools to see the comparison table.</div>
</div>
<?php else: ?>
<div class="empty-compare" style="margin-top:2rem;">
    <div class="big-icon">⚖️</div>
    <div style="font-family:'Syne',sans-serif;font-size:1.25rem;font-weight:700;color:#e2e8f0;margin-bottom:.5rem;">Start comparing</div>
    <div style="font-size:.85rem;margin-bottom:1.5rem;">Click <strong style="color:#00E5FF;">+ Add to Compare</strong> on any tool above to begin.</div>
    <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;">
        <?php foreach (['LLM (Large Language Model)','Image Generation','Code Generation AI','Audio / Speech AI'] as $qt):
            $qtc = $typeColors[$qt] ?? '#00E5FF';
            $qts = $typeShort[$qt] ?? 'AI';
            $qti = $typeIcons[$qt] ?? '🤖';
        ?>
        <a href="<?= SITE_URL ?>/compare?type=<?= urlencode($qt) ?>"
           style="background:<?= $qtc ?>12;border:1px solid <?= $qtc ?>30;color:<?= $qtc ?>;padding:.45rem 1rem;border-radius:8px;font-size:.78rem;font-weight:600;text-decoration:none;">
           <?= $qti ?> Browse <?= $qts ?>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div style="height:4rem;"></div>
</div><!-- max-w -->

</div><!-- page-content -->

<?php
?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
