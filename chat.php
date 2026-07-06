<?php
// chat.php — AI Chat Interface
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Auth gate — must be logged in
if (empty($_SESSION['user_id'])) {
    header('Location: ' . SITE_URL . '/login?redirect=' . urlencode(SITE_URL . '/chat'));
    exit;
}

// Verification gate
$_vCheck = db()->prepare("SELECT verified FROM users WHERE id = ? LIMIT 1");
$_vCheck->execute([$_SESSION['user_id']]);
$_vRow = $_vCheck->fetch();
if ($_vRow && !$_vRow['verified'] && empty($_SESSION['user_verified'])) {
    header('Location: ' . SITE_URL . '/verify'); exit;
}
$_SESSION['user_verified'] = 1;

$currentUser = [
    'id'    => $_SESSION['user_id'],
    'name'  => $_SESSION['user_name'] ?? 'User',
    'email' => $_SESSION['user_email'] ?? '',
    'color' => $_SESSION['user_color'] ?? '#00E5FF',
    'role'  => $_SESSION['user_role'] ?? 'user',
];
// Fetch fresh credits
$_credRow = db()->prepare("SELECT chat_credits FROM users WHERE id = ? LIMIT 1");
$_credRow->execute([$currentUser['id']]);
$currentUser['credits'] = (int)($_credRow->fetchColumn() ?? 0);
$isAdmin = $currentUser['role'] === 'admin';

$isWelcome = isset($_GET['welcome']);

$pageTitle = 'AI Chat — Ask About AI Tools';
$pageDesc  = 'Chat with our AI assistant about AI tools and models. Get personalized recommendations.';

