<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'AiZy FAQ — Frequently Asked Questions about AI Tools';
$pageDesc  = 'Find answers to common questions about AiZy, AI tool submissions, model comparisons, and how to find the best AI tools for your needs.';
$canonicalUrl = SITE_URL . '/faq';

$pdo = db();
$totalTools = countTools();

require_once __DIR__ . '/includes/header.php';
?>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {"@type":"Question","name":"What is AiZy?","acceptedAnswer":{"@type":"Answer","text":"AiZy is a comprehensive AI tools directory that helps users discover, compare, and stay updated with the latest artificial intelligence products. We index over 1,000 tools across various categories."}},
    {"@type":"Question","name":"Is AiZy free to use?","acceptedAnswer":{"@type":"Answer","text":"Yes, AiZy is 100% free for users. You can browse all tools, use our AI model comparison tool, and enter giveaways without any cost."}},
    {"@type":"Question","name":"How do I submit my AI tool to AiZy?","acceptedAnswer":{"@type":"Answer","text":"Visit our Submit Tool page. Our editorial team reviews submissions within 48-72 hours."}},
    {"@type":"Question","name":"How often is the directory updated?","acceptedAnswer":{"@type":"Answer","text":"Our team and community add new AI tools daily and regularly update existing listings."}},
    {"@type":"Question","name":"What are AI model benchmarks?","acceptedAnswer":{"@type":"Answer","text":"Benchmarks are standardized tests used to evaluate the performance, speed, and accuracy of AI models. AiZy provides live benchmark data to help you choose the best model."}}
  ]
}
</script>

<style>
/* ═══════════════════════════════════════════════════
   FAQ PAGE — Advanced Enterprise Edition
   ═══════════════════════════════════════════════════ */

/* ── Variables ── */
:root {
  --faq-bg:     #050B18;
  --faq-card:   #0D1526;
  --faq-card2:  #0A1020;
  --faq-border: rgba(255,255,255,.07);
  --faq-cyan:   #00E5FF;
  --faq-purple: #7B2FFF;
  --faq-pink:   #FF3CAC;
  --faq-green:  #00FF94;
  --faq-orange: #FF9F1C;
  --faq-muted:  #475569;
}

.faq-page { background: var(--faq-bg); overflow-x: hidden; }

/* ── Ambient background ── */
.faq-ambience {
  position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden;
}
.faq-ambience-grid {
  position: absolute; inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,.022) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,.022) 1px, transparent 1px);
  background-size: 52px 52px;
}
.faq-orb {
  position: absolute; border-radius: 50%; filter: blur(100px); pointer-events: none;
}
.faq-orb-1 { width: 600px; height: 600px; background: rgba(0,229,255,.06);   top: -100px; left: -100px; animation: faqOrb1 18s ease-in-out infinite; }
.faq-orb-2 { width: 500px; height: 500px; background: rgba(123,47,255,.06);  bottom: 10%; right: -50px; animation: faqOrb2 22s ease-in-out infinite; }
.faq-orb-3 { width: 350px; height: 350px; background: rgba(255,60,172,.04);  top: 40%;   left: 55%;   animation: faqOrb3 16s ease-in-out infinite; }
@keyframes faqOrb1 { 0%,100%{transform:translate(0,0)}   50%{transform:translate(30px,40px)} }
@keyframes faqOrb2 { 0%,100%{transform:translate(0,0)}   50%{transform:translate(-25px,-30px)} }
@keyframes faqOrb3 { 0%,100%{transform:translate(-50%,-50%) scale(1)} 50%{transform:translate(-50%,-50%) scale(1.1)} }

/* ── Hero ── */
.faq-hero {
  position: relative; z-index: 1;
  padding: 5.5rem 1.5rem 4rem;
  text-align: center;
  border-bottom: 1px solid rgba(255,255,255,.05);
}
.faq-hero::after {
  content: '';
  position: absolute; inset: 0;
  background: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(0,229,255,.06) 0%, transparent 70%);
  pointer-events: none;
}
.faq-hero-inner { position: relative; z-index: 2; max-width: 720px; margin: 0 auto; }

.faq-eyebrow {
  display: inline-flex; align-items: center; gap: .5rem;
  background: rgba(0,229,255,.07); border: 1px solid rgba(0,229,255,.18);
  color: var(--faq-cyan); font-size: .68rem; font-weight: 800;
  letter-spacing: .12em; text-transform: uppercase;
  padding: .35rem 1rem; border-radius: 20px; margin-bottom: 1.5rem;
}
.faq-eyebrow-dot {
  width: 6px; height: 6px; border-radius: 50%; background: var(--faq-cyan);
  animation: eyebrowBlink 2s ease-in-out infinite;
}
@keyframes eyebrowBlink { 0%,100%{opacity:1} 50%{opacity:.2} }

