</div><!-- end .page-content -->

<!-- ============================================================ FOOTER -->
<?php renderAds('footer'); ?>
<footer style="border-top:1px solid var(--border);background:var(--bg-secondary);position:relative;z-index:1;" class="mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

            <!-- Brand -->
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center gap-2 mb-4">
                    <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>"
                         style="width:36px;height:36px;object-fit:contain;"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <div class="w-8 h-8 rounded-lg items-center justify-center text-sm"
                         style="display:none;background:linear-gradient(135deg,#00E5FF,#7B2FFF);">A</div>
                    <span class="nav-logo text-xl"><?= SITE_NAME ?></span>
                </div>
                <p style="color:var(--text-muted);font-size:0.875rem;line-height:1.7;max-width:340px;">
                    The most comprehensive AI tools directory. Discover, compare, and find the perfect AI tools to supercharge your workflow.
                </p>
                <!-- Newsletter -->
                <form action="<?= SITE_URL ?>/newsletter" method="POST" class="flex gap-2 mt-5" id="footerNewsletterForm">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="email" name="email" placeholder="Enter your email"
                           class="input-dark text-sm" style="max-width:220px;" required>
                    <button type="submit" class="btn-cyan whitespace-nowrap">Subscribe</button>
                </form>
                <div id="footerNewsletterMsg" style="display:none;margin-top:.625rem;font-size:.8rem;border-radius:8px;padding:.5rem .875rem;"></div>
                <!-- Social Links -->
                <div class="flex items-center gap-4 mt-6">
                    <a href="https://facebook.com/aizydigital" target="_blank" class="social-link" title="Facebook">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
                    </a>
                    <a href="https://linkedin.com/company/aizydigital" target="_blank" class="social-link" title="LinkedIn">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"></path><circle cx="4" cy="4" r="2"></circle></svg>
                    </a>
                    <a href="https://tiktok.com/@aizydigital" target="_blank" class="social-link" title="TikTok">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12a4 4 0 1 0 4 4V4h4a4 4 0 0 0 4 4v2a8 8 0 0 1-8-8H9v8z"></path></svg>
                    </a>
                </div>

                <style>
                    .social-link {
                        color: var(--text-muted);
                        transition: all 0.3s ease;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        width: 36px;
                        height: 36px;
                        border-radius: 10px;
                        background: rgba(255,255,255,0.03);
                        border: 1px solid rgba(255,255,255,0.06);
                    }
                    .social-link:hover {
                        color: var(--cyan);
                        background: rgba(0, 229, 255, 0.1);
                        border-color: rgba(0, 229, 255, 0.3);
                        transform: translateY(-2px);
                        box-shadow: 0 4px 15px rgba(0, 229, 255, 0.2);
                    }
                </style>
            </div>

            <!-- Explore -->
            <div>
                <h4 class="text-sm font-semibold mb-4" style="color:var(--text-primary);font-family:'Syne',sans-serif;">Explore</h4>
                <ul class="space-y-2" style="font-size:0.875rem;color:var(--text-muted);">
                    <li><a href="<?= SITE_URL ?>/tools" class="hover:text-cyan transition-colors">AI Tools</a></li>
                    <li><a href="<?= SITE_URL ?>/compare" class="hover:text-cyan transition-colors">Compare Models</a></li>
                    <li><a href="<?= SITE_URL ?>/benchmarks" class="hover:text-cyan transition-colors">📊 Benchmarks</a></li>
                    <li><a href="<?= SITE_URL ?>/deals" class="hover:text-cyan transition-colors">🏷️ Deals & Offers</a></li>
                    <li><a href="<?= SITE_URL ?>/giveaway" class="hover:text-cyan transition-colors">🎁 Giveaway</a></li>
                    <li><a href="<?= SITE_URL ?>/blog" class="hover:text-cyan transition-colors">Blog</a></li>
                    <li><a href="<?= SITE_URL ?>/submit" class="hover:text-cyan transition-colors font-bold" style="color:var(--cyan);">🚀 Submit Tool</a></li>
                    <li><a href="<?= SITE_URL ?>/about" class="hover:text-cyan transition-colors">About AiZy</a></li>
                    <li><a href="<?= SITE_URL ?>/faq" class="hover:text-cyan transition-colors">FAQ</a></li>
                </ul>
            </div>

            <!-- Categories -->
            <div>
                <h4 class="text-sm font-semibold mb-4" style="color:var(--text-primary);font-family:'Syne',sans-serif;">Categories</h4>
                <ul class="space-y-2" style="font-size:0.875rem;color:var(--text-muted);">
                    <li><a href="<?= SITE_URL ?>/category/writing" class="hover:text-cyan transition-colors">✍️ Writing</a></li>
                    <li><a href="<?= SITE_URL ?>/category/image-generation" class="hover:text-cyan transition-colors">🎨 Image Generation</a></li>
                    <li><a href="<?= SITE_URL ?>/category/coding" class="hover:text-cyan transition-colors">💻 Coding</a></li>
                    <li><a href="<?= SITE_URL ?>/category/video" class="hover:text-cyan transition-colors">🎬 Video</a></li>
                    <li><a href="<?= SITE_URL ?>/category/audio" class="hover:text-cyan transition-colors">🎵 Audio</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t mt-10 pt-6 flex flex-col md:flex-row justify-between items-center gap-4"
             style="border-color:var(--border);font-size:0.8rem;color:var(--text-muted);">
            <p>© <?= date('Y') ?> <?= SITE_NAME ?>. Built with AiZy for the AI community.</p>
            <div style="margin-top:.5rem;display:flex;align-items:center;justify-content:center;gap:1rem;flex-wrap:wrap;font-size:.78rem;">
                <a href="<?= SITE_URL ?>/privacy" style="color:#475569;text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#94a3b8'" onmouseout="this.style.color='#475569'">🔒 Privacy Policy</a>
                <span style="color:#334155;">·</span>
                <a href="<?= SITE_URL ?>/terms" style="color:#475569;text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#94a3b8'" onmouseout="this.style.color='#475569'">📜 Terms & Conditions</a>
                <span style="color:#334155;">·</span>
                <button onclick="reopenCookieBanner()" style="background:none;border:none;color:#475569;cursor:pointer;font-size:.78rem;padding:0;transition:color .2s;" onmouseover="this.style.color='#94a3b8'" onmouseout="this.style.color='#475569'">🍪 Cookie Settings</button>
            </div>
            <p class="mono" style="color:var(--dim); line-height: 1.6; max-width: 600px; margin-top: 1rem;">
                All product names, logos, and brands are property of their respective owners. 
                All company, product, and service names used in this website are for identification purposes only. 
                AiZy is not affiliated with OpenAI, Anthropic, or any AI company listed.
            </p>
        </div>
    </div>
