# AI Tools Directory — Full Stack Platform

A complete AI tools discovery platform built with PHP, MySQL, and Tailwind CSS.

## Features
- 🔍 AI Tools Directory with search, filters & pagination
- ⚖️ AI Model Comparison with smart recommendations
- 💬 AI Chat System via OpenRouter API
- 🎁 Giveaway System with countdown & bonus entries
- 📰 Blog with SEO-friendly URLs
- 🛡️ Admin Panel (tools, reviews, giveaways, newsletter)
- 📢 Ad System (AdSense + custom banners)
- 📧 Newsletter subscription

## Quick Setup

### 1. Database
```sql
CREATE DATABASE ai_tools_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_tools_db;
SOURCE schema.sql;
SOURCE sample-data.sql;
```

### 2. Configuration
Edit `config.php`:
```php
define('DB_HOST',     'localhost');
define('DB_USER',     'your_db_user');
define('DB_PASS',     'your_db_password');
define('DB_NAME',     'ai_tools_db');
define('OPENROUTER_API_KEY', 'sk-or-v1-YOUR_KEY_HERE');
define('SITE_URL',    'https://yourdomain.com');
```

Get a free OpenRouter API key at: https://openrouter.ai

### 3. Upload Files
Upload all files to your web server's public root (e.g., `public_html/` or `www/`).

### 4. Admin Login
- URL: `/admin/`
- Email: `admin@aitoolsdir.com`
- Password: `Admin@123`
- **Change this immediately after first login!**

### 5. Web Server
- Apache: `.htaccess` is already configured
- Nginx: Add equivalent rewrite rules for SEO URLs

## File Structure
```
/
├── index.php           — Homepage
├── tools.php           — Tools directory
├── tool.php            — Tool detail page
├── compare.php         — Model comparison
├── chat.php            — AI chat interface
├── giveaway.php        — Giveaway page
├── blog.php            — Blog listing & posts
├── newsletter.php      — Newsletter API endpoint
├── config.php          — ⚠️ Configuration (never expose publicly)
├── db.php              — Database connection
├── schema.sql          — Database schema
├── sample-data.sql     — Sample data (30+ tools)
├── .htaccess           — URL rewrites & security
├── api/
│   └── chat.php        — Secure OpenRouter proxy
├── admin/
│   ├── login.php       — Admin login
│   └── index.php       — Admin dashboard
└── includes/
    ├── header.php      — Shared header/nav
    ├── footer.php      — Shared footer
    └── functions.php   — Helper functions
```

## Production Checklist
- [ ] Change admin password
- [ ] Set real DB credentials in config.php
- [ ] Add real OpenRouter API key
- [ ] Set `SITE_URL` to your domain
- [ ] Set `DEBUG_MODE` to `false`
- [ ] Enable HTTPS (uncomment in .htaccess)
- [ ] Set up AdSense publisher ID if using ads
- [ ] Configure proper file permissions (644 for files, 755 for dirs)
- [ ] Protect config.php (already in .htaccess)

## Tech Stack
- **Backend:** PHP 8.0+ (no framework)
- **Database:** MySQL 5.7+ / MariaDB 10.3+
- **Frontend:** Tailwind CSS 3 (CDN)
- **Fonts:** Syne, DM Sans, JetBrains Mono (Google Fonts)
- **AI API:** OpenRouter (free models available)

## Monetization
- Google AdSense placements ready (set `ADSENSE_ENABLED = true` + publisher ID)
- Affiliate links supported on every tool (affiliate_url field)
- Sponsored/featured listings via admin panel
- Giveaway system for user engagement