$prefillQ = sanitize($_GET['q'] ?? '');

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-content">
<?php
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- User bar -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:.75rem 1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div style="display:flex;align-items:center;gap:.75rem;">
            <div style="width:34px;height:34px;border-radius:50%;background:<?= $currentUser['color'] ?>22;border:2px solid <?= $currentUser['color'] ?>44;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:800;color:<?= $currentUser['color'] ?>;">
                <?= strtoupper(substr($currentUser['name'],0,2)) ?>
            </div>
            <div>
                <div style="font-size:.85rem;font-weight:600;color:#e2e8f0;">
                    <?= $isWelcome ? '👋 Welcome, ' : '' ?><strong><?= e($currentUser['name']) ?></strong>
                </div>
                <div style="font-size:.7rem;color:#475569;"><?= e($currentUser['email']) ?></div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
            <!-- Credit badge -->
            <?php if (!$isAdmin): ?>
            <div id="credit-badge" style="display:flex;align-items:center;gap:.375rem;background:<?= $currentUser['credits'] > 5 ? 'rgba(0,229,255,.08)' : ($currentUser['credits'] > 0 ? 'rgba(255,159,28,.1)' : 'rgba(255,60,172,.1)') ?>;border:1px solid <?= $currentUser['credits'] > 5 ? 'rgba(0,229,255,.2)' : ($currentUser['credits'] > 0 ? 'rgba(255,159,28,.3)' : 'rgba(255,60,172,.3)') ?>;border-radius:8px;padding:.3rem .75rem;">
                <span style="font-size:.85rem;"><?= $currentUser['credits'] > 5 ? '💬' : ($currentUser['credits'] > 0 ? '⚠️' : '🚫') ?></span>
                <span id="credit-count" style="font-family:'JetBrains Mono',monospace;font-size:.8rem;font-weight:700;color:<?= $currentUser['credits'] > 5 ? '#00E5FF' : ($currentUser['credits'] > 0 ? '#FF9F1C' : '#FF3CAC') ?>;"><?= $currentUser['credits'] ?></span>
                <span style="font-size:.7rem;color:#475569;">credits</span>
            </div>
            <?php else: ?>
            <div style="display:flex;align-items:center;gap:.375rem;background:rgba(0,255,148,.08);border:1px solid rgba(0,255,148,.2);border-radius:8px;padding:.3rem .75rem;">
                <span style="font-size:.75rem;">♾️</span>
                <span style="font-size:.75rem;color:#00FF94;font-weight:700;">Unlimited</span>
            </div>
            <?php endif; ?>
            <a href="<?= SITE_URL ?>/logout" style="font-size:.75rem;color:#475569;text-decoration:none;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);padding:.3rem .75rem;border-radius:6px;" onmouseover="this.style.color='#FF3CAC'" onmouseout="this.style.color='#475569'">
                Sign out
            </a>
        </div>
    </div>

    <?php if ($currentUser['credits'] <= 0 && !$isAdmin): ?>
    <!-- No credits banner -->
    <div id="no-credits-banner" style="background:rgba(255,60,172,.08);border:1px solid rgba(255,60,172,.3);border-radius:12px;padding:1.25rem 1.5rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
        <div style="font-size:1.5rem;">🚫</div>
        <div style="flex:1;">
            <div style="font-weight:700;color:#FF3CAC;margin-bottom:.25rem;">You've used all your chat credits</div>
            <div style="font-size:.82rem;color:#94a3b8;">Contact the admin to get more credits, or check back later.</div>
        </div>
        <a href="mailto:<?= ADMIN_EMAIL ?>" style="background:rgba(255,60,172,.15);border:1px solid rgba(255,60,172,.4);color:#FF3CAC;padding:.45rem 1rem;border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;">
            Request Credits →
        </a>
    </div>
    <?php endif; ?>

    <?php if ($isWelcome): ?>
    <div style="background:linear-gradient(135deg,rgba(0,229,255,.08),rgba(123,47,255,.08));border:1px solid rgba(0,229,255,.2);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.875rem;">
        <div style="font-size:1.5rem;">🎉</div>
        <div>
            <div style="font-weight:700;color:#fff;font-size:.9rem;margin-bottom:.2rem;">Account created successfully!</div>
            <div style="font-size:.78rem;color:#64748b;">You now have access to AI Chat. Start by asking about any AI tool below.</div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center gap-2 mb-3"
             style="background:rgba(0,229,255,0.08);border:1px solid rgba(0,229,255,0.2);
                    color:var(--cyan);padding:4px 14px;border-radius:999px;font-size:0.75rem;" class="mono">
            ✨ Powered by Gemini 2.0 Flash
        </div>
        <h1 class="section-title text-3xl mb-2">AI <span>Chat</span></h1>
        <p style="color:var(--text-muted);font-size:0.9rem;">
            Ask about AI tools, models, and get personalized recommendations.
        </p>
    </div>

    <!-- Chat Container -->
    <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:16px;overflow:hidden;height:72vh;display:flex;flex-direction:column;">

        <!-- Chat messages area -->
        <div id="chat-messages" style="flex:1;overflow-y:auto;padding:1.5rem;scroll-behavior:smooth;">

            <!-- Welcome message -->
            <div class="chat-msg-ai flex gap-3 mb-4" id="welcome-msg">
                <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" class="w-8 h-8 rounded-full flex-shrink-0" style="object-fit:cover;">
                <div>
                    <div class="chat-bubble-ai" style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:0 12px 12px 12px;padding:1rem 1.25rem;max-width:580px;">
                        <p style="color:var(--text-primary);font-size:0.9rem;line-height:1.7;margin-bottom:0.75rem;">
                            👋 Hi! I'm <strong style="color:var(--cyan);">AIToolsBot</strong> — powered by Gemini. I can help you find the best AI tools, compare models, and answer AI-related questions.
                        </p>
                        <p style="color:var(--text-muted);font-size:0.85rem;line-height:1.6;">
                            I can help you:
                        </p>
                        <ul style="color:var(--text-muted);font-size:0.85rem;line-height:1.8;list-style:none;margin-top:0.5rem;">
                            <li>🔍 Find the best AI tool for your use case</li>
                            <li>⚖️ Compare AI models side-by-side</li>
                            <li>💰 Discover free AI tools</li>
                            <li>🎯 Get personalized recommendations</li>
                        </ul>
                        <p style="color:var(--text-muted);font-size:0.82rem;margin-top:0.75rem;font-style:italic;">
                            Note: I only answer AI-related questions.
                        </p>
                    </div>
                    <div style="font-size:0.7rem;color:var(--dim);margin-top:4px;padding-left:4px;">AIToolsBot · just now</div>
                </div>
            </div>
        </div>

        <!-- Suggested questions -->
        <div id="suggestions" style="padding:0.875rem 1.5rem;border-top:1px solid var(--border);display:flex;gap:0.5rem;flex-wrap:wrap;background:var(--bg-secondary);">
            <?php
            $suggestions = [
                'Best free AI for coding?',
                'Compare ChatGPT vs Claude',
                'Best AI for image generation?',
                'Free alternatives to Midjourney?',
                'Fastest AI model available?',
            ];
            foreach ($suggestions as $s):
            ?>
            <button onclick="sendSuggestion(this)"
                    data-msg="<?= e($s) ?>"
                    style="background:var(--bg-card);border:1px solid var(--border);color:var(--text-muted);
                           padding:5px 12px;border-radius:999px;font-size:0.75rem;cursor:pointer;
                           transition:all 0.2s;font-family:'DM Sans',sans-serif;"
                    onmouseover="this.style.borderColor='var(--cyan)';this.style.color='var(--cyan)';"
                    onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)';">
                <?= e($s) ?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Input area -->
        <div style="padding:1rem 1.5rem;border-top:1px solid var(--border);background:var(--bg-card);">
            <div class="flex gap-3 items-end">
                <textarea id="chat-input"
                          placeholder="Ask about AI tools... (e.g. 'Best AI for video editing?')"
                          rows="1"
                          style="flex:1;background:var(--bg-secondary);border:1px solid var(--border);
                                 color:var(--text-primary);border-radius:10px;padding:0.75rem 1rem;
                                 font-size:0.9rem;font-family:'DM Sans',sans-serif;
                                 resize:none;overflow:hidden;max-height:120px;line-height:1.5;
                                 transition:border-color 0.2s;"
                          onfocus="this.style.borderColor='var(--cyan)';this.style.boxShadow='0 0 0 3px rgba(0,229,255,0.1)'"
                          onblur="this.style.borderColor='var(--border)';this.style.boxShadow='none'"
                          onkeydown="handleKeyDown(event)"
                          oninput="autoResize(this)"></textarea>

                <button id="send-btn" onclick="sendMessage()"
                        style="background:linear-gradient(135deg,var(--cyan),var(--purple));
                               border:none;border-radius:10px;width:44px;height:44px;
                               cursor:pointer;flex-shrink:0;display:flex;align-items:center;
                               justify-content:center;transition:all 0.2s;font-size:1rem;">
                    ↑
                </button>
            </div>
            <div style="font-size:0.7rem;color:var(--dim);margin-top:6px;text-align:center;">
                Press <kbd style="background:var(--bg-secondary);border:1px solid var(--border);padding:1px 5px;border-radius:3px;font-size:0.68rem;">Enter</kbd> to send ·
                <kbd style="background:var(--bg-secondary);border:1px solid var(--border);padding:1px 5px;border-radius:3px;font-size:0.68rem;">Shift+Enter</kbd> for new line
            </div>
        </div>
    </div>

    <!-- Disclaimer -->
    <p style="text-align:center;font-size:0.72rem;color:var(--dim);margin-top:1rem;">
        AIToolsBot may make mistakes. Always verify AI tool information on the official websites.
    </p>
