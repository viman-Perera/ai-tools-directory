-- ============================================================
-- Promotions / Deals System — Database Setup
-- Run this file in phpMyAdmin or via MySQL CLI
-- ============================================================
USE ai_tools_db;

CREATE TABLE IF NOT EXISTS promotions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200)   NOT NULL,
    slug         VARCHAR(220)   NOT NULL UNIQUE,
    tool_name    VARCHAR(150)   NOT NULL COMMENT 'AI tool this deal is for',
    tool_logo    VARCHAR(500)   DEFAULT NULL COMMENT 'Logo URL of the AI tool',
    tool_url     VARCHAR(500)   DEFAULT NULL COMMENT 'Affiliate / CTA URL',
    badge        VARCHAR(80)    DEFAULT NULL COMMENT 'e.g. 50% OFF, FREE Trial, Limited Deal',
    badge_color  VARCHAR(30)    DEFAULT '#00E5FF' COMMENT 'Hex color for badge',
    discount_pct TINYINT        DEFAULT 0  COMMENT '0 = no fixed %, e.g. 40 = 40%',
    promo_code   VARCHAR(100)   DEFAULT NULL COMMENT 'Coupon/promo code if any',
    short_desc   VARCHAR(300)   NOT NULL,
    description  TEXT           DEFAULT NULL,
    deal_type    ENUM('Discount','Free Trial','LTD','Flash Sale','Coupon','Bundle','Other') DEFAULT 'Discount',
    starts_at    DATETIME       DEFAULT NULL,
    expires_at   DATETIME       DEFAULT NULL,
    is_active    TINYINT(1)     DEFAULT 1,
    is_featured  TINYINT(1)     DEFAULT 0,
    sort_order   INT            DEFAULT 0,
    click_count  INT            DEFAULT 0,
    created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active  (is_active),
    INDEX idx_expires (expires_at),
    INDEX idx_featured(is_featured)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Sample Promotions (real deals pattern)
INSERT INTO promotions (title, slug, tool_name, tool_logo, tool_url, badge, badge_color, discount_pct, promo_code, short_desc, description, deal_type, expires_at, is_active, is_featured, sort_order) VALUES

('ChatGPT Plus — 20% Off Annual Plan', 'chatgpt-plus-annual-discount', 'ChatGPT', 'https://logo.clearbit.com/openai.com', 'https://chat.openai.com', '20% OFF', '#00E5FF', 20, NULL, 'Save 20% on ChatGPT Plus when you subscribe annually. Access GPT-4o, DALL·E 3, plugins, and more.', 'Get full access to OpenAI''s GPT-4o model, image generation with DALL·E 3, and advanced data analysis tools. The annual plan gives you 20% savings vs monthly billing. Perfect for developers, writers, and power users.', 'Discount', DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 1, 10),

