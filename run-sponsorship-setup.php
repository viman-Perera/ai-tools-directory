<?php
require 'config.php';
require 'db.php';
$pdo = db();

// Check which tables exist
$tables = $pdo->query("SHOW TABLES LIKE 'sponsor%'")->fetchAll(PDO::FETCH_COLUMN);
echo "Existing tables: " . (empty($tables) ? 'none' : implode(', ', $tables)) . "\n\n";

// Create sponsorships table
echo "Creating sponsorships table...\n";
$pdo->exec("CREATE TABLE IF NOT EXISTS sponsorships (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    company_name    VARCHAR(200)  NOT NULL,
    contact_name    VARCHAR(200)  NOT NULL,
    contact_email   VARCHAR(300)  NOT NULL,
    website_url     VARCHAR(500)  DEFAULT NULL,
    tool_name       VARCHAR(200)  DEFAULT NULL,
    tool_logo       VARCHAR(500)  DEFAULT NULL,
    company_logo    VARCHAR(500)  DEFAULT NULL,
    package_type    ENUM('featured_listing','homepage_banner','newsletter_sponsor','tool_launch','category_sponsor','blog_sponsored','custom') NOT NULL DEFAULT 'featured_listing',
    package_label   VARCHAR(150)  DEFAULT NULL,
    budget          DECIMAL(10,2) DEFAULT NULL,
    tagline         VARCHAR(300)  DEFAULT NULL,
    description     TEXT          DEFAULT NULL,
    target_audience VARCHAR(500)  DEFAULT NULL,
    cta_url         VARCHAR(500)  DEFAULT NULL,
    cta_text        VARCHAR(100)  DEFAULT 'Learn More',
    custom_note     TEXT          DEFAULT NULL,
    status          ENUM('pending','reviewing','approved','active','completed','rejected') DEFAULT 'pending',
    priority        TINYINT       DEFAULT 0,
    is_public       TINYINT(1)    DEFAULT 0,
    admin_notes     TEXT          DEFAULT NULL,
    invoice_ref     VARCHAR(100)  DEFAULT NULL,
    starts_at       DATETIME      DEFAULT NULL,
    ends_at         DATETIME      DEFAULT NULL,
    impressions     INT           DEFAULT 0,
    clicks          INT           DEFAULT 0,
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status   (status),
    INDEX idx_public   (is_public),
    INDEX idx_package  (package_type)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "  ✅ sponsorships table ready\n";

// Create sponsorship_packages table
echo "Creating sponsorship_packages table...\n";
$pdo->exec("CREATE TABLE IF NOT EXISTS sponsorship_packages (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    slug         VARCHAR(100)  NOT NULL UNIQUE,
    name         VARCHAR(150)  NOT NULL,
    icon         VARCHAR(10)   DEFAULT '🚀',
    tagline      VARCHAR(200)  NOT NULL,
    description  TEXT          DEFAULT NULL,
    price_usd    DECIMAL(10,2) DEFAULT NULL,
    price_label  VARCHAR(80)   DEFAULT NULL,
    features     TEXT          DEFAULT NULL,
    is_popular   TINYINT(1)    DEFAULT 0,
    is_active    TINYINT(1)    DEFAULT 1,
    sort_order   INT           DEFAULT 0
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "  ✅ sponsorship_packages table ready\n\n";

// Seed packages (only if empty)
$existing = (int)$pdo->query("SELECT COUNT(*) FROM sponsorship_packages")->fetchColumn();
if ($existing > 0) {
    echo "Packages already seeded ($existing rows). Skipping.\n";
} else {
    echo "Seeding sponsorship packages...\n";
    $pkgs = [
        ['featured_listing','Featured Tool Listing','⭐','Get your AI tool featured at the top of our directory','Your tool appears in the Featured section of the homepage and tools page.',99.00,'$99 / month',json_encode(['Featured badge on tool listing','Priority position in search results','Listed on homepage hero section','Social media shoutout','100+ monthly clicks guarantee']),0,10],
        ['tool_launch','Tool Launch Promotion','🚀','Launch your AI tool to thousands of active AI enthusiasts','The ultimate launch package — blog post, email blast, homepage banner, and social media promotion.',299.00,'$299 / launch',json_encode(['Dedicated blog post about your tool','Email blast to all subscribers','Homepage launch banner for 7 days','Featured listing for 30 days','Social media posts across channels','Analytics report after campaign']),1,20],
        ['homepage_banner','Homepage Banner','📢','Maximum visibility — your banner on our homepage','Your branded banner displayed on AiZy homepage, seen by thousands of AI enthusiasts daily.',199.00,'$199 / month',json_encode(['Prominent banner on homepage','Responsive on all devices','Click tracking & analytics','Up to 5,000 impressions/month guaranteed','A/B test two banner designs']),0,30],
        ['newsletter_sponsor','Newsletter Sponsorship','📧','Reach our engaged subscriber base directly','Sponsor our weekly AI newsletter, delivered to thousands of developers, marketers, and AI enthusiasts.',null,'From $149 / issue',json_encode(['Dedicated sponsor section in newsletter','Your logo + 2-line message','Link to your tool or landing page','60%+ open rate audience','Archived on website']),0,40],
        ['category_sponsor','Category Sponsor','🏆','Own an entire AI category on AiZy','Your brand prominently featured as the sponsor of a specific AI category.',null,'From $149 / month',json_encode(['Sponsored by label on category page','Your logo in category header','First position in category listing','Category-targeted audience','Monthly impression & click report']),0,50],
        ['blog_sponsored','Sponsored Blog Post','✍️','Reach our readers with an educational sponsored article','We write or publish an SEO-optimized sponsored post about your tool, permanently indexed on AiZy.',149.00,'$149 one-time',json_encode(['1,500+ word sponsored post','SEO-optimized with target keywords','Permanent do-follow backlink','Shared on social media','Promoted in newsletter for 1 week']),0,60],
        ['custom','Custom Package','🎯','Tell us what you need — we will make it happen','Need bundles, long-term partnerships, or unique placements? We will build a custom plan.',null,'Custom pricing',json_encode(['Tailored to your goals and budget','Multi-channel promotion options','Long-term partnership discounts','Dedicated account manager','Full analytics & reporting suite']),0,70],
    ];
    $stmt = $pdo->prepare("INSERT INTO sponsorship_packages (slug,name,icon,tagline,description,price_usd,price_label,features,is_popular,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)");
    foreach ($pkgs as $p) {
        $stmt->execute($p);
        echo "  ✅ " . $p[1] . "\n";
    }
}

echo "\n========= FINAL CHECK =========\n";
echo "sponsorships rows:  " . $pdo->query("SELECT COUNT(*) FROM sponsorships")->fetchColumn() . "\n";
echo "packages rows:      " . $pdo->query("SELECT COUNT(*) FROM sponsorship_packages")->fetchColumn() . "\n";
echo "All done!\n";