</div>

<style>
@keyframes typing-dot {
    0%, 100% { opacity: 0.3; transform: translateY(0); }
    50% { opacity: 1; transform: translateY(-3px); }
}
.typing-dot { animation: typing-dot 1s infinite; }
.typing-dot:nth-child(2) { animation-delay: 0.15s; }
.typing-dot:nth-child(3) { animation-delay: 0.3s; }

.chat-bubble-user {
    background: linear-gradient(135deg, rgba(0,229,255,0.12), rgba(123,47,255,0.12));
    border: 1px solid rgba(0,229,255,0.25);
    border-radius: 12px 0 12px 12px;
    padding: 0.875rem 1.1rem;
    max-width: 580px;
    color: var(--text-primary);
    font-size: 0.9rem;
    line-height: 1.6;
}

.ai-response-content strong { color: var(--cyan); }
.ai-response-content ul { list-style: disc; padding-left: 1.25rem; margin-top: 0.5rem; }
.ai-response-content li { margin-bottom: 0.25rem; color: var(--text-muted); font-size: 0.875rem; line-height: 1.6; }
.ai-response-content p { margin-bottom: 0.5rem; }
.ai-response-content code { background: rgba(0,229,255,0.1); padding: 1px 6px; border-radius: 4px; font-family: 'JetBrains Mono',monospace; font-size: 0.82rem; color: var(--cyan); }
</style>

