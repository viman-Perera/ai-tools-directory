<?php
// ============================================================
// includes/security.php — Security helpers & middleware
// ============================================================

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// ── Secure session configuration ─────────────────────────────
function initSecureSession(string $name = ''): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    $cookieParams = [
        'lifetime' => ini_get('session.cookie_lifetime') ?: 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly'  => true,
        'samesite'  => 'Lax',
    ];

    if ($name) session_name($name);
    session_set_cookie_params($cookieParams);
    session_start();

    // Regenerate session ID periodically to prevent fixation
    if (!isset($_SESSION['_created'])) {
        $_SESSION['_created'] = time();
    } elseif (time() - $_SESSION['_created'] > 3600) {
        // 1 hour — regenerate
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['_created'] = time();
    }
}

// ── CSRF Token ───────────────────────────────────────────────
function generateCsrf(): string {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function validateCsrf(string $token): bool {
    return !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="_csrf" value="' . generateCsrf() . '">';
}

// ── Rate Limiting (file-based, no Redis needed) ──────────────
function checkRateLimit(string $key, int $maxAttempts = 5, int $windowSeconds = 900): bool {
    $file = sys_get_temp_dir() . '/rl_' . md5($key) . '.json';

    $data = [];
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true) ?: [];
    }

    $now = time();
    // Remove expired entries
    $data = array_filter($data, fn($ts) => ($now - $ts) < $windowSeconds);

    if (count($data) >= $maxAttempts) {
        return false; // Rate limited
    }

    $data[] = $now;
    file_put_contents($file, json_encode($data), LOCK_EX);
    return true; // OK
}

function recordFailedLogin(string $ip): void {
    $file = sys_get_temp_dir() . '/rl_login_' . md5($ip) . '.json';
    $data = [];
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true) ?: [];
    }
    $data[] = time();
    file_put_contents($file, json_encode($data), LOCK_EX);
}

function isLoginBlocked(string $ip, int $maxAttempts = 5, int $windowSeconds = 900): bool {
    $file = sys_get_temp_dir() . '/rl_login_' . md5($ip) . '.json';
    if (!file_exists($file)) return false;

    $data = json_decode(file_get_contents($file), true) ?: [];
    $now = time();
    $data = array_filter($data, fn($ts) => ($now - $ts) < $windowSeconds);

    // Write back cleaned data
    file_put_contents($file, json_encode(array_values($data)), LOCK_EX);

    return count($data) >= $maxAttempts;
}

function clearLoginAttempts(string $ip): void {
    $file = sys_get_temp_dir() . '/rl_login_' . md5($ip) . '.json';
    if (file_exists($file)) @unlink($file);
}

function getRemainingLockoutTime(string $ip, int $windowSeconds = 900): int {
    $file = sys_get_temp_dir() . '/rl_login_' . md5($ip) . '.json';
    if (!file_exists($file)) return 0;

    $data = json_decode(file_get_contents($file), true) ?: [];
    if (empty($data)) return 0;

    $oldestInWindow = min($data);
    $expiresAt = $oldestInWindow + $windowSeconds;
    return max(0, $expiresAt - time());
}

// ── Security Headers ─────────────────────────────────────────
function sendSecurityHeaders(): void {
    // Prevent clickjacking
    header('X-Frame-Options: DENY');
    // Prevent MIME sniffing
    header('X-Content-Type-Options: nosniff');
    // XSS protection in older browsers
    header('X-XSS-Protection: 1; mode=block');
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Permissions policy
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// ── Admin Auth Check ─────────────────────────────────────────
function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }

    // Check if admin IP changed (session hijacking protection)
    if (isset($_SESSION['_admin_ip']) && $_SESSION['_admin_ip'] !== $_SERVER['REMOTE_ADDR']) {
        session_destroy();
        header('Location: login.php?reason=ip_changed');
        exit;
    }

    // Check if user agent changed
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (isset($_SESSION['_admin_ua']) && $_SESSION['_admin_ua'] !== md5($ua)) {
        session_destroy();
        header('Location: login.php?reason=ua_changed');
        exit;
    }
}

// ── Input Validation Helpers ─────────────────────────────────
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validateUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function sanitizeInt($val): int {
    return (int)filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

// ── Password Strength Checker ────────────────────────────────
function isStrongPassword(string $password): bool {
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    return true;
}

// ── Log Security Events ──────────────────────────────────────
function logSecurityEvent(string $event, array $context = []): void {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);

    $entry = [
        'time'    => date('Y-m-d H:i:s'),
        'event'   => $event,
        'ip'      => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'ua'      => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 200),
        'context' => $context,
    ];

    $logFile = $logDir . '/security_' . date('Y-m') . '.log';
    file_put_contents($logFile, json_encode($entry) . "\n", FILE_APPEND | LOCK_EX);
}
