<?php
// submit.php — User/Founder Tool Submission Page
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Submit Your AI Tool — Get Listed on AiZy';
$pageDesc  = 'Submit your AI tool to AiZy.digital and reach thousands of AI enthusiasts. We help early-stage AI startups and products get discovered.';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tool'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid.';
    } else {
        $name    = trim($_POST['tool_name'] ?? '');
        $website = trim($_POST['website_url'] ?? '');
        $email   = trim($_POST['contact_email'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $pricing = $_POST['pricing'] ?? 'Freemium';
        
        if (!$name || !$website || !$email || !$desc) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email.';
        } else {
            // Store as a "sponsorship" but with a special handle or just email the admin
            // For now, we'll use the sponsorships table with a 'free_submission' package type
            try {
                $pdo = db();
                $pdo->prepare("INSERT INTO sponsorships (company_name, contact_name, contact_email, website_url, tool_name, package_type, tagline, description, status) 
                               VALUES (?,?,?,?,?,?,?,?,'pending')")
                    ->execute([$name, 'Founder', $email, $website, $name, 'free_submission', $pricing, $desc]);
                
                $success = "🚀 Thank you! Your tool has been submitted. We'll review it and list it soon!";
            } catch (Exception $e) {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="text-center mb-10">
        <h1 class="section-title text-3xl mb-4">Submit Your <span>AI Tool</span></h1>
        <p class="text-muted max-w-2xl mx-auto">
            Get your AI product in front of thousands of creators, founders, and developers. 
            Submissions are currently <strong>free</strong> for early-stage tools.
        </p>
    </div>

    <div class="tool-card p-8 max-w-2xl mx-auto border-cyan/20">
        <?php if ($success): ?>
            <div class="bg-green/10 border border-green/30 text-green p-4 rounded-lg mb-6">
                <?= $success ?>
            </div>
            <div class="text-center">
                <a href="index.php" class="btn-primary">Back to Home</a>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="bg-pink/10 border border-pink/30 text-pink p-4 rounded-lg mb-6">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <input type="hidden" name="submit_tool" value="1">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-muted uppercase tracking-wider mb-2">Tool Name *</label>
                        <input type="text" name="tool_name" placeholder="e.g. MyAI Assistant" class="input-dark" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-muted uppercase tracking-wider mb-2">Website URL *</label>
                        <input type="url" name="website_url" placeholder="https://myai.com" class="input-dark" required>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-muted uppercase tracking-wider mb-2">Founder Email *</label>
                    <input type="email" name="contact_email" placeholder="you@company.com" class="input-dark" required>
                    <p class="text-[10px] text-dim mt-1">We'll only use this to notify you when your tool is listed.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-muted uppercase tracking-wider mb-2">Pricing Model *</label>
                    <select name="pricing" class="input-dark">
                        <option value="Free">Free</option>
                        <option value="Freemium" selected>Freemium</option>
                        <option value="Paid">Paid</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-muted uppercase tracking-wider mb-2">Short Description *</label>
                    <textarea name="description" rows="4" placeholder="What does your tool do? Who is it for?" class="input-dark" required></textarea>
                </div>

                <div class="pt-4">
                    <button type="submit" class="btn-primary w-full py-3 text-lg">
                        Submit for Review 🚀
                    </button>
                    <p class="text-center text-[11px] text-muted mt-4">
                        By submitting, you agree to allow AiZy to list your tool and use your logo/screenshots for promotional purposes.
                    </p>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
