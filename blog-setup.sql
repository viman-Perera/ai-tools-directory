-- ============================================================
-- Blog Posts Table + Seed Data Migration
-- ============================================================

CREATE TABLE IF NOT EXISTS blog_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(300) NOT NULL,
    slug VARCHAR(300) NOT NULL UNIQUE,
    excerpt TEXT,
    content LONGTEXT NOT NULL,
    category VARCHAR(100) DEFAULT 'General',
    image_url VARCHAR(500),
    read_time VARCHAR(50) DEFAULT '5 min read',
    is_published TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_published (is_published),
    INDEX idx_created (created_at DESC)
);

-- ============================================================
-- Migrate existing static blog posts
-- ============================================================

INSERT IGNORE INTO blog_posts (title, slug, excerpt, content, category, image_url, read_time, is_published, created_at) VALUES
(
    'Top 10 AI Tools for Students in 2025',
    'top-ai-tools-for-students',
    'Discover the best free and freemium AI tools that every student should be using to supercharge their productivity, writing, and learning.',
    '<h2>Why Students Need AI Tools</h2>\n<p>Artificial intelligence is transforming education. From writing assistants to research helpers, AI tools can save students hours every week. Here are the top 10 tools you should know about.</p>\n\n<h2>1. ChatGPT – Best All-Around AI Assistant</h2>\n<p>ChatGPT by OpenAI remains the gold standard for students. Use it for essay brainstorming, explaining complex topics, summarizing papers, and even debugging code.</p>\n<ul>\n  <li><strong>Pricing:</strong> Free (GPT-3.5) / $20/mo (GPT-4)</li>\n  <li><strong>Best for:</strong> Writing, research, Q&A</li>\n</ul>\n\n<h2>2. Notion AI – Smart Note-Taking</h2>\n<p>Notion AI integrates directly into your workspace. Summarize meeting notes, auto-generate study guides, and organize your entire academic life.</p>\n<ul>\n  <li><strong>Pricing:</strong> Freemium</li>\n  <li><strong>Best for:</strong> Organization, note-taking</li>\n</ul>\n\n<h2>3. Perplexity AI – AI-Powered Research Engine</h2>\n<p>Unlike Google, Perplexity gives you direct answers with citations. Perfect for literature reviews and fact-checking.</p>\n<ul>\n  <li><strong>Pricing:</strong> Free</li>\n  <li><strong>Best for:</strong> Research, citations</li>\n</ul>\n\n<h2>4. Grammarly – AI Writing Assistant</h2>\n<p>Grammarly''s AI catches grammar errors, improves clarity, and even rewrites sentences for better impact. Essential for academic writing.</p>\n\n<h2>5. Consensus – AI for Academic Papers</h2>\n<p>Search peer-reviewed papers and get AI-synthesized answers from scientific literature. Ideal for research papers.</p>\n\n<h2>6. Otter.ai – AI Meeting Transcription</h2>\n<p>Record and transcribe lectures automatically. Otter.ai generates summaries and highlights key points so you never miss important information.</p>\n\n<h2>7. GitHub Copilot – AI Code Assistant</h2>\n<p>For CS students, Copilot is a game-changer. It suggests code completions in real-time, explains code, and helps you learn new languages faster.</p>\n\n<h2>8. Elicit – Research Workflow AI</h2>\n<p>Elicit helps you find papers, extract key information, and summarize findings. It''s designed specifically for academic research workflows.</p>\n\n<h2>9. Canva AI – Visual Content Creator</h2>\n<p>Create stunning presentations, infographics, and posters with AI-powered design tools. The free tier is incredibly generous.</p>\n\n<h2>10. Suno AI – AI Music Generator</h2>\n<p>Need background music for a presentation or project? Suno AI generates royalty-free music from text prompts in seconds.</p>\n\n<h2>Final Thoughts</h2>\n<p>These AI tools can give students a serious competitive advantage. Start with the free tiers and upgrade only when you find genuine value. The key is to use AI as a learning aid, not a replacement for thinking.</p>',
    'Productivity',
    'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=800&q=80',
    '6 min read',
    1,
    '2025-01-15 10:00:00'
),
(
    'Best Free AI Tools of 2025 (No Credit Card Required)',
    'best-free-ai-tools-2025',
    'A comprehensive guide to the best completely free AI tools available right now — no trials, no credit card, just pure AI power.',
    '<h2>The Best Free AI Tools Right Now</h2>\n<p>You don''t need to spend a dime to access powerful AI. Here''s our curated list of the best completely free AI tools in 2025.</p>\n\n<h2>Writing & Text AI</h2>\n<ul>\n  <li><strong>ChatGPT (Free Tier)</strong> – GPT-3.5 is still incredibly capable for most tasks</li>\n  <li><strong>Claude (Free Tier)</strong> – Anthropic''s model excels at nuanced writing and analysis</li>\n  <li><strong>Gemini</strong> – Google''s free tier offers multimodal capabilities</li>\n</ul>\n\n<h2>Image Generation AI</h2>\n<ul>\n  <li><strong>Adobe Firefly</strong> – Free credits monthly, commercial use allowed</li>\n  <li><strong>Stable Diffusion</strong> – Completely free, run locally or use free cloud services</li>\n  <li><strong>Canva AI</strong> – Free image generation within the Canva ecosystem</li>\n</ul>\n\n<h2>Code AI Tools</h2>\n<ul>\n  <li><strong>GitHub Copilot</strong> – Free for students and open source contributors</li>\n  <li><strong>Codeium</strong> – Fully free AI code completion for all developers</li>\n  <li><strong>Replit AI</strong> – Free AI coding environment in the browser</li>\n</ul>\n\n<h2>Research & Productivity</h2>\n<ul>\n  <li><strong>Perplexity AI</strong> – Free AI search with real-time web access</li>\n  <li><strong>Otter.ai</strong> – 300 free transcription minutes per month</li>\n  <li><strong>Notion AI</strong> – Limited free tier included with Notion free plan</li>\n</ul>\n\n<h2>Audio & Music</h2>\n<ul>\n  <li><strong>Suno AI</strong> – Generate free songs daily</li>\n  <li><strong>ElevenLabs</strong> – 10,000 characters/month free for voice synthesis</li>\n</ul>\n\n<h2>Pro Tips for Free Tiers</h2>\n<p>To maximize free AI tools: create accounts on multiple platforms, use different browsers for separate sessions, and combine tools to cover all your needs. Many platforms offer generous free tiers that are sufficient for personal use.</p>',
    'Free Tools',
    'https://images.unsplash.com/photo-1677442135703-1787eea5ce01?w=800&q=80',
    '8 min read',
    1,
    '2025-02-03 10:00:00'
),
(
    'Best AI Tools for Developers in 2025',
    'ai-tools-for-developers-2025',
    'From AI code completion to automated testing and documentation generation — the ultimate guide to AI tools for software developers.',
    '<h2>AI is Revolutionizing Software Development</h2>\n<p>In 2025, AI-powered coding tools are no longer optional — they''re a competitive necessity. Here are the top tools every developer should know.</p>\n\n<h2>Code Completion & Generation</h2>\n<p><strong>GitHub Copilot</strong> remains the industry leader with its deep integration into VS Code, JetBrains IDEs, and more. It generates entire functions, tests, and documentation from comments.</p>\n<p><strong>Cursor</strong> is the rising star — a fork of VS Code that integrates Claude and GPT-4 natively. Its \"chat with your codebase\" feature is genuinely transformative.</p>\n<p><strong>Codeium</strong> offers free, fast completions across 70+ languages with IDE plugins for everything.</p>\n\n<h2>Code Review & Debugging</h2>\n<p><strong>Tabnine</strong> focuses on privacy-first code completion and review, popular in enterprise environments.</p>\n\n<h2>Testing & Documentation</h2>\n<p>Use ChatGPT or Claude to auto-generate unit tests, write JSDoc/PHPDoc comments, and create README files from your code.</p>\n\n<h2>Deployment & DevOps</h2>\n<p><strong>Replit AI</strong> handles full-stack deployment in minutes — perfect for rapid prototyping.</p>\n\n<h2>The Future of AI-Assisted Development</h2>\n<p>The developers who will thrive are those who learn to collaborate with AI effectively — using it for boilerplate while focusing their own energy on architecture and creative problem-solving.</p>',
    'Development',
    'https://images.unsplash.com/photo-1587620962725-abab7fe55159?w=800&q=80',
    '7 min read',
    1,
    '2025-02-20 10:00:00'
),
(
    'AI Image Generators Compared: Which One Should You Use?',
    'ai-image-generators-compared',
    'Midjourney vs DALL-E 3 vs Stable Diffusion vs Adobe Firefly — an in-depth comparison of the top AI image generators in 2025.',
    '<h2>The AI Image Generation Landscape</h2>\n<p>AI image generation has exploded in capability and accessibility. But with so many options, which should you use? We break down the top four contenders.</p>\n\n<h2>Midjourney – Best for Artistic Quality</h2>\n<p>Midjourney consistently produces the most visually stunning results, especially for artistic and stylized content. Operates via Discord, which can feel awkward but is manageable.</p>\n<ul>\n  <li><strong>Pricing:</strong> $10–$120/mo</li>\n  <li><strong>Best for:</strong> Art, concept designs, marketing assets</li>\n  <li><strong>Weakness:</strong> No free tier, Discord-only interface</li>\n</ul>\n\n<h2>DALL-E 3 – Best for Accuracy</h2>\n<p>OpenAI''s DALL-E 3 (integrated into ChatGPT) excels at following complex, detailed prompts accurately. Great for precise illustrations and diagrams.</p>\n<ul>\n  <li><strong>Pricing:</strong> Included with ChatGPT Plus ($20/mo)</li>\n  <li><strong>Best for:</strong> Precise illustrations, text in images</li>\n</ul>\n\n<h2>Stable Diffusion – Best for Control & Privacy</h2>\n<p>Run entirely locally on your machine. No censorship, no usage limits, infinite customization through LoRA models and fine-tuning.</p>\n<ul>\n  <li><strong>Pricing:</strong> Free (requires GPU)</li>\n  <li><strong>Best for:</strong> Technical users wanting full control</li>\n</ul>\n\n<h2>Adobe Firefly – Best for Commercial Use</h2>\n<p>Trained entirely on licensed content, Firefly is safe for commercial projects. Integrates seamlessly with Photoshop and Illustrator.</p>\n<ul>\n  <li><strong>Pricing:</strong> Free credits / Included with Creative Cloud</li>\n  <li><strong>Best for:</strong> Professionals, commercial projects</li>\n</ul>\n\n<h2>Verdict</h2>\n<p>For pure aesthetics: Midjourney. For accuracy: DALL-E 3. For freedom: Stable Diffusion. For professionals: Adobe Firefly. Many power users subscribe to multiple platforms depending on the project.</p>',
    'Image AI',
    'https://images.unsplash.com/photo-1686191128892-3b37add4c844?w=800&q=80',
    '9 min read',
    1,
    '2025-03-05 10:00:00'
);
