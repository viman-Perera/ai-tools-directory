<?php
// includes/cookie-banner.php
// Include this at the bottom of footer.php before </body>
?>
<!-- ============================================================ COOKIE CONSENT SYSTEM -->
<style>
/* Cookie Banner */
#cookieBanner {
    position: fixed; bottom: 0; left: 0; right: 0; z-index: 9999;
    background: rgba(5,11,24,.97); backdrop-filter: blur(20px);
    border-top: 1px solid rgba(0,229,255,.25);
    padding: 1.25rem 1.5rem;
    transform: translateY(100%);
    transition: transform .4s cubic-bezier(.16,1,.3,1);
    box-shadow: 0 -8px 40px rgba(0,0,0,.6);
    pointer-events: none;
}
#cookieBanner.visible { transform: translateY(0); pointer-events: all; }

/* Cookie Modal */
#cookieModal {
    position: fixed; inset: 0; z-index: 10000;
    background: rgba(0,0,0,.7); backdrop-filter: blur(8px);
    display: flex; align-items: center; justify-content: center;
    padding: 1rem;
    opacity: 0; pointer-events: none;
    transition: opacity .3s ease;
}
#cookieModal.visible { opacity: 1; pointer-events: all; }
#cookieModalBox {
    background: #0D1526; border: 1px solid rgba(0,229,255,.2);
    border-radius: 16px; width: 100%; max-width: 540px;
    max-height: 90vh; overflow-y: auto;
    transform: scale(.95); transition: transform .3s ease;
}
#cookieModal.visible #cookieModalBox { transform: scale(1); }