.faq-hero h1 {
  font-family: 'Syne', sans-serif;
  font-size: clamp(2.25rem, 5vw, 3.5rem);
  font-weight: 900; line-height: 1.08;
  color: #fff; margin-bottom: 1.25rem; letter-spacing: -.035em;
}
.faq-hero h1 em {
  font-style: normal;
  background: linear-gradient(130deg, var(--faq-cyan) 0%, var(--faq-purple) 55%, var(--faq-pink) 100%);
  -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
}
.faq-hero-sub {
  color: var(--faq-muted); font-size: .975rem; line-height: 1.75;
  margin-bottom: 2.5rem; max-width: 520px; margin-left: auto; margin-right: auto;
}

/* Hero stats */
.faq-stats {
  display: flex; align-items: center; justify-content: center;
  gap: 2rem; margin-bottom: 2.5rem; flex-wrap: wrap;
}
.faq-stat { text-align: center; }
.faq-stat-val {
  font-family: 'JetBrains Mono', monospace;
  font-size: 1.5rem; font-weight: 800; color: #fff; display: block;
}
.faq-stat-lbl { font-size: .68rem; color: #334155; text-transform: uppercase; letter-spacing: .07em; }
.faq-stat-sep { width: 1px; height: 36px; background: rgba(255,255,255,.07); }

/* Search bar */
.faq-search-outer {
  position: relative; max-width: 560px; margin: 0 auto;
}
.faq-search-bar {
  display: flex; align-items: center;
  background: rgba(13,21,38,.9); border: 1px solid rgba(255,255,255,.09);
  border-radius: 16px; overflow: hidden;
  transition: border-color .25s, box-shadow .25s;
  backdrop-filter: blur(12px);
}
.faq-search-bar:focus-within {
  border-color: rgba(0,229,255,.4);
  box-shadow: 0 0 0 4px rgba(0,229,255,.07);
}
.faq-search-icon-wrap {
  padding: 0 1rem; color: #334155; flex-shrink: 0;
  display: flex; align-items: center;
}
.faq-search-icon-wrap svg { width: 18px; height: 18px; }
#faqSearch {
  flex: 1; background: transparent; border: none; color: #e2e8f0;
  font-size: .9rem; padding: .875rem 0; outline: none;
  font-family: 'DM Sans', sans-serif;
}
#faqSearch::placeholder { color: #1e293b; }
.faq-search-clear {
  padding: 0 1rem; color: #334155; cursor: pointer; font-size: 1.2rem;
  display: none; line-height: 1; background: none; border: none;
  transition: color .2s;
}
.faq-search-clear:hover { color: var(--faq-pink); }
.faq-search-hint {
  font-size: .7rem; color: #1e293b; margin-top: .625rem; text-align: center;
}
.faq-search-hint strong { color: #334155; }

/* ── Layout ── */
.faq-layout {
  position: relative; z-index: 1;
  display: grid; grid-template-columns: 220px 1fr;
  gap: 2rem; max-width: 1100px; margin: 3rem auto 0; padding: 0 1.5rem;
}
@media(max-width: 900px) { .faq-layout { grid-template-columns: 1fr; } }

/* ── Sidebar nav ── */
.faq-sidebar { position: sticky; top: 5rem; align-self: start; }
.faq-nav-label {
  font-size: .65rem; font-weight: 800; color: #334155;
  text-transform: uppercase; letter-spacing: .1em; margin-bottom: .75rem;
  padding: 0 .75rem;
}
.faq-nav-list { display: flex; flex-direction: column; gap: 2px; }
.faq-nav-item {
  display: flex; align-items: center; gap: .625rem;
  padding: .6rem .75rem; border-radius: 10px;
  font-size: .8rem; font-weight: 600; color: #475569;
  text-decoration: none; transition: all .2s; cursor: pointer;
  border: 1px solid transparent; background: none;
  width: 100%; text-align: left;
}
.faq-nav-item:hover { color: #94a3b8; background: rgba(255,255,255,.04); }
.faq-nav-item.active {
  color: var(--faq-cyan); background: rgba(0,229,255,.07);
  border-color: rgba(0,229,255,.18);
}
.faq-nav-item-icon { font-size: .875rem; }
.faq-nav-count {
  margin-left: auto; font-family: 'JetBrains Mono', monospace;
  font-size: .65rem; color: #1e293b; background: rgba(255,255,255,.05);
  padding: 1px 6px; border-radius: 20px;
}
.faq-nav-item.active .faq-nav-count { color: var(--faq-cyan); background: rgba(0,229,255,.1); }

/* Sidebar contact card */
.faq-contact-card {
  margin-top: 1.5rem;
  background: rgba(13,21,38,.6); border: 1px solid rgba(255,255,255,.07);
  border-radius: 16px; padding: 1.25rem;
}
.faq-contact-card h4 {
  font-family: 'Syne', sans-serif; font-size: .8rem; font-weight: 800;
  color: #e2e8f0; margin-bottom: .375rem;
}
.faq-contact-card p { font-size: .72rem; color: #475569; line-height: 1.6; margin-bottom: .875rem; }
.faq-contact-link {
  display: flex; align-items: center; gap: .375rem; justify-content: center;
  padding: .55rem; background: rgba(0,229,255,.07);
  border: 1px solid rgba(0,229,255,.2); border-radius: 10px;
  color: var(--faq-cyan); font-size: .75rem; font-weight: 700;
  text-decoration: none; transition: all .2s;
}
.faq-contact-link:hover { background: rgba(0,229,255,.14); }

/* ── FAQ sections ── */
.faq-content { padding-bottom: 5rem; }

.faq-section {
  margin-bottom: 2.5rem;
  animation: sectionFadeIn .4s ease both;
}
@keyframes sectionFadeIn { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:none} }

.faq-section-head {
  display: flex; align-items: center; gap: .875rem;
  margin-bottom: 1.25rem; padding-bottom: 1rem;
  border-bottom: 1px solid rgba(255,255,255,.05);
}
.faq-section-badge {
  width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center; font-size: 1rem;
  border: 1px solid;
}
.faq-section-meta { flex: 1; }
.faq-section-title {
  font-family: 'Syne', sans-serif; font-size: 1.1rem; font-weight: 800;
  color: #fff; margin: 0 0 2px;
}
.faq-section-desc { font-size: .72rem; color: #334155; }

/* ── FAQ items (details/summary) ── */
.faq-list { display: flex; flex-direction: column; gap: .625rem; }

.faq-item {
  background: var(--faq-card);
  border: 1px solid rgba(255,255,255,.07);
  border-radius: 14px; overflow: hidden;
  transition: border-color .2s;
}
.faq-item:hover { border-color: rgba(255,255,255,.12); }
.faq-item[open] { border-color: rgba(0,229,255,.25); }
.faq-item[open] .faq-q { color: var(--faq-cyan); }

.faq-q {
  padding: 1.125rem 1.375rem;
  font-size: .875rem; font-weight: 700; color: #e2e8f0;
  cursor: pointer; list-style: none;
  display: flex; justify-content: space-between; align-items: center;
  gap: 1rem; user-select: none;
}
.faq-q::-webkit-details-marker { display: none; }
.faq-q:hover { color: #fff; }

.faq-q-text { flex: 1; }

.faq-toggle {
  width: 24px; height: 24px; flex-shrink: 0;
  border-radius: 6px; display: flex; align-items: center; justify-content: center;
  background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08);
  font-size: .8rem; line-height: 1; color: #475569; transition: all .25s;
  font-family: monospace; font-weight: 700;
}
.faq-item[open] .faq-toggle {
  background: rgba(0,229,255,.1); border-color: rgba(0,229,255,.3);
  color: var(--faq-cyan); transform: rotate(45deg);
}

.faq-a {
  padding: 0 1.375rem 1.25rem;
  font-size: .85rem; color: #64748b; line-height: 1.8;
  border-top: 1px solid rgba(255,255,255,.04);
  padding-top: 1rem;
  animation: answerSlide .25s ease both;
}
@keyframes answerSlide { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:none} }
.faq-a a { color: var(--faq-cyan); text-decoration: none; font-weight: 600; }
.faq-a a:hover { text-decoration: underline; }
.faq-a strong { color: #94a3b8; }

/* Highlighted answer tag */
.faq-a-tag {
  display: inline-flex; align-items: center; gap: .375rem;
  font-size: .68rem; font-weight: 700; padding: 2px 8px;
  border-radius: 6px; margin-bottom: .875rem; border: 1px solid;
}

/* ── Search no results ── */
.faq-no-results {
  display: none; text-align: center;
  padding: 4rem 2rem; color: var(--faq-muted);
}
.faq-no-results-icon { font-size: 3rem; margin-bottom: 1rem; opacity: .5; }
.faq-no-results h3 { font-family: 'Syne', sans-serif; color: #e2e8f0; font-size: 1.1rem; margin-bottom: .5rem; }

/* ── Bottom CTA ── */
.faq-bottom { position: relative; z-index: 1; padding: 0 1.5rem 6rem; max-width: 1100px; margin: 0 auto; }

.faq-cta-grid {
  display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;
  border-top: 1px solid rgba(255,255,255,.06); padding-top: 3rem;
}
@media(max-width: 640px) { .faq-cta-grid { grid-template-columns: 1fr; } }

.faq-cta-card {
  border: 1px solid rgba(255,255,255,.07); border-radius: 20px; padding: 2rem;
  display: flex; flex-direction: column; gap: 1rem;
  position: relative; overflow: hidden; transition: border-color .2s;
}
.faq-cta-card::before {
  content: ''; position: absolute; inset: 0; opacity: 0; transition: opacity .3s;
  pointer-events: none;
}
.faq-cta-card:hover { border-color: rgba(0,229,255,.25); }
.faq-cta-card:hover::before { opacity: 1; }

.faq-cta-card-email::before { background: radial-gradient(ellipse at 0% 0%, rgba(0,229,255,.06), transparent 60%); }
.faq-cta-card-ai::before    { background: radial-gradient(ellipse at 100% 0%, rgba(123,47,255,.06), transparent 60%); }

.faq-cta-icon {
  width: 52px; height: 52px; border-radius: 14px; border: 1px solid;
  display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
}
.faq-cta-title {
  font-family: 'Syne', sans-serif; font-size: 1.15rem; font-weight: 900;
  color: #fff; margin-bottom: .375rem;
}
.faq-cta-desc { font-size: .82rem; color: #475569; line-height: 1.65; flex: 1; }
.faq-cta-btn {
  display: inline-flex; align-items: center; gap: .5rem;
  padding: .75rem 1.375rem; border-radius: 12px; font-size: .82rem;
  font-weight: 700; text-decoration: none; border: none; cursor: pointer;
  transition: all .2s; width: fit-content;
}
.faq-cta-btn-primary {
  background: linear-gradient(135deg, var(--faq-cyan), var(--faq-purple));
  color: #fff;
}
.faq-cta-btn-primary:hover { opacity: .88; transform: translateY(-1px); }
.faq-cta-btn-ghost {
  background: rgba(123,47,255,.08); border: 1px solid rgba(123,47,255,.25);
  color: #A78BFA;
}
.faq-cta-btn-ghost:hover { background: rgba(123,47,255,.15); }

@media(max-width: 900px) {
  .faq-sidebar { display: none; }
  .faq-layout { padding: 0 1rem; }
  .faq-bottom { padding: 0 1rem 4rem; }
}
</style>

<div class="faq-page">
<div class="faq-ambience">
  <div class="faq-ambience-grid"></div>
  <div class="faq-orb faq-orb-1"></div>
  <div class="faq-orb faq-orb-2"></div>
  <div class="faq-orb faq-orb-3"></div>
</div>

<!-- ═════════ HERO ═════════════════════════════════════ -->
<div class="faq-hero">
  <div class="faq-hero-inner">
    <div class="faq-eyebrow"><div class="faq-eyebrow-dot"></div>Help Center & FAQ</div>
    <h1>Have a Question?<br><em>We've Got Answers.</em></h1>
    <p class="faq-hero-sub">Everything you need to know about AiZy, AI tool submissions, model comparisons, and how to get the most from our platform.</p>

    <!-- Stats row -->
    <div class="faq-stats">
      <div class="faq-stat">
        <span class="faq-stat-val"><?= number_format($totalTools) ?>+</span>
        <span class="faq-stat-lbl">AI Tools</span>
      </div>
      <div class="faq-stat-sep"></div>
      <div class="faq-stat">
        <span class="faq-stat-val">6</span>
        <span class="faq-stat-lbl">Categories</span>
      </div>
      <div class="faq-stat-sep"></div>
      <div class="faq-stat">
        <span class="faq-stat-val">17</span>
        <span class="faq-stat-lbl">FAQ Articles</span>
      </div>
      <div class="faq-stat-sep"></div>
      <div class="faq-stat">
        <span class="faq-stat-val">48h</span>
        <span class="faq-stat-lbl">Support Response</span>
      </div>
    </div>

    <!-- Search -->
    <div class="faq-search-outer">
      <div class="faq-search-bar">
        <div class="faq-search-icon-wrap">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
        <input type="text" id="faqSearch" placeholder="Search questions — e.g. 'submit tool', 'pricing', 'giveaway'…">
        <button class="faq-search-clear" id="searchClear" onclick="clearSearch()">+</button>
      </div>
      <div class="faq-search-hint" id="searchHint">Press <strong>↵</strong> to jump to first result</div>
    </div>
  </div>
</div>

<!-- ═════════ LAYOUT ═══════════════════════════════════ -->
<div class="faq-layout">

  <!-- ── Sidebar ── -->
  <aside class="faq-sidebar">
    <div class="faq-nav-label">Jump to section</div>
    <nav class="faq-nav-list" id="faqNav">
      <button class="faq-nav-item active" onclick="scrollToSection('general',this)">
        <span class="faq-nav-item-icon">🌟</span> General
        <span class="faq-nav-count">3</span>
      </button>
      <button class="faq-nav-item" onclick="scrollToSection('tools',this)">
        <span class="faq-nav-item-icon">🛠️</span> Tools & Compare
        <span class="faq-nav-count">3</span>
      </button>
      <button class="faq-nav-item" onclick="scrollToSection('submissions',this)">
        <span class="faq-nav-item-icon">🚀</span> Submissions
        <span class="faq-nav-count">3</span>
      </button>
      <button class="faq-nav-item" onclick="scrollToSection('features',this)">
        <span class="faq-nav-item-icon">✨</span> Features
        <span class="faq-nav-count">4</span>
      </button>
      <button class="faq-nav-item" onclick="scrollToSection('security',this)">
        <span class="faq-nav-item-icon">🛡️</span> Privacy & Security
        <span class="faq-nav-count">2</span>
      </button>
      <button class="faq-nav-item" onclick="scrollToSection('billing',this)">
        <span class="faq-nav-item-icon">💳</span> Pricing & Billing
        <span class="faq-nav-count">2</span>
      </button>
    </nav>

    <div class="faq-contact-card">
      <h4>Can't find an answer?</h4>
      <p>Our support team responds within 48 hours, Monday–Friday.</p>
      <a href="mailto:noreply@aizy.digital" class="faq-contact-link">
        📧 Email Support
      </a>
    </div>
  </aside>

  <!-- ── FAQ Content ── -->
  <main class="faq-content" id="faqContent">

    <!-- No results -->
    <div class="faq-no-results" id="noResults">
      <div class="faq-no-results-icon">🔍</div>
      <h3>No results found</h3>
      <p>Try different keywords or <button onclick="clearSearch()" style="background:none;border:none;color:var(--faq-cyan);cursor:pointer;font-weight:600;">clear the search</button></p>
    </div>

    <!-- ── General ── -->
    <section class="faq-section" id="general" data-section="general">
      <div class="faq-section-head">
        <div class="faq-section-badge" style="background:rgba(0,229,255,.07);border-color:rgba(0,229,255,.2);">🌟</div>
        <div class="faq-section-meta">
          <div class="faq-section-title">General Questions</div>
          <div class="faq-section-desc">The basics about AiZy and how it works</div>
        </div>
      </div>
      <div class="faq-list">

        <details class="faq-item" open>
          <summary class="faq-q"><span class="faq-q-text">What is AiZy and how does it work?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            <div class="faq-a-tag" style="background:rgba(0,229,255,.07);border-color:rgba(0,229,255,.2);color:var(--faq-cyan);">🌟 Most Asked</div>
            AiZy is the #1 AI tools directory designed to simplify the discovery of artificial intelligence software. We aggregate, categorize, and review thousands of tools so you can find the perfect one for your workflow in seconds.<br><br>
            Think of us as the <strong>Google for AI tools</strong> — instead of sifting through marketing pages, you get structured data, real benchmarks, side-by-side comparisons, and user reviews in one place.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">Is AiZy really free to use?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Absolutely. Browsing, comparing models, and accessing our deals are all <strong>100% free</strong>. We're supported by affiliate partnerships — we may earn a commission if you purchase a tool through our links, at no extra cost to you.<br><br>
            Creating a free account unlocks additional features like saving favorites, joining giveaways, and accessing our AI Chat.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">Do I need an account to use AiZy?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            No account is required to browse tools or compare models. However, a free account lets you:<br><br>
            <strong>• Save favorites</strong> — bookmark tools for quick access<br>
            <strong>• Enter giveaways</strong> — win premium AI tool subscriptions<br>
            <strong>• AI Chat</strong> — get personalized tool recommendations<br>
            <strong>• Newsletter</strong> — weekly curated AI updates straight to your inbox
          </div>
        </details>

      </div>
    </section>

    <!-- ── Tools & Compare ── -->
    <section class="faq-section" id="tools" data-section="tools">
      <div class="faq-section-head">
        <div class="faq-section-badge" style="background:rgba(255,159,28,.07);border-color:rgba(255,159,28,.2);">🛠️</div>
        <div class="faq-section-meta">
          <div class="faq-section-title">Tools & Comparison</div>
          <div class="faq-section-desc">How our directory and comparison features work</div>
        </div>
      </div>
      <div class="faq-list">

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How are tools categorized on AiZy?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            We use 6 primary categories — <strong>LLM, Image, Video, Audio, Code,</strong> and <strong>Multimodal</strong> — plus dozens of subcategory tags. Each tool is manually reviewed and tagged by our editorial team to ensure it surfaces in the most relevant search results.<br><br>
            You can filter by category, pricing model (Free / Freemium / Paid), trending status, and rating to narrow down your search instantly.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How does the Model Comparison feature work?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Visit <a href="<?= SITE_URL ?>/compare">AiZy Compare</a> and select 2–4 AI tools. We'll generate a live side-by-side breakdown across:<br><br>
            <strong>• Pricing</strong> — tier-by-tier cost comparison<br>
            <strong>• Benchmark scores</strong> — GPQA, AIME, SWE-bench, and more<br>
            <strong>• User ratings</strong> — community reviews<br>
            <strong>• Features</strong> — capabilities and supported use cases<br><br>
            Comparisons are saved in your session so you can switch tabs and come back.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">Where do the benchmark scores come from?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Our <a href="<?= SITE_URL ?>/benchmarks">Benchmark Leaderboard</a> pulls data from reputable, independent evaluation sources including <strong>Epoch AI</strong>, <strong>Scale AI</strong>, and <strong>llm-stats.com</strong>. We track:<br><br>
            <strong>• GPQA Diamond</strong> — PhD-level science<br>
            <strong>• AIME 2025</strong> — Competition mathematics<br>
            <strong>• SWE-bench Verified</strong> — Real GitHub issue fixing<br>
            <strong>• HLE</strong> — Humanity's Last Exam<br>
            <strong>• FrontierMath</strong> — Expert mathematics<br>
            <strong>• Code Arena</strong> — Coding Elo rating<br><br>
            Data is updated monthly. All scores are from independently verified benchmarks, not self-reported by AI companies.
          </div>
        </details>

      </div>
    </section>

    <!-- ── Submissions ── -->
    <section class="faq-section" id="submissions" data-section="submissions">
      <div class="faq-section-head">
        <div class="faq-section-badge" style="background:rgba(0,255,148,.07);border-color:rgba(0,255,148,.2);">🚀</div>
        <div class="faq-section-meta">
          <div class="faq-section-title">Submissions & Advertising</div>
          <div class="faq-section-desc">Getting your AI tool listed on AiZy</div>
        </div>
      </div>
      <div class="faq-list">

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How can I list my AI tool on AiZy?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            <div class="faq-a-tag" style="background:rgba(0,255,148,.07);border-color:rgba(0,255,148,.2);color:var(--faq-green);">✦ Free Listing</div>
            Visit our <a href="<?= SITE_URL ?>/submit">Submit Tool</a> page. You'll provide the tool's name, URL, pricing model, and a short description. Our 3-step form takes less than 2 minutes.<br><br>
            After submission, our editorial team reviews your tool within <strong>48–72 hours</strong>. You'll receive an email confirmation once it goes live.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">Do you offer sponsored or featured listings?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Yes. We offer premium placement options for AI companies looking to accelerate discovery:<br><br>
            <strong>• Homepage Featured</strong> — appear in the "Featured Tools" section<br>
            <strong>• Category Top Spot</strong> — pinned at the top of relevant category pages<br>
            <strong>• Newsletter Feature</strong> — dedicated mention in our weekly subscriber email<br><br>
            Contact <a href="mailto:noreply@aizy.digital">noreply@aizy.digital</a> with subject "Advertising" for current rates and availability.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How long does tool review take?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Standard submissions are reviewed within <strong>48–72 business hours</strong>. We check for:<br><br>
            <strong>• Working, accessible URL</strong><br>
            <strong>• Genuine AI functionality</strong> (not just AI-branded)<br>
            <strong>• Accurate pricing information</strong><br>
            <strong>• Appropriate category placement</strong><br><br>
            You'll receive an email notification with the result regardless of approval or rejection. Rejected submissions include feedback so you can resubmit with corrections.
          </div>
        </details>

      </div>
    </section>

    <!-- ── Features ── -->
    <section class="faq-section" id="features" data-section="features">
      <div class="faq-section-head">
        <div class="faq-section-badge" style="background:rgba(123,47,255,.07);border-color:rgba(123,47,255,.2);">✨</div>
        <div class="faq-section-meta">
          <div class="faq-section-title">Features & Platform</div>
          <div class="faq-section-desc">Chat, giveaways, benchmarks, and more</div>
        </div>
      </div>
      <div class="faq-list">

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">What is the AI Chat feature?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            <a href="<?= SITE_URL ?>/chat">AiZy Chat</a> is our AI assistant powered by Google Gemini, fine-tuned to answer questions about AI tools, models, and use cases. It's strictly scoped to AI topics — ask it things like:<br><br>
            <strong>• "What's the best free AI for coding?"</strong><br>
            <strong>• "Compare Claude 3.7 vs GPT-4o for writing"</strong><br>
            <strong>• "What AI tool helps with video editing?"</strong><br><br>
            Registered users receive <strong>20 free credits</strong> on signup. Each message uses 1 credit.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How do the giveaways work?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            We run regular giveaways for premium AI tool subscriptions sponsored by AI companies. To enter:<br><br>
            <strong>1. Create a free AiZy account</strong><br>
            <strong>2. Visit the <a href="<?= SITE_URL ?>/giveaway">Giveaway page</a></strong><br>
            <strong>3. Complete bonus tasks</strong> for extra entries (visiting daily, sharing, etc.)<br><br>
            Winners are selected randomly and notified by email. Newsletter subscribers get early access to giveaway announcements.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How do I save favorite tools?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Click the <strong>❤️ heart icon</strong> on any tool card while signed in. Saved tools appear in your <a href="<?= SITE_URL ?>/favorites">Favorites dashboard</a> where you can:<br><br>
            <strong>• Organize into folders</strong> — Work, Personal, Research<br>
            <strong>• Move between folders</strong> without removing<br>
            <strong>• Quick visit</strong> tool websites directly<br><br>
            Favorites are tied to your account and sync across devices.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">What does the newsletter include?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Our newsletter (sent to confirmed subscribers) includes:<br><br>
            <strong>• Weekly AI tool roundup</strong> — new listings and noteworthy updates<br>
            <strong>• Giveaway alerts</strong> — first to know about prize draws<br>
            <strong>• Blog posts</strong> — tutorials, comparisons, and industry news<br>
            <strong>• Exclusive deals</strong> — subscriber-only discounts on AI tools<br><br>
            Subscribe in the footer. You'll receive a welcome email immediately. Unsubscribe anytime with one click.
          </div>
        </details>

      </div>
    </section>

    <!-- ── Security ── -->
    <section class="faq-section" id="security" data-section="security">
      <div class="faq-section-head">
        <div class="faq-section-badge" style="background:rgba(255,60,172,.07);border-color:rgba(255,60,172,.2);">🛡️</div>
        <div class="faq-section-meta">
          <div class="faq-section-title">Privacy & Security</div>
          <div class="faq-section-desc">How we protect your data and account</div>
        </div>
      </div>
      <div class="faq-list">

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">Is my data safe with AiZy?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            <div class="faq-a-tag" style="background:rgba(0,255,148,.07);border-color:rgba(0,255,148,.2);color:var(--faq-green);">🛡️ Enterprise Security</div>
            We implement enterprise-grade security practices:<br><br>
            <strong>• Passwords</strong> — hashed with bcrypt, never stored in plaintext<br>
            <strong>• Transport</strong> — all traffic encrypted via HTTPS/TLS<br>
            <strong>• Sessions</strong> — secure HttpOnly cookies with SameSite protection<br>
            <strong>• Email verification</strong> — 6-digit OTP before account activation<br>
            <strong>• No data selling</strong> — we never sell personal data to third parties<br><br>
            See our <a href="<?= SITE_URL ?>/privacy">Privacy Policy</a> for the full details.
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">How do I delete my account?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            You can request account deletion at any time by emailing <a href="mailto:noreply@aizy.digital">noreply@aizy.digital</a> with subject "Delete My Account". Include your registered email address.<br><br>
            We'll permanently remove all your data — account, favorites, chat history, and newsletter subscription — within <strong>7 business days</strong> and send confirmation.
          </div>
        </details>

      </div>
    </section>

    <!-- ── Billing ── -->
    <section class="faq-section" id="billing" data-section="billing">
      <div class="faq-section-head">
        <div class="faq-section-badge" style="background:rgba(255,159,28,.07);border-color:rgba(255,159,28,.2);">💳</div>
        <div class="faq-section-meta">
          <div class="faq-section-title">Pricing & Billing</div>
          <div class="faq-section-desc">Costs, credits, and what's always free</div>
        </div>
      </div>
      <div class="faq-list">

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">What is always free on AiZy?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            <div class="faq-a-tag" style="background:rgba(0,229,255,.07);border-color:rgba(0,229,255,.2);color:var(--faq-cyan);">✦ Always Free</div>
            The following will <strong>always be free</strong> on AiZy, no subscription needed:<br><br>
            <strong>• Browsing</strong> all <?= number_format($totalTools) ?>+ tools<br>
            <strong>• Full benchmark leaderboard</strong> access<br>
            <strong>• Tool comparisons</strong> (up to 4 tools)<br>
            <strong>• Saving favorites</strong> (with free account)<br>
            <strong>• Entering giveaways</strong><br>
            <strong>• Newsletter subscription</strong><br>
            <strong>• Submitting your tool</strong> for listing
          </div>
        </details>

        <details class="faq-item">
          <summary class="faq-q"><span class="faq-q-text">What are chat credits and can I get more?</span><span class="faq-toggle">+</span></summary>
          <div class="faq-a">
            Every new registered user receives <strong>20 free chat credits</strong>. Each AI Chat message uses 1 credit. Credits help us manage API costs and prevent abuse.<br><br>
            If you run out, contact <a href="mailto:noreply@aizy.digital">noreply@aizy.digital</a> — we're happy to top up credits for genuine users. Admins have unlimited credits.
          </div>
        </details>

      </div>
    </section>

  </main><!-- faq-content -->
</div><!-- faq-layout -->

<!-- ═════════ BOTTOM CTA ════════════════════════════════ -->
<div class="faq-bottom">
  <div class="faq-cta-grid">

    <div class="faq-cta-card faq-cta-card-email">
      <div class="faq-cta-icon" style="background:rgba(0,229,255,.07);border-color:rgba(0,229,255,.2);">📧</div>
      <div>
        <div class="faq-cta-title">Still have questions?</div>
        <p class="faq-cta-desc">Our support team responds within 48 hours on business days. Reach us at <strong style="color:#94a3b8;">noreply@aizy.digital</strong></p>
      </div>
      <a href="mailto:noreply@aizy.digital" class="faq-cta-btn faq-cta-btn-primary">
        📧 &nbsp;Email Support
      </a>
    </div>

    <div class="faq-cta-card faq-cta-card-ai">
      <div class="faq-cta-icon" style="background:rgba(123,47,255,.07);border-color:rgba(123,47,255,.2);">🤖</div>
      <div>
        <div class="faq-cta-title">Ask our AI Assistant</div>
        <p class="faq-cta-desc">Get instant answers about AI tools, model comparisons, and platform features from AiZy Chat — available 24/7.</p>
      </div>
      <a href="<?= SITE_URL ?>/chat" class="faq-cta-btn faq-cta-btn-ghost">
        🤖 &nbsp;Open AI Chat
      </a>
    </div>

  </div>
</div>

</div><!-- faq-page -->

<script>
// ── Search ────────────────────────────────────────────────────
var searchInput  = document.getElementById('faqSearch');
var searchClear  = document.getElementById('searchClear');
var searchHint   = document.getElementById('searchHint');
var noResults    = document.getElementById('noResults');
var allItems     = document.querySelectorAll('.faq-item');
var allSections  = document.querySelectorAll('.faq-section');

searchInput.addEventListener('input', function() {
    var term = this.value.trim().toLowerCase();
    searchClear.style.display = term ? 'block' : 'none';
    searchHint.style.opacity  = term ? '0' : '1';

    var anyVisible = false;
    allItems.forEach(function(item) {
        var q = item.querySelector('.faq-q-text').textContent.toLowerCase();
        var a = item.querySelector('.faq-a').textContent.toLowerCase();
        var match = !term || q.includes(term) || a.includes(term);
        item.style.display = match ? '' : 'none';
        if (match) anyVisible = true;
        if (match && term) item.setAttribute('open', '');
    });

    allSections.forEach(function(sec) {
        var vis = Array.from(sec.querySelectorAll('.faq-item')).some(function(i) { return i.style.display !== 'none'; });
        sec.style.display = vis ? '' : 'none';
    });

    noResults.style.display = (!anyVisible && term) ? 'block' : 'none';
});

searchInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        var first = document.querySelector('.faq-item:not([style*="none"])');
        if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (e.key === 'Escape') clearSearch();
});

function clearSearch() {
    searchInput.value = '';
    searchInput.dispatchEvent(new Event('input'));
    searchInput.focus();
}

// ── Sidebar nav ───────────────────────────────────────────────
function scrollToSection(id, btn) {
    document.querySelectorAll('.faq-nav-item').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');
    var sec = document.getElementById(id);
    if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Active section on scroll
var observer = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
        if (e.isIntersecting) {
            var id = e.target.getAttribute('data-section');
            document.querySelectorAll('.faq-nav-item').forEach(function(b) { b.classList.remove('active'); });
            var active = document.querySelector('.faq-nav-item[onclick*="' + id + '"]');
            if (active) active.classList.add('active');
        }
    });
}, { threshold: 0.3 });
allSections.forEach(function(s) { observer.observe(s); });

// ── Toggle icon sync ──────────────────────────────────────────
document.querySelectorAll('.faq-item').forEach(function(item) {
    item.addEventListener('toggle', function() {
        // handled by CSS [open] selector
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>