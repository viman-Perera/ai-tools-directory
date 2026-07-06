-- ============================================================
-- AI Tools Directory - Full Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS ai_tools_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_tools_db;

-- Drop all tables cleanly before recreating (safe to re-run)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS chat_logs;
DROP TABLE IF EXISTS newsletter;
DROP TABLE IF EXISTS giveaway_entries;
DROP TABLE IF EXISTS giveaways;
DROP TABLE IF EXISTS ads;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS models;
DROP TABLE IF EXISTS tools;
DROP TABLE IF EXISTS categories;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- CATEGORIES
-- ============================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT '🤖',
    description TEXT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TOOLS
-- ============================================================
CREATE TABLE tools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    short_description VARCHAR(300),
    category_id INT,
    tags VARCHAR(500),
    pricing ENUM('Free','Freemium','Paid') DEFAULT 'Freemium',
    website_url VARCHAR(500),
    affiliate_url VARCHAR(500),
    logo_url VARCHAR(500),
    model_type ENUM('LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI') DEFAULT 'LLM (Large Language Model)',
    is_featured TINYINT(1) DEFAULT 0,
    is_trending TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    view_count INT DEFAULT 0,
    rating_avg DECIMAL(3,2) DEFAULT 0.00,
    rating_count INT DEFAULT 0,
    meta_title VARCHAR(200),
    meta_description VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_category (category_id),
    INDEX idx_pricing (pricing),
    INDEX idx_featured (is_featured),
    INDEX idx_trending (is_trending),
    FULLTEXT INDEX ft_search (name, description, tags)
);

-- ============================================================
-- AI MODELS (for comparison)
-- ============================================================
CREATE TABLE models (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    provider VARCHAR(100),
    description TEXT,
    speed_score INT DEFAULT 5 COMMENT '1-10 score',
    accuracy_score INT DEFAULT 5 COMMENT '1-10 score',
    context_length VARCHAR(50),
    pricing_info VARCHAR(200),
    pricing_type ENUM('Free','Freemium','Paid') DEFAULT 'Freemium',
    strengths TEXT,
    weaknesses TEXT,
    best_use_case TEXT,
    logo_url VARCHAR(500),
    website_url VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150),
    email VARCHAR(200) NOT NULL UNIQUE,
    password_hash VARCHAR(255),
    role ENUM('user','admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TOOL RATINGS / REVIEWS
-- ============================================================
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tool_id INT NOT NULL,
    user_name VARCHAR(150),
    user_email VARCHAR(200),
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    is_approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tool_id) REFERENCES tools(id) ON DELETE CASCADE,
    INDEX idx_tool (tool_id)
);

-- ============================================================
-- FAVORITES
-- ============================================================
CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100),
    tool_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tool_id) REFERENCES tools(id) ON DELETE CASCADE,
    INDEX idx_session (session_id)
);

-- ============================================================
-- ADS
-- ============================================================
CREATE TABLE ads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200),
    position ENUM('header','sidebar','between_cards','footer','content') DEFAULT 'sidebar',
    ad_type ENUM('adsense','custom_image','custom_code') DEFAULT 'custom_image',
    adsense_code TEXT,
    image_url VARCHAR(500),
    redirect_url VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    impressions INT DEFAULT 0,
    clicks INT DEFAULT 0,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- GIVEAWAYS
-- ============================================================
CREATE TABLE giveaways (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    prize VARCHAR(300),
    sponsor VARCHAR(150),
    end_date DATETIME NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    winner_announced TINYINT(1) DEFAULT 0,
    disclaimer TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- GIVEAWAY ENTRIES
-- ============================================================
CREATE TABLE giveaway_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    giveaway_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL,
    bonus_points INT DEFAULT 1,
    visited_today TINYINT(1) DEFAULT 0,
    shared_site TINYINT(1) DEFAULT 0,
    used_chat TINYINT(1) DEFAULT 0,
    submitted_tool TINYINT(1) DEFAULT 0,
    is_winner TINYINT(1) DEFAULT 0,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (giveaway_id) REFERENCES giveaways(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_email_giveaway (giveaway_id, email),
    INDEX idx_giveaway (giveaway_id)
);

-- ============================================================
-- NEWSLETTER
-- ============================================================
CREATE TABLE newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(200) NOT NULL UNIQUE,
    unsubscribe_token VARCHAR(64) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- CHAT LOGS (optional analytics)
-- ============================================================
CREATE TABLE chat_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100),
    user_message TEXT,
    ai_response TEXT,
    tokens_used INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id)
);