/* Toggle Switch */
.cookie-toggle { position: relative; display: inline-block; width: 44px; height: 24px; flex-shrink: 0; }
.cookie-toggle input { opacity: 0; width: 0; height: 0; }
.cookie-slider {
    position: absolute; cursor: pointer; inset: 0;
    background: #1e293b; border-radius: 24px;
    transition: .3s; border: 1px solid #334155;
}
.cookie-slider:before {
    position: absolute; content: "";
    height: 18px; width: 18px; left: 2px; bottom: 2px;
    background: #64748b; border-radius: 50%; transition: .3s;
}
input:checked + .cookie-slider { background: rgba(0,229,255,.2); border-color: #00E5FF; }
input:checked + .cookie-slider:before { transform: translateX(20px); background: #00E5FF; }
input:disabled + .cookie-slider { opacity: .5; cursor: not-allowed; }

/* Buttons */
.cb-btn-primary {
    background: linear-gradient(135deg,#00E5FF,#7B2FFF);
    color: #fff; border: none; padding: .625rem 1.25rem;
    border-radius: 8px; font-weight: 600; cursor: pointer;
    font-size: .85rem; transition: opacity .2s; white-space: nowrap;
}
.cb-btn-primary:hover { opacity: .9; }
.cb-btn-outline {
    background: transparent; border: 1px solid rgba(255,255,255,.15);
    color: #94a3b8; padding: .625rem 1.25rem;
    border-radius: 8px; font-weight: 500; cursor: pointer;
    font-size: .85rem; transition: all .2s; white-space: nowrap;
}
.cb-btn-outline:hover { border-color: #00E5FF; color: #00E5FF; }
.cb-btn-reject {
    background: transparent; border: 1px solid rgba(255,60,172,.3);
    color: #FF3CAC; padding: .625rem 1.25rem;
    border-radius: 8px; font-weight: 500; cursor: pointer;
    font-size: .85rem; transition: all .2s; white-space: nowrap;
}
.cb-btn-reject:hover { background: rgba(255,60,172,.1); }
</style>

<!-- ====== COOKIE BANNER (bottom bar) ====== -->
<div id="cookieBanner" role="dialog" aria-label="Cookie Consent">
    <div style="max-width:1200px;margin:0 auto;display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;">
        <div style="font-size:1.5rem;flex-shrink:0;">🍪</div>
        <div style="flex:1;min-width:220px;">
            <div style="font-weight:700;color:#fff;font-size:.9rem;margin-bottom:3px;">We use cookies</div>
            <div style="font-size:.78rem;color:#94a3b8;line-height:1.5;">
                We use cookies to enhance your experience, analyze site traffic, and serve personalized content.
                <button onclick="openCookieModal()" style="background:none;border:none;color:#00E5FF;cursor:pointer;font-size:.78rem;padding:0;text-decoration:underline;">Manage preferences</button>
            </div>
        </div>
        <div style="display:flex;gap:.625rem;flex-wrap:wrap;flex-shrink:0;">
            <button class="cb-btn-reject" onclick="cookieAction('rejected_all')">Reject All</button>
            <button class="cb-btn-outline" onclick="openCookieModal()">⚙️ Customize</button>
            <button class="cb-btn-primary" onclick="cookieAction('accepted_all')">Accept All ✓</button>
        </div>
    </div>
</div>

<!-- ====== COOKIE PREFERENCES MODAL ====== -->
<div id="cookieModal" role="dialog" aria-modal="true" aria-label="Cookie Preferences">
    <div id="cookieModalBox">
        <!-- Header -->
        <div style="padding:1.5rem 1.5rem 1rem;border-bottom:1px solid rgba(255,255,255,.07);display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-family:'Syne',sans-serif;font-size:1.15rem;font-weight:800;color:#fff;">🍪 Cookie Preferences</div>
                <div style="font-size:.75rem;color:#64748b;margin-top:3px;">Last updated: <?= date('F j, Y') ?> · Version 1.0</div>
            </div>
            <button onclick="closeCookieModal()" style="background:rgba(255,255,255,.07);border:none;color:#94a3b8;width:32px;height:32px;border-radius:8px;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">✕</button>
        </div>

        <!-- Intro -->
        <div style="padding:1rem 1.5rem;font-size:.8rem;color:#94a3b8;line-height:1.6;background:rgba(0,229,255,.04);border-bottom:1px solid rgba(255,255,255,.06);">
            We respect your privacy. Choose which cookies you allow below. Your preferences are saved and can be changed at any time via the <strong style="color:#00E5FF;">🍪 Cookie Settings</strong> link in the footer.
        </div>

        <!-- Cookie Categories -->
        <div style="padding:1rem 1.5rem;display:flex;flex-direction:column;gap:.75rem;">

            <!-- Necessary -->
            <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
                    <div style="flex:1;">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:4px;">
                            <span style="font-size:.85rem;font-weight:700;color:#fff;">🔒 Strictly Necessary</span>
                            <span style="background:rgba(0,255,148,.1);color:#00FF94;font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:20px;border:1px solid rgba(0,255,148,.25);">ALWAYS ON</span>
                        </div>
                        <div style="font-size:.75rem;color:#64748b;line-height:1.5;">Required for the site to function. Includes session management, security tokens, and login state. Cannot be disabled.</div>
                    </div>
                    <label class="cookie-toggle">
                        <input type="checkbox" checked disabled id="toggleNecessary">
                        <span class="cookie-slider"></span>
                    </label>
                </div>
            </div>

            <!-- Analytics -->
            <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
                    <div style="flex:1;">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:4px;">
                            <span style="font-size:.85rem;font-weight:700;color:#fff;">📊 Analytics</span>
                            <span style="background:rgba(123,47,255,.1);color:#A78BFA;font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:20px;border:1px solid rgba(123,47,255,.25);">OPTIONAL</span>
                        </div>
                        <div style="font-size:.75rem;color:#64748b;line-height:1.5;">Helps us understand how visitors use the site — page views, popular tools, traffic sources. All data is anonymized.</div>
                        <div style="font-size:.7rem;color:#475569;margin-top:4px;">Tools: Google Analytics, internal page tracking</div>
                    </div>
                    <label class="cookie-toggle">
                        <input type="checkbox" id="toggleAnalytics">
                        <span class="cookie-slider"></span>
                    </label>
                </div>
            </div>

            <!-- Marketing -->
            <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
                    <div style="flex:1;">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:4px;">
                            <span style="font-size:.85rem;font-weight:700;color:#fff;">📢 Marketing & Ads</span>
                            <span style="background:rgba(255,159,28,.1);color:#FF9F1C;font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:20px;border:1px solid rgba(255,159,28,.25);">OPTIONAL</span>
                        </div>
                        <div style="font-size:.75rem;color:#64748b;line-height:1.5;">Used to show relevant ads and track ad performance. Enables personalized recommendations and retargeting.</div>
                        <div style="font-size:.7rem;color:#475569;margin-top:4px;">Tools: Google AdSense, affiliate tracking</div>
                    </div>
                    <label class="cookie-toggle">
                        <input type="checkbox" id="toggleMarketing">
                        <span class="cookie-slider"></span>
                    </label>
                </div>
            </div>

            <!-- Preferences -->
            <div style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:1rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
                    <div style="flex:1;">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:4px;">
                            <span style="font-size:.85rem;font-weight:700;color:#fff;">⚙️ Preferences</span>
                            <span style="background:rgba(0,229,255,.1);color:#00E5FF;font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:20px;border:1px solid rgba(0,229,255,.2);">OPTIONAL</span>
                        </div>
                        <div style="font-size:.75rem;color:#64748b;line-height:1.5;">Remembers your settings like theme, language, filters, and recently viewed tools to personalize your experience.</div>
                        <div style="font-size:.7rem;color:#475569;margin-top:4px;">Tools: localStorage, session preferences</div>
                    </div>
                    <label class="cookie-toggle">
                        <input type="checkbox" id="togglePreferences">
                        <span class="cookie-slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div style="padding:1rem 1.5rem 1.5rem;border-top:1px solid rgba(255,255,255,.07);display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
            <div style="font-size:.72rem;color:#475569;">
                <a href="<?= SITE_URL ?>/privacy" style="color:#64748b;text-decoration:none;">Privacy Policy</a> ·
                <a href="<?= SITE_URL ?>/privacy#section-3" style="color:#64748b;text-decoration:none;">Cookie Policy</a>
            </div>
            <div style="display:flex;gap:.625rem;flex-wrap:wrap;">
                <button class="cb-btn-reject" onclick="cookieAction('rejected_all'); closeCookieModal();">Reject All</button>
                <button class="cb-btn-outline" onclick="saveCustomCookies()">Save Preferences</button>
                <button class="cb-btn-primary" onclick="cookieAction('accepted_all'); closeCookieModal();">Accept All ✓</button>
            </div>
        </div>
    </div>
</div>

<!-- ====== COOKIE SETTINGS FLOATING BUTTON ====== -->
<button id="cookieSettingsBtn" onclick="reopenCookieBanner()"
    title="Cookie Settings"
    style="position:fixed;bottom:1.25rem;left:1.25rem;z-index:8000;
           background:#0D1526;border:1px solid rgba(0,229,255,.3);
           color:#00E5FF;width:40px;height:40px;border-radius:50%;
           font-size:1.1rem;cursor:pointer;display:none;
           box-shadow:0 4px 20px rgba(0,0,0,.4);transition:all .2s;"
    onmouseover="this.style.transform='scale(1.1)'"
    onmouseout="this.style.transform='scale(1)'">
    🍪
</button>

<script>
(function() {
    const COOKIE_KEY   = 'aitd_cookie_consent';
    const COOKIE_VER   = '1.0';
    const API_URL      = '<?= SITE_URL ?>/api/cookie-consent.php';
    const banner       = document.getElementById('cookieBanner');
    const modal        = document.getElementById('cookieModal');
    const settingsBtn  = document.getElementById('cookieSettingsBtn');

    // ---- Load saved consent ----
    function getConsent() {
        try { return JSON.parse(localStorage.getItem(COOKIE_KEY)) || null; }
        catch(e) { return null; }
    }
    function saveConsent(data) {
        localStorage.setItem(COOKIE_KEY, JSON.stringify({ ...data, version: COOKIE_VER, ts: Date.now() }));
    }

    // ---- Show/hide banner ----
    function showBanner() {
        setTimeout(() => banner.classList.add('visible'), 600);
        settingsBtn.style.display = 'none';
    }
    function hideBanner() {
        banner.classList.remove('visible');
        settingsBtn.style.display = 'flex';
        settingsBtn.style.alignItems = 'center';
        settingsBtn.style.justifyContent = 'center';
    }

    // ---- Modal ----
    window.openCookieModal = function() {
        const consent = getConsent();
        if (consent) {
            document.getElementById('toggleAnalytics').checked   = !!consent.analytics;
            document.getElementById('toggleMarketing').checked   = !!consent.marketing;
            document.getElementById('togglePreferences').checked = !!consent.preferences;
        }
        modal.classList.add('visible');
        document.body.style.overflow = 'hidden';
    };
    window.closeCookieModal = function() {
        modal.classList.remove('visible');
        document.body.style.overflow = '';
    };
    window.reopenCookieBanner = function() {
        openCookieModal();
    };

    // ---- Actions ----
    window.cookieAction = function(action) {
        let data;
        if (action === 'accepted_all') {
            data = { analytics:1, marketing:1, preferences:1, action:'accepted_all' };
            document.getElementById('toggleAnalytics').checked   = true;
            document.getElementById('toggleMarketing').checked   = true;
            document.getElementById('togglePreferences').checked = true;
        } else if (action === 'rejected_all') {
            data = { analytics:0, marketing:0, preferences:0, action:'rejected_all' };
            document.getElementById('toggleAnalytics').checked   = false;
            document.getElementById('toggleMarketing').checked   = false;
            document.getElementById('togglePreferences').checked = false;
        }
        saveConsent(data);
        sendToServer(data);
        hideBanner();
        showToast(action === 'accepted_all' ? '✅ All cookies accepted' : '🚫 Non-essential cookies rejected');
    };

    window.saveCustomCookies = function() {
        const data = {
            analytics:   document.getElementById('toggleAnalytics').checked   ? 1 : 0,
            marketing:   document.getElementById('toggleMarketing').checked   ? 1 : 0,
            preferences: document.getElementById('togglePreferences').checked ? 1 : 0,
            action:      'custom'
        };
        saveConsent(data);
        sendToServer(data);
        closeCookieModal();
        hideBanner();
        showToast('⚙️ Cookie preferences saved');
    };

    // ---- Send to server ----
    function sendToServer(data) {
        fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        }).catch(() => {});
    }

    // ---- Toast notification ----
    function showToast(msg) {
        const t = document.createElement('div');
        t.textContent = msg;
        t.style.cssText = 'position:fixed;bottom:5rem;right:1.5rem;z-index:99999;background:#0D1526;border:1px solid rgba(0,229,255,.3);color:#e2e8f0;padding:.625rem 1.25rem;border-radius:10px;font-size:.82rem;font-weight:500;box-shadow:0 8px 30px rgba(0,0,0,.5);transition:all .4s ease;opacity:0;transform:translateY(10px);';
        document.body.appendChild(t);
        setTimeout(() => { t.style.opacity='1'; t.style.transform='translateY(0)'; }, 50);
        setTimeout(() => { t.style.opacity='0'; setTimeout(() => t.remove(), 400); }, 3000);
    }

    // ---- Close modal on backdrop click ----
    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeCookieModal();
    });

    // ---- Init ----
    const existing = getConsent();
    if (!existing || existing.version !== COOKIE_VER) {
        showBanner();
    } else {
        hideBanner();
    }
})();
</script>
