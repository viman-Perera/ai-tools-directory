USE ai_tools_db;

-- ============================================================
-- CATEGORIES
-- ============================================================
INSERT INTO categories (name, slug, icon, description, sort_order) VALUES
('Writing & Content', 'writing', '✍️', 'AI tools for writing, copywriting, and content creation', 1),
('Image Generation', 'image-generation', '🎨', 'Create stunning images and art with AI', 2),
('Coding & Dev', 'coding', '💻', 'AI-powered coding assistants and developer tools', 3),
('Video & Animation', 'video', '🎬', 'AI video creation, editing and animation tools', 4),
('Audio & Music', 'audio', '🎵', 'AI audio generation, music, and voice tools', 5),
('Research & Learning', 'research', '🔬', 'AI tools for research, analysis, and education', 6),
('Productivity', 'productivity', '⚡', 'AI tools to supercharge your workflow', 7),
('Customer Support', 'customer-support', '💬', 'AI chatbots and customer service solutions', 8),
('Marketing & SEO', 'marketing', '📈', 'AI marketing, SEO, and analytics tools', 9),
('Data & Analytics', 'data', '📊', 'AI data analysis and business intelligence', 10),
('Design & UI', 'design', '🎭', 'AI design, UI/UX, and creative tools', 11),
('Translation & Language', 'language', '🌐', 'AI translation and multilingual tools', 12);

-- ============================================================
-- AI TOOLS (30+ sample tools)
-- ============================================================
INSERT INTO tools (name, slug, description, short_description, category_id, tags, pricing, website_url, logo_url, model_type, is_featured, is_trending) VALUES

-- Writing & Content (cat 1)
('ChatGPT', 'chatgpt', 'ChatGPT is a conversational AI by OpenAI that can write, code, explain, and assist with virtually any language task. Powered by GPT-4o, it is one of the most capable AI assistants available today, used by millions worldwide for brainstorming, writing, analysis, and customer support.', 'Conversational AI powerhouse for writing, coding, and analysis.', 1, '#writing,#coding,#research,#popular', 'Freemium', 'https://chat.openai.com', 'https://upload.wikimedia.org/wikipedia/commons/0/04/ChatGPT_logo.svg', 'LLM', 1, 1),

('Claude', 'claude', 'Claude is Anthropic\'s AI assistant known for its thoughtful, nuanced responses and strong reasoning capabilities. Excellent for long documents, coding, research, and ethical AI use cases. Claude 3.5 Sonnet leads many benchmarks.', 'Anthropic\'s safe and helpful AI for complex reasoning and long docs.', 1, '#writing,#coding,#research,#safe-ai', 'Freemium', 'https://claude.ai', 'https://upload.wikimedia.org/wikipedia/commons/8/8a/Claude_AI_logo.svg', 'LLM', 1, 1),

('Jasper AI', 'jasper-ai', 'Jasper is an enterprise AI writing assistant built for marketing teams. Create blog posts, social media content, ad copy, and product descriptions 10x faster. Includes brand voice, templates, and team collaboration features.', 'Enterprise AI writing platform for marketing teams.', 1, '#writing,#marketing,#content,#copywriting', 'Paid', 'https://jasper.ai', '', 'LLM', 1, 0),

('Copy.ai', 'copy-ai', 'Copy.ai is a free AI writing tool that generates marketing copy, blog posts, email campaigns, and social media content instantly. Over 90 templates and a simple interface make it accessible for anyone.', 'Free AI copywriting with 90+ templates.', 1, '#writing,#copywriting,#marketing,#free', 'Freemium', 'https://copy.ai', '', 'LLM', 0, 1),

('Notion AI', 'notion-ai', 'Notion AI integrates powerful AI directly into your Notion workspace. Summarize notes, auto-fill databases, write first drafts, and translate content without ever leaving your documents.', 'AI built right into your Notion workspace.', 7, '#productivity,#writing,#notes,#workspace', 'Freemium', 'https://notion.so/product/ai', '', 'LLM', 0, 1),