<script>
const SITE_URL = '<?= SITE_URL ?>';
let conversationHistory = [];
let isLoading = false;

const messagesEl  = document.getElementById('chat-messages');
const inputEl     = document.getElementById('chat-input');
const sendBtn     = document.getElementById('send-btn');
const suggestionsEl = document.getElementById('suggestions');

// Prefill from URL query
<?php if ($prefillQ): ?>
window.addEventListener('load', () => {
    inputEl.value = <?= json_encode($prefillQ) ?>;
    setTimeout(() => sendMessage(), 500);
});
<?php endif; ?>

function autoResize(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

function handleKeyDown(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function sendSuggestion(btn) {
    inputEl.value = btn.dataset.msg;
    suggestionsEl.style.display = 'none';
    sendMessage();
}

function formatAIText(text) {
    // Markdown-lite formatting
    text = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    text = text.replace(/\*(.*?)\*/g, '<em>$1</em>');
    text = text.replace(/`(.*?)`/g, '<code>$1</code>');
    text = text.replace(/^#{1,3}\s(.+)$/gm, '<strong style="color:var(--text-primary);display:block;margin-bottom:4px;">$1</strong>');
    text = text.replace(/^[-*]\s(.+)$/gm, '<li>$1</li>');
    text = text.replace(/(<li>[\s\S]+?<\/li>)+/g, '<ul>$&</ul>');
    text = text.replace(/\n\n/g, '<br><br>');
    text = text.replace(/\n/g, '<br>');
    return '<div class="ai-response-content">' + text + '</div>';
}

function appendMessage(role, content, tokensIn, tokensOut) {
    const time = new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});

    if (role === 'user') {
        messagesEl.insertAdjacentHTML('beforeend', `
            <div class="flex justify-end gap-3 mb-4">
                <div>
                    <div class="chat-bubble-user">${escHtml(content)}</div>
                    <div style="font-size:0.7rem;color:var(--dim);margin-top:4px;text-align:right;padding-right:4px;">You · ${time}</div>
                </div>
                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                     style="background:linear-gradient(135deg,#1A2540,#334155);font-size:0.875rem;">👤</div>
            </div>`);
    } else {
        const tokenInfo = (tokensIn || tokensOut)
            ? `<span style="font-family:'JetBrains Mono',monospace;font-size:.62rem;color:#334155;margin-left:.5rem;" title="Tokens used">↑${tokensIn||0} ↓${tokensOut||0}</span>`
            : '';
        var logo = '<?= SITE_LOGO ?>';
        messagesEl.insertAdjacentHTML('beforeend', `
            <div class="flex gap-3 mb-4">
                <img src="${logo}" class="w-8 h-8 rounded-full flex-shrink-0" style="object-fit:cover;">
                <div>
                    <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:0 12px 12px 12px;padding:1rem 1.25rem;max-width:580px;">
                        ${formatAIText(content)}
                    </div>
                    <div style="font-size:0.7rem;color:var(--dim);margin-top:4px;padding-left:4px;">AiZy AI · ${time}${tokenInfo}</div>
                </div>
            </div>`);
    }
    messagesEl.scrollTop = messagesEl.scrollHeight;
}

function showTyping() {
    var logo = '<?= SITE_LOGO ?>';
    messagesEl.insertAdjacentHTML('beforeend', `
        <div id="typing-indicator" class="flex gap-3 mb-4">
            <img src="${logo}" class="w-8 h-8 rounded-full flex-shrink-0" style="object-fit:cover;">
            <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:0 12px 12px 12px;
                        padding:1rem 1.25rem;display:flex;gap:4px;align-items:center;">
                <span class="typing-dot" style="width:6px;height:6px;border-radius:50%;background:var(--cyan);display:inline-block;"></span>
                <span class="typing-dot" style="width:6px;height:6px;border-radius:50%;background:var(--cyan);display:inline-block;"></span>
                <span class="typing-dot" style="width:6px;height:6px;border-radius:50%;background:var(--cyan);display:inline-block;"></span>
            </div>
        </div>`);
    messagesEl.scrollTop = messagesEl.scrollHeight;
}

function removeTyping() {
    document.getElementById('typing-indicator')?.remove();
}

function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

async function sendMessage() {
    if (isLoading) return;
    const msg = inputEl.value.trim();
    if (!msg) return;

    inputEl.value = '';
    inputEl.style.height = 'auto';
    isLoading = true;
    sendBtn.style.opacity = '0.5';
    suggestionsEl.style.display = 'none';

    conversationHistory.push({ role: 'user', content: msg });
    appendMessage('user', msg);
    showTyping();

    try {
        const res = await fetch(`${SITE_URL}/api/chat`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ messages: conversationHistory })
        });

        removeTyping();
        const data = await res.json();

        if (res.status === 402 || data.error === 'no_credits') {
            appendMessage('assistant', '🚫 You\'ve used all your chat credits. Please contact the admin to get more.');
            showNoCreditsUI();
        } else if (res.status === 401 || data.code === 'NOT_LOGGED_IN' || data.code === 'SESSION_EXPIRED') {
            appendMessage('assistant', '🔒 Session expired. Please <a href="<?= SITE_URL ?>/login" style="color:#00E5FF;">sign in again</a>.');
        } else if (data.error) {
            appendMessage('assistant', '⚠️ ' + (data.error === 'no_credits' ? 'No credits remaining.' : data.error));
        } else {
            conversationHistory.push({ role: 'assistant', content: data.message });
            appendMessage('assistant', data.message, data.tokens_in, data.tokens_out);
            if (typeof data.credits !== 'undefined') updateCreditBadge(data.credits, data.is_admin);
        }
    } catch (err) {
        removeTyping();
        appendMessage('assistant', '⚠️ Connection error. Please try again.');
    }

    isLoading = false;
    sendBtn.style.opacity = '1';
    inputEl.focus();
}