</footer>

<!-- Back to top -->
<button onclick="window.scrollTo({top:0,behavior:'smooth'})"
        id="back-to-top"
        style="position:fixed;bottom:24px;right:24px;z-index:50;display:none;
               background:linear-gradient(135deg,var(--cyan),var(--purple));
               border:none;border-radius:50%;width:44px;height:44px;cursor:pointer;
               box-shadow:0 4px 20px rgba(0,229,255,0.3);color:#fff;font-size:1.1rem;">↑</button>

<script>
    // Back to top button
    const btt = document.getElementById('back-to-top');
    window.addEventListener('scroll', () => {
        btt.style.display = window.scrollY > 400 ? 'flex' : 'none';
    });
    btt.style.alignItems = 'center';
    btt.style.justifyContent = 'center';

    // Animate cards on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.style.opacity = '1';
                e.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.tool-card:not(.no-animate)').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.4s ease, transform 0.4s ease, border-color 0.25s ease, box-shadow 0.25s ease';
        observer.observe(card);
    });

// Close user dropdown on outside click
document.addEventListener('click', function(e) {
    var dd = document.getElementById('userDropdown');
    var wrap = document.getElementById('userMenuWrap');
    if (dd && wrap && !wrap.contains(e.target)) {
        dd.style.display = 'none';
        dd.classList.remove('open');
    }
});
var userDd = document.getElementById('userDropdown');
if (userDd) {
    var obs2 = new MutationObserver(function(m) {
        m.forEach(function(mu) {
            if (mu.attributeName === 'class') {
                userDd.style.display = userDd.classList.contains('open') ? 'block' : 'none';
            }
        });
    });
    obs2.observe(userDd, {attributes:true});
}
</script>
<?php include __DIR__ . '/cookie-banner.php'; ?>
<?php include __DIR__ . '/analytics-tracker.php'; ?>
<script>
// Newsletter AJAX submit
(function(){
  var form = document.getElementById('footerNewsletterForm');
  var msg  = document.getElementById('footerNewsletterMsg');
  if (!form) return;
  form.addEventListener('submit', function(e) {
    e.preventDefault();
    var btn   = form.querySelector('button[type="submit"]');
    var orig  = btn.textContent;
    btn.textContent = '…'; btn.disabled = true;
    fetch(form.action, {method:'POST', body: new FormData(form)})
      .then(function(r){ return r.json(); })
      .then(function(d) {
        msg.style.display = 'block';
        if (d.success) {
          msg.style.background = 'rgba(0,255,148,.08)';
          msg.style.border     = '1px solid rgba(0,255,148,.25)';
          msg.style.color      = '#00FF94';
          msg.textContent      = '✅ ' + d.message;
          form.reset();
        } else {
          msg.style.background = 'rgba(255,60,172,.08)';
          msg.style.border     = '1px solid rgba(255,60,172,.25)';
          msg.style.color      = '#FF3CAC';
          msg.textContent      = '⚠️ ' + d.message;
        }
        btn.textContent = orig; btn.disabled = false;
      })
      .catch(function() {
        msg.style.display = 'block';
        msg.style.color   = '#FF3CAC';
        msg.textContent   = '⚠️ Something went wrong. Please try again.';
        btn.textContent = orig; btn.disabled = false;
      });
  });
})();
</script>
<?php renderAdScript(); ?>
</body>
</html>
