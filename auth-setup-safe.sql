-- ============================================================
-- Safe Auth Setup — Works on ALL MySQL versions including XAMPP
-- Run in phpMyAdmin → ai_tools_db → SQL tab
-- ============================================================

USE ai_tools_db;

-- Step 1: Add columns one at a time (ignore errors if already exist)
ALTER TABLE users ADD COLUMN avatar_color VARCHAR(20) DEFAULT '#00E5FF';
ALTER TABLE users ADD COLUMN chat_credits INT DEFAULT 20;
ALTER TABLE users ADD COLUMN verified TINYINT(1) DEFAULT 0;

-- Step 2: Update admin to have unlimited credits and be verified
UPDATE users SET chat_credits = 9999, verified = 1 WHERE role = 'admin';

-- Step 3: Create email verifications table
CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(200) NOT NULL,
    code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_user (user_id)
);