function updateCreditBadge(credits, isAdmin) {
    var badge = document.getElementById('credit-badge');
    var count = document.getElementById('credit-count');
    if (!badge || !count || isAdmin) return;
    count.textContent = credits;
    if (credits <= 0) {
        badge.style.background = 'rgba(255,60,172,.1)';
        badge.style.borderColor = 'rgba(255,60,172,.3)';
        count.style.color = '#FF3CAC';
        badge.querySelector('span').textContent = '🚫';
        showNoCreditsUI();
    } else if (credits <= 5) {
        badge.style.background = 'rgba(255,159,28,.1)';
        badge.style.borderColor = 'rgba(255,159,28,.3)';
        count.style.color = '#FF9F1C';
        badge.querySelector('span').textContent = '⚠️';
    }
}

function showNoCreditsUI() {
    // Disable input
    var input  = document.getElementById('chat-input');
    var btn    = document.getElementById('send-btn');
    if (input) { input.disabled = true; input.placeholder = 'No credits remaining — contact admin for more.'; }
    if (btn)   { btn.disabled = true; btn.style.opacity = '.35'; }
    // Show banner if not already visible
    var existing = document.getElementById('no-credits-banner');
    if (!existing) {
        var banner = document.createElement('div');
        banner.id = 'no-credits-banner';
        banner.style.cssText = 'background:rgba(255,60,172,.08);border:1px solid rgba(255,60,172,.3);border-radius:12px;padding:1rem 1.25rem;margin-top:1rem;display:flex;align-items:center;gap:.875rem;flex-wrap:wrap;';
        banner.innerHTML = '<span style="font-size:1.25rem;">🚫</span><div style="flex:1;"><div style="font-weight:700;color:#FF3CAC;margin-bottom:.25rem;">No credits remaining</div><div style="font-size:.8rem;color:#94a3b8;">Contact admin at <a href="mailto:<?= ADMIN_EMAIL ?>" style="color:#FF3CAC;"><?= ADMIN_EMAIL ?></a> to get more credits.</div></div>';
        var chatBox = document.getElementById('chat-messages');
        if (chatBox && chatBox.parentNode) chatBox.parentNode.insertBefore(banner, chatBox.nextSibling);
    }
}

// Disable chat input on load if no credits
<?php if ($currentUser['credits'] <= 0 && !$isAdmin): ?>
document.addEventListener('DOMContentLoaded', function() { showNoCreditsUI(); });
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
