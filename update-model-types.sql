-- Database Update Script for new Model Types
-- Run this in phpMyAdmin on your production database

-- 1. Change the column to VARCHAR temporarily so we can update existing data without breaking the ENUM constraints
ALTER TABLE tools MODIFY COLUMN model_type VARCHAR(100) DEFAULT 'LLM (Large Language Model)';

-- 2. Update existing records from the old format to the new format
UPDATE tools SET model_type = 'LLM (Large Language Model)' WHERE model_type = 'LLM';
UPDATE tools SET model_type = 'Image Generation' WHERE model_type = 'Image';
UPDATE tools SET model_type = 'Video Generation' WHERE model_type = 'Video';
UPDATE tools SET model_type = 'Audio / Speech AI' WHERE model_type = 'Audio';
UPDATE tools SET model_type = 'Code Generation AI' WHERE model_type = 'Code';
-- 'Multimodal' maps to 'Multimodal AI'
UPDATE tools SET model_type = 'Multimodal AI' WHERE model_type = 'Multimodal';
-- Any tools that were marked 'Other' or anything else will default to 'LLM (Large Language Model)' to match the new strict ENUM list
UPDATE tools SET model_type = 'LLM (Large Language Model)' WHERE model_type NOT IN ('LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI');

-- 3. Lock the column with the new ENUM values
ALTER TABLE tools MODIFY COLUMN model_type ENUM('LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI') DEFAULT 'LLM (Large Language Model)';
