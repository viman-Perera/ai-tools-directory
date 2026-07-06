<?php
// api/analytics.php — Receives analytics events from frontend JS
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['ok'=>false]); exit;
}

session_start();
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }

// ---- Helpers ----
function parseUserAgent(string $ua): array {
    $browser = 'Other'; $bver = ''; $os = 'Other'; $osver = ''; $device = 'desktop';

    // Bot detection
    if (preg_match('/bot|crawl|spider|slurp|mediapartners/i', $ua)) {
        return ['browser'=>'Bot','browser_version'=>'','os'=>'Bot','os_version'=>'','device_type'=>'bot'];
    }

    // Browser
    if (preg_match('/Edg\/([0-9.]+)/i', $ua, $m))       { $browser='Edge';    $bver=$m[1]; }
    elseif (preg_match('/OPR\/([0-9.]+)/i', $ua, $m))   { $browser='Opera';   $bver=$m[1]; }
    elseif (preg_match('/Chrome\/([0-9.]+)/i', $ua, $m)){ $browser='Chrome';  $bver=$m[1]; }
    elseif (preg_match('/Firefox\/([0-9.]+)/i',$ua,$m)) { $browser='Firefox'; $bver=$m[1]; }
    elseif (preg_match('/Safari\/([0-9.]+)/i', $ua, $m)){ $browser='Safari';  $bver=$m[1]; }
    elseif (preg_match('/MSIE ([0-9.]+)/i', $ua, $m))   { $browser='IE';      $bver=$m[1]; }

    // OS
    if (preg_match('/Windows NT ([0-9.]+)/i', $ua, $m)) {
        $os='Windows';
        $map=['10.0'=>'10/11','6.3'=>'8.1','6.2'=>'8','6.1'=>'7'];
        $osver = $map[$m[1]] ?? $m[1];
    } elseif (preg_match('/Mac OS X ([0-9_]+)/i', $ua, $m)) {
        $os='macOS'; $osver=str_replace('_','.',$m[1]);
    } elseif (preg_match('/Android ([0-9.]+)/i', $ua, $m)) {
        $os='Android'; $osver=$m[1]; $device='mobile';
    } elseif (preg_match('/iPhone.*OS ([0-9_]+)/i', $ua, $m)) {
        $os='iOS'; $osver=str_replace('_','.',$m[1]); $device='mobile';
    } elseif (preg_match('/iPad/i', $ua)) {
        $os='iPadOS'; $device='tablet';
    } elseif (preg_match('/Linux/i', $ua)) {
        $os='Linux';
    }

    // Tablet override
    if (preg_match('/tablet|ipad/i', $ua)) $device='tablet';

    return compact('browser','browser_version','os','os_version','device_type') +
           ['browser_version'=>$bver,'os_version'=>$osver];
}

function getIp(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    return trim(explode(',', $ip)[0]);
}

// ---- Data extraction ----
$sessionId   = session_id() ?: ($input['sid'] ?? bin2hex(random_bytes(16)));
$ip          = getIp();
$ua          = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
$uaParsed    = parseUserAgent($ua);
$referrer    = substr($input['referrer'] ?? '', 0, 1000);
$pageUrl     = substr($input['page_url'] ?? '', 0, 1000);
$pageTitle   = substr($input['page_title'] ?? '', 0, 300);
$pageType    = in_array($input['page_type']??'',['home','tools','tool_detail','compare','chat','blog','giveaway','other']) ? $input['page_type'] : 'other';
$screenW     = min((int)($input['screen_w'] ?? 0), 9999);
$screenH     = min((int)($input['screen_h'] ?? 0), 9999);
$language    = substr($input['language'] ?? '', 0, 20);
$timeOnPage  = min((int)($input['time_on_page'] ?? 0), 86400);
$utmSource   = substr($input['utm_source'] ?? '', 0, 200);
$utmMedium   = substr($input['utm_medium'] ?? '', 0, 200);
$utmCampaign = substr($input['utm_campaign'] ?? '', 0, 200);
$connType     = substr($input['conn_type'] ?? '', 0, 20);
$connDownlink = round((float)($input['conn_downlink'] ?? 0), 2);
$connRtt      = min((int)($input['conn_rtt'] ?? 0), 60000);
$connSaveData = (int)(bool)($input['conn_save_data'] ?? false);
$type        = $input['type'] ?? 'pageview'; // pageview | event

$pdo = db();

try {
    // ---- Upsert session ----
    $existingSession = $pdo->prepare("SELECT id, is_new_visitor FROM analytics_sessions WHERE session_id = ?");
    $existingSession->execute([$sessionId]);
    $sess = $existingSession->fetch();
    $isNew = $sess ? 0 : 1;

    if (!$sess) {
        $pdo->prepare("INSERT INTO analytics_sessions (session_id, ip_address, browser, os, device_type, screen_width, screen_height, language, referrer, landing_page, conn_type, conn_downlink, conn_rtt, conn_save_data, is_new_visitor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)")
            ->execute([$sessionId, $ip, $uaParsed['browser'], $uaParsed['os'], $uaParsed['device_type'], $screenW, $screenH, $language, $referrer, $pageUrl, $connType, $connDownlink, $connRtt, $connSaveData]);
    } else {
        $pdo->prepare("UPDATE analytics_sessions SET last_seen=NOW(), total_pageviews=total_pageviews+1 WHERE session_id=?")
            ->execute([$sessionId]);
    }

    if ($type === 'pageview') {
        // ---- Log pageview ----
        $pdo->prepare("INSERT INTO analytics_pageviews (session_id, page_url, page_title, page_type, referrer, utm_source, utm_medium, utm_campaign, time_on_page, ip_address, browser, browser_version, os, os_version, device_type, screen_width, screen_height, language, conn_type, conn_downlink, is_new_visitor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$sessionId, $pageUrl, $pageTitle, $pageType, $referrer, $utmSource, $utmMedium, $utmCampaign, $timeOnPage, $ip, $uaParsed['browser'], $uaParsed['browser_version'], $uaParsed['os'], $uaParsed['os_version'], $uaParsed['device_type'], $screenW, $screenH, $language, $connType, $connDownlink, $isNew]);

    } elseif ($type === 'event') {
        // ---- Log event ----
        $eventType  = in_array($input['event_type']??'',['tool_view','tool_click','tool_visit','tool_compare','search','filter','chat_message','giveaway_entry','newsletter_signup','ad_click','page_scroll']) ? $input['event_type'] : 'tool_view';
        $eventLabel = substr($input['event_label'] ?? '', 0, 500);
        $eventValue = substr($input['event_value'] ?? '', 0, 500);
        $pdo->prepare("INSERT INTO analytics_events (session_id, event_type, event_label, event_value, page_url, ip_address) VALUES (?,?,?,?,?,?)")
            ->execute([$sessionId, $eventType, $eventLabel, $eventValue, $pageUrl, $ip]);
        $pdo->prepare("UPDATE analytics_sessions SET total_events=total_events+1 WHERE session_id=?")
            ->execute([$sessionId]);
    }

    echo json_encode(['ok'=>true, 'sid'=>$sessionId, 'new'=>(bool)$isNew]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false]);
}
