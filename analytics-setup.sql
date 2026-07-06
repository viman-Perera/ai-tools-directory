-- ============================================================
-- Analytics Tracking Tables (MySQL 5.7+ / XAMPP compatible)
-- Run in phpMyAdmin → ai_tools_db → SQL tab
-- DROP existing tables first if you want a clean setup
-- ============================================================

DROP TABLE IF EXISTS analytics_events;
DROP TABLE IF EXISTS analytics_pageviews;
DROP TABLE IF EXISTS analytics_sessions;

CREATE TABLE analytics_sessions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128) NOT NULL UNIQUE,
    ip_address VARCHAR(45),
    browser VARCHAR(100),
    os VARCHAR(100),
    device_type ENUM('desktop','tablet','mobile','bot') DEFAULT 'desktop',
    screen_width SMALLINT DEFAULT 0,
    screen_height SMALLINT DEFAULT 0,
    language VARCHAR(20),
    referrer VARCHAR(1000),
    landing_page VARCHAR(1000),
    conn_type VARCHAR(20) DEFAULT '',
    conn_downlink FLOAT DEFAULT 0,
    conn_rtt SMALLINT DEFAULT 0,
    conn_save_data TINYINT(1) DEFAULT 0,
    total_pageviews INT DEFAULT 1,
    total_events INT DEFAULT 0,
    is_new_visitor TINYINT(1) DEFAULT 1,
    first_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_device (device_type),
    INDEX idx_first_seen (first_seen)
);

CREATE TABLE analytics_pageviews (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128),
    page_url VARCHAR(1000),
    page_title VARCHAR(300),
    page_type ENUM('home','tools','tool_detail','compare','chat','blog','giveaway','other') DEFAULT 'other',
    referrer VARCHAR(1000),
    utm_source VARCHAR(200),
    utm_medium VARCHAR(200),
    utm_campaign VARCHAR(200),
    time_on_page INT DEFAULT 0,
    ip_address VARCHAR(45),
    browser VARCHAR(100),
    browser_version VARCHAR(50),
    os VARCHAR(100),
    os_version VARCHAR(50),
    device_type ENUM('desktop','tablet','mobile','bot') DEFAULT 'desktop',
    screen_width SMALLINT DEFAULT 0,
    screen_height SMALLINT DEFAULT 0,
    language VARCHAR(20),
    conn_type VARCHAR(20) DEFAULT '',
    conn_downlink FLOAT DEFAULT 0,
    is_new_visitor TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_page_type (page_type),
    INDEX idx_created (created_at)
);

CREATE TABLE analytics_events (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128),
    event_type ENUM('tool_view','tool_click','tool_visit','tool_compare','search','filter','chat_message','giveaway_entry','newsletter_signup','ad_click','page_scroll') DEFAULT 'tool_view',
    event_label VARCHAR(500),
    event_value VARCHAR(500),
    page_url VARCHAR(1000),
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_event_type (event_type),
    INDEX idx_created (created_at)
);