-- Image Generation (cat 2)
('Midjourney', 'midjourney', 'Midjourney is a leading AI image generation tool accessed via Discord or its web interface. Known for breathtaking artistic quality, painterly textures, and cinematic compositions, it is the go-to for designers and artists.', 'Premium AI art generation with stunning artistic quality.', 2, '#image,#art,#design,#creative', 'Paid', 'https://midjourney.com', '', 'Image', 1, 1),

('DALL-E 3', 'dall-e-3', 'DALL-E 3 by OpenAI generates highly detailed, photorealistic images from text prompts. Tightly integrated with ChatGPT, it understands nuanced descriptions and produces coherent scenes with text accuracy.', 'OpenAI\'s flagship image model integrated with ChatGPT.', 2, '#image,#art,#openai,#photorealistic', 'Freemium', 'https://openai.com/dall-e-3', '', 'Image', 1, 0),

('Stable Diffusion', 'stable-diffusion', 'Stable Diffusion is an open-source AI image model you can run locally or via APIs. Infinitely customizable through fine-tunes, LoRAs, and community models on CivitAI. Free to use with a GPU.', 'Free open-source image AI — run locally or in the cloud.', 2, '#image,#open-source,#free,#customizable', 'Free', 'https://stability.ai', '', 'Image', 0, 1),

('Adobe Firefly', 'adobe-firefly', 'Adobe Firefly is Adobe\'s family of creative AI models built into Photoshop, Illustrator, and Express. Designed for commercial safety with training on licensed images. Generative Fill transforms photo editing.', 'Adobe\'s commercial-safe AI built into Creative Cloud.', 2, '#image,#design,#adobe,#commercial', 'Freemium', 'https://firefly.adobe.com', '', 'Image', 1, 0),

('Leonardo AI', 'leonardo-ai', 'Leonardo AI offers production-ready AI image generation with fine-tuned models for game assets, product design, and concept art. Built-in upscaling, inpainting, and a community model library.', 'AI image platform for game devs and concept artists.', 2, '#image,#gamedev,#concept-art,#design', 'Freemium', 'https://leonardo.ai', '', 'Image', 0, 1),

-- Coding (cat 3)
('GitHub Copilot', 'github-copilot', 'GitHub Copilot is an AI pair programmer that suggests code, entire functions, and documentation in real time. Powered by OpenAI Codex and GPT-4, it integrates with VS Code, JetBrains, and more.', 'The world\'s most popular AI code assistant.', 3, '#coding,#github,#developer,#autocomplete', 'Paid', 'https://github.com/features/copilot', '', 'Code', 1, 1),

('Cursor', 'cursor', 'Cursor is an AI-first code editor built on VS Code. With multi-file context, codebase understanding, and natural language editing, it is rapidly becoming the favorite IDE for AI-native developers.', 'AI-native code editor with full codebase understanding.', 3, '#coding,#ide,#developer,#ai-native', 'Freemium', 'https://cursor.sh', '', 'Code', 1, 1),

('Replit AI', 'replit-ai', 'Replit AI brings AI-assisted coding to the browser. Ghostwriter completes code, explains errors, generates full projects, and helps you deploy instantly — no setup required.', 'Browser-based AI coding with instant deployment.', 3, '#coding,#browser,#free,#beginner', 'Freemium', 'https://replit.com', '', 'Code', 0, 0),

('Tabnine', 'tabnine', 'Tabnine is an AI code assistant that keeps your code private. Runs locally or on your cloud, supports 80+ languages, and integrates with all major IDEs. Enterprise-grade privacy.', 'Private AI code completion for enterprise teams.', 3, '#coding,#privacy,#enterprise,#all-languages', 'Freemium', 'https://tabnine.com', '', 'Code', 0, 0),

