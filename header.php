<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$categories  = getCategories();
$flash       = getFlash();
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? SITE_NAME) ?> — <?= e(SITE_TAGLINE) ?></title>
    <meta name="description" content="<?= e($pageDesc ?? SITE_DESCRIPTION) ?>">
    <meta name="robots" content="index, follow">
    <meta property="og:title"       content="<?= e($pageTitle ?? SITE_NAME) ?>">
    <meta property="og:description" content="<?= e($pageDesc ?? SITE_DESCRIPTION) ?>">
    <meta property="og:type"        content="website">
    <meta property="og:url"         content="<?= e(SITE_URL . '/' . $currentPage . '.php') ?>">
    <meta property="og:image"       content="<?= SITE_LOGO ?>">
    <meta name="twitter:card"       content="summary">
    <meta name="twitter:image"      content="<?= SITE_LOGO ?>">
    <link rel="icon" type="image/png" href="<?= SITE_LOGO ?>">
    <link rel="canonical"           href="<?= e(SITE_URL . '/' . $currentPage . '.php') ?>">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Space Grotesk + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-primary:    #050B18;
            --bg-secondary:  #0D1526;
            --bg-card:       #0F1A2E;
            --border:        #1A2540;
            --border-glow:   #00E5FF30;
            --cyan:          #00E5FF;
            --purple:        #7B2FFF;
            --pink:          #FF3CAC;
            --green:         #00FF94;
            --orange:        #FF9F1C;
            --text-primary:  #E2E8F0;
            --text-muted:    #64748B;
            --text-dim:      #334155;
        }

        * { box-sizing: border-box; }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
        }

        /* ---- Noise grain overlay ---- */
        body::before {
            content: '';
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='200' height='200' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E");
            opacity: 0.4;
        }

        /* ---- Grid bg lines ---- */
        body::after {
            content: '';
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background-image:
                linear-gradient(var(--border) 1px, transparent 1px),
                linear-gradient(90deg, var(--border) 1px, transparent 1px);
            background-size: 40px 40px;
            opacity: 0.3;
        }

        .page-content { position: relative; z-index: 1; }

        h1, h2, h3, h4, h5 { font-family: 'Syne', sans-serif; }
        .mono { font-family: 'JetBrains Mono', monospace; }

        /* ---- Navbar ---- */
        .navbar {
            background: rgba(5, 11, 24, 0.85);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 100;
        }
        .nav-logo {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 1.25rem;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            -webkit-background-clip: text; background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .nav-link {
            color: var(--text-muted);
            padding: 0.5rem 0.875rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        .nav-link:hover, .nav-link.active {
            color: var(--cyan);
            background: rgba(0, 229, 255, 0.08);
        }

        /* ---- Cards ---- */
        .tool-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.25rem;
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
        }
        .tool-card::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, var(--cyan)08, transparent);
            opacity: 0; transition: opacity 0.3s;
            pointer-events: none;
        }
        .tool-card:hover {
            border-color: var(--cyan)60;
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 229, 255, 0.1);
        }
        .tool-card:hover::before { opacity: 1; }

        .tool-logo {
            width: 48px; height: 48px;
            border-radius: 10px; object-fit: contain;
        }
        .tool-logo-placeholder {
            width: 48px; height: 48px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 0.875rem;
        }

        /* ---- Badges ---- */
        .badge-free     { background: #00FF9415; color: var(--green);  border: 1px solid #00FF9430; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-family: 'JetBrains Mono',monospace; font-weight: 700; }
        .badge-freemium { background: #00E5FF15; color: var(--cyan);   border: 1px solid #00E5FF30; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-family: 'JetBrains Mono',monospace; font-weight: 700; }
        .badge-paid     { background: #FF3CAC15; color: var(--pink);   border: 1px solid #FF3CAC30; padding: 2px 8px; border-radius: 4px; font-size: 0.7rem; font-family: 'JetBrains Mono',monospace; font-weight: 700; }

        /* ---- Tag pills ---- */
        .tag-pill {
            background: #1A2540; color: var(--text-muted);
            padding: 2px 8px; border-radius: 4px;
            font-size: 0.7rem; font-family: 'JetBrains Mono', monospace;
            transition: all 0.2s;
        }
        .tag-pill:hover { background: #00E5FF20; color: var(--cyan); }

        /* ---- Buttons ---- */
        .btn-primary {
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            color: #fff; padding: 0.6rem 1.25rem;
            border-radius: 8px; font-weight: 600;
            font-size: 0.875rem; transition: all 0.2s;
            border: none; cursor: pointer;
        }
        .btn-primary:hover {
            opacity: 0.9; transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0, 229, 255, 0.3);
        }
        .btn-outline {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text-muted);
            padding: 0.6rem 1.25rem; border-radius: 8px;
            font-weight: 600; font-size: 0.875rem;
            transition: all 0.2s; cursor: pointer;
        }
        .btn-outline:hover {
            border-color: var(--cyan);
            color: var(--cyan);
            background: rgba(0, 229, 255, 0.05);
        }
        .btn-cyan {
            background: rgba(0, 229, 255, 0.12);
            border: 1px solid rgba(0, 229, 255, 0.3);
            color: var(--cyan);
            padding: 0.5rem 1rem; border-radius: 6px;
            font-weight: 600; font-size: 0.8rem;
            transition: all 0.2s; cursor: pointer;
        }
        .btn-cyan:hover { background: rgba(0, 229, 255, 0.22); }

        /* ---- Input ---- */
        .input-dark {
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            color: var(--text-primary);
            border-radius: 8px; padding: 0.6rem 1rem;
            transition: border-color 0.2s;
            font-size: 0.9rem; width: 100%;
        }
        .input-dark:focus {
            outline: none;
            border-color: var(--cyan);
            box-shadow: 0 0 0 3px rgba(0, 229, 255, 0.1);
        }
        .input-dark::placeholder { color: var(--text-muted); }

        /* ---- Section title ---- */
        .section-title {
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 1.5rem;
            color: var(--text-primary);
        }
        .section-title span {
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            -webkit-background-clip: text; background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ---- Score bar ---- */
        .score-bar-track {
            background: var(--bg-secondary);
            border-radius: 4px; height: 6px; overflow: hidden;
        }
        .score-bar-fill {
            height: 100%; border-radius: 4px;
            background: linear-gradient(90deg, var(--cyan), var(--purple));
            transition: width 0.8s ease;
        }

        /* ---- Glow text ---- */
        .glow-cyan { text-shadow: 0 0 20px rgba(0, 229, 255, 0.5); color: var(--cyan); }
        .glow-purple { text-shadow: 0 0 20px rgba(123, 47, 255, 0.5); color: var(--purple); }

        /* ---- Flash messages ---- */
        .flash-success { background: #00FF9415; border: 1px solid #00FF9440; color: var(--green); }
        .flash-error   { background: #FF3CAC15; border: 1px solid #FF3CAC40; color: var(--pink); }
        .flash-info    { background: #00E5FF15; border: 1px solid #00E5FF40; color: var(--cyan); }

        /* ---- Scrollbar ---- */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-primary); }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--cyan)50; }

        /* ---- Mobile nav toggle ---- */
        #mobile-menu { display: none; }
        #mobile-menu.open { display: block; }

        /* ---- Animations ---- */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-in-up { animation: fadeInUp 0.5s ease both; }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 0 10px rgba(0, 229, 255, 0.2); }
            50%       { box-shadow: 0 0 25px rgba(0, 229, 255, 0.5); }
        }
        .pulse-glow { animation: pulse-glow 2s ease-in-out infinite; }
    </style>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'bg-primary': '#050B18', 'bg-secondary': '#0D1526', 'bg-card': '#0F1A2E',
                        'cyan': '#00E5FF', 'purple': '#7B2FFF', 'pink': '#FF3CAC',
                        'green': '#00FF94', 'orange': '#FF9F1C', 'dim': '#334155', 'muted': '#64748B'
                    }
                }
            }
        }
    </script>
