<?php
// ============================================================
// includes/functions.php — Helper functions
// ============================================================

require_once __DIR__ . '/../db.php';

// ---- Escaping & Sanitization ----
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize(string $str): string {
    return trim(strip_tags($str));
}

// ---- Slugify ----
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// ---- Pagination ----
function paginate(int $total, int $perPage, int $currentPage, string $urlPattern = '?page='): array {
    $totalPages = (int) ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $currentPage,
        'total_pages' => $totalPages,
        'offset'      => $offset,
        'url_pattern' => $urlPattern,
    ];
}

// ---- Tools ----
function getTools(array $filters = [], int $limit = 24, int $offset = 0): array {
    $pdo = db();
    $where = ['t.is_active = 1'];
    $params = [];

    if (!empty($filters['search'])) {
        // Strip MySQL boolean operators to prevent syntax errors
        $cleanSearch = trim(preg_replace('/[+\-><\(\)~*\"@]+/', ' ', $filters['search']));
        if ($cleanSearch !== '') {
            $where[] = "MATCH(t.name, t.description, t.tags) AGAINST(:search IN BOOLEAN MODE)";
            $params['search'] = $cleanSearch . '*';
        } else {
            $where[] = "(t.name LIKE :search OR t.description LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
    }
    if (!empty($filters['category'])) {
        $where[] = "c.slug = :category";
        $params['category'] = $filters['category'];
    }
    if (!empty($filters['pricing'])) {
        $where[] = "t.pricing = :pricing";
        $params['pricing'] = $filters['pricing'];
    }
    if (!empty($filters['model_type'])) {
        $where[] = "t.model_type = :model_type";
        $params['model_type'] = $filters['model_type'];
    }
    if (!empty($filters['tag'])) {
        $where[] = "t.tags LIKE :tag";
        $params['tag'] = '%' . $filters['tag'] . '%';
    }
    if (!empty($filters['featured'])) {
        $where[] = "t.is_featured = 1";
    }
    if (!empty($filters['trending'])) {
        $where[] = "t.is_trending = 1";
    }

    $whereStr = implode(' AND ', $where);
    $orderBy = match($filters['sort'] ?? 'featured') {
        'newest'  => 't.created_at DESC',
        'popular' => 't.view_count DESC',
        'rating'  => 't.rating_avg DESC',
        'name'    => 't.name ASC',
        default   => 't.is_featured DESC, t.is_trending DESC, t.view_count DESC',
    };

    $sql = "SELECT t.*, c.name AS category_name, c.slug AS category_slug
            FROM tools t
            LEFT JOIN categories c ON t.category_id = c.id
            WHERE $whereStr
            ORDER BY $orderBy
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function countTools(array $filters = []): int {
    $pdo = db();
    $where = ['t.is_active = 1'];
    $params = [];

    if (!empty($filters['search'])) {
        // Strip MySQL boolean operators to prevent syntax errors
        $cleanSearch = trim(preg_replace('/[+\-><\(\)~*\"@]+/', ' ', $filters['search']));
        if ($cleanSearch !== '') {
            $where[] = "MATCH(t.name, t.description, t.tags) AGAINST(:search IN BOOLEAN MODE)";
            $params['search'] = $cleanSearch . '*';
        } else {
            $where[] = "(t.name LIKE :search OR t.description LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }
    }
    if (!empty($filters['category'])) {
        $where[] = "c.slug = :category";
        $params['category'] = $filters['category'];
    }
    if (!empty($filters['pricing'])) {
        $where[] = "t.pricing = :pricing";
        $params['pricing'] = $filters['pricing'];
    }
    if (!empty($filters['model_type'])) {
        $where[] = "t.model_type = :model_type";
        $params['model_type'] = $filters['model_type'];
    }
    if (!empty($filters['tag'])) {
        $where[] = "t.tags LIKE :tag";
        $params['tag'] = '%' . $filters['tag'] . '%';
    }

    $whereStr = implode(' AND ', $where);
    $sql = "SELECT COUNT(*) FROM tools t LEFT JOIN categories c ON t.category_id = c.id WHERE $whereStr";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
    }
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function getToolBySlug(string $slug): ?array {
    $stmt = db()->prepare("SELECT t.*, c.name AS category_name, c.slug AS category_slug
        FROM tools t LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.slug = :slug AND t.is_active = 1 LIMIT 1");
    $stmt->execute(['slug' => $slug]);
    $result = $stmt->fetch();
    return $result ?: null;
}

function incrementViewCount(int $id): void {
    db()->prepare("UPDATE tools SET view_count = view_count + 1 WHERE id = :id")->execute(['id' => $id]);
}

// ---- Categories ----
function getCategories(): array {
    return db()->query("SELECT c.*, COUNT(t.id) as tool_count 
        FROM categories c LEFT JOIN tools t ON c.id = t.category_id AND t.is_active = 1
        GROUP BY c.id ORDER BY c.sort_order ASC")->fetchAll();
}

// ---- Models ----
function getModels(array $ids = []): array {
    if (empty($ids)) {
        return db()->query("SELECT * FROM models WHERE is_active = 1 ORDER BY accuracy_score DESC")->fetchAll();
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM models WHERE id IN ($placeholders) AND is_active = 1");
    $stmt->execute($ids);
    return $stmt->fetchAll();
}

// ---- Active Giveaway ----
function getActiveGiveaway(): ?array {
    $stmt = db()->query("SELECT * FROM giveaways WHERE is_active = 1 AND end_date > NOW() ORDER BY created_at DESC LIMIT 1");
    $result = $stmt->fetch();
    return $result ?: null;
}

// ---- Active Ads ----
function getAds(string $position): array {
    $stmt = db()->prepare("SELECT * FROM ads WHERE position = :pos AND is_active = 1 AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE())");
    $stmt->execute(['pos' => $position]);
    return $stmt->fetchAll();
}

function trackAdImpression(int $adId): void {
    try { db()->prepare("UPDATE ads SET impressions = impressions + 1 WHERE id = ?")->execute([$adId]); } catch (Exception $e) {}
}

// ---- Advanced Responsive Ad Renderer ----
function renderAds(string $position, array $options = []): void {
    $ads = getAds($position);
    if (empty($ads)) return;

    // Position-specific responsive styles
    $positionStyles = [
        'header' => [
            'wrapper'  => 'width:100%;text-align:center;padding:10px 16px;background:rgba(13,21,38,.9);border-bottom:1px solid rgba(26,37,64,.6);',
            'imgStyle' => 'max-width:728px;width:100%;max-height:90px;object-fit:contain;border-radius:8px;display:inline-block;',
            'label'    => true,
        ],
        'footer' => [
            'wrapper'  => 'width:100%;max-width:1280px;margin:0 auto;text-align:center;padding:20px 16px;',
            'imgStyle' => 'max-width:728px;width:100%;max-height:90px;object-fit:contain;border-radius:10px;display:inline-block;',
            'label'    => true,
        ],
        'sidebar' => [
            'wrapper'  => 'width:100%;text-align:center;padding:12px;background:rgba(15,26,46,.6);border:1px solid rgba(26,37,64,.5);border-radius:12px;',
            'imgStyle' => 'width:100%;max-width:300px;border-radius:8px;display:inline-block;',
            'label'    => true,
        ],
        'between_cards' => [
            'wrapper'  => 'width:100%;text-align:center;padding:16px;background:rgba(15,26,46,.5);border:1px dashed rgba(26,37,64,.8);border-radius:12px;',
            'imgStyle' => 'max-width:728px;width:100%;max-height:250px;object-fit:contain;border-radius:10px;display:inline-block;',
            'label'    => true,
        ],
        'content' => [
            'wrapper'  => 'width:100%;text-align:center;padding:16px 12px;margin:20px 0;background:rgba(15,26,46,.4);border:1px solid rgba(26,37,64,.4);border-radius:14px;',
            'imgStyle' => 'max-width:600px;width:100%;border-radius:10px;display:inline-block;',
            'label'    => true,
        ],
    ];

    $style = $positionStyles[$position] ?? $positionStyles['content'];

    foreach ($ads as $ad) {
        // Track impression
        trackAdImpression($ad['id']);

        echo '<div class="ad-slot ad-slot-' . e($position) . '" style="' . $style['wrapper'] . '" data-ad-id="' . $ad['id'] . '">';

        // Label
        if ($style['label']) {
            echo '<div style="font-size:.6rem;color:#334155;font-family:\'JetBrains Mono\',monospace;margin-bottom:6px;letter-spacing:.08em;text-transform:uppercase;">Advertisement</div>';
        }

        // Render based on ad type
        if ($ad['ad_type'] === 'custom_image' && !empty($ad['image_url'])) {
            $link = !empty($ad['redirect_url']) ? $ad['redirect_url'] : '#';
            echo '<a href="' . e($link) . '" target="_blank" rel="noopener sponsored" class="ad-click-track" data-ad-id="' . $ad['id'] . '" style="display:inline-block;">';
            echo '<img src="' . e($ad['image_url']) . '" alt="' . e($ad['title'] ?? 'Advertisement') . '" loading="lazy" style="' . $style['imgStyle'] . '" />';
            echo '</a>';
        } elseif ($ad['ad_type'] === 'adsense' && !empty($ad['adsense_code'])) {
            echo '<div class="ad-adsense" style="display:inline-block;width:100%;max-width:728px;">' . $ad['adsense_code'] . '</div>';
        } elseif ($ad['ad_type'] === 'custom_code' && !empty($ad['adsense_code'])) {
            echo '<div class="ad-custom" style="display:inline-block;width:100%;max-width:728px;">' . $ad['adsense_code'] . '</div>';
        }

        echo '</div>';
    }
}

// ---- Responsive Ad CSS (call once in header) ----
function renderAdStyles(): void {
    echo '<style>
    .ad-slot { transition: opacity .3s ease; }
    .ad-slot img { transition: transform .2s ease, filter .2s ease; }
    .ad-slot a:hover img { transform: scale(1.01); filter: brightness(1.05); }
    @media (max-width: 768px) {
        .ad-slot-header img { max-height: 60px !important; }
        .ad-slot-sidebar { display: none; }
        .ad-slot-between_cards { padding: 10px !important; }
        .ad-slot-between_cards img { max-height: 150px !important; }
        .ad-slot-content img { max-width: 100% !important; }
        .ad-slot-footer img { max-height: 60px !important; }
    }
    @media (max-width: 480px) {
        .ad-slot-header { padding: 6px 10px !important; }
        .ad-slot-header img { max-height: 50px !important; }
    }
    </style>';
}

// ---- Ad Click Tracking Script (call once in footer) ----
function renderAdScript(): void {
    echo '<script>
    document.querySelectorAll(".ad-click-track").forEach(function(el){
        el.addEventListener("click",function(){
            var id=this.getAttribute("data-ad-id");
            if(id){navigator.sendBeacon("' . SITE_URL . '/api/ad-click.php?id="+id);}
        });
    });
    </script>';
}

// ---- Pricing Badge ----
function pricingBadge(string $pricing): string {
    return match($pricing) {
        'Free'     => '<span class="badge-free">FREE</span>',
        'Freemium' => '<span class="badge-freemium">FREEMIUM</span>',
        'Paid'     => '<span class="badge-paid">PAID</span>',
        default    => ''
    };
}

// ---- Logo Placeholder ----
function toolLogo(array $tool): string {
    if (!empty($tool['logo_url'])) {
        return '<img src="' . e($tool['logo_url']) . '" alt="' . e($tool['name']) . '" class="tool-logo" loading="lazy">';
    }
    $initials = strtoupper(substr($tool['name'], 0, 2));
    $colors = ['#00E5FF', '#7B2FFF', '#FF3CAC', '#00FF94', '#FF9F1C'];
    $color = $colors[crc32($tool['name']) % count($colors)];
    return '<div class="tool-logo-placeholder" style="background:' . $color . '20;color:' . $color . ';border:1px solid ' . $color . '40">' . $initials . '</div>';
}

// ---- CSRF Token ----

function getNonce(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csp_nonce'])) {
        $_SESSION['csp_nonce'] = base64_encode(random_bytes(16));
    }
    return $_SESSION['csp_nonce'];
}

function csrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verifyCsrf(string $token): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return hash_equals($_SESSION[CSRF_TOKEN_NAME] ?? '', $token);
}

// ---- Flash Messages ----
function setFlash(string $type, string $msg): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---- Time Ago ----
function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'just now';
    if ($diff < 3600)    return floor($diff / 60) . 'm ago';
    if ($diff < 86400)   return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}

// ---- Security Headers (Enterprise Hardening) ----
function setSecurityHeaders(): void {
    if (headers_sent()) return;

    $nonce = getNonce();

    // 1. Content Security Policy (CSP)
    // - script-src: Allow self, nonces for inline, and trusted CDNs
    // - style-src: Allow self, inline (unsafe-inline required for dynamic tailwind/style blocks), and Google Fonts
    // - img-src: Allow self, data URIs, and external tool logos
    // - connect-src: Allow self and external APIs (OpenRouter, Google)
    $csp = "default-src 'self'; ";
    $csp .= "script-src 'self' 'nonce-$nonce' https://cdn.tailwindcss.com https://www.googletagmanager.com; ";
    $csp .= "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; ";
    $csp .= "img-src 'self' data: https:; ";
    $csp .= "font-src 'self' https://fonts.gstatic.com; ";
    $csp .= "connect-src 'self' https://openrouter.ai https://api.google.com; ";
    $csp .= "frame-src 'none'; ";
    $csp .= "object-src 'none'; ";
    $csp .= "base-uri 'self'; ";
    $csp .= "form-action 'self';";

    header("Content-Security-Policy: $csp");

    // 2. HTTP Strict Transport Security (HSTS) - 1 year
    header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");

    // 3. X-Content-Type-Options
    header("X-Content-Type-Options: nosniff");

    // 4. X-Frame-Options (Clickjacking protection)
    header("X-Frame-Options: DENY");

    // 5. Referrer-Policy
    header("Referrer-Policy: strict-origin-when-cross-origin");

    // 6. Permissions-Policy (Disable unused features)
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");

    // 7. Cross-Origin Opener Policy (COOP)
    header("Cross-Origin-Opener-Policy: same-origin");
}

// ---- Tag parsing ----
function parseTags(string $tags): array {
    return array_filter(array_map('trim', explode(',', $tags)));
}

// ============================================================
// ENTERPRISE SEO HELPERS
// ============================================================

/**
 * Generate canonical URL for a page (clean URL, no .php)
 */
function canonicalUrl(string $page = '', array $params = []): string {
    $base = rtrim(SITE_URL, '/');
    if (!$page || $page === 'index') return $base . '/';
    $url = $base . '/' . ltrim($page, '/');
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    return $url;
}

/**
 * Truncate meta description to max length without cutting words
 */
function truncateMetaDesc(string $text, int $maxLen = 160): string {
    $text = strip_tags($text);
    $text = preg_replace('/\s+/', ' ', trim($text));
    if (mb_strlen($text) <= $maxLen) return $text;
    $truncated = mb_substr($text, 0, $maxLen);
    $lastSpace = mb_strrpos($truncated, ' ');
    if ($lastSpace !== false) {
        $truncated = mb_substr($truncated, 0, $lastSpace);
    }
    return rtrim($truncated, '.,;:!? ') . '…';
}

/**
 * Generate BreadcrumbList JSON-LD schema
 */
function breadcrumbSchema(array $items): string {
    $list = [];
    foreach ($items as $i => $item) {
        $entry = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['name']
        ];
        if (!empty($item['url'])) {
            $entry['item'] = $item['url'];
        }
        $list[] = $entry;
    }
    return json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list
    ], JSON_UNESCAPED_SLASHES);
}