('Codeium', 'codeium', 'Codeium offers free AI-powered code completion and chat for 70+ languages. Faster than Copilot in many benchmarks, with a generous free tier and growing IDE support.', 'Fast, free AI code completion for 70+ languages.', 3, '#coding,#free,#fast,#autocomplete', 'Free', 'https://codeium.com', '', 'Code', 0, 1),

-- Video (cat 4)
('Runway ML', 'runway-ml', 'Runway is a professional AI video creation suite with Gen-2 video generation, inpainting, background removal, and motion brush. Trusted by major film studios and content creators worldwide.', 'Professional AI video generation used by film studios.', 4, '#video,#animation,#creative,#professional', 'Freemium', 'https://runwayml.com', '', 'Video', 1, 1),

('Pika', 'pika', 'Pika generates and edits videos from text or images with cinematic quality. Modify videos with natural language: change style, add motion, extend scenes. Fast and easy to use.', 'Text-to-video with easy natural language editing.', 4, '#video,#text-to-video,#creative,#easy', 'Freemium', 'https://pika.art', '', 'Video', 0, 1),

('Sora', 'sora', 'Sora by OpenAI is a groundbreaking text-to-video model capable of generating realistic 60-second videos. Still in limited access, it represents a massive leap in AI video quality.', 'OpenAI\'s revolutionary minute-long video generation model.', 4, '#video,#openai,#text-to-video,#groundbreaking', 'Freemium', 'https://openai.com/sora', '', 'Video', 1, 1),

('Synthesia', 'synthesia', 'Synthesia creates professional AI videos with realistic avatars from text scripts. Used by companies for training videos, product demos, and corporate communications in 120+ languages.', 'AI video with realistic avatars in 120+ languages.', 4, '#video,#avatar,#business,#training', 'Paid', 'https://synthesia.io', '', 'Video', 0, 0),

-- Audio (cat 5)
('ElevenLabs', 'elevenlabs', 'ElevenLabs offers the most realistic AI voice cloning and text-to-speech available. Clone any voice in seconds, generate audiobooks, dub videos into 29 languages, and create custom AI voices.', 'Most realistic AI voice cloning and TTS platform.', 5, '#audio,#voice,#tts,#cloning', 'Freemium', 'https://elevenlabs.io', '', 'Audio', 1, 1),

('Suno AI', 'suno-ai', 'Suno AI generates full songs with vocals, instrumentation, and lyrics from a text prompt in seconds. Create any genre — pop, jazz, metal, classical — with surprising musicality and quality.', 'Create full songs with vocals from a text prompt.', 5, '#audio,#music,#songwriting,#creative', 'Freemium', 'https://suno.ai', '', 'Audio', 1, 1),

('Udio', 'udio', 'Udio is an AI music generation platform that creates high-fidelity songs from text descriptions. Advanced control over style, mood, instruments, and structure sets it apart from competitors.', 'High-fidelity AI music generation with advanced controls.', 5, '#audio,#music,#hifi,#creative', 'Freemium', 'https://udio.com', '', 'Audio', 0, 1),

-- Research (cat 6)
('Perplexity AI', 'perplexity-ai', 'Perplexity AI is an AI-powered search engine that answers questions with cited, real-time sources. Perfect for research, fact-checking, and staying up-to-date. Combines search with LLM reasoning.', 'AI search engine with real-time cited answers.', 6, '#research,#search,#realtime,#facts', 'Freemium', 'https://perplexity.ai', '', 'LLM', 1, 1),

('Consensus', 'consensus', 'Consensus searches millions of peer-reviewed papers and extracts key scientific findings using AI. Get instant answers backed by real research evidence without reading full papers.', 'AI search for peer-reviewed scientific papers.', 6, '#research,#science,#academic,#papers', 'Freemium', 'https://consensus.app', '', 'LLM', 0, 0),

('Elicit', 'elicit', 'Elicit automates research workflows: find papers, extract key data into tables, summarize findings, and synthesize literature reviews. Used by researchers at top universities.', 'Automate literature reviews and research synthesis.', 6, '#research,#academic,#automation,#science', 'Freemium', 'https://elicit.com', '', 'LLM', 0, 0),

