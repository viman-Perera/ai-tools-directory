USE ai_tools_db;

-- Add user_id to favorites table
ALTER TABLE favorites ADD COLUMN IF NOT EXISTS user_id INT NULL;
ALTER TABLE favorites ADD COLUMN IF NOT EXISTS folder VARCHAR(100) DEFAULT 'General';
ALTER TABLE favorites ADD INDEX IF NOT EXISTS idx_user (user_id);

-- Make sure session_id is nullable (user-based favorites use user_id)
ALTER TABLE favorites MODIFY COLUMN session_id VARCHAR(100) NULL;
