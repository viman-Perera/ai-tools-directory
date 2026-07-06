<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/login?redirect=' . urlencode(SITE_URL . '/favorites')); exit;
}

$userId = $_SESSION['user_id'];
$db     = db();

$stmt = $db->prepare("SELECT f.*, t.name, t.slug, t.short_description, t.logo_url,
    t.model_type, t.pricing, t.rating_avg, t.website_url, t.tags, t.is_featured, t.is_trending,
    c.name as category_name
    FROM favorites f
    JOIN tools t ON f.tool_id = t.id
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE f.user_id = ? AND t.is_active = 1
    ORDER BY f.folder, f.created_at DESC");
$stmt->execute([$userId]);
$allFavs = $stmt->fetchAll();

$folders = [];
foreach ($allFavs as $fav) {
    $folders[$fav['folder']][] = $fav;
}

$totalCount  = count($allFavs);
$folderCount = count($folders);

$typeColors  = [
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
$typeIcons   = [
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
$priceColors = ['Free'=>'#00FF94','Freemium'=>'#FF9F1C','Paid'=>'#FF3CAC'];
$priceIcons  = ['Free'=>'✦','Freemium'=>'◈','Paid'=>'◆'];
$initColors  = ['#00E5FF','#7B2FFF','#FF3CAC','#00FF94','#FF9F1C','#F472B6'];

$pageTitle = 'Saved Tools — ' . SITE_NAME;
$pageDesc  = 'Your bookmarked AI tools.';
$robotsMeta = 'noindex, follow';
include 'includes/header.php';
?>

<style>
/* ──────────────────────────────────────────
   FAVORITES PAGE — Refined dark editorial
   ────────────────────────────────────────── */
:root {
  --fav-pink: #FF3CAC;
  --fav-cyan: #00E5FF;
  --fav-purple: #7B2FFF;
  --fav-card: #0a1628;
  --fav-border: rgba(255,255,255,.07);
  --fav-hover: rgba(255,255,255,.04);
}

/* Page wrapper */
.fav-page { max-width:1440px; margin:0 auto; padding:0 1rem 5rem; }

/* ── Hero ── */
.fav-hero {
  position:relative; padding:3.5rem 1.5rem 0;
  display:flex; align-items:flex-end; justify-content:space-between;
  gap:1.5rem; flex-wrap:wrap; margin-bottom:2.5rem;
}
.fav-hero-left { flex:1; min-width:200px; }
.fav-hero-eyebrow {
  display:inline-flex; align-items:center; gap:.5rem;
  font-size:.68rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase;
  color:var(--fav-pink); background:rgba(255,60,172,.08);
  border:1px solid rgba(255,60,172,.2); border-radius:20px;
  padding:.3rem .875rem; margin-bottom:1rem;
}
.fav-hero h1 {
  font-family:'Syne',sans-serif; font-size:clamp(2.2rem,5vw,3.5rem);
  font-weight:900; line-height:1.05; color:#fff; margin-bottom:.5rem;
}
.fav-hero h1 em {
  font-style:normal;
  background:linear-gradient(130deg,#FF3CAC 0%,#7B2FFF 55%,#00E5FF 100%);
  -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
}
.fav-hero-meta { font-size:.85rem; color:#475569; }
.fav-hero-meta strong { color:#94a3b8; }

/* Stats pill row */
.fav-stats {
  display:flex; gap:.625rem; flex-wrap:wrap; align-items:center; margin-top:1.5rem;
}
.fav-stat {
  display:flex; align-items:center; gap:.5rem;
  background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.08);
  border-radius:10px; padding:.45rem .875rem;
}
.fav-stat-icon { font-size:.9rem; }
.fav-stat-val { font-family:'JetBrains Mono',monospace; font-size:.85rem; font-weight:700; color:#e2e8f0; }
.fav-stat-lbl { font-size:.7rem; color:#475569; }

/* Hero actions */
.fav-hero-actions { display:flex; gap:.625rem; align-items:center; flex-wrap:wrap; }
.btn-new-folder {
  display:inline-flex; align-items:center; gap:.5rem;
  background:rgba(255,60,172,.1); border:1px solid rgba(255,60,172,.3);
  color:#FF3CAC; border-radius:10px; padding:.55rem 1rem;
  font-size:.8rem; font-weight:700; cursor:pointer; transition:all .2s;
  letter-spacing:.02em;
}
.btn-new-folder:hover { background:rgba(255,60,172,.2); border-color:rgba(255,60,172,.5); transform:translateY(-1px); }
.btn-browse {
  display:inline-flex; align-items:center; gap:.5rem;
  background:rgba(0,229,255,.08); border:1px solid rgba(0,229,255,.2);
  color:#00E5FF; border-radius:10px; padding:.55rem 1rem;
  font-size:.8rem; font-weight:700; text-decoration:none; transition:all .2s;
}
.btn-browse:hover { background:rgba(0,229,255,.15); transform:translateY(-1px); }

/* Divider */
.fav-divider { height:1px; background:linear-gradient(90deg,transparent,rgba(255,255,255,.08),transparent); margin:0 1.5rem 2rem; }

/* ── Filter bar ── */
.fav-filters {
  display:flex; gap:.5rem; align-items:center; flex-wrap:wrap;
  padding:0 1.5rem; margin-bottom:1.75rem;
}
.filter-pill {
  display:inline-flex; align-items:center; gap:.375rem;
  padding:.4rem .875rem; border-radius:20px; font-size:.75rem; font-weight:700;
  cursor:pointer; border:1px solid rgba(255,255,255,.1);
  background:rgba(255,255,255,.04); color:#64748b;
  transition:all .2s; text-decoration:none; white-space:nowrap;
}
.filter-pill:hover { border-color:rgba(255,255,255,.2); color:#94a3b8; }
.filter-pill.active { background:rgba(255,60,172,.1); border-color:rgba(255,60,172,.35); color:#FF3CAC; }
.filter-pill .pill-count {
  background:rgba(255,255,255,.1); color:#64748b;
  border-radius:20px; padding:1px 7px; font-size:.65rem;
}
.filter-pill.active .pill-count { background:rgba(255,60,172,.15); color:#FF3CAC; }
.filter-search {
  flex:1; min-width:160px; max-width:240px;
  background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.1);
  color:#e2e8f0; border-radius:20px; padding:.4rem 1rem;
  font-size:.8rem; outline:none; transition:all .2s;
}
.filter-search:focus { border-color:rgba(255,60,172,.4); background:rgba(255,60,172,.04); }
.filter-search::placeholder { color:#334155; }

/* ── Section heading ── */
.fav-section { margin-bottom:2.5rem; }
.fav-section-head {
  display:flex; align-items:center; justify-content:space-between;
  padding:0 1.5rem; margin-bottom:1rem;
}
.fav-section-title {
  display:flex; align-items:center; gap:.625rem;
}
.fav-section-icon {
  width:28px; height:28px; border-radius:8px;
  display:flex; align-items:center; justify-content:center;
  font-size:.85rem;
  background:rgba(255,60,172,.1); border:1px solid rgba(255,60,172,.2);
}
.fav-section-name {
  font-family:'Syne',sans-serif; font-weight:800; font-size:.95rem; color:#e2e8f0;
}
.fav-section-count {
  font-size:.72rem; color:#334155; font-family:'JetBrains Mono',monospace;
  background:rgba(255,255,255,.05); padding:2px 8px; border-radius:4px;
}

/* ── Tool grid ── */
.fav-grid {
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
  gap:1px;
  padding:0 1.5rem;
  /* Glassmorphism grid lines */
  background:rgba(255,255,255,.05);
  border:1px solid rgba(255,255,255,.06);
  border-radius:20px;
  overflow:hidden;
}

/* ── Tool card ── */
.fav-card {
  background:var(--fav-card);
  padding:1.375rem;
  transition:background .2s;
  position:relative;
  display:flex; flex-direction:column; gap:.875rem;
}
.fav-card:hover { background:#0d1e38; }

/* Top row */
.fav-card-top { display:flex; align-items:flex-start; gap:.875rem; }
.fav-logo-wrap { flex-shrink:0; position:relative; }
.fav-logo {
  width:44px; height:44px; border-radius:12px;
  object-fit:contain; background:#fff; padding:5px;
  border:1px solid rgba(255,255,255,.1);
}
.fav-logo-init {
  width:44px; height:44px; border-radius:12px;
  display:flex; align-items:center; justify-content:center;
  font-size:.8rem; font-weight:900; border:1px solid;
  letter-spacing:-.02em;
}
.fav-trend-dot {
  position:absolute; top:-3px; right:-3px;
  width:10px; height:10px; border-radius:50%;
  background:#FF9F1C; border:2px solid #0a1628;
}
.fav-card-info { flex:1; min-width:0; }
.fav-card-name {
  font-family:'Syne',sans-serif; font-weight:800; font-size:.95rem;
  color:#fff; line-height:1.2; margin-bottom:.25rem;
  white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
}
.fav-card-cat { font-size:.68rem; color:#334155; text-transform:uppercase; letter-spacing:.06em; }
.fav-card-price {
  flex-shrink:0; display:flex; align-items:center; gap:.25rem;
  font-size:.65rem; font-weight:800; letter-spacing:.04em;
  padding:3px 8px; border-radius:6px; border:1px solid;
}

/* Description */
.fav-card-desc {
  font-size:.78rem; color:#475569; line-height:1.6;
  display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;
}

/* Tags */
.fav-card-tags { display:flex; flex-wrap:wrap; gap:.375rem; }
.fav-tag {
  font-size:.62rem; font-weight:600; padding:2px 7px;
  border-radius:4px; background:rgba(255,255,255,.05);
  border:1px solid rgba(255,255,255,.07); color:#475569;
  letter-spacing:.02em;
}

/* Rating */
.fav-rating { display:flex; align-items:center; gap:.375rem; }
.fav-stars { display:flex; gap:1px; }
.fav-star { font-size:.65rem; }
.fav-rating-val { font-family:'JetBrains Mono',monospace; font-size:.72rem; color:#FF9F1C; font-weight:700; }

/* Card footer */
.fav-card-footer {
  display:flex; align-items:center; justify-content:space-between;
  padding-top:.75rem; border-top:1px solid rgba(255,255,255,.05);
  margin-top:auto;
}
.fav-card-actions { display:flex; align-items:center; gap:.375rem; }
.fav-btn-view {
  display:inline-flex; align-items:center; gap:.375rem;
  background:linear-gradient(135deg,#FF3CAC,#7B2FFF);
  color:#fff; border:none; border-radius:8px;
  padding:.4rem .875rem; font-size:.75rem; font-weight:700;
  text-decoration:none; cursor:pointer; transition:all .2s;
  letter-spacing:.02em;
}
.fav-btn-view:hover { opacity:.85; transform:translateY(-1px); }
.fav-btn-icon {
  width:30px; height:30px; border-radius:8px; border:1px solid rgba(255,255,255,.1);
  background:rgba(255,255,255,.04); display:flex; align-items:center; justify-content:center;
  font-size:.8rem; cursor:pointer; transition:all .2s; text-decoration:none;
  color:#64748b;
}
.fav-btn-icon:hover { border-color:rgba(255,60,172,.4); background:rgba(255,60,172,.08); color:#FF3CAC; }
.fav-btn-icon.del:hover { border-color:rgba(255,60,172,.4); background:rgba(255,60,172,.08); color:#FF3CAC; }
.fav-btn-icon.visit:hover { border-color:rgba(0,229,255,.4); background:rgba(0,229,255,.06); color:#00E5FF; }

/* Folder menu */
.fav-folder-menu {
  position:absolute; bottom:calc(100% + .375rem); right:0;
  background:#0d1e38; border:1px solid rgba(255,255,255,.12);
  border-radius:12px; padding:.375rem; min-width:150px;
  z-index:100; box-shadow:0 20px 40px rgba(0,0,0,.5);
  display:none;
}
.fav-folder-menu.open { display:block; }
.fav-folder-item {
  display:block; padding:.4rem .75rem; font-size:.78rem; color:#94a3b8;
  border-radius:7px; cursor:pointer; transition:all .15s; white-space:nowrap;
  background:none; border:none; width:100%; text-align:left;
}
.fav-folder-item:hover { background:rgba(255,255,255,.07); color:#e2e8f0; }
.fav-folder-item.active { color:#FF3CAC; }

/* ── Empty state ── */
.fav-empty {
  text-align:center; padding:5rem 2rem;
  display:flex; flex-direction:column; align-items:center; gap:1.25rem;
}
.fav-empty-ring {
  width:90px; height:90px; border-radius:50%;
  border:2px dashed rgba(255,60,172,.25);
  display:flex; align-items:center; justify-content:center;
  font-size:2.25rem;
  animation:pulse-ring 3s ease-in-out infinite;
}
@keyframes pulse-ring {
  0%,100% { border-color:rgba(255,60,172,.2); transform:scale(1); }
  50% { border-color:rgba(255,60,172,.45); transform:scale(1.04); }
}
.fav-empty h2 { font-family:'Syne',sans-serif; font-size:1.5rem; font-weight:900; color:#fff; margin:0; }
.fav-empty p { color:#475569; font-size:.9rem; max-width:360px; line-height:1.6; margin:0; }
.btn-start {
  display:inline-flex; align-items:center; gap:.5rem;
  background:linear-gradient(135deg,#FF3CAC,#7B2FFF);
  color:#fff; padding:.7rem 1.5rem; border-radius:12px;
  font-weight:700; text-decoration:none; font-size:.875rem;
  transition:opacity .2s; margin-top:.25rem;
}
.btn-start:hover { opacity:.85; }

/* ── New folder modal ── */
.modal-overlay {
  position:fixed; inset:0; background:rgba(0,0,0,.7);
  backdrop-filter:blur(6px); z-index:1000;
  display:none; align-items:center; justify-content:center; padding:1rem;
}
.modal-overlay.open { display:flex; }
.modal-box {
  background:#0D1526; border:1px solid rgba(255,255,255,.1);
  border-radius:20px; padding:2rem; width:100%; max-width:380px;
  box-shadow:0 40px 80px rgba(0,0,0,.5);
  animation:modal-in .25s ease;
}
@keyframes modal-in { from { transform:scale(.94) translateY(10px); opacity:0; } to { transform:none; opacity:1; } }
.modal-title { font-family:'Syne',sans-serif; font-size:1.15rem; font-weight:900; color:#fff; margin-bottom:.375rem; }
.modal-sub { font-size:.8rem; color:#475569; margin-bottom:1.25rem; }
.modal-input {
  width:100%; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.12);
  color:#e2e8f0; border-radius:12px; padding:.75rem 1rem; font-size:.875rem; outline:none;
  transition:all .2s; margin-bottom:1rem; font-family:'DM Sans',sans-serif;
}
.modal-input:focus { border-color:rgba(255,60,172,.4); background:rgba(255,60,172,.04); }
.modal-input::placeholder { color:#334155; }
.modal-btns { display:flex; gap:.625rem; }
.modal-cancel {
  flex:1; padding:.7rem; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1);
  color:#94a3b8; border-radius:10px; cursor:pointer; font-size:.85rem; transition:all .2s;
}
.modal-cancel:hover { background:rgba(255,255,255,.08); }
.modal-confirm {
  flex:2; padding:.7rem; background:linear-gradient(135deg,#FF3CAC,#7B2FFF);
  border:none; color:#fff; border-radius:10px; cursor:pointer;
  font-size:.85rem; font-weight:700; transition:opacity .2s;
  font-family:'Syne',sans-serif;
}
.modal-confirm:hover { opacity:.88; }

/* ── Toast ── */
.fav-toast {
  position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999;
  background:#0D1526; border:1px solid rgba(255,60,172,.35);
  color:#e2e8f0; padding:.625rem 1.25rem; border-radius:12px;
  font-size:.82rem; font-weight:500; max-width:300px;
  box-shadow:0 8px 30px rgba(0,0,0,.5);
  transition:all .35s; opacity:0; transform:translateY(12px);
  pointer-events:none;
}

/* ── Responsive ── */
@media(max-width:768px) {
  .fav-hero { padding:2rem 1rem 0; }
  .fav-filters, .fav-section-head, .fav-grid { padding-left:1rem; padding-right:1rem; }
  .fav-grid { grid-template-columns:1fr; }
  .fav-hero h1 { font-size:2rem; }
}
@media(max-width:480px) {
  .fav-card { padding:1rem; }
  .fav-hero-actions { flex-direction:column; align-items:flex-start; }
  .filter-search { max-width:100%; width:100%; }
}
</style>

<div class="page-content">
<div class="fav-page">

<!-- ── HERO ── -->
<div class="fav-hero">
  <div class="fav-hero-left">
    <div class="fav-hero-eyebrow">❤️ &nbsp;Saved Collection</div>
    <h1>Your <em>Favorites</em></h1>
    <p class="fav-hero-meta">
      <strong><?= $totalCount ?></strong> tool<?= $totalCount !== 1 ? 's' : '' ?> across
      <strong><?= $folderCount ?></strong> folder<?= $folderCount !== 1 ? 's' : '' ?>
    </p>

    <?php if ($totalCount > 0): ?>
    <div class="fav-stats">
      <?php
      $typeDist = [];
      foreach ($allFavs as $f) $typeDist[$f['model_type']] = ($typeDist[$f['model_type']] ?? 0) + 1;
      arsort($typeDist);
      foreach (array_slice($typeDist, 0, 3, true) as $tp => $cnt):
        $tc = $typeColors[$tp] ?? '#64748b';
      ?>
      <div class="fav-stat">
        <span class="fav-stat-icon"><?= $typeIcons[$tp] ?? '📌' ?></span>
        <span class="fav-stat-val" style="color:<?= $tc ?>;"><?= $cnt ?></span>
        <span class="fav-stat-lbl"><?= $tp ?></span>
      </div>
      <?php endforeach; ?>
      <?php if (count($typeDist) > 3): ?>
      <div class="fav-stat">
        <span class="fav-stat-icon">✦</span>
        <span class="fav-stat-val"><?= count($typeDist) - 3 ?>+</span>
        <span class="fav-stat-lbl">more types</span>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="fav-hero-actions">
    <?php if ($totalCount > 0): ?>
    <button class="btn-new-folder" onclick="openModal()">
      <span>📁</span> New Folder
    </button>
    <?php endif; ?>
    <a href="<?= SITE_URL ?>/tools" class="btn-browse">
      <span>🛠</span> Browse Tools
    </a>
  </div>
</div>

<div class="fav-divider"></div>

<?php if (empty($allFavs)): ?>
<!-- ── EMPTY STATE ── -->
<div class="fav-empty">
  <div class="fav-empty-ring">🔖</div>
  <h2>Nothing saved yet</h2>
  <p>Discover AI tools and click the ❤️ button to bookmark them here for quick access.</p>
  <a href="<?= SITE_URL ?>/tools" class="btn-start">
    🛠 &nbsp;Browse AI Tools →
  </a>
</div>

<?php else: ?>

<!-- ── FILTER BAR ── -->
<div class="fav-filters">
  <button class="filter-pill active" id="pill-all" onclick="filterFolder('all',this)">
    🔖 All <span class="pill-count"><?= $totalCount ?></span>
  </button>
  <?php foreach ($folders as $fn => $items): ?>
  <button class="filter-pill" onclick="filterFolder('<?= e(addslashes($fn)) ?>',this)">
    📁 <?= e($fn) ?> <span class="pill-count"><?= count($items) ?></span>
  </button>
  <?php endforeach; ?>
  <input type="text" class="filter-search" placeholder="🔍 Search saved tools…" oninput="searchFavs(this.value)" id="favSearch">
</div>

<!-- ── FOLDER SECTIONS ── -->
<?php foreach ($folders as $folderName => $items): ?>
<div class="fav-section" data-folder="<?= e($folderName) ?>">
  <div class="fav-section-head">
    <div class="fav-section-title">
      <div class="fav-section-icon">📁</div>
      <span class="fav-section-name"><?= e($folderName) ?></span>
      <span class="fav-section-count"><?= count($items) ?></span>
    </div>
  </div>

  <div class="fav-grid">
    <?php foreach ($items as $fav):
      $tc  = $typeColors[$fav['model_type']] ?? '#64748b';
      $pc  = $priceColors[$fav['pricing']] ?? '#64748b';
      $pi  = $priceIcons[$fav['pricing']] ?? '·';
      $ic  = $initColors[abs(crc32($fav['name'])) % count($initColors)];
      $tags = array_slice(array_filter(array_map('trim', explode(',', $fav['tags'] ?? ''))), 0, 3);
    ?>
    <div class="fav-card" data-name="<?= e(strtolower($fav['name'])) ?> <?= e(strtolower($fav['model_type'])) ?>">

      <!-- Top -->
      <div class="fav-card-top">
        <div class="fav-logo-wrap">
          <?php if (!empty($fav['logo_url'])): ?>
          <img src="<?= e($fav['logo_url']) ?>" alt="<?= e($fav['name']) ?>" class="fav-logo"
               onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
          <div class="fav-logo-init" style="display:none;background:<?= $ic ?>18;border-color:<?= $ic ?>33;color:<?= $ic ?>;">
            <?= strtoupper(substr($fav['name'],0,2)) ?>
          </div>
          <?php else: ?>
          <div class="fav-logo-init" style="background:<?= $ic ?>18;border-color:<?= $ic ?>33;color:<?= $ic ?>;">
            <?= strtoupper(substr($fav['name'],0,2)) ?>
          </div>
          <?php endif; ?>
          <?php if ($fav['is_trending']): ?>
          <div class="fav-trend-dot" title="Trending"></div>
          <?php endif; ?>
        </div>

        <div class="fav-card-info">
          <div class="fav-card-name" title="<?= e($fav['name']) ?>"><?= e($fav['name']) ?></div>
          <div class="fav-card-cat"><?= e($fav['category_name'] ?? $fav['model_type']) ?></div>
        </div>

        <div class="fav-card-price" style="background:<?= $pc ?>10;border-color:<?= $pc ?>30;color:<?= $pc ?>;">
          <?= $pi ?> <?= e($fav['pricing']) ?>
        </div>
      </div>

      <!-- Description -->
      <?php if (!empty($fav['short_description'])): ?>
      <p class="fav-card-desc"><?= e($fav['short_description']) ?></p>
      <?php endif; ?>

      <!-- Tags -->
      <?php if (!empty($tags)): ?>
      <div class="fav-card-tags">
        <span class="fav-tag" style="background:<?= $tc ?>0d;border-color:<?= $tc ?>22;color:<?= $tc ?>;">
          <?= $typeIcons[$fav['model_type']] ?? '' ?> <?= e($fav['model_type']) ?>
        </span>
        <?php foreach (array_slice($tags, 0, 2) as $tag): ?>
        <span class="fav-tag"><?= e(ltrim($tag,'#')) ?></span>
        <?php endforeach; ?>
        <?php if ($fav['rating_avg'] > 0): ?>
        <div class="fav-rating" style="margin-left:auto;">
          <div class="fav-stars">
            <?php for ($s=1;$s<=5;$s++): ?>
            <span class="fav-star" style="color:<?= $s<=round($fav['rating_avg'])?'#FF9F1C':'#1e293b' ?>;">★</span>
            <?php endfor; ?>
          </div>
          <span class="fav-rating-val"><?= number_format($fav['rating_avg'],1) ?></span>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Footer -->
      <div class="fav-card-footer">
        <a href="<?= SITE_URL ?>/tool/<?= e($fav['slug']) ?>" class="fav-btn-view">
          View Details ↗
        </a>
        <div class="fav-card-actions">
          <!-- Move to folder -->
          <div style="position:relative;">
            <button class="fav-btn-icon" title="Move folder" onclick="toggleMenu(this,<?= $fav['tool_id'] ?>)">📁</button>
            <div class="fav-folder-menu" id="fm-<?= $fav['tool_id'] ?>">
              <?php foreach (array_keys($folders) as $fn): ?>
              <button class="fav-folder-item <?= $fn===$folderName?'active':'' ?>"
                      onclick="moveFav(<?= $fav['tool_id'] ?>,'<?= e(addslashes($fn)) ?>')">
                <?= $fn===$folderName ? '✓ ' : '' ?><?= e($fn) ?>
              </button>
              <?php endforeach; ?>
              <button class="fav-folder-item" style="color:#00E5FF;"
                      onclick="openModal(<?= $fav['tool_id'] ?>)">+ New folder</button>
            </div>
          </div>
          <!-- Visit -->
          <?php if (!empty($fav['website_url'])): ?>
          <a href="<?= e($fav['website_url']) ?>" target="_blank" rel="noopener" class="fav-btn-icon visit" title="Visit website">↗</a>
          <?php endif; ?>
          <!-- Remove -->
          <a href="<?= SITE_URL ?>/fav?id=<?= $fav['tool_id'] ?>&back=<?= urlencode(SITE_URL.'/favorites') ?>"
             class="fav-btn-icon del" title="Remove"
             onclick="return confirm('Remove <?= e(addslashes($fav['name'])) ?> from favorites?')">✕</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>

<!-- No results state (shown by JS search) -->
<div id="noResults" style="display:none;text-align:center;padding:3rem;color:#334155;font-size:.9rem;">
  No saved tools match your search.
</div>

<?php endif; ?>

</div><!-- fav-page -->
</div><!-- page-content -->

<!-- ── NEW FOLDER MODAL ── -->
<div class="modal-overlay" id="folderModal" onclick="if(event.target===this)closeModal()">
  <div class="modal-box">
    <div class="modal-title">📁 Create Folder</div>
    <div class="modal-sub">Organise your saved tools into collections.</div>
    <input type="hidden" id="modalToolId" value="">
    <input type="text" class="modal-input" id="modalFolderName"
           placeholder="e.g. Work, Creative, Research…" maxlength="50">
    <div class="modal-btns">
      <button class="modal-cancel" onclick="closeModal()">Cancel</button>
      <button class="modal-confirm" onclick="createFolder()">Create →</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="fav-toast" id="favToast"></div>

<script>
var SITE_URL = '<?= SITE_URL ?>';

/* ── Filter by folder ── */
function filterFolder(name, btn) {
  document.querySelectorAll('.filter-pill').forEach(function(p){ p.classList.remove('active'); });
  btn.classList.add('active');
  document.querySelectorAll('.fav-section').forEach(function(sec) {
    sec.style.display = (name === 'all' || sec.dataset.folder === name) ? '' : 'none';
  });
  document.getElementById('favSearch').value = '';
}

/* ── Search ── */
function searchFavs(q) {
  q = q.toLowerCase().trim();
  var any = false;
  document.querySelectorAll('.fav-card').forEach(function(card) {
    var match = !q || card.dataset.name.includes(q);
    card.style.display = match ? '' : 'none';
    if (match) any = true;
  });
  document.getElementById('noResults').style.display = any || !q ? 'none' : 'block';
  // Show all sections when searching
  if (q) {
    document.querySelectorAll('.fav-section').forEach(function(s){ s.style.display = ''; });
    document.querySelectorAll('.filter-pill').forEach(function(p){ p.classList.remove('active'); });
    document.getElementById('pill-all').classList.add('active');
  }
}

/* ── Folder menu ── */
function toggleMenu(btn, toolId) {
  var menu = document.getElementById('fm-' + toolId);
  var wasOpen = menu.classList.contains('open');
  document.querySelectorAll('.fav-folder-menu').forEach(function(m){ m.classList.remove('open'); });
  if (!wasOpen) menu.classList.add('open');
}
document.addEventListener('click', function(e) {
  if (!e.target.closest('.fav-btn-icon') && !e.target.closest('.fav-folder-menu'))
    document.querySelectorAll('.fav-folder-menu').forEach(function(m){ m.classList.remove('open'); });
});

/* ── Move to folder ── */
function moveFav(toolId, folder) {
  document.querySelectorAll('.fav-folder-menu').forEach(function(m){ m.classList.remove('open'); });
  fetch(SITE_URL + '/fav', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body:JSON.stringify({action:'move', tool_id:toolId, folder:folder})
  }).then(function(r){ return r.json(); }).then(function(d) {
    if (d.status === 'moved') { toast('📁 Moved to ' + folder); setTimeout(function(){ location.reload(); }, 700); }
  });
}

/* ── Modal ── */
function openModal(toolId) {
  document.getElementById('modalToolId').value = toolId || '';
  document.getElementById('folderModal').classList.add('open');
  setTimeout(function(){ document.getElementById('modalFolderName').focus(); }, 100);
}
function closeModal() {
  document.getElementById('folderModal').classList.remove('open');
  document.getElementById('modalFolderName').value = '';
  document.getElementById('modalToolId').value = '';
}
function createFolder() {
  var name   = document.getElementById('modalFolderName').value.trim();
  var toolId = document.getElementById('modalToolId').value;
  if (!name) { document.getElementById('modalFolderName').focus(); return; }
  closeModal();
  if (toolId) { moveFav(toolId, name); }
  else { toast('📁 Folder "' + name + '" ready — save a tool into it!', '#00E5FF'); }
}
document.getElementById('modalFolderName').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') createFolder();
  if (e.key === 'Escape') closeModal();
});

/* ── Toast ── */
function toast(msg, color) {
  var t = document.getElementById('favToast');
  t.textContent = msg;
  t.style.borderColor = color ? color + '55' : 'rgba(255,60,172,.35)';
  t.style.opacity = '1'; t.style.transform = 'translateY(0)';
  setTimeout(function() { t.style.opacity='0'; t.style.transform='translateY(12px)'; }, 2800);
}
</script>

<?php include 'includes/footer.php'; ?>