-- Productivity (cat 7)
('Otter AI', 'otter-ai', 'Otter.ai transcribes meetings in real time, identifies speakers, generates summaries, and extracts action items automatically. Works with Zoom, Google Meet, and Microsoft Teams.', 'Real-time meeting transcription and AI summaries.', 7, '#productivity,#meetings,#transcription,#notes', 'Freemium', 'https://otter.ai', '', 'Audio', 0, 0),

('Zapier AI', 'zapier-ai', 'Zapier AI automates workflows between 6,000+ apps using natural language. Build complex multi-step automations by describing what you want in plain English, no coding required.', 'AI-powered workflow automation for 6000+ apps.', 7, '#productivity,#automation,#nocode,#workflow', 'Freemium', 'https://zapier.com', '', 'LLM', 0, 0),

-- Marketing (cat 9)
('Surfer SEO', 'surfer-seo', 'Surfer SEO uses AI to analyze top-ranking pages and gives you real-time content scoring, keyword recommendations, and NLP-powered optimization to rank higher on Google.', 'AI SEO content optimization with real-time scoring.', 9, '#seo,#marketing,#content,#ranking', 'Paid', 'https://surferseo.com', '', 'LLM', 0, 0),

('AdCreative AI', 'adcreative-ai', 'AdCreative.ai generates high-converting ad creatives for Facebook, Google, Instagram, and LinkedIn. AI predicts which designs will perform best based on your industry and target audience.', 'AI generates high-converting ad creatives instantly.', 9, '#marketing,#ads,#creative,#conversion', 'Paid', 'https://adcreative.ai', '', 'Image', 0, 0),

-- Design (cat 11)
('Canva AI', 'canva-ai', 'Canva\'s Magic Suite brings AI to graphic design. Magic Write generates text, Magic Eraser removes objects, Text-to-Image creates graphics, and Magic Design auto-builds full presentations.', 'AI-powered graphic design for everyone.', 11, '#design,#graphics,#presentation,#easy', 'Freemium', 'https://canva.com', '', 'Multimodal', 1, 1),

('Figma AI', 'figma-ai', 'Figma AI adds intelligent features to the world\'s leading design tool. Auto-layout suggestions, design linting, content generation, and smart component swapping accelerate UI/UX workflows.', 'AI features inside the world\'s leading design tool.', 11, '#design,#ui,#ux,#figma', 'Freemium', 'https://figma.com', '', 'LLM', 0, 1),

-- Multimodal
('Gemini', 'gemini', 'Google Gemini is a multimodal AI that understands text, images, audio, video, and code. Gemini Ultra leads on many benchmarks and is deeply integrated into Google Workspace, Search, and Android.', 'Google\'s multimodal AI across text, image, audio and video.', 1, '#multimodal,#google,#coding,#research', 'Freemium', 'https://gemini.google.com', '', 'Multimodal', 1, 1),

('Grok', 'grok', 'Grok is xAI\'s AI assistant with real-time access to X (Twitter) data. Known for witty personality, fewer restrictions, and strong coding capabilities. Grok-2 competes with GPT-4 class models.', 'xAI\'s witty AI with real-time X/Twitter data access.', 1, '#llm,#realtime,#coding,#xai', 'Freemium', 'https://grok.x.ai', '', 'LLM', 0, 1);