('Midjourney — Free 25-Image Trial', 'midjourney-free-trial', 'Midjourney', 'https://logo.clearbit.com/midjourney.com', 'https://www.midjourney.com', 'FREE Trial', '#FF3CAC', 0, NULL, 'Try Midjourney free — generate 25 stunning AI images at no cost. No credit card required.', 'Midjourney offers new users a free trial with 25 image generations. Create breathtaking AI art, illustrations, and concept designs. No credit card required to get started — just log in with Discord and start creating instantly.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 60 DAY), 1, 1, 9),

('Jasper AI — 7-Day Free Trial + 30% Off', 'jasper-ai-7-day-trial', 'Jasper AI', 'https://logo.clearbit.com/jasper.ai', 'https://www.jasper.ai', '7 Days FREE', '#A78BFA', 30, 'JASPER30', 'Start a 7-day free trial of Jasper AI and get 30% off your first month with code JASPER30.', 'Jasper AI is the leading AI writing assistant for marketing teams and content creators. Use code JASPER30 to get 30% off after your 7-day free trial. Generate blogs, ads, social posts, and product descriptions at 10x speed.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 21 DAY), 1, 0, 8),

('Runway ML — 125 Free Credits', 'runway-ml-free-credits', 'Runway ML', 'https://logo.clearbit.com/runwayml.com', 'https://runwayml.com', '125 Credits FREE', '#00FF94', 0, NULL, 'New users get 125 free credits on Runway ML — generate AI videos, remove backgrounds, and more.', 'Runway ML gives every new user 125 free generation credits. Use them to create AI-powered video effects, generate videos from text, remove backgrounds, or apply cinematic AI filters. No credit card required.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 45 DAY), 1, 0, 7),

('Notion AI — 20 Responses Free', 'notion-ai-free-responses', 'Notion AI', 'https://logo.clearbit.com/notion.so', 'https://www.notion.so', 'TRY FREE', '#FB923C', 0, NULL, 'Notion AI gives you 20 free AI responses. Summarize notes, write drafts, and brainstorm ideas — all inside Notion.', 'Notion AI is integrated directly into your workspace. Every new Notion user gets 20 complimentary AI responses to try. Use it to draft meeting notes, summarize documents, translate content, or brainstorm project ideas.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 90 DAY), 1, 0, 6),

('Copy.ai — Free Plan Forever', 'copy-ai-free-forever', 'Copy.ai', 'https://logo.clearbit.com/copy.ai', 'https://www.copy.ai', 'FREE Forever', '#FBBF24', 0, NULL, 'Copy.ai offers a generous free plan with 2,000 words per month — no credit card needed. Write ads, blogs, and emails in seconds.', 'Copy.ai''s free plan lets you generate 2,000 words of AI content every month — forever. No credit card required. Create marketing copy, email subject lines, product descriptions, and social media posts with 90+ writing templates.', 'Other', NULL, 1, 0, 5),

('ElevenLabs — Free 10K Characters/Month', 'elevenlabs-free-plan', 'ElevenLabs', 'https://logo.clearbit.com/elevenlabs.io', 'https://elevenlabs.io', 'FREE Plan', '#00E5FF', 0, NULL, 'ElevenLabs free tier gives you 10,000 characters/month of ultra-realistic AI voice generation.', 'ElevenLabs delivers the most natural AI voice synthesis available. The free tier includes 10,000 characters per month — enough to create voiceovers for videos, podcasts, and demos. Create custom voice clones and choose from 30+ languages.', 'Other', NULL, 1, 0, 4),

('GitHub Copilot — 30-Day Free Trial', 'github-copilot-free-trial', 'GitHub Copilot', 'https://logo.clearbit.com/github.com', 'https://github.com/features/copilot', '30 Days FREE', '#A78BFA', 0, NULL, 'Try GitHub Copilot free for 30 days — AI pair programming that autocompletes code in real time.', 'GitHub Copilot is your AI pair programmer. It suggests whole lines and functions in real time inside VS Code, JetBrains, and Neovim. The 30-day free trial gives full access to all features with no commitment required.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 60 DAY), 1, 1, 3),

('Canva AI — 30-Day Pro Trial', 'canva-ai-pro-trial', 'Canva', 'https://logo.clearbit.com/canva.com', 'https://www.canva.com/pro/', '30 Days Pro FREE', '#FF3CAC', 0, NULL, 'Try Canva Pro free for 30 days and unlock Magic Studio AI, Brand Kit, and 100M+ premium assets.', 'Canva Pro includes Magic Studio — a full suite of AI design tools including Magic Edit, Magic Eraser, background removal, text-to-image generation, and one-click presentation maker. Try it free for 30 days, no credit card needed.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 0, 2),

('Grammarly Premium — 1 Week Free', 'grammarly-premium-free-week', 'Grammarly', 'https://logo.clearbit.com/grammarly.com', 'https://www.grammarly.com/premium', '1 Week FREE', '#00FF94', 0, NULL, 'Try Grammarly Premium free for 7 days. Get AI writing corrections, full-sentence rewrites, and plagiarism checks.', 'Grammarly Premium detects advanced writing issues, suggests reStructures for clarity, and includes a plagiarism checker scanning 16 billion web pages. The 7-day free trial gives full Premium access with no credit card required.', 'Free Trial', DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 0, 1);
