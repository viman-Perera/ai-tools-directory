<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';

$pageTitle = 'Privacy Policy — ' . SITE_NAME;
$pageDesc  = 'Learn how ' . SITE_NAME . ' collects, uses, and protects your personal data.';
$canonicalUrl = SITE_URL . '/privacy';
include 'includes/header.php';
$lastUpdated = 'March 22, 2025';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    <!-- Header -->
    <div class="text-center mb-12">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#00E5FF22,#7B2FFF22);border:1px solid rgba(0,229,255,.3);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.75rem;margin:0 auto 1.25rem;">🔒</div>
        <h1 style="font-family:'Syne',sans-serif;font-size:2.5rem;font-weight:800;color:#fff;margin-bottom:.75rem;">Privacy Policy</h1>
        <p style="color:#64748b;font-size:.9rem;">Last updated: <?= $lastUpdated ?> &nbsp;·&nbsp; Version 1.0</p>
        <div style="margin-top:1rem;padding:.75rem 1.5rem;background:rgba(0,229,255,.05);border:1px solid rgba(0,229,255,.15);border-radius:10px;display:inline-block;font-size:.82rem;color:#94a3b8;">
            This policy applies to <strong style="color:#00E5FF;"><?= SITE_NAME ?></strong> and all its services.
        </div>
    </div>

    <!-- Table of Contents -->
    <div style="background:#0D1526;border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:1.5rem;margin-bottom:2.5rem;">
        <div style="font-weight:700;color:#fff;font-size:.9rem;margin-bottom:1rem;">📋 Table of Contents</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;">
            <?php $sections = [
                '1. Information We Collect',
                '2. How We Use Your Information',
                '3. Cookies & Tracking',
                '4. Data Sharing & Third Parties',
                '5. Data Retention',
                '6. Your Rights & Choices',
                '7. Children\'s Privacy',
                '8. Security',
                '9. Changes to This Policy',
                '10. Contact Us',
            ];
            foreach ($sections as $i => $s): ?>
            <a href="#section-<?= $i+1 ?>" style="color:#64748b;text-decoration:none;font-size:.82rem;padding:.25rem 0;transition:color .2s;" onmouseover="this.style.color='#00E5FF'" onmouseout="this.style.color='#64748b'"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Policy Content -->
    <?php
    $policyStyle = 'background:#0D1526;border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:2rem;margin-bottom:1.5rem;';
    $h2Style     = 'font-family:\'Syne\',sans-serif;font-size:1.15rem;font-weight:800;color:#fff;margin-bottom:1rem;display:flex;align-items:center;gap:.625rem;';
    $pStyle      = 'color:#94a3b8;line-height:1.8;font-size:.875rem;margin-bottom:.875rem;';
    $ulStyle     = 'color:#94a3b8;line-height:1.8;font-size:.875rem;padding-left:1.25rem;margin-bottom:.875rem;';
    $strongStyle = 'color:#e2e8f0;font-weight:600;';
    ?>

    <div id="section-1" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">📥 1. Information We Collect</h2>
        <p style="<?= $pStyle ?>">We collect information you provide directly and information collected automatically when you use our services.</p>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">Information you provide:</strong></p>
        <ul style="<?= $ulStyle ?>">
            <li><strong style="<?= $strongStyle ?>">Newsletter signup:</strong> Your email address when you subscribe to our newsletter.</li>
            <li><strong style="<?= $strongStyle ?>">Giveaway entries:</strong> Your name and email when you enter a giveaway.</li>
            <li><strong style="<?= $strongStyle ?>">Reviews & ratings:</strong> Your name, email, and review content when you submit a tool review.</li>
            <li><strong style="<?= $strongStyle ?>">AI Chat:</strong> Messages you send to our AI chatbot (stored anonymously by session).</li>
            <li><strong style="<?= $strongStyle ?>">Contact forms:</strong> Any information you send us via email or contact forms.</li>
        </ul>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">Information collected automatically:</strong></p>
        <ul style="<?= $ulStyle ?>">
            <li><strong style="<?= $strongStyle ?>">Usage data:</strong> Pages visited, tools viewed, search queries, click patterns.</li>
            <li><strong style="<?= $strongStyle ?>">Device info:</strong> Browser type, operating system, screen resolution, language.</li>
            <li><strong style="<?= $strongStyle ?>">IP address:</strong> Used for security, fraud prevention, and approximate location.</li>
            <li><strong style="<?= $strongStyle ?>">Cookies:</strong> Session identifiers, preferences, and analytics data (see Section 3).</li>
            <li><strong style="<?= $strongStyle ?>">Referral data:</strong> The website that referred you to us.</li>
        </ul>
    </div>

    <div id="section-2" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🎯 2. How We Use Your Information</h2>
        <p style="<?= $pStyle ?>">We use the information we collect for the following purposes:</p>
        <ul style="<?= $ulStyle ?>">
            <li><strong style="<?= $strongStyle ?>">Provide services:</strong> Display AI tool listings, enable search, run comparisons, and operate the AI chat.</li>
            <li><strong style="<?= $strongStyle ?>">Communications:</strong> Send newsletters, giveaway notifications, and transactional emails.</li>
            <li><strong style="<?= $strongStyle ?>">Improvements:</strong> Analyze usage patterns to improve site performance and content quality.</li>
            <li><strong style="<?= $strongStyle ?>">Security:</strong> Detect and prevent spam, fraud, and abuse.</li>
            <li><strong style="<?= $strongStyle ?>">Legal compliance:</strong> Comply with applicable laws and regulations.</li>
            <li><strong style="<?= $strongStyle ?>">Personalization:</strong> Remember your filters, preferences, and recently viewed tools (with your consent).</li>
        </ul>
        <p style="<?= $pStyle ?>">We do <strong style="color:#FF3CAC;">NOT</strong> sell, rent, or trade your personal information to third parties for their marketing purposes.</p>
    </div>

    <div id="section-3" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🍪 3. Cookies & Tracking</h2>
        <p style="<?= $pStyle ?>">We use cookies and similar tracking technologies. You can manage your cookie preferences at any time using the 🍪 button in the bottom-left corner of the site.</p>
        <div style="display:grid;gap:.75rem;margin-bottom:.875rem;">
            <?php $cookieTypes = [
                ['🔒', 'Strictly Necessary', 'Required for the site to function. Includes session tokens, CSRF protection, and login state. Cannot be disabled.', '#00FF94'],
                ['📊', 'Analytics', 'Help us understand how visitors use the site. Data is anonymized and used to improve content and performance.', '#A78BFA'],
                ['📢', 'Marketing & Advertising', 'Used to serve relevant ads via Google AdSense and track affiliate link performance.', '#FF9F1C'],
                ['⚙️', 'Preferences', 'Remember your settings, recently viewed tools, and UI preferences to personalize your experience.', '#00E5FF'],
            ];
            foreach ($cookieTypes as [$icon,$name,$desc,$color]): ?>
            <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:8px;padding:.875rem;">
                <div style="font-weight:600;color:#e2e8f0;font-size:.85rem;margin-bottom:4px;"><?= $icon ?> <?= $name ?></div>
                <div style="font-size:.78rem;color:#64748b;line-height:1.6;"><?= $desc ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <p style="<?= $pStyle ?>">We use Google Analytics (when analytics cookies are accepted) to track page views, traffic sources, and user behavior in aggregate. Data is processed by Google in accordance with their <a href="https://policies.google.com/privacy" target="_blank" style="color:#00E5FF;">Privacy Policy</a>.</p>
    </div>

    <div id="section-4" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🤝 4. Data Sharing & Third Parties</h2>
        <p style="<?= $pStyle ?>">We share data with trusted third-party services only as necessary to operate our platform:</p>
        <ul style="<?= $ulStyle ?>">
            <li><strong style="<?= $strongStyle ?>">OpenRouter / OpenAI:</strong> AI chat messages are processed via OpenRouter's API. Messages are not stored by us beyond session logs.</li>
            <li><strong style="<?= $strongStyle ?>">Google Analytics:</strong> Anonymized usage data when analytics cookies are accepted.</li>
            <li><strong style="<?= $strongStyle ?>">Google AdSense:</strong> Advertising cookies when marketing consent is given.</li>
            <li><strong style="<?= $strongStyle ?>">Hosting provider:</strong> Our web host processes data as part of site operations.</li>
        </ul>
        <p style="<?= $pStyle ?>">We may disclose information if required by law, court order, or government authority, or to protect the rights, safety, or property of <?= SITE_NAME ?> or its users.</p>
    </div>

    <div id="section-5" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">📅 5. Data Retention</h2>
        <p style="<?= $pStyle ?>">We retain your data for as long as necessary to provide our services:</p>
        <ul style="<?= $ulStyle ?>">
            <li><strong style="<?= $strongStyle ?>">Newsletter subscriptions:</strong> Until you unsubscribe.</li>
            <li><strong style="<?= $strongStyle ?>">Reviews:</strong> Until you request deletion or we remove the tool.</li>
            <li><strong style="<?= $strongStyle ?>">Giveaway entries:</strong> 90 days after the giveaway ends.</li>
            <li><strong style="<?= $strongStyle ?>">Chat logs:</strong> 30 days, stored anonymously by session ID.</li>
            <li><strong style="<?= $strongStyle ?>">Cookie consent records:</strong> 12 months.</li>
            <li><strong style="<?= $strongStyle ?>">IP addresses / access logs:</strong> 30 days for security purposes.</li>
        </ul>
    </div>

    <div id="section-6" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">✅ 6. Your Rights & Choices</h2>
        <p style="<?= $pStyle ?>">Depending on your location, you may have the following rights under GDPR, CCPA, or other applicable laws:</p>
        <ul style="<?= $ulStyle ?>">
            <li><strong style="<?= $strongStyle ?>">Access:</strong> Request a copy of the personal data we hold about you.</li>
            <li><strong style="<?= $strongStyle ?>">Correction:</strong> Request correction of inaccurate personal data.</li>
            <li><strong style="<?= $strongStyle ?>">Deletion:</strong> Request deletion of your personal data ("right to be forgotten").</li>
            <li><strong style="<?= $strongStyle ?>">Portability:</strong> Receive your data in a structured, machine-readable format.</li>
            <li><strong style="<?= $strongStyle ?>">Objection:</strong> Object to processing of your data for marketing purposes.</li>
            <li><strong style="<?= $strongStyle ?>">Cookie control:</strong> Manage cookie preferences at any time via the 🍪 button.</li>
            <li><strong style="<?= $strongStyle ?>">Unsubscribe:</strong> Opt out of newsletters via the unsubscribe link in any email.</li>
        </ul>
        <p style="<?= $pStyle ?>">To exercise any of these rights, contact us at <a href="mailto:<?= ADMIN_EMAIL ?>" style="color:#00E5FF;"><?= ADMIN_EMAIL ?></a>. We will respond within 30 days.</p>
    </div>

    <div id="section-7" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">👶 7. Children's Privacy</h2>
        <p style="<?= $pStyle ?>"><?= SITE_NAME ?> is not directed at children under the age of 13. We do not knowingly collect personal information from children under 13. If you are a parent or guardian and believe your child has provided us with personal information, please contact us immediately at <a href="mailto:<?= ADMIN_EMAIL ?>" style="color:#00E5FF;"><?= ADMIN_EMAIL ?></a> and we will delete such information.</p>
    </div>

    <div id="section-8" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🔐 8. Security</h2>
        <p style="<?= $pStyle ?>">We implement industry-standard security measures to protect your data:</p>
        <ul style="<?= $ulStyle ?>">
            <li>HTTPS encryption for all data in transit.</li>
            <li>Password hashing using bcrypt for all user accounts.</li>
            <li>CSRF token protection on all forms.</li>
            <li>Prepared SQL statements to prevent injection attacks.</li>
            <li>Rate limiting on API endpoints to prevent abuse.</li>
            <li>Regular security reviews and dependency updates.</li>
        </ul>
        <p style="<?= $pStyle ?>">Despite our best efforts, no method of transmission over the internet is 100% secure. We cannot guarantee absolute security but will notify affected users in the event of a data breach as required by applicable law.</p>
    </div>

    <div id="section-9" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🔄 9. Changes to This Policy</h2>
        <p style="<?= $pStyle ?>">We may update this Privacy Policy from time to time. When we make significant changes, we will update the "Last updated" date at the top of this page and, where appropriate, notify you by email or via a notice on the site.</p>
        <p style="<?= $pStyle ?>">Your continued use of <?= SITE_NAME ?> after any changes constitutes your acceptance of the updated policy. We encourage you to review this page periodically.</p>
    </div>

    <div id="section-10" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">📬 10. Contact Us</h2>
        <p style="<?= $pStyle ?>">If you have questions, concerns, or requests regarding this Privacy Policy or your personal data, please contact us:</p>
        <div style="background:rgba(0,229,255,.05);border:1px solid rgba(0,229,255,.15);border-radius:10px;padding:1.25rem;font-size:.875rem;">
            <div style="color:#fff;font-weight:700;margin-bottom:.5rem;"><?= SITE_NAME ?></div>
            <div style="color:#94a3b8;">📧 Email: <a href="mailto:<?= ADMIN_EMAIL ?>" style="color:#00E5FF;"><?= ADMIN_EMAIL ?></a></div>
            <div style="color:#94a3b8;margin-top:.25rem;">🌐 Website: <a href="<?= SITE_URL ?>/" style="color:#00E5FF;"><?= SITE_URL ?></a></div>
        </div>
        <p style="<?= $pStyle ?>;margin-top:.875rem;">We aim to respond to all privacy-related inquiries within <strong style="<?= $strongStyle ?>">30 business days</strong>.</p>
    </div>

    <!-- Related Links -->
    <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:2rem;">
        <a href="terms" style="flex:1;min-width:200px;padding:1.25rem;background:#0D1526;border:1px solid rgba(255,255,255,.08);border-radius:12px;text-decoration:none;text-align:center;transition:border-color .2s;" onmouseover="this.style.borderColor='rgba(0,229,255,.4)'" onmouseout="this.style.borderColor='rgba(255,255,255,.08)'">
            <div style="font-size:1.5rem;margin-bottom:.5rem;">📜</div>
            <div style="font-weight:700;color:#fff;font-size:.9rem;">Terms & Conditions</div>
            <div style="font-size:.75rem;color:#64748b;margin-top:3px;">Read our terms of service</div>
        </a>
        <a href="./" style="flex:1;min-width:200px;padding:1.25rem;background:#0D1526;border:1px solid rgba(255,255,255,.08);border-radius:12px;text-decoration:none;text-align:center;transition:border-color .2s;" onmouseover="this.style.borderColor='rgba(0,229,255,.4)'" onmouseout="this.style.borderColor='rgba(255,255,255,.08)'">
            <div style="font-size:1.5rem;margin-bottom:.5rem;">🏠</div>
            <div style="font-weight:700;color:#fff;font-size:.9rem;">Back to Home</div>
            <div style="font-size:.75rem;color:#64748b;margin-top:3px;">Browse AI tools</div>
        </a>
    </div>

</div>

<?php ?>
</div><!-- end page-content -->
<?php include 'includes/footer.php'; ?>
