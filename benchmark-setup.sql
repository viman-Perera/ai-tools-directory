-- ============================================================
-- AI Benchmark Tables
-- Run in phpMyAdmin → ai_tools_db → SQL tab
-- ============================================================

CREATE TABLE IF NOT EXISTS benchmark_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(300),
    icon VARCHAR(10) DEFAULT '📊',
    sort_order INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS benchmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    model_name VARCHAR(150) NOT NULL,
    provider VARCHAR(100),
    release_date DATE,
    logo_url VARCHAR(500),
    color VARCHAR(20) DEFAULT '#00E5FF',
    is_active TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS benchmark_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    benchmark_id INT NOT NULL,
    category_id INT NOT NULL,
    score DECIMAL(6,2) NOT NULL,
    max_score DECIMAL(6,2) DEFAULT 100,
    unit VARCHAR(30) DEFAULT '%',
    source_url VARCHAR(500),
    tested_date DATE,
    FOREIGN KEY (benchmark_id) REFERENCES benchmarks(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES benchmark_categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_score (benchmark_id, category_id)
);

-- ============================================================
-- Default benchmark categories
-- ============================================================
INSERT IGNORE INTO benchmark_categories (name, slug, description, icon, sort_order) VALUES
('MMLU', 'mmlu', 'Massive Multitask Language Understanding — tests knowledge across 57 subjects', '📚', 1),
('HumanEval', 'humaneval', 'Code generation benchmark — pass@1 on Python programming problems', '💻', 2),
('GSM8K', 'gsm8k', 'Grade school math problems requiring multi-step reasoning', '🔢', 3),
('HellaSwag', 'hellaswag', 'Commonsense NLI — sentence completion for everyday situations', '🧠', 4),
('TruthfulQA', 'truthfulqa', 'Measures how truthful and accurate model answers are', '✅', 5),
('ARC Challenge', 'arc', 'AI2 Reasoning Challenge — science questions requiring reasoning', '🔬', 6),
('MATH', 'math', 'Challenging competition math problems across multiple difficulty levels', '📐', 7),
('BBH', 'bbh', 'BIG-Bench Hard — 23 challenging tasks requiring multi-step reasoning', '🎯', 8),
('GPQA', 'gpqa', 'Graduate-level science questions written by domain experts', '🎓', 9),
('MT-Bench', 'mt-bench', 'Multi-turn conversation and instruction following quality', '💬', 10);

-- ============================================================
-- Sample benchmark data (top models)
-- ============================================================
INSERT IGNORE INTO benchmarks (model_name, provider, release_date, color, is_featured) VALUES
('GPT-4o', 'OpenAI', '2024-05-13', '#10a37f', 1),
('Claude 3.5 Sonnet', 'Anthropic', '2024-06-20', '#d97706', 1),
('Gemini 1.5 Pro', 'Google', '2024-02-15', '#4285f4', 1),
('Llama 3.1 405B', 'Meta', '2024-07-23', '#0668e1', 1),
('Mistral Large 2', 'Mistral', '2024-07-24', '#ff7000', 0),
('GPT-4o Mini', 'OpenAI', '2024-07-18', '#10a37f', 0),
('DeepSeek V3', 'DeepSeek', '2024-12-26', '#1a56db', 0),
('Gemini 1.5 Flash', 'Google', '2024-05-14', '#34a853', 0);

-- Scores (using model IDs 1-8, category IDs 1-10)
-- GPT-4o scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(1, 1, 88.7, 100), (1, 2, 90.2, 100), (1, 3, 91.3, 100),
(1, 4, 95.3, 100), (1, 5, 59.8, 100), (1, 6, 96.1, 100),
(1, 7, 76.6, 100), (1, 8, 83.1, 100), (1, 9, 53.6, 100), (1, 10, 9.0, 10);

-- Claude 3.5 Sonnet scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(2, 1, 88.3, 100), (2, 2, 92.0, 100), (2, 3, 93.7, 100),
(2, 4, 95.4, 100), (2, 5, 66.0, 100), (2, 6, 96.4, 100),
(2, 7, 71.1, 100), (2, 8, 86.8, 100), (2, 9, 59.4, 100), (2, 10, 9.2, 10);

-- Gemini 1.5 Pro scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(3, 1, 85.9, 100), (3, 2, 84.1, 100), (3, 3, 90.8, 100),
(3, 4, 92.4, 100), (3, 5, 60.3, 100), (3, 6, 88.3, 100),
(3, 7, 67.7, 100), (3, 8, 83.6, 100), (3, 9, 46.2, 100), (3, 10, 8.9, 10);

-- Llama 3.1 405B scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(4, 1, 88.6, 100), (4, 2, 89.0, 100), (4, 3, 89.0, 100),
(4, 4, 92.9, 100), (4, 5, 59.0, 100), (4, 6, 96.9, 100),
(4, 7, 73.8, 100), (4, 8, 85.7, 100), (4, 9, 50.7, 100), (4, 10, 8.7, 10);

-- Mistral Large 2 scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(5, 1, 84.0, 100), (5, 2, 92.1, 100), (5, 3, 93.0, 100),
(5, 4, 91.5, 100), (5, 5, 57.2, 100), (5, 6, 92.7, 100),
(5, 7, 65.8, 100), (5, 8, 77.6, 100), (5, 9, 39.4, 100), (5, 10, 8.6, 10);

-- GPT-4o Mini scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(6, 1, 82.0, 100), (6, 2, 87.2, 100), (6, 3, 87.3, 100),
(6, 4, 90.7, 100), (6, 5, 52.2, 100), (6, 6, 93.4, 100),
(6, 7, 70.2, 100), (6, 8, 75.8, 100), (6, 9, 40.2, 100), (6, 10, 8.3, 10);

-- DeepSeek V3 scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(7, 1, 88.5, 100), (7, 2, 89.9, 100), (7, 3, 89.9, 100),
(7, 4, 93.4, 100), (7, 5, 59.0, 100), (7, 6, 92.2, 100),
(7, 7, 75.7, 100), (7, 8, 86.5, 100), (7, 9, 59.1, 100), (7, 10, 8.8, 10);

-- Gemini 1.5 Flash scores
INSERT IGNORE INTO benchmark_scores (benchmark_id, category_id, score, max_score) VALUES
(8, 1, 78.9, 100), (8, 2, 74.3, 100), (8, 3, 86.2, 100),
(8, 4, 91.5, 100), (8, 5, 54.9, 100), (8, 6, 85.5, 100),
(8, 7, 54.9, 100), (8, 8, 72.0, 100), (8, 9, 35.5, 100), (8, 10, 8.2, 10);
