-- ============================================================
-- Sponsorship / Promote Your AI System — Database Setup
-- Run via: php run-sponsorship-setup.php
-- ============================================================
USE ai_tools_db;

-- Main sponsorships table
CREATE TABLE IF NOT EXISTS sponsorships (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    -- Contact / Company info
    company_name    VARCHAR(200)  NOT NULL,
    contact_name    VARCHAR(200)  NOT NULL,
    contact_email   VARCHAR(300)  NOT NULL,
    website_url     VARCHAR(500)  DEFAULT NULL,
    tool_name       VARCHAR(200)  DEFAULT NULL COMMENT 'AI tool name being promoted',
    tool_logo       VARCHAR(500)  DEFAULT NULL,
    company_logo    VARCHAR(500)  DEFAULT NULL,

    -- Package details
    package_type    ENUM(
        'featured_listing',
        'homepage_banner',
        'newsletter_sponsor',
        'tool_launch',
        'category_sponsor',
        'blog_sponsored',
        'custom'
    ) NOT NULL DEFAULT 'featured_listing',
    package_label   VARCHAR(150)  DEFAULT NULL COMMENT 'Display label for the package',
    budget          DECIMAL(10,2) DEFAULT NULL COMMENT 'Budget/price in USD',

    -- Promotion details
    tagline         VARCHAR(300)  DEFAULT NULL COMMENT 'Short marketing tagline',
    description     TEXT          DEFAULT NULL COMMENT 'What they want to promote',
    target_audience VARCHAR(500)  DEFAULT NULL,
    cta_url         VARCHAR(500)  DEFAULT NULL COMMENT 'Where clicks should lead',
    cta_text        VARCHAR(100)  DEFAULT 'Learn More',
    custom_note     TEXT          DEFAULT NULL COMMENT 'Any special requests',

    -- Admin controls
    status          ENUM('pending','reviewing','approved','active','completed','rejected') DEFAULT 'pending',
    priority        TINYINT       DEFAULT 0  COMMENT 'Higher = shown first on site',
    is_public       TINYINT(1)    DEFAULT 0  COMMENT 'Show as active sponsor on site?',
    admin_notes     TEXT          DEFAULT NULL,
    invoice_ref     VARCHAR(100)  DEFAULT NULL,

    -- Scheduling
    starts_at       DATETIME      DEFAULT NULL,
    ends_at         DATETIME      DEFAULT NULL,
    impressions     INT           DEFAULT 0,
    clicks          INT           DEFAULT 0,

    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_status   (status),
    INDEX idx_public   (is_public),
    INDEX idx_package  (package_type)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Sponsorship packages catalogue (editable by admin in future)
CREATE TABLE IF NOT EXISTS sponsorship_packages (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    slug         VARCHAR(100)  NOT NULL UNIQUE,
    name         VARCHAR(150)  NOT NULL,
    icon         VARCHAR(10)   DEFAULT '🚀',
    tagline      VARCHAR(200)  NOT NULL,
    description  TEXT          DEFAULT NULL,
    price_usd    DECIMAL(10,2) DEFAULT NULL COMMENT 'NULL = custom pricing',
    price_label  VARCHAR(80)   DEFAULT NULL COMMENT 'e.g. Starting at $99/mo',
    features     TEXT          DEFAULT NULL COMMENT 'JSON array of feature strings',
    is_popular   TINYINT(1)    DEFAULT 0,
    is_active    TINYINT(1)    DEFAULT 1,
    sort_order   INT           DEFAULT 0
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Insert default packages
INSERT INTO sponsorship_packages (slug,name,icon,tagline,description,price_usd,price_label,features,is_popular,sort_order) VALUES
('featured_listing','Featured Tool Listing','⭐','Get your AI tool featured at the top of our directory','Your tool appears in the Featured section of the homepage and tools page, marked with a Featured badge and priority ranking.',99.00,'$99 / month','["Featured badge on your tool listing","Priority position in search results","Listed on homepage hero section","Social media shoutout","100+ monthly clicks guarantee"]',0,10),
('tool_launch','🚀 Tool Launch Promotion','🚀','Launch your AI tool to thousands of active AI enthusiasts','The ultimate launch package — announce your new AI tool with a dedicated blog post, email blast to our subscribers, homepage banner, and social media promotion.',299.00,'$299 / launch','["Dedicated blog post about your tool","Email blast to all subscribers","Homepage launch banner for 7 days","Featured listing for 30 days","Social media posts across channels","Analytics report after campaign"]',1,20),
('homepage_banner','Homepage Banner','📢','Maximum visibility — your banner on our homepage','Your branded banner displayed on the AiZy homepage, seen by thousands of AI tool enthusiasts every day.',199.00,'$199 / month','["Prominent banner on homepage","Responsive display across all devices","Click tracking & analytics dashboard","Up to 5,000 impressions/month guaranteed","A/B test two banner designs"]',0,30),
('newsletter_sponsor','Newsletter Sponsorship','📧','Reach our engaged subscriber base directly','Sponsor our weekly AI newsletter, delivered to thousands of developers, marketers, and AI enthusiasts. Your message in their inbox.NULL,'Starting at $149/issue','["Dedicated sponsor section in newsletter","Your logo + 2-line message","Link to your tool/landing page","Audience: 60%+ open rate","Forwarded & archived on website"]',0,40),
('category_sponsor','Category Sponsor','🏆','Own an entire AI category on AiZy','Your brand prominently featured as the sponsor of a specific AI category (e.g., Sponsor the Coding AI category).NULL,'From $149 / month','["\"Sponsored by\" label on category page","Your logo in category header","First position in category listing","Category-specific audience targeting","Monthly impression & click report"]',0,50),
('blog_sponsored','Sponsored Blog Post','✍️','Reach our readers with an educational sponsored article','We write or publish a sponsored blog post about your AI tool, SEO-optimized and permanently indexed on AiZy.',149.00,'$149 one-time','["1,500+ word sponsored post","SEO-optimized with target keywords","Permanent do-follow backlink","Shared on social media","Promoted in newsletter for 1 week"]',0,60),
('custom','Custom Package','🎯','Tell us what you need — we''ll make it happen','Need something custom? Sponsorship bundles, long-term partnerships, or unique promotional placements — let''s talk.',NULL,'Custom pricing','["Tailored to your goals and budget","Multi-channel promotion options","Long-term partnership discounts","Dedicated AiZy account manager","Full analytics & reporting suite"]',0,70);