</head>
<body>

<!-- ============================================================ NAVBAR -->
<nav class="navbar">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <!-- Logo -->
            <a href="<?= SITE_URL ?>/index.php" class="flex items-center gap-2">
                <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>"
                     style="width:36px;height:36px;object-fit:contain;"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="w-8 h-8 rounded-lg items-center justify-center text-sm"
                     style="display:none;background:linear-gradient(135deg,#00E5FF,#7B2FFF);">A</div>
                <span class="nav-logo"><?= SITE_NAME ?></span>
            </a>

            <!-- Desktop Nav -->
            <div class="hidden md:flex items-center gap-1">
                <a href="<?= SITE_URL ?>/index.php"   class="nav-link <?= $currentPage==='index' ? 'active' : '' ?>">Home</a>
                <a href="<?= SITE_URL ?>/tools.php"   class="nav-link <?= $currentPage==='tools' ? 'active' : '' ?>">Tools</a>
                <a href="<?= SITE_URL ?>/compare.php" class="nav-link <?= $currentPage==='compare' ? 'active' : '' ?>">Compare</a>
                <a href="<?= SITE_URL ?>/benchmarks.php" class="nav-link <?= $currentPage==='benchmarks' ? 'active' : '' ?>">📊 Benchmarks</a>
                <a href="<?= SITE_URL ?>/chat.php"    class="nav-link <?= $currentPage==='chat' ? 'active' : '' ?>">AI Chat</a>
                <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="<?= SITE_URL ?>/favorites.php" class="nav-link <?= $currentPage==='favorites' ? 'active' : '' ?>" style="<?= $currentPage==='favorites' ? '' : 'color:#FF3CAC;' ?>">❤️ Saved</a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/giveaway.php" class="nav-link <?= $currentPage==='giveaway' ? 'active' : '' ?>" style="color:#FF9F1C">🎁 Giveaway</a>
                <a href="<?= SITE_URL ?>/deals.php" class="nav-link <?= $currentPage==='deals' ? 'active' : '' ?>" style="color:#00FF94">🏷️ Deals</a>
                <a href="<?= SITE_URL ?>/advertise.php" class="nav-link <?= $currentPage==='advertise' ? 'active' : '' ?>" style="color:#A78BFA">💼 Advertise</a>
            </div>

            <!-- CTA / User -->
            <div class="hidden md:flex items-center gap-3">
                <?php if (!empty($_SESSION['user_id'])): ?>
                <div style="display:flex;align-items:center;gap:.625rem;">
                    <a href="<?= SITE_URL ?>/chat.php" class="btn-primary text-sm">AI Chat →</a>
                    <div style="position:relative;">
                        <button onclick="document.getElementById('userDropdown').classList.toggle('open')"
                                style="width:34px;height:34px;border-radius:50%;background:rgba(0,229,255,.12);border:2px solid rgba(0,229,255,.3);display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:800;color:#00E5FF;cursor:pointer;">
                            <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)) ?>
                        </button>
                        <div id="userDropdown" style="display:none;position:absolute;top:calc(100% + .5rem);right:0;background:#0D1526;border:1px solid rgba(255,255,255,.1);border-radius:12px;padding:.5rem;min-width:180px;z-index:200;box-shadow:0 20px 40px rgba(0,0,0,.5);">
                            <div style="padding:.5rem .875rem .75rem;border-bottom:1px solid rgba(255,255,255,.07);margin-bottom:.375rem;">
                                <div style="font-size:.82rem;font-weight:700;color:#e2e8f0;"><?= e($_SESSION['user_name'] ?? '') ?></div>
                                <div style="font-size:.7rem;color:#475569;"><?= e($_SESSION['user_email'] ?? '') ?></div>
                            </div>
                            <a href="<?= SITE_URL ?>/chat.php" style="display:block;padding:.45rem .875rem;font-size:.82rem;color:#94a3b8;text-decoration:none;border-radius:8px;" onmouseover="this.style.background='rgba(0,229,255,.08)';this.style.color='#00E5FF'" onmouseout="this.style.background='transparent';this.style.color='#94a3b8'">💬 AI Chat</a>
                            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                            <a href="<?= SITE_URL ?>/admin/" style="display:block;padding:.45rem .875rem;font-size:.82rem;color:#94a3b8;text-decoration:none;border-radius:8px;" onmouseover="this.style.background='rgba(0,229,255,.08)';this.style.color='#00E5FF'" onmouseout="this.style.background='transparent';this.style.color='#94a3b8'">⚙️ Admin</a>
                            <?php endif; ?>
                            <div style="border-top:1px solid rgba(255,255,255,.07);margin:.375rem 0 .25rem;"></div>
                            <a href="<?= SITE_URL ?>/logout.php" style="display:block;padding:.45rem .875rem;font-size:.82rem;color:#FF3CAC;text-decoration:none;border-radius:8px;" onmouseover="this.style.background='rgba(255,60,172,.08)'" onmouseout="this.style.background='transparent'">🚪 Sign Out</a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?= SITE_URL ?>/login.php" style="font-size:.82rem;color:#64748b;text-decoration:none;font-weight:600;" onmouseover="this.style.color='#e2e8f0'" onmouseout="this.style.color='#64748b'">Sign in</a>
                <a href="<?= SITE_URL ?>/signup.php" class="btn-primary text-sm">Get Started →</a>
                <?php endif; ?>
            </div>

            <!-- Mobile menu button -->
            <button onclick="document.getElementById('mobile-menu').classList.toggle('open')"
                    class="md:hidden text-muted p-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="pb-4 space-y-1">
            <a href="<?= SITE_URL ?>/index.php"    class="block nav-link <?= $currentPage==='index' ? 'active' : '' ?>">Home</a>
            <a href="<?= SITE_URL ?>/tools.php"    class="block nav-link <?= $currentPage==='tools' ? 'active' : '' ?>">Tools</a>
            <a href="<?= SITE_URL ?>/compare.php"  class="block nav-link <?= $currentPage==='compare' ? 'active' : '' ?>">Compare</a>
            <a href="<?= SITE_URL ?>/benchmarks.php" class="block nav-link <?= $currentPage==='benchmarks' ? 'active' : '' ?>">📊 Benchmarks</a>
            <a href="<?= SITE_URL ?>/chat.php"     class="block nav-link <?= $currentPage==='chat' ? 'active' : '' ?>">AI Chat</a>
            <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="<?= SITE_URL ?>/favorites.php" class="block nav-link <?= $currentPage==='favorites' ? 'active' : '' ?>" style="<?= $currentPage==='favorites' ? '' : 'color:#FF3CAC;' ?>">❤️ Saved</a>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/giveaway.php" class="block nav-link <?= $currentPage==='giveaway' ? 'active' : '' ?>" style="color:#FF9F1C">🎁 Giveaway</a>
            <a href="<?= SITE_URL ?>/deals.php" class="block nav-link <?= $currentPage==='deals' ? 'active' : '' ?>" style="color:#00FF94">🏷️ Deals</a>
            <a href="<?= SITE_URL ?>/advertise.php" class="block nav-link <?= $currentPage==='advertise' ? 'active' : '' ?>" style="color:#A78BFA">💼 Advertise</a>
        </div>
    </div>
</nav>
<!-- end navbar -->

<?php renderAdStyles(); ?>
<?php renderAds('header'); ?>

<?php if ($flash): ?>
<div class="max-w-7xl mx-auto px-4 mt-4 page-content">
    <div class="flash-<?= $flash['type'] ?> rounded-lg px-4 py-3 text-sm"><?= e($flash['msg']) ?></div>
</div>
<?php endif; ?>

<div class="page-content">
