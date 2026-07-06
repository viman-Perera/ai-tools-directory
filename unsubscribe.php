<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';

$email = $_GET['email'] ?? '';
$token = $_GET['token'] ?? '';
$success = false;
$message = '';

if ($email && $token) {
    $db = db();
    $stmt = $db->prepare("SELECT id, unsubscribe_token FROM newsletter WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $subscriber = $stmt->fetch();

    if ($subscriber) {
        if ($subscriber['unsubscribe_token'] === $token) {
            $stmt = $db->prepare("UPDATE newsletter SET is_active = 0 WHERE id = ?");
            $stmt->execute([$subscriber['id']]);
            $success = true;
            $message = "You have been successfully unsubscribed from our newsletter.";
        } else {
            $message = "Invalid security token. Please use the link provided in your email.";
        }
    } else {
        $message = "This email is not subscribed or has already been unsubscribed.";
    }
} else {
    $message = "Missing required parameters (email or token).";
}

$siteName = SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unsubscribe - <?= $siteName ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --bg-dark: #060D1A;
            --card-bg: #0D1526;
            --text-main: #FFFFFF;
            --text-dim: #94A3B8;
            --accent: #7B2FFF;
            --accent-glow: rgba(123, 47, 255, 0.4);
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            overflow: hidden;
        }

        .container {
            max-width: 450px;
            width: 90%;
            padding: 40px;
            background: var(--card-bg);
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.05);
            position: relative;
        }

        .container::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, #00E5FF, #7B2FFF, #FF3CAC);
            z-index: -1;
            border-radius: 26px;
            opacity: 0.15;
            filter: blur(10px);
        }

        .logo {
            margin-bottom: 30px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: white;
            font-weight: 800;
            font-size: 24px;
        }

        .logo img {
            width: 40px;
            height: 40px;
            border-radius: 8px;
        }

        .icon-box {
            width: 80px;
            height: 80px;
            background: rgba(123, 47, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 32px;
        }

        h1 {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 16px;
            letter-spacing: -0.5px;
        }

        p {
            color: var(--text-dim);
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #00E5FF, #7B2FFF);
            color: white;
            padding: 14px 32px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px var(--accent-glow);
        }

        .btn-secondary {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-dim);
            margin-top: 16px;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="<?= SITE_URL ?>" class="logo">
            <img src="<?= SITE_LOGO ?>" alt="<?= $siteName ?>">
            <?= $siteName ?>
        </a>

        <?php if ($success): ?>
            <div class="icon-box">👋</div>
            <h1>Unsubscribed</h1>
            <p><?= $message ?></p>
            <a href="<?= SITE_URL ?>" class="btn">Return to Homepage</a>
        <?php else: ?>
            <div class="icon-box">⚠️</div>
            <h1>Request Failed</h1>
            <p><?= $message ?></p>
            <a href="<?= SITE_URL ?>" class="btn">Return to Homepage</a>
        <?php endif; ?>
    </div>
</body>
</html>
