<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';

$pageTitle = 'Terms & Conditions — ' . SITE_NAME;
$pageDesc  = 'Read the Terms and Conditions governing your use of ' . SITE_NAME . '.';
$canonicalUrl = SITE_URL . '/terms';
include 'includes/header.php';
$lastUpdated = 'March 22, 2025';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    <!-- Header -->
    <div class="text-center mb-12">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#7B2FFF22,#FF3CAC22);border:1px solid rgba(123,47,255,.3);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.75rem;margin:0 auto 1.25rem;">📜</div>
        <h1 style="font-family:'Syne',sans-serif;font-size:2.5rem;font-weight:800;color:#fff;margin-bottom:.75rem;">Terms & Conditions</h1>
        <p style="color:#64748b;font-size:.9rem;">Last updated: <?= $lastUpdated ?> &nbsp;·&nbsp; Effective immediately upon use</p>
        <div style="margin-top:1rem;padding:.75rem 1.5rem;background:rgba(255,60,172,.05);border:1px solid rgba(255,60,172,.15);border-radius:10px;display:inline-block;font-size:.82rem;color:#94a3b8;">
            By using <strong style="color:#FF3CAC;"><?= SITE_NAME ?></strong>, you agree to these terms. Please read carefully.
        </div>
    </div>

    <!-- Table of Contents -->
    <div style="background:#0D1526;border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:1.5rem;margin-bottom:2.5rem;">
        <div style="font-weight:700;color:#fff;font-size:.9rem;margin-bottom:1rem;">📋 Table of Contents</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;">
            <?php $sections = [
                '1. Acceptance of Terms',
                '2. Description of Service',
                '3. User Accounts & Conduct',
                '4. Content & Intellectual Property',
                '5. AI Chat Usage',
                '6. Third-Party Links & Tools',
                '7. Giveaways & Promotions',
                '8. Advertising & Affiliates',
                '9. Disclaimers',
                '10. Limitation of Liability',
                '11. Indemnification',
                '12. Termination',
                '13. Governing Law',
                '14. Changes to Terms',
                '15. Contact',
            ];
            foreach ($sections as $i => $s): ?>
            <a href="#term-<?= $i+1 ?>" style="color:#64748b;text-decoration:none;font-size:.82rem;padding:.25rem 0;transition:color .2s;" onmouseover="this.style.color='#A78BFA'" onmouseout="this.style.color='#64748b'"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    $policyStyle = 'background:#0D1526;border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:2rem;margin-bottom:1.5rem;';
    $h2Style     = 'font-family:\'Syne\',sans-serif;font-size:1.15rem;font-weight:800;color:#fff;margin-bottom:1rem;display:flex;align-items:center;gap:.625rem;';
    $pStyle      = 'color:#94a3b8;line-height:1.8;font-size:.875rem;margin-bottom:.875rem;';
    $ulStyle     = 'color:#94a3b8;line-height:1.8;font-size:.875rem;padding-left:1.25rem;margin-bottom:.875rem;';
    $strongStyle = 'color:#e2e8f0;font-weight:600;';
    ?>

    <div id="term-1" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">✅ 1. Acceptance of Terms</h2>
        <p style="<?= $pStyle ?>">By accessing or using <?= SITE_NAME ?> ("the Site", "we", "us", "our"), you confirm that you have read, understood, and agree to be bound by these Terms and Conditions and our <a href="privacy" style="color:#A78BFA;">Privacy Policy</a>.</p>
        <p style="<?= $pStyle ?>">If you do not agree to these terms, please do not use our services. These terms apply to all visitors, users, and anyone who accesses or uses the Site.</p>
        <p style="<?= $pStyle ?>">You must be at least <strong style="<?= $strongStyle ?>">13 years of age</strong> to use this service. If you are under 18, you must have parental or guardian consent.</p>
    </div>

    <div id="term-2" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🛠️ 2. Description of Service</h2>
        <p style="<?= $pStyle ?>"><?= SITE_NAME ?> is a directory and discovery platform for AI tools and models. We provide:</p>
        <ul style="<?= $ulStyle ?>">
            <li>A searchable, filterable directory of AI tools with descriptions and ratings.</li>
            <li>AI model comparison tools to help users make informed decisions.</li>
            <li>An AI-powered chat assistant for answering questions about AI tools.</li>
            <li>Giveaways, newsletters, and community features.</li>
            <li>Blog content and educational resources about AI.</li>
        </ul>
        <p style="<?= $pStyle ?>">We reserve the right to modify, suspend, or discontinue any part of the service at any time without prior notice. We will not be liable to you or any third party for any modification, suspension, or discontinuance of the service.</p>
    </div>

    <div id="term-3" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">👤 3. User Accounts & Conduct</h2>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">Acceptable Use:</strong> You agree to use <?= SITE_NAME ?> only for lawful purposes and in a manner that does not infringe the rights of others.</p>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">Prohibited conduct includes but is not limited to:</strong></p>
        <ul style="<?= $ulStyle ?>">
            <li>Submitting false, misleading, or defamatory tool reviews.</li>
            <li>Attempting to hack, scrape, or overload our servers.</li>
            <li>Using automated bots to interact with the site without permission.</li>
            <li>Submitting spam, malware, or malicious content via any form.</li>
            <li>Impersonating any person, company, or AI tool.</li>
            <li>Entering giveaways multiple times using fake identities.</li>
            <li>Using the AI chat to generate harmful, illegal, or offensive content.</li>
            <li>Attempting to extract our AI system prompts or exploit the chat API.</li>
        </ul>
        <p style="<?= $pStyle ?>">We reserve the right to remove any content and ban users who violate these terms without prior notice.</p>
    </div>

    <div id="term-4" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">©️ 4. Content & Intellectual Property</h2>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">Our content:</strong> All original content on <?= SITE_NAME ?> — including text, design, code, graphics, and tool descriptions written by us — is owned by <?= SITE_NAME ?> and protected by copyright. You may not reproduce, distribute, or create derivative works without our written permission.</p>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">User-submitted content:</strong> By submitting reviews, comments, or other content, you grant <?= SITE_NAME ?> a non-exclusive, royalty-free, worldwide license to use, display, and distribute that content on the platform.</p>
        <p style="<?= $pStyle ?>"><strong style="<?= $strongStyle ?>">Third-party content:</strong> Tool names, logos, and descriptions of third-party AI tools belong to their respective owners. We list them for informational purposes only. We are not affiliated with any listed tool unless explicitly stated.</p>
        <p style="<?= $pStyle ?>">You represent that any content you submit does not violate any third party's intellectual property, privacy, or other rights.</p>
    </div>

    <div id="term-5" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🤖 5. AI Chat Usage</h2>
        <p style="<?= $pStyle ?>">Our AI chat feature is powered by third-party language models via the OpenRouter API. By using the AI chat, you acknowledge:</p>
        <ul style="<?= $ulStyle ?>">
            <li>AI responses are generated automatically and may be inaccurate, incomplete, or outdated.</li>
            <li>The AI chat is limited to questions about AI tools and models. Off-topic use is restricted.</li>
            <li>Do not share personal, financial, medical, or sensitive information with the AI chat.</li>
            <li>AI-generated responses are not professional advice of any kind.</li>
            <li>Chat sessions are subject to a rate limit of 20 messages per minute.</li>
            <li>We may log conversations (anonymously) for quality improvement purposes.</li>
        </ul>
        <p style="<?= $pStyle ?>"><?= SITE_NAME ?> is not responsible for decisions made based on AI chat responses. Always verify important information from authoritative sources.</p>
    </div>

    <div id="term-6" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🔗 6. Third-Party Links & Tools</h2>
        <p style="<?= $pStyle ?>"><?= SITE_NAME ?> contains links to third-party websites and AI tools. These links are provided for your convenience and do not signify our endorsement of those sites or their content.</p>
        <p style="<?= $pStyle ?>">We have no control over and assume no responsibility for the content, privacy policies, pricing, or practices of any third-party sites. We encourage you to review the terms and privacy policies of any third-party services you visit.</p>
        <p style="<?= $pStyle ?>">Tool listings, pricing information, and feature descriptions may become outdated. Always verify current pricing and features directly on the tool's official website before making purchasing decisions.</p>
    </div>

    <div id="term-7" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🎁 7. Giveaways & Promotions</h2>
        <p style="<?= $pStyle ?>">When we run giveaways, the following terms apply:</p>
        <ul style="<?= $ulStyle ?>">
            <li>Each individual may enter only once per giveaway using their real email address.</li>
            <li>Multiple entries using fake or temporary email addresses will be disqualified.</li>
            <li>Winners are selected randomly from eligible entries.</li>
            <li>Winners will be contacted via the email address used to enter.</li>
            <li>Unclaimed prizes expire 30 days after the winner is notified.</li>
            <li>Giveaways are not affiliated with, sponsored by, or endorsed by any AI company unless explicitly stated.</li>
            <li><?= SITE_NAME ?> reserves the right to cancel or modify any giveaway at any time.</li>
            <li>Prize values are approximate and subject to change.</li>
        </ul>
    </div>

    <div id="term-8" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">💰 8. Advertising & Affiliates</h2>
        <p style="<?= $pStyle ?>"><?= SITE_NAME ?> may display advertisements and contain affiliate links. This means we may earn a commission if you click on certain links and make a purchase, at no extra cost to you.</p>
        <ul style="<?= $ulStyle ?>">
            <li>Affiliate relationships do not influence our tool rankings or review scores.</li>
            <li>Sponsored or "featured" tool listings are clearly labeled where required by law.</li>
            <li>We use Google AdSense and may display personalized ads based on your consent.</li>
            <li>Ad revenue helps us maintain the site and keep it free for users.</li>
        </ul>
        <p style="<?= $pStyle ?>">We comply with FTC disclosure guidelines. Affiliate relationships are disclosed where required.</p>
    </div>

    <div id="term-9" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">⚠️ 9. Disclaimers</h2>
        <p style="<?= $pStyle ?>">THE SERVICE IS PROVIDED ON AN <strong style="color:#FF9F1C;">"AS IS" AND "AS AVAILABLE"</strong> BASIS WITHOUT WARRANTIES OF ANY KIND, EITHER EXPRESS OR IMPLIED.</p>
        <p style="<?= $pStyle ?>"><?= SITE_NAME ?> does not warrant that:</p>
        <ul style="<?= $ulStyle ?>">
            <li>The service will be uninterrupted, timely, secure, or error-free.</li>
            <li>Tool information, pricing, or availability is accurate or current.</li>
            <li>AI chat responses are accurate, complete, or suitable for any purpose.</li>
            <li>Any defects in the service will be corrected.</li>
        </ul>
        <p style="<?= $pStyle ?>">We are not responsible for any decisions you make based on information found on this site, including but not limited to purchasing AI tool subscriptions.</p>
    </div>

    <div id="term-10" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🛡️ 10. Limitation of Liability</h2>
        <p style="<?= $pStyle ?>">TO THE MAXIMUM EXTENT PERMITTED BY APPLICABLE LAW, <?= strtoupper(SITE_NAME) ?> AND ITS OPERATORS SHALL NOT BE LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, CONSEQUENTIAL, OR PUNITIVE DAMAGES, INCLUDING BUT NOT LIMITED TO:</p>
        <ul style="<?= $ulStyle ?>">
            <li>Loss of profits, revenue, data, or business opportunities.</li>
            <li>Personal injury or property damage resulting from use of listed AI tools.</li>
            <li>Unauthorized access to or alteration of your data.</li>
            <li>Any bugs, viruses, or harmful code transmitted through the service.</li>
            <li>Errors or omissions in any content on the site.</li>
        </ul>
        <p style="<?= $pStyle ?>">Our total liability to you for any claim arising from your use of the service shall not exceed <strong style="<?= $strongStyle ?>">$100 USD</strong> or the amount you paid to us in the past 12 months, whichever is less.</p>
    </div>

    <div id="term-11" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">⚖️ 11. Indemnification</h2>
        <p style="<?= $pStyle ?>">You agree to defend, indemnify, and hold harmless <?= SITE_NAME ?>, its operators, affiliates, and partners from and against any claims, damages, losses, liabilities, costs, and expenses (including reasonable legal fees) arising from:</p>
        <ul style="<?= $ulStyle ?>">
            <li>Your use of or access to the service.</li>
            <li>Your violation of these Terms and Conditions.</li>
            <li>Your violation of any third-party rights, including intellectual property or privacy rights.</li>
            <li>Any content you submit to the service.</li>
        </ul>
    </div>

    <div id="term-12" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🚫 12. Termination</h2>
        <p style="<?= $pStyle ?>">We reserve the right to terminate or restrict your access to <?= SITE_NAME ?> at any time, with or without notice, for any reason, including violation of these Terms.</p>
        <p style="<?= $pStyle ?>">Upon termination, your right to use the service immediately ceases. Provisions of these Terms that by their nature should survive termination — including ownership provisions, warranty disclaimers, indemnity, and limitations of liability — shall survive.</p>
    </div>

    <div id="term-13" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🌍 13. Governing Law</h2>
        <p style="<?= $pStyle ?>">These Terms shall be governed by and construed in accordance with applicable laws, without regard to conflict of law principles. Any disputes arising from these terms shall be resolved through good-faith negotiation first, and if unresolved, through binding arbitration or the courts of the applicable jurisdiction.</p>
        <p style="<?= $pStyle ?>">If any provision of these Terms is found to be unenforceable, the remaining provisions will continue in full force and effect.</p>
    </div>

    <div id="term-14" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">🔄 14. Changes to Terms</h2>
        <p style="<?= $pStyle ?>">We reserve the right to update these Terms and Conditions at any time. When we make material changes, we will update the "Last updated" date at the top of this page.</p>
        <p style="<?= $pStyle ?>">Your continued use of <?= SITE_NAME ?> after any changes constitutes your acceptance of the new terms. If you do not agree to the revised terms, please stop using the service.</p>
        <p style="<?= $pStyle ?>">We recommend checking this page periodically for any updates.</p>
    </div>

    <div id="term-15" style="<?= $policyStyle ?>">
        <h2 style="<?= $h2Style ?>">📬 15. Contact</h2>
        <p style="<?= $pStyle ?>">If you have questions about these Terms and Conditions, please contact us:</p>
        <div style="background:rgba(123,47,255,.05);border:1px solid rgba(123,47,255,.2);border-radius:10px;padding:1.25rem;font-size:.875rem;">
            <div style="color:#fff;font-weight:700;margin-bottom:.5rem;"><?= SITE_NAME ?></div>
            <div style="color:#94a3b8;">📧 Email: <a href="mailto:<?= ADMIN_EMAIL ?>" style="color:#A78BFA;"><?= ADMIN_EMAIL ?></a></div>
            <div style="color:#94a3b8;margin-top:.25rem;">🌐 Website: <a href="<?= SITE_URL ?>/" style="color:#A78BFA;"><?= SITE_URL ?></a></div>
        </div>
    </div>

    <!-- Related Links -->
    <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:2rem;">
        <a href="privacy" style="flex:1;min-width:200px;padding:1.25rem;background:#0D1526;border:1px solid rgba(255,255,255,.08);border-radius:12px;text-decoration:none;text-align:center;transition:border-color .2s;" onmouseover="this.style.borderColor='rgba(123,47,255,.4)'" onmouseout="this.style.borderColor='rgba(255,255,255,.08)'">
            <div style="font-size:1.5rem;margin-bottom:.5rem;">🔒</div>
            <div style="font-weight:700;color:#fff;font-size:.9rem;">Privacy Policy</div>
            <div style="font-size:.75rem;color:#64748b;margin-top:3px;">How we handle your data</div>
        </a>
        <a href="./" style="flex:1;min-width:200px;padding:1.25rem;background:#0D1526;border:1px solid rgba(255,255,255,.08);border-radius:12px;text-decoration:none;text-align:center;transition:border-color .2s;" onmouseover="this.style.borderColor='rgba(123,47,255,.4)'" onmouseout="this.style.borderColor='rgba(255,255,255,.08)'">
            <div style="font-size:1.5rem;margin-bottom:.5rem;">🏠</div>
            <div style="font-weight:700;color:#fff;font-size:.9rem;">Back to Home</div>
            <div style="font-size:.75rem;color:#64748b;margin-top:3px;">Browse AI tools</div>
        </a>
    </div>

</div>

<?php ?>
</div><!-- end page-content -->
<?php include 'includes/footer.php'; ?>
