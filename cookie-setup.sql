-- ============================================================
-- Cookie Consent Management Tables
-- Run this in phpMyAdmin → ai_tools_db → SQL tab
-- ============================================================

CREATE TABLE IF NOT EXISTS cookie_consents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128) NOT NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    country VARCHAR(100),
    necessary TINYINT(1) DEFAULT 1,
    analytics TINYINT(1) DEFAULT 0,
    marketing TINYINT(1) DEFAULT 0,
    preferences TINYINT(1) DEFAULT 0,
    consent_version VARCHAR(20) DEFAULT '1.0',
    action ENUM('accepted_all','rejected_all','custom','updated') DEFAULT 'custom',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_created (created_at),
    INDEX idx_action (action)
);
