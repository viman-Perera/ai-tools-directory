-- Add extra columns to users table for public registration
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS avatar_color VARCHAR(20) DEFAULT '#00E5FF',
  ADD COLUMN IF NOT EXISTS chat_credits INT DEFAULT 20,
  ADD COLUMN IF NOT EXISTS verified TINYINT(1) DEFAULT 1;

-- Update existing admin user to have credits
UPDATE users SET chat_credits = 9999 WHERE role = 'admin';

-- Email verification table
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

-- Add verified column if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS verified TINYINT(1) DEFAULT 0;

-- Mark existing users as verified (so current admin can still login)
UPDATE users SET verified = 1 WHERE role = 'admin';

-- Password reset tokens table
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(200) NOT NULL,
    code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_code (code)
);

-- OAuth providers table
CREATE TABLE IF NOT EXISTS oauth_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider ENUM('google','github') NOT NULL,
    provider_id VARCHAR(200) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_provider (provider, provider_id),
    INDEX idx_user (user_id)
);

-- Add avatar_url column to users for OAuth profile pictures
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(500) NULL;