-- ============================================================
-- AI MODELS FOR COMPARISON
-- ============================================================
INSERT INTO models (name, slug, provider, description, speed_score, accuracy_score, context_length, pricing_info, pricing_type, strengths, weaknesses, best_use_case) VALUES
('GPT-4o', 'gpt-4o', 'OpenAI', 'OpenAI\'s flagship multimodal model with vision, audio, and text capabilities.', 8, 9, '128K tokens', 'From $5/1M input tokens', 'Paid', 'Multimodal, excellent reasoning, broad knowledge, code generation', 'Can hallucinate, API costs add up', 'General assistant, coding, analysis, image understanding'),
('Claude 3.5 Sonnet', 'claude-35-sonnet', 'Anthropic', 'Anthropic\'s top model — leading on coding benchmarks and long document analysis.', 8, 9, '200K tokens', 'From $3/1M input tokens', 'Paid', 'Long context, coding, nuanced writing, safety', 'No real-time data, slower than GPT-4o-mini', 'Long documents, coding, professional writing'),
('Gemini 1.5 Pro', 'gemini-15-pro', 'Google', 'Google\'s multimodal model with the longest context window commercially available.', 7, 9, '1M tokens', 'From $3.5/1M input tokens', 'Paid', 'Massive context, multimodal, Google integration', 'Sometimes verbose, slower on complex tasks', 'Analyzing huge documents, video understanding, research'),
('Llama 3.1 405B', 'llama-31-405b', 'Meta', 'Meta\'s largest open-source model — rivals proprietary models on many benchmarks.', 6, 8, '128K tokens', 'Free (self-host)', 'Free', 'Open source, free, privacy, customizable', 'Requires GPU infrastructure, technical setup needed', 'Research, privacy-sensitive apps, custom fine-tuning'),
('Mistral Large', 'mistral-large', 'Mistral', 'Mistral\'s flagship model with European roots, strong multilingual and coding performance.', 8, 8, '128K tokens', 'From $2/1M input tokens', 'Paid', 'Fast, multilingual, competitive pricing', 'Smaller knowledge base than GPT-4', 'Multilingual apps, cost-effective API deployment'),
('GPT-4o mini', 'gpt-4o-mini', 'OpenAI', 'Lightweight GPT-4o variant — extremely fast and cheap while retaining strong capability.', 10, 7, '128K tokens', '$0.15/1M input tokens', 'Paid', 'Ultra fast, very cheap, good for simple tasks', 'Less capable than full GPT-4o', 'High-volume apps, chatbots, quick tasks'),
('Gemini Flash 1.5', 'gemini-flash-15', 'Google', 'Google\'s speed-optimized model — incredibly fast at very low cost.', 10, 7, '1M tokens', '$0.075/1M input tokens', 'Paid', 'Fastest inference, cheapest, huge context', 'Less accurate than Pro versions', 'High-throughput apps, real-time features'),
('DeepSeek V3', 'deepseek-v3', 'DeepSeek', 'Chinese AI powerhouse — matches GPT-4 class at a fraction of the API cost.', 7, 9, '128K tokens', '$0.27/1M input tokens', 'Paid', 'Low cost, excellent coding, strong reasoning', 'Data privacy concerns, Chinese jurisdiction', 'Cost-sensitive apps, coding assistants');

-- ============================================================
-- ADMIN USER (password: Admin@123)
-- ============================================================
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin', 'admin@aitoolsdir.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ============================================================
-- SAMPLE GIVEAWAY
-- ============================================================
INSERT INTO giveaways (title, description, prize, sponsor, end_date, is_active) VALUES
('Win ChatGPT Plus for 1 Year! 🎉', 'Enter our monthly giveaway and win a full year of ChatGPT Plus subscription (worth $240). Discover the best AI tools and win premium access to power your workflow!', 'ChatGPT Plus — 1 Year Subscription ($240 value)', 'AI Tools Directory', DATE_ADD(NOW(), INTERVAL 30 DAY), 1);

-- ============================================================
-- SAMPLE ADS
-- ============================================================
INSERT INTO ads (title, position, ad_type, image_url, redirect_url, is_active) VALUES
('Header Banner - Promote Your Tool', 'header', 'custom_image', '', 'https://aitoolsdir.com/advertise', 1),
('Sidebar Ad Slot', 'sidebar', 'custom_image', '', 'https://aitoolsdir.com/advertise', 1);
