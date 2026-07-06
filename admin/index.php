<?php
// admin/index.php — Admin Dashboard
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/mailer.php';

// Secure session + headers
initSecureSession(ADMIN_SESSION_NAME);
sendSecurityHeaders();

// Auth check with hijacking detection
requireAdmin();

// Session timeout — 4 hours of inactivity (14400 seconds)
if (isset($_SESSION['_last_activity']) && (time() - $_SESSION['_last_activity']) > 14400) {
    session_unset();
    session_destroy();
    header('Location: login.php?reason=timeout');
    exit;
}
$_SESSION['_last_activity'] = time();

$pdo  = db();
$tab  = sanitize($_GET['tab'] ?? 'dashboard');
$page = max(1, (int)($_GET['p'] ?? 1));
$limit = ADMIN_PER_PAGE;
$offset = ($page - 1) * $limit;

// ---- Handle POST actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF validation for ALL admin POST requests
    $csrfToken = $_POST['_csrf'] ?? '';
    if (!validateCsrf($csrfToken)) {
        setFlash('error', '⚠️ Your session has refreshed for security. Please refresh this page (F5) and try your action again.');
        header('Location: index.php?tab=' . urlencode($tab));
        exit;
    }

    // ---- SAVE PROMOTION (create / update) ----
    if (isset($_POST['save_promo'])) {
        $pid      = (int)($_POST['promo_id'] ?? 0);
        $title    = sanitize($_POST['promo_title'] ?? '');
        $toolName = sanitize($_POST['tool_name'] ?? '');
        $toolLogo = sanitize($_POST['tool_logo'] ?? '');
        $toolUrl  = sanitize($_POST['tool_url']  ?? '');
        $badge    = sanitize($_POST['promo_badge'] ?? '');
        $badgeColor = preg_match('/^#[0-9A-Fa-f]{3,6}$/', $_POST['badge_color'] ?? '') ? $_POST['badge_color'] : '#00E5FF';
        $discountPct = min(100, max(0, (int)($_POST['discount_pct'] ?? 0)));
        $promoCode   = sanitize($_POST['promo_code'] ?? '');
        $shortDesc   = sanitize($_POST['promo_short_desc'] ?? '');
        $description = sanitize($_POST['promo_description'] ?? '');
        $dealType    = in_array($_POST['deal_type'] ?? '', ['Discount','Free Trial','LTD','Flash Sale','Coupon','Bundle','Other']) ? $_POST['deal_type'] : 'Discount';
        $startsAt    = !empty($_POST['starts_at']) ? $_POST['starts_at'] : null;
        $expiresAt   = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $slug        = slugify($title) . ($pid ? '' : '-' . substr(md5(uniqid()), 0, 5));

        if ($title && $toolName && $shortDesc) {
            if ($pid > 0) {
                $pdo->prepare("UPDATE promotions SET title=?,tool_name=?,tool_logo=?,tool_url=?,badge=?,badge_color=?,discount_pct=?,promo_code=?,short_desc=?,description=?,deal_type=?,starts_at=?,expires_at=?,is_featured=?,sort_order=?,updated_at=NOW() WHERE id=?")
                    ->execute([$title,$toolName,$toolLogo,$toolUrl,$badge,$badgeColor,$discountPct,$promoCode,$shortDesc,$description,$dealType,$startsAt,$expiresAt,$isFeatured,$sortOrder,$pid]);
                setFlash('success', 'Promotion updated.');
            } else {
                $pdo->prepare("INSERT INTO promotions (title,slug,tool_name,tool_logo,tool_url,badge,badge_color,discount_pct,promo_code,short_desc,description,deal_type,starts_at,expires_at,is_active,is_featured,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?)")
                    ->execute([$title,$slug,$toolName,$toolLogo,$toolUrl,$badge,$badgeColor,$discountPct,$promoCode,$shortDesc,$description,$dealType,$startsAt,$expiresAt,$isFeatured,$sortOrder]);
                setFlash('success', 'Promotion created successfully!');
            }
        } else {
            setFlash('error', 'Title, AI Tool Name, and Short Description are required.');
        }
        header('Location: index.php?tab=promotions'); exit;
    }

    // ---- TOGGLE PROMOTION ACTIVE ----
    if (isset($_POST['toggle_promo'])) {
        $pid = (int)$_POST['promo_id'];
        $pdo->prepare("UPDATE promotions SET is_active = 1 - is_active WHERE id = ?")->execute([$pid]);
        setFlash('success', 'Promotion toggled.');
        header('Location: index.php?tab=promotions'); exit;
    }

    // ---- TOGGLE PROMOTION FEATURED ----
    if (isset($_POST['toggle_promo_featured'])) {
        $pid = (int)$_POST['promo_id'];
        $pdo->prepare("UPDATE promotions SET is_featured = 1 - is_featured WHERE id = ?")->execute([$pid]);
        setFlash('success', 'Featured status updated.');
        header('Location: index.php?tab=promotions'); exit;
    }

    // ---- DELETE PROMOTION ----
    if (isset($_POST['delete_promo'])) {
        $pid = (int)$_POST['promo_id'];
        $pdo->prepare("DELETE FROM promotions WHERE id = ?")->execute([$pid]);
        setFlash('success', 'Promotion deleted.');
        header('Location: index.php?tab=promotions'); exit;
    }

    // ---- UPDATE SPONSORSHIP STATUS ----
    if (isset($_POST['update_sponsor_status'])) {
        $sid    = (int)$_POST['sponsor_id'];
        $status = in_array($_POST['s_status'] ?? '', ['pending','reviewing','approved','active','completed','rejected']) ? $_POST['s_status'] : 'pending';
        $notes  = sanitize($_POST['admin_notes'] ?? '');
        $invoice = sanitize($_POST['invoice_ref'] ?? '');
        $priority = (int)($_POST['s_priority'] ?? 0);
        $startsAt = !empty($_POST['s_starts']) ? $_POST['s_starts'] : null;
        $endsAt   = !empty($_POST['s_ends'])   ? $_POST['s_ends']   : null;
        $pdo->prepare("UPDATE sponsorships SET status=?,admin_notes=?,invoice_ref=?,priority=?,starts_at=?,ends_at=?,updated_at=NOW() WHERE id=?")
            ->execute([$status,$notes,$invoice,$priority,$startsAt,$endsAt,$sid]);
        // NEW: Send approval email if status moved to approved/active
        if ($status === 'approved' || $status === 'active') {
            $s = $pdo->prepare("SELECT contact_email, tool_name FROM sponsorships WHERE id=?");
            $s->execute([$sid]);
            $sponsorData = $s->fetch();
            if ($sponsorData && !empty($sponsorData['contact_email'])) {
                sendSubmissionStatusEmail($sponsorData['contact_email'], $sponsorData['tool_name'], $status);
            }
        }

        setFlash('success', 'Sponsorship updated. Email notification sent if approved.');
        header('Location: index.php?tab=sponsors'); exit;
    }

    // ---- TOGGLE SPONSOR PUBLIC DISPLAY ----
    if (isset($_POST['toggle_sponsor_public'])) {
        $sid = (int)$_POST['sponsor_id'];
        $pdo->prepare("UPDATE sponsorships SET is_public = 1 - is_public WHERE id = ?")->execute([$sid]);
        setFlash('success', 'Sponsor public status toggled.');
        header('Location: index.php?tab=sponsors'); exit;
    }

    // ---- DELETE SPONSORSHIP ----
    if (isset($_POST['delete_sponsor'])) {
        $sid = (int)$_POST['sponsor_id'];
        $pdo->prepare("DELETE FROM sponsorships WHERE id = ?")->execute([$sid]);
        setFlash('success', 'Sponsorship deleted.');
        header('Location: index.php?tab=sponsors'); exit;
    }

    // DELETE TOOL
    if (isset($_POST['delete_tool'])) {
        $id = (int)$_POST['tool_id'];
        $pdo->prepare("UPDATE tools SET is_active = 0 WHERE id = ?")->execute([$id]);
        setFlash('success', 'Tool deleted successfully.');
        header('Location: index.php?tab=tools'); exit;
    }

    // ADD/EDIT TOOL
    if (isset($_POST['save_tool'])) {
        $data = [
            sanitize($_POST['name'] ?? ''),
            slugify(sanitize($_POST['name'] ?? '')),
            sanitize($_POST['description'] ?? ''),
            sanitize($_POST['short_description'] ?? ''),
            (int)($_POST['category_id'] ?? 0) ?: null,
            sanitize($_POST['tags'] ?? ''),
            in_array($_POST['pricing'] ?? '', ['Free','Freemium','Paid']) ? $_POST['pricing'] : 'Freemium',
            sanitize($_POST['website_url'] ?? ''),
            sanitize($_POST['logo_url'] ?? ''),
            in_array($_POST['model_type'] ?? '', ['LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI']) ? $_POST['model_type'] : 'LLM (Large Language Model)',
            isset($_POST['is_featured']) ? 1 : 0,
            isset($_POST['is_trending']) ? 1 : 0,
        ];

        $editId = (int)($_POST['edit_id'] ?? 0);
        try {
            if ($editId) {
                $data[] = $editId;
                $pdo->prepare("UPDATE tools SET name=?,slug=?,description=?,short_description=?,category_id=?,tags=?,pricing=?,website_url=?,logo_url=?,model_type=?,is_featured=?,is_trending=?,updated_at=NOW() WHERE id=?")->execute($data);
                setFlash('success', 'Tool updated.');
            } else {
                $pdo->prepare("INSERT INTO tools (name,slug,description,short_description,category_id,tags,pricing,website_url,logo_url,model_type,is_featured,is_trending) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
                setFlash('success', 'Tool added successfully!');
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000 || $e->getCode() == '23000') {
                setFlash('error', 'A tool with this name or slug already exists.');
            } else {
                setFlash('error', 'Database error: ' . $e->getMessage());
            }
        }
        header('Location: index.php?tab=tools'); exit;
    }

    // TOGGLE FEATURED/TRENDING
    if (isset($_POST['toggle_tool'])) {
        $id  = (int)$_POST['tool_id'];
        $col = in_array($_POST['field'] ?? '', ['is_featured','is_trending']) ? $_POST['field'] : '';
        if ($col) {
            $pdo->prepare("UPDATE tools SET $col = 1 - $col WHERE id = ?")->execute([$id]);
        }
        header('Location: index.php?tab=tools'); exit;
    }

    // APPROVE REVIEW
    if (isset($_POST['approve_review'])) {
        $id = (int)$_POST['review_id'];
        $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?")->execute([$id]);
        // Update tool rating
        $r = $pdo->prepare("SELECT tool_id FROM reviews WHERE id = ?");
        $r->execute([$id]);
        $toolId = (int)$r->fetchColumn();
        $pdo->prepare("UPDATE tools t SET rating_avg=(SELECT AVG(rating) FROM reviews WHERE tool_id=? AND is_approved=1), rating_count=(SELECT COUNT(*) FROM reviews WHERE tool_id=? AND is_approved=1) WHERE id=?")->execute([$toolId, $toolId, $toolId]);
        setFlash('success', 'Review approved.');
        header('Location: index.php?tab=reviews'); exit;
    }

    // SAVE GIVEAWAY
    if (isset($_POST['save_giveaway'])) {
        $editId     = (int)($_POST['giveaway_edit_id'] ?? 0);
        $title      = trim($_POST['giveaway_title'] ?? '');
        $desc       = trim($_POST['giveaway_desc'] ?? '');
        $prize      = trim($_POST['giveaway_prize'] ?? '');
        $sponsor    = trim($_POST['giveaway_sponsor'] ?? '');
        $end_date   = trim($_POST['giveaway_end_date'] ?? '');
        $disclaimer = trim($_POST['giveaway_disclaimer'] ?? 'This giveaway is not affiliated with OpenAI, Anthropic, or any AI company mentioned.');
        $notifySubs = ($_POST['notify_subscribers'] ?? 'no') === 'yes';

        if ($title && $prize && $end_date) {
            if ($editId) {
                $pdo->prepare("UPDATE giveaways SET title=?, description=?, prize=?, sponsor=?, end_date=?, disclaimer=? WHERE id=?")
                    ->execute([$title, $desc, $prize, $sponsor, $end_date, $disclaimer, $editId]);
                setFlash('success', 'Giveaway updated successfully!');
            } else {
                $pdo->prepare("INSERT INTO giveaways (title, description, prize, sponsor, end_date, is_active, winner_announced, disclaimer) VALUES (?,?,?,?,?,1,0,?)")
                    ->execute([$title, $desc, $prize, $sponsor, $end_date, $disclaimer]);
                setFlash('success', 'Giveaway created successfully!');
            }
            if ($notifySubs) {
                require_once __DIR__ . '/../includes/mailer.php';
                $subscribers = $pdo->query("SELECT email, unsubscribe_token FROM newsletter WHERE is_active = 1")->fetchAll();
                $sentCount = 0;
                foreach ($subscribers as $sub) {
                    sendGiveawayNotificationEmail($sub['email'], $title, $prize, $sponsor ?: SITE_NAME, $end_date, $sub['unsubscribe_token'] ?? '');
                    $sentCount++;
                }
                setFlash('success', "Giveaway saved! Notification email sent to $sentCount subscribers.");
            }
        } else {
            setFlash('error', 'Title, Prize, and End Date are required.');
        }
        header('Location: index.php?tab=giveaways'); exit;
    }

    // DELETE GIVEAWAY
    if (isset($_POST['delete_giveaway'])) {
        $gId = (int)$_POST['giveaway_id'];
        $pdo->prepare("DELETE FROM giveaway_entries WHERE giveaway_id = ?")->execute([$gId]);
        $pdo->prepare("DELETE FROM giveaways WHERE id = ?")->execute([$gId]);
        setFlash('success', 'Giveaway deleted.');
        header('Location: index.php?tab=giveaways'); exit;
    }

    // SELECT GIVEAWAY WINNER
    if (isset($_POST['pick_winner'])) {
        $gId = (int)$_POST['giveaway_id'];
        $winnerStmt = $pdo->prepare("
            SELECT ge.id, ge.name, ge.email, g.title, g.prize, g.sponsor
            FROM giveaway_entries ge
            JOIN giveaways g ON g.id = ge.giveaway_id
            WHERE ge.giveaway_id = ? AND ge.is_winner = 0
            ORDER BY RAND() LIMIT 1
        ");
        $winnerStmt->execute([$gId]);
        $winnerRow = $winnerStmt->fetch();
        if ($winnerRow) {
            $pdo->prepare("UPDATE giveaway_entries SET is_winner = 1 WHERE id = ?")->execute([$winnerRow['id']]);
            $pdo->prepare("UPDATE giveaways SET winner_announced = 1 WHERE id = ?")->execute([$gId]);
            require_once __DIR__ . '/../includes/mailer.php';
            sendGiveawayWinnerEmail(
                $winnerRow['email'],
                $winnerRow['name'],
                $winnerRow['title'],
                $winnerRow['prize'],
                $winnerRow['sponsor'] ?? SITE_NAME
            );
            setFlash('success', '🎉 Winner selected! Congratulations email sent to ' . $winnerRow['email']);
        } else {
            setFlash('error', 'No entries found to pick from.');
        }
        header('Location: index.php?tab=giveaways'); exit;
    }

    // TOGGLE GIVEAWAY ON/OFF
    if (isset($_POST['toggle_giveaway'])) {
        $gId = (int)$_POST['giveaway_id'];
        $pdo->prepare("UPDATE giveaways SET is_active = 1 - is_active WHERE id = ?")->execute([$gId]);
        setFlash('success', 'Giveaway status updated.');
        header('Location: index.php?tab=giveaways'); exit;
    }

    // RESET WINNER
    if (isset($_POST['reset_winner'])) {
        $gId = (int)$_POST['giveaway_id'];
        $pdo->prepare("UPDATE giveaway_entries SET is_winner = 0 WHERE giveaway_id = ?")->execute([$gId]);
        $pdo->prepare("UPDATE giveaways SET winner_announced = 0 WHERE id = ?")->execute([$gId]);
        setFlash('success', 'Winner has been reset. You can pick a new winner.');
        header('Location: index.php?tab=giveaways'); exit;
    }

    // CREATE AD
    if (isset($_POST['create_ad'])) {
        $position    = in_array($_POST['ad_position'] ?? '', ['header','sidebar','between_cards','footer','content']) ? $_POST['ad_position'] : 'between_cards';
        $ad_type     = in_array($_POST['ad_type'] ?? '', ['adsense','custom_image','custom_code']) ? $_POST['ad_type'] : 'custom_image';
        $title       = trim($_POST['ad_label'] ?? 'Ad');
        $image_url   = trim($_POST['ad_image_url'] ?? '');
        $redirect    = trim($_POST['ad_link_url'] ?? '');
        $adsense_code = trim($_POST['ad_adsense_code'] ?? '');
        $custom_code  = trim($_POST['ad_custom_code'] ?? '');
        $start_date  = trim($_POST['ad_start_date'] ?? '') ?: null;
        $end_date    = trim($_POST['ad_end_date'] ?? '') ?: null;

        $saved = false;
        if ($ad_type === 'custom_image' && $image_url) {
            $pdo->prepare("INSERT INTO ads (title, position, ad_type, image_url, redirect_url, start_date, end_date, is_active) VALUES (?,?,?,?,?,?,?,1)")
                ->execute([$title, $position, $ad_type, $image_url, $redirect, $start_date, $end_date]);
            $saved = true;
        } elseif ($ad_type === 'adsense' && $adsense_code) {
            $pdo->prepare("INSERT INTO ads (title, position, ad_type, adsense_code, start_date, end_date, is_active) VALUES (?,?,?,?,?,?,1)")
                ->execute([$title, $position, $ad_type, $adsense_code, $start_date, $end_date]);
            $saved = true;
        } elseif ($ad_type === 'custom_code' && $custom_code) {
            $pdo->prepare("INSERT INTO ads (title, position, ad_type, adsense_code, start_date, end_date, is_active) VALUES (?,?,?,?,?,?,1)")
                ->execute([$title, $position, $ad_type, $custom_code, $start_date, $end_date]);
            $saved = true;
        }

        if ($saved) {
            setFlash('success', ucfirst(str_replace('_', ' ', $ad_type)) . ' ad created and activated!');
        } else {
            setFlash('error', 'Please fill in the required ad content for the selected type.');
        }
        header('Location: index.php?tab=ads'); exit;
    }

    // TOGGLE AD
    if (isset($_POST['toggle_ad'])) {
        $id = (int)$_POST['ad_id'];
        $pdo->prepare("UPDATE ads SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        setFlash('success', 'Ad status updated.');
        header('Location: index.php?tab=ads'); exit;
    }

    // DELETE AD
    if (isset($_POST['delete_ad'])) {
        $id = (int)$_POST['ad_id'];
        $pdo->prepare("DELETE FROM ads WHERE id = ?")->execute([$id]);
        setFlash('success', 'Ad deleted.');
        header('Location: index.php?tab=ads'); exit;
    }

    // SAVE BENCHMARK MODEL
    if (isset($_POST['save_benchmark'])) {
        $bid   = (int)($_POST['bench_id'] ?? 0);
        $name  = trim($_POST['bench_name'] ?? '');
        $prov  = trim($_POST['bench_provider'] ?? '');
        $date  = trim($_POST['bench_date'] ?? '');
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['bench_color']??'') ? $_POST['bench_color'] : '#00E5FF';
        $logo  = trim($_POST['bench_logo'] ?? '');
        $feat  = isset($_POST['bench_featured']) ? 1 : 0;
        $notes = trim($_POST['bench_notes'] ?? '');
        if ($name) {
            if ($bid) {
                $pdo->prepare("UPDATE benchmarks SET model_name=?,provider=?,release_date=?,color=?,logo_url=?,is_featured=?,notes=? WHERE id=?")
                    ->execute([$name,$prov,$date?:null,$color,$logo,$feat,$notes,$bid]);
                setFlash('success','Benchmark updated!');
            } else {
                $pdo->prepare("INSERT INTO benchmarks (model_name,provider,release_date,color,logo_url,is_featured,notes) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$name,$prov,$date?:null,$color,$logo,$feat,$notes]);
                setFlash('success','Benchmark model added!');
            }
        }
        header('Location: index.php?tab=benchmarks'); exit;
    }

    // SAVE BENCHMARK SCORE
    if (isset($_POST['save_score'])) {
        $bid   = (int)($_POST['score_bench_id'] ?? 0);
        $cid   = (int)($_POST['score_cat_id'] ?? 0);
        $score = (float)($_POST['score_value'] ?? 0);
        $max   = (float)($_POST['score_max'] ?? 100);
        $unit  = trim($_POST['score_unit'] ?? '%');
        $src   = trim($_POST['score_source'] ?? '');
        $tdate = trim($_POST['score_date'] ?? '');
        if ($bid && $cid && $score) {
            $pdo->prepare("INSERT INTO benchmark_scores (benchmark_id,category_id,score,max_score,unit,source_url,tested_date) VALUES (?,?,?,?,?,?,?)
                           ON DUPLICATE KEY UPDATE score=VALUES(score),max_score=VALUES(max_score),unit=VALUES(unit),source_url=VALUES(source_url),tested_date=VALUES(tested_date)")
                ->execute([$bid,$cid,$score,$max,$unit,$src,$tdate?:null]);
            setFlash('success','Score saved!');
        }
        header('Location: index.php?tab=benchmarks&bench='.$bid); exit;
    }

    // DELETE BENCHMARK
    if (isset($_POST['delete_benchmark'])) {
        $bid = (int)$_POST['bench_id'];
        $pdo->prepare("DELETE FROM benchmarks WHERE id=?")->execute([$bid]);
        setFlash('success','Benchmark deleted.');
        header('Location: index.php?tab=benchmarks'); exit;
    }

    // ADD BENCHMARK CATEGORY
    if (isset($_POST['save_bench_cat'])) {
        $cname = trim($_POST['cat_name'] ?? '');
        $cdesc = trim($_POST['cat_desc'] ?? '');
        $cicon = trim($_POST['cat_icon'] ?? '📊');
        $cid   = (int)($_POST['cat_id'] ?? 0);
        if ($cname) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/','-',$cname));
            if ($cid) {
                $pdo->prepare("UPDATE benchmark_categories SET name=?,description=?,icon=? WHERE id=?")->execute([$cname,$cdesc,$cicon,$cid]);
            } else {
                $pdo->prepare("INSERT IGNORE INTO benchmark_categories (name,slug,description,icon) VALUES (?,?,?,?)")->execute([$cname,$slug,$cdesc,$cicon]);
            }
            setFlash('success','Category saved!');
        }
        header('Location: index.php?tab=benchmarks&view=categories'); exit;
    }

    // TOGGLE USER ACTIVE
    if (isset($_POST['toggle_user'])) {
        $uid = (int)$_POST['user_id'];
        if ($uid !== 1) { // protect admin
            $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role != 'admin'")->execute([$uid]);
            setFlash('success', 'User status updated.');
        }
        header('Location: index.php?tab=users'); exit;
    }

    // CHANGE USER ROLE
    if (isset($_POST['change_role'])) {
        $uid  = (int)$_POST['user_id'];
        $role = in_array($_POST['new_role'] ?? '', ['user','admin']) ? $_POST['new_role'] : 'user';
        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $uid]);
        setFlash('success', 'User role updated.');
        header('Location: index.php?tab=users'); exit;
    }

    // ADD CHAT CREDITS
    if (isset($_POST['add_credits'])) {
        $uid     = (int)$_POST['user_id'];
        $credits = min((int)($_POST['credits'] ?? 0), 9999);
        $pdo->prepare("UPDATE users SET chat_credits = chat_credits + ? WHERE id = ?")->execute([$credits, $uid]);
        setFlash('success', "Added $credits credits.");
        header('Location: index.php?tab=users'); exit;
    }

    // DELETE USER
    if (isset($_POST['delete_user'])) {
        $uid = (int)$_POST['user_id'];
        if ($uid !== 1) {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$uid]);
            setFlash('success', 'User deleted.');
        }
        header('Location: index.php?tab=users'); exit;
    }

    // SAVE BLOG POST
    if (isset($_POST['save_blog'])) {
        $title     = trim($_POST['blog_title'] ?? '');
        $slug      = slugify($title);
        $excerpt   = trim($_POST['blog_excerpt'] ?? '');
        $content   = $_POST['blog_content'] ?? '';
        $category  = trim($_POST['blog_category'] ?? 'General');
        $imageUrl  = trim($_POST['blog_image'] ?? '');
        $readTime  = trim($_POST['blog_read_time'] ?? '5 min read');
        $published = isset($_POST['blog_published']) ? 1 : 0;
        $notifySubs = ($_POST['notify_subscribers'] ?? 'no') === 'yes';
        $editId    = (int)($_POST['blog_edit_id'] ?? 0);

        if ($title && $content) {
            if ($editId) {
                $pdo->prepare("UPDATE blog_posts SET title=?,slug=?,excerpt=?,content=?,category=?,image_url=?,read_time=?,is_published=?,updated_at=NOW() WHERE id=?")
                    ->execute([$title,$slug,$excerpt,$content,$category,$imageUrl,$readTime,$published,$editId]);
                setFlash('success', 'Blog post updated.');
            } else {
                $pdo->prepare("INSERT INTO blog_posts (title,slug,excerpt,content,category,image_url,read_time,is_published) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([$title,$slug,$excerpt,$content,$category,$imageUrl,$readTime,$published]);
                setFlash('success', 'Blog post created!');
            }

            // Send notification to subscribers if toggled on
            if ($notifySubs && $published) {
                require_once __DIR__ . '/../includes/mailer.php';
                $subscribers = $pdo->query("SELECT email, unsubscribe_token FROM newsletter WHERE is_active = 1")->fetchAll();
                $sentCount = 0;
                foreach ($subscribers as $sub) {
                    sendBlogNotificationEmail($sub['email'], $title, $excerpt, $slug, $imageUrl, $sub['unsubscribe_token'] ?? '');
                    $sentCount++;
                }
                setFlash('success', "Blog post saved! Email sent to $sentCount subscribers.");
            }
        } else {
            setFlash('error', 'Title and content are required.');
        }
        header('Location: index.php?tab=blog'); exit;
    }

    // DELETE BLOG POST
    if (isset($_POST['delete_blog'])) {
        $id = (int)$_POST['blog_id'];
        $pdo->prepare("DELETE FROM blog_posts WHERE id = ?")->execute([$id]);
        setFlash('success', 'Blog post deleted.');
        header('Location: index.php?tab=blog'); exit;
    }

    // DELETE BLOG COMMENT
    if (isset($_POST['delete_comment'])) {
        $commentId = (int)$_POST['comment_id'];
        
        // Get post_id to update comment count
        $stmt = $pdo->prepare("SELECT post_id FROM blog_comments WHERE id = ?");
        $stmt->execute([$commentId]);
        $postId = $stmt->fetchColumn();
        
        if ($postId) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM blog_comments WHERE id = ?")->execute([$commentId]);
                $pdo->prepare("UPDATE blog_posts SET comments_count = (SELECT COUNT(*) FROM blog_comments WHERE post_id = ?) WHERE id = ?")->execute([$postId, $postId]);
                $pdo->commit();
                setFlash('success', 'Comment deleted successfully.');
            } catch (Exception $e) {
                $pdo->rollBack();
                setFlash('error', 'Error deleting comment: ' . $e->getMessage());
            }
        }
        header('Location: index.php?tab=blog'); exit;
    }

    // TOGGLE BLOG PUBLISHED
    if (isset($_POST['toggle_blog'])) {
        $id = (int)$_POST['blog_id'];
        $pdo->prepare("UPDATE blog_posts SET is_published = 1 - is_published WHERE id = ?")->execute([$id]);
        setFlash('success', 'Blog post status updated.');
        header('Location: index.php?tab=blog'); exit;
    }

    // LOGOUT
    if (isset($_POST['logout'])) {
        session_destroy();
        header('Location: login.php'); exit;
    }
}

// ---- Fetch data based on tab ----
$stats = [];
$items = [];

if ($tab === 'dashboard') {
    $stats = [
        'tools'    => (int)$pdo->query("SELECT COUNT(*) FROM tools WHERE is_active=1")->fetchColumn(),
        'users'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
        'categories'=> (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
        'reviews'  => (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved=0")->fetchColumn(),
        'entries'  => (int)$pdo->query("SELECT COUNT(*) FROM giveaway_entries")->fetchColumn(),
        'newsletter'=> (int)$pdo->query("SELECT COUNT(*) FROM newsletter")->fetchColumn(),
        'views'    => (int)$pdo->query("SELECT SUM(view_count) FROM tools")->fetchColumn(),
    ];
}
if ($tab === 'tools') {
    $search = sanitize($_GET['s'] ?? '');
    $total  = $search
        ? (int)$pdo->prepare("SELECT COUNT(*) FROM tools WHERE name LIKE ?")->execute(["%$search%"]) + 0
        : (int)$pdo->query("SELECT COUNT(*) FROM tools WHERE is_active=1")->fetchColumn();
    // Re-exec for real count
    if ($search) {
        $tc = $pdo->prepare("SELECT COUNT(*) FROM tools WHERE name LIKE ? AND is_active=1");
        $tc->execute(["%$search%"]);
        $total = (int)$tc->fetchColumn();
    }
    $stmt = $pdo->prepare("SELECT t.*,c.name AS cat FROM tools t LEFT JOIN categories c ON t.category_id=c.id WHERE t.is_active=1" . ($search ? " AND t.name LIKE ?" : "") . " ORDER BY t.id DESC LIMIT $limit OFFSET $offset");
    $search ? $stmt->execute(["%$search%"]) : $stmt->execute();
    $items = $stmt->fetchAll();
}
if ($tab === 'reviews') {
    $stmt = $pdo->query("SELECT r.*,t.name AS tool_name FROM reviews r LEFT JOIN tools t ON r.tool_id=t.id WHERE r.is_approved=0 ORDER BY r.created_at DESC LIMIT 30");
    $items = $stmt->fetchAll();
}
if ($tab === 'giveaways') {
    $items = $pdo->query("SELECT g.*,(SELECT COUNT(*) FROM giveaway_entries WHERE giveaway_id=g.id) AS entries FROM giveaways g ORDER BY g.created_at DESC")->fetchAll();
}

if ($tab === 'users') {
    $userSearch = sanitize($_GET['us'] ?? '');
    $userWhere  = $userSearch ? "WHERE email LIKE ? OR name LIKE ?" : "";
    $userParams = $userSearch ? ["%$userSearch%", "%$userSearch%"] : [];
    $userStmt   = $pdo->prepare("SELECT id, name, email, role, is_active, avatar_color, chat_credits, last_login, created_at FROM users $userWhere ORDER BY created_at DESC LIMIT 100");
    $userStmt->execute($userParams);
    $userList   = $userStmt->fetchAll();
    $userTotal  = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $userNew7d  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $userActive = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
}
if ($tab === 'ads') {
    $items = $pdo->query("SELECT * FROM ads ORDER BY position, id DESC")->fetchAll();
}
if ($tab === 'benchmarks') {
    $bmView = sanitize($_GET['view'] ?? 'models');
    $editBench = (int)($_GET['bench'] ?? 0);
    try {
        $bmModels = $pdo->query("SELECT * FROM benchmarks ORDER BY is_featured DESC, release_date DESC")->fetchAll();
        $bmCats   = $pdo->query("SELECT * FROM benchmark_categories ORDER BY sort_order")->fetchAll();
        $bmScores = [];
        if (!empty($bmModels)) {
            $bids = implode(',', array_column($bmModels,'id'));
            $rows = $pdo->query("SELECT bs.*, bc.name AS cat_name FROM benchmark_scores bs JOIN benchmark_categories bc ON bs.category_id=bc.id WHERE bs.benchmark_id IN ($bids)")->fetchAll();
            foreach ($rows as $r) $bmScores[$r['benchmark_id']][$r['category_id']] = $r;
        }
        $bmEditModel = null;
        if ($editBench) {
            $s = $pdo->prepare("SELECT * FROM benchmarks WHERE id=?"); $s->execute([$editBench]);
            $bmEditModel = $s->fetch();
        }
        $bmError = null;
    } catch (Exception $e) {
        $bmError = 'Benchmark tables not found. Please run benchmark-setup.sql first.';
        $bmModels = $bmCats = $bmScores = [];
    }
}
if ($tab === 'analytics') {
    $an = [];
    try {
        $an['total_pageviews']  = (int)$pdo->query("SELECT COUNT(*) FROM analytics_pageviews")->fetchColumn();
        $an['today_pageviews']  = (int)$pdo->query("SELECT COUNT(*) FROM analytics_pageviews WHERE DATE(created_at)=CURDATE()")->fetchColumn();
        $an['total_sessions']   = (int)$pdo->query("SELECT COUNT(*) FROM analytics_sessions")->fetchColumn();
        $an['new_visitors']     = (int)$pdo->query("SELECT COUNT(*) FROM analytics_sessions WHERE is_new_visitor=1")->fetchColumn();
        $an['total_events']     = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events")->fetchColumn();
        $an['today_sessions']   = (int)$pdo->query("SELECT COUNT(*) FROM analytics_sessions WHERE DATE(first_seen)=CURDATE()")->fetchColumn();

        // Top pages
        $an['top_pages'] = $pdo->query("SELECT page_url, page_type, COUNT(*) as views FROM analytics_pageviews GROUP BY page_url, page_type ORDER BY views DESC LIMIT 10")->fetchAll();

        // Top referrers
        $an['top_referrers'] = $pdo->query("SELECT referrer, COUNT(*) as visits FROM analytics_pageviews WHERE referrer != '' AND referrer NOT LIKE '%localhost%' AND referrer NOT LIKE '%" . parse_url(SITE_URL, PHP_URL_HOST) . "%' GROUP BY referrer ORDER BY visits DESC LIMIT 10")->fetchAll();

        // Browser breakdown
        $an['browsers'] = $pdo->query("SELECT browser, COUNT(*) as cnt FROM analytics_sessions WHERE browser != 'Bot' GROUP BY browser ORDER BY cnt DESC LIMIT 8")->fetchAll();

        // OS breakdown
        $an['os'] = $pdo->query("SELECT os, COUNT(*) as cnt FROM analytics_sessions GROUP BY os ORDER BY cnt DESC LIMIT 8")->fetchAll();

        // Device breakdown
        $an['devices'] = $pdo->query("SELECT device_type, COUNT(*) as cnt FROM analytics_sessions GROUP BY device_type ORDER BY cnt DESC")->fetchAll();

        // Screen resolutions
        $an['screens'] = $pdo->query("SELECT CONCAT(screen_width,'x',screen_height) as res, COUNT(*) as cnt FROM analytics_sessions WHERE screen_width > 0 GROUP BY screen_width, screen_height ORDER BY cnt DESC LIMIT 8")->fetchAll();

        // Languages
        $an['languages'] = $pdo->query("SELECT language, COUNT(*) as cnt FROM analytics_sessions WHERE language != '' GROUP BY language ORDER BY cnt DESC LIMIT 8")->fetchAll();

        // Connection types
        $an['connections'] = $pdo->query("SELECT conn_type, COUNT(*) as cnt, ROUND(AVG(conn_downlink),1) as avg_speed, ROUND(AVG(conn_rtt)) as avg_rtt, SUM(conn_save_data) as save_data_users FROM analytics_sessions WHERE conn_type != '' GROUP BY conn_type ORDER BY cnt DESC")->fetchAll();

        // Top events
        $an['top_events'] = $pdo->query("SELECT event_type, event_label, COUNT(*) as cnt FROM analytics_events GROUP BY event_type, event_label ORDER BY cnt DESC LIMIT 15")->fetchAll();

        // Top searches
        $an['searches'] = $pdo->query("SELECT event_label, COUNT(*) as cnt FROM analytics_events WHERE event_type='search' GROUP BY event_label ORDER BY cnt DESC LIMIT 10")->fetchAll();

        // Daily trend (14 days)
        $an['daily'] = $pdo->query("SELECT DATE(created_at) as day, COUNT(*) as pageviews, COUNT(DISTINCT session_id) as sessions FROM analytics_pageviews GROUP BY DATE(created_at) ORDER BY day DESC LIMIT 14")->fetchAll();

        // Page type breakdown
        $an['page_types'] = $pdo->query("SELECT page_type, COUNT(*) as cnt FROM analytics_pageviews GROUP BY page_type ORDER BY cnt DESC")->fetchAll();

        // Connection data — optional, skip if columns missing
        try {
            $an['connections'] = $pdo->query("SELECT conn_type, COUNT(*) as cnt, ROUND(AVG(conn_downlink),1) as avg_speed, ROUND(AVG(conn_rtt)) as avg_rtt, SUM(conn_save_data) as save_data_users FROM analytics_sessions WHERE conn_type != '' GROUP BY conn_type ORDER BY cnt DESC")->fetchAll();
        } catch (Exception $e2) { $an['connections'] = []; }

        // Recent visitors
        $an['recent'] = $pdo->query("SELECT session_id, ip_address, browser, os, device_type, screen_width, screen_height, language, referrer, landing_page, total_pageviews, total_events, is_new_visitor, first_seen, last_seen FROM analytics_sessions ORDER BY last_seen DESC LIMIT 20")->fetchAll();

        $an['error'] = null;
    } catch (Exception $e) {
        $an['error'] = 'Error: ' . $e->getMessage() . ' — Make sure analytics-setup.sql has been run.';
    }
}
if ($tab === 'cookies') {
    $cookieStats = [];
    try {
        $cookieStats['total']        = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents")->fetchColumn();
        $cookieStats['accepted_all'] = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE action='accepted_all'")->fetchColumn();
        $cookieStats['rejected_all'] = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE action='rejected_all'")->fetchColumn();
        $cookieStats['custom']       = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE action IN ('custom','updated')")->fetchColumn();
        $cookieStats['analytics_on'] = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE analytics=1")->fetchColumn();
        $cookieStats['marketing_on'] = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE marketing=1")->fetchColumn();
        $cookieStats['prefs_on']     = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE preferences=1")->fetchColumn();
        $cookieStats['today']        = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE DATE(created_at)=CURDATE()")->fetchColumn();
        $cookieStats['this_week']    = (int)$pdo->query("SELECT COUNT(*) FROM cookie_consents WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
        $cookieRecent = $pdo->query("SELECT * FROM cookie_consents ORDER BY created_at DESC LIMIT 50")->fetchAll();
        $cookieDaily  = $pdo->query("SELECT DATE(created_at) as day, COUNT(*) as total,
            SUM(action='accepted_all') as accepted, SUM(action='rejected_all') as rejected,
            SUM(action IN ('custom','updated')) as custom
            FROM cookie_consents GROUP BY DATE(created_at) ORDER BY day DESC LIMIT 14")->fetchAll();
    } catch (Exception $e) {
        $cookieStats['error'] = 'Cookie table not found. Please run cookie-setup.sql first.';
        $cookieRecent = [];
        $cookieDaily  = [];
    }
}

// ---- Sponsors data fetch ----
$sponsorships  = [];
$sponsorError  = null;
$sponsorStats  = [];
if ($tab === 'sponsors') {
    try {
        $statusFilter = $_GET['sf'] ?? '';
        $sWhere = $statusFilter ? "WHERE status = " . $pdo->quote($statusFilter) : '';
        $sponsorships = $pdo->query("SELECT * FROM sponsorships $sWhere ORDER BY FIELD(status,'pending','reviewing','approved','active','completed','rejected'), created_at DESC")->fetchAll();
        $sponsorStats['total']     = (int)$pdo->query("SELECT COUNT(*) FROM sponsorships")->fetchColumn();
        $sponsorStats['pending']   = (int)$pdo->query("SELECT COUNT(*) FROM sponsorships WHERE status='pending'")->fetchColumn();
        $sponsorStats['active']    = (int)$pdo->query("SELECT COUNT(*) FROM sponsorships WHERE status='active'")->fetchColumn();
        $sponsorStats['revenue']   = (float)$pdo->query("SELECT COALESCE(SUM(budget),0) FROM sponsorships WHERE status IN ('active','completed')")->fetchColumn();
        $sponsorStats['clicks']    = (int)$pdo->query("SELECT COALESCE(SUM(clicks),0) FROM sponsorships")->fetchColumn();
    } catch (Exception $e) {
        $sponsorError = 'Sponsorship tables not found. Please run sponsorship-setup.sql first.';
    }
}

if ($tab === 'blog') {
    try {
        $blogSearch = sanitize($_GET['bs'] ?? '');
        $blogWhere  = $blogSearch ? "WHERE title LIKE ?" : "";
        $blogParams = $blogSearch ? ["%$blogSearch%"] : [];
        $blogCountStmt = $pdo->prepare("SELECT COUNT(*) FROM blog_posts $blogWhere");
        $blogCountStmt->execute($blogParams);
        $blogTotal = (int)$blogCountStmt->fetchColumn();
        $blogStmt = $pdo->prepare("SELECT * FROM blog_posts $blogWhere ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
        $blogStmt->execute($blogParams);
        $blogPosts = $blogStmt->fetchAll();
        
        // Fetch comments for management
        $blogComments = $pdo->query("SELECT c.*, p.title as post_title, u.name as user_name, u.email as user_email 
                                    FROM blog_comments c 
                                    JOIN blog_posts p ON c.post_id = p.id 
                                    JOIN users u ON c.user_id = u.id 
                                    ORDER BY c.created_at DESC LIMIT 50")->fetchAll();
        $blogError = null;
    } catch (Exception $e) {
        $blogError = 'Blog table not found. Please run blog-setup.sql first.';
        $blogPosts = [];
        $blogComments = [];
    }
}

// ---- Promotions data fetch ----
$promos = [];
$promoError = null;
try {
    if ($tab === 'promotions') {
        $promos = $pdo->query("SELECT * FROM promotions ORDER BY sort_order DESC, created_at DESC")->fetchAll();
    }
} catch (Exception $e) {
    $promoError = 'Promotions table not found. Please run promotions-setup.sql first.';
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();

$flash      = getFlash();

function adm_e($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Admin Panel — <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com" nonce="<?= getNonce() ?>"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=JetBrains+Mono:wght@400;500&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#050B18; --bg2:#0D1526; --card:#0F1A2E; --border:#1A2540; --cyan:#00E5FF; --purple:#7B2FFF; --pink:#FF3CAC; --green:#00FF94; --muted:#64748B; --text:#E2E8F0; }
        * { box-sizing:border-box; }
        body { background:var(--bg); font-family:'DM Sans',sans-serif; color:var(--text); margin:0; }
        h1,h2,h3,h4 { font-family:'Syne',sans-serif; }
        .mono { font-family:'JetBrains Mono',monospace; }
        .sidebar { background:var(--bg2); border-right:1px solid var(--border); height:100vh; position:sticky; top:0; width:220px; flex-shrink:0; overflow-y:auto; }
        .sidebar-link { display:flex; align-items:center; gap:10px; padding:10px 16px; border-radius:8px; color:var(--muted); font-size:.85rem; font-weight:500; cursor:pointer; text-decoration:none; transition:all .2s; margin:2px 8px; }
        .sidebar-link:hover, .sidebar-link.active { background:rgba(0,229,255,.1); color:var(--cyan); }
        .input { background:var(--bg2); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:.5rem .875rem; font-size:.875rem; width:100%; transition:border-color .2s; }
        .input:focus { outline:none; border-color:var(--cyan); }
        .input::placeholder { color:var(--muted); }
        .btn-p { background:linear-gradient(135deg,var(--cyan),var(--purple)); color:#fff; padding:.5rem 1.1rem; border-radius:7px; font-weight:600; border:none; cursor:pointer; font-size:.82rem; transition:opacity .2s; }
        .btn-p:hover { opacity:.9; }
        .btn-o { background:transparent; border:1px solid var(--border); color:var(--muted); padding:.5rem 1rem; border-radius:7px; font-weight:600; border:1px solid var(--border); cursor:pointer; font-size:.82rem; transition:all .2s; }
        .btn-o:hover { border-color:var(--cyan); color:var(--cyan); }
        .btn-red { background:rgba(255,60,172,.12); border:1px solid rgba(255,60,172,.3); color:var(--pink); padding:.4rem .875rem; border-radius:6px; cursor:pointer; font-size:.78rem; font-weight:600; transition:all .2s; }
        .btn-red:hover { background:rgba(255,60,172,.22); }
        .field-label { display:block; font-size:.75rem; font-weight:600; color:var(--muted); margin-bottom:5px; text-transform:uppercase; letter-spacing:.04em; }
        .field-input { width:100%; background:#0D1526; border:1px solid var(--border); color:#E2E8F0; border-radius:8px; padding:.55rem .875rem; font-size:.85rem; transition:border-color .2s; box-sizing:border-box; }
        .field-input:focus { outline:none; border-color:var(--cyan); box-shadow:0 0 0 3px rgba(0,229,255,.08); }
        .field-input option, .field-input optgroup { background:#0D1526; color:#E2E8F0; }
        .stat-card { background:var(--card); border:1px solid var(--border); border-radius:12px; padding:1.25rem; }
        table { width:100%; border-collapse:collapse; font-size:.83rem; }
        th { text-align:left; padding:.75rem 1rem; border-bottom:1px solid var(--border); color:var(--muted); font-family:'Syne',sans-serif; font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; }
        td { padding:.75rem 1rem; border-bottom:1px solid var(--border); color:var(--text); vertical-align:top; }
        tr:last-child td { border-bottom:none; }
        tr:hover td { background:rgba(255,255,255,.02); }
        .badge-free { background:#00FF9415; color:#00FF94; border:1px solid #00FF9430; padding:1px 7px; border-radius:4px; font-size:.68rem; font-family:'JetBrains Mono',monospace; font-weight:700; }
        .badge-fr   { background:#00E5FF15; color:var(--cyan); border:1px solid #00E5FF30; padding:1px 7px; border-radius:4px; font-size:.68rem; font-family:'JetBrains Mono',monospace; font-weight:700; }
        .badge-pd   { background:#FF3CAC15; color:var(--pink); border:1px solid #FF3CAC30; padding:1px 7px; border-radius:4px; font-size:.68rem; font-family:'JetBrains Mono',monospace; font-weight:700; }
        .flash-ok { background:#00FF9415; border:1px solid #00FF9440; color:#00FF94; border-radius:8px; padding:.75rem 1rem; font-size:.875rem; }
        .flash-err{ background:#FF3CAC15; border:1px solid #FF3CAC40; color:var(--pink); border-radius:8px; padding:.75rem 1rem; font-size:.875rem; }
        select.input { -webkit-appearance:none; }
        .modal { display:none; position:fixed; inset:0; z-index:200; align-items:center; justify-content:center; background:rgba(0,0,0,.7); backdrop-filter:blur(4px); }
        .modal.open { display:flex; }
        .modal-box { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:2rem; width:100%; max-width:560px; max-height:90vh; overflow-y:auto; }
    </style>
</head>
<body>
<div style="display:flex;min-height:100vh;">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div style="padding:1.25rem 1rem;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:.625rem;">
                <img src="<?= SITE_LOGO ?>" alt="<?= SITE_NAME ?>" style="width:28px;height:28px;border-radius:7px;object-fit:cover;flex-shrink:0;">
                <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1rem;background:linear-gradient(135deg,var(--cyan),var(--purple));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">
                    <?= SITE_NAME ?> Admin
                </div>
            </div>
            <div style="font-size:.72rem;color:var(--muted);margin-top:3px;"><?= adm_e($_SESSION['admin_name']) ?></div>
        </div>

        <nav style="padding:.5rem 0;">
            <?php $tabs = [
                ['dashboard','📊','Dashboard'],
                ['tools','🛠️','Tools'],
                ['blog','✍️','Blog'],
                ['reviews','⭐','Reviews'],
                ['giveaways','🎁','Giveaways'],
                ['promotions','🏷️','Promotions'],
                ['sponsors','📣','Sponsors'],
                ['newsletter','📧','Newsletter'],
                ['users','👥','Users'],
                ['ads','📢','Ads'],
                ['cookies','🍪','Cookies'],
                ['analytics','📈','Analytics'],
                ['benchmarks','🏆','Benchmarks'],
            ];
            foreach ($tabs as [$slug,$icon,$label]): ?>
            <a href="?tab=<?= $slug ?>" class="sidebar-link <?= $tab===$slug?'active':'' ?>">
                <?= $icon ?> <?= $label ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <div style="padding:.5rem;margin-top:auto;position:absolute;bottom:1rem;left:0;right:0;padding:0 .5rem;">
            <form method="POST">
                            <?= csrfField() ?>
                <button type="submit" name="logout" class="sidebar-link w-full" style="background:rgba(255,60,172,.08);color:var(--pink);border:none;cursor:pointer;width:100%;text-align:left;">
                    🚪 Log Out
                </button>
            </form>
            <a href="../index.php" target="_blank" class="sidebar-link" style="font-size:.78rem;margin-top:4px;">↗ View Site</a>
        </div>
    </aside>

    <!-- Main content -->
    <main style="flex:1;padding:2rem;overflow-x:auto;max-width:calc(100vw - 220px);">

        <?php if ($flash): ?>
        <div class="flash-<?= $flash['type']==='success'?'ok':'err' ?> mb-5"><?= adm_e($flash['msg']) ?></div>
        <?php endif; ?>

        <!-- ============================== DASHBOARD -->
        <?php if ($tab === 'dashboard'): ?>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:1.5rem;">Dashboard</h1>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            <?php
            $statCards = [
                ['Tools',          $stats['tools'],              '#00E5FF', '🛠️'],
                ['Registered Users',$stats['users'],             '#A78BFA', '👥'],
                ['Pending Reviews', $stats['reviews'],           '#FF9F1C', '⭐'],
                ['Giveaway Entries',$stats['entries'],           '#FF3CAC', '🎁'],
                ['Newsletter Subs', $stats['newsletter'],        '#00FF94', '📧'],
                ['Total Views',     number_format($stats['views']),'#7B2FFF', '👁️'],
            ];
            foreach ($statCards as [$label, $val, $_, $icon]):
            ?>
            <div class="stat-card">
                <div style="font-size:1.5rem;margin-bottom:.25rem;"><?= $icon ?></div>
                <div style="font-family:'JetBrains Mono',monospace;font-size:1.75rem;font-weight:700;color:var(--cyan);"><?= $val ?></div>
                <div style="font-size:.78rem;color:var(--muted);margin-top:2px;"><?= $label ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:1.25rem;">
            <h2 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">Quick Actions</h2>
            <div class="flex gap-3 flex-wrap">
                <a href="?tab=tools" class="btn-p">+ Add New Tool</a>
                <a href="?tab=reviews" class="btn-o">Approve Reviews</a>
                <a href="?tab=giveaways" class="btn-o">Manage Giveaways</a>
            </div>
        </div>

        <!-- ============================== TOOLS -->
        <?php elseif ($tab === 'tools'): ?>
        <div class="flex items-center justify-between mb-5">
            <h1 style="font-size:1.5rem;font-weight:800;">Manage Tools</h1>
            <button onclick="openModal('add')" class="btn-p">+ Add Tool</button>
        </div>

        <!-- Search -->
        <form method="GET" class="flex gap-2 mb-5">
            <input type="hidden" name="tab" value="tools">
            <input type="text" name="s" value="<?= adm_e($_GET['s'] ?? '') ?>" placeholder="Search tools..." class="input" style="max-width:300px;">
            <button type="submit" class="btn-p">Search</button>
        </form>

        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
            <table>
                <thead>
                    <tr>
                        <th>Tool</th><th>Category</th><th>Pricing</th>
                        <th>Featured</th><th>Trending</th><th>Views</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $tool): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;color:var(--text);"><?= adm_e($tool['name']) ?></div>
                            <div style="font-size:.72rem;color:var(--muted);"><?= adm_e($tool['model_type']) ?></div>
                        </td>
                        <td style="color:var(--muted);font-size:.82rem;"><?= adm_e($tool['cat'] ?? '—') ?></td>
                        <td>
                            <?php if ($tool['pricing']==='Free'): ?>
                                <span class="badge-free">FREE</span>
                            <?php elseif ($tool['pricing']==='Freemium'): ?>
                                <span class="badge-fr">FREEMIUM</span>
                            <?php else: ?>
                                <span class="badge-pd">PAID</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                                <input type="hidden" name="tool_id" value="<?= $tool['id'] ?>">
                                <input type="hidden" name="field" value="is_featured">
                                <button type="submit" name="toggle_tool" style="background:none;border:none;cursor:pointer;font-size:1rem;">
                                    <?= $tool['is_featured'] ? '⭐' : '☆' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                                <input type="hidden" name="tool_id" value="<?= $tool['id'] ?>">
                                <input type="hidden" name="field" value="is_trending">
                                <button type="submit" name="toggle_tool" style="background:none;border:none;cursor:pointer;font-size:1rem;">
                                    <?= $tool['is_trending'] ? '🔥' : '○' ?>
                                </button>
                            </form>
                        </td>
                        <td class="mono" style="color:var(--cyan);font-size:.82rem;"><?= number_format($tool['view_count']) ?></td>
                        <td>
                            <div class="flex gap-1">
                                <button onclick="openModal('edit', <?= htmlspecialchars(json_encode($tool)) ?>)" class="btn-o" style="padding:4px 10px;font-size:.75rem;">Edit</button>
                                <form method="POST" onsubmit="return confirm('Delete this tool?')">
                                    <input type="hidden" name="tool_id" value="<?= $tool['id'] ?>">
                                    <button type="submit" name="delete_tool" class="btn-red" style="font-size:.75rem;">Del</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ============================== BLOG -->
        <?php elseif ($tab === 'blog'): ?>
        <div class="flex items-center justify-between mb-5">
            <h1 style="font-size:1.5rem;font-weight:800;">✍️ Blog Posts</h1>
            <button onclick="openBlogModal('add')" class="btn-p">+ New Post</button>
        </div>

        <?php if (!empty($blogError)): ?>
        <div class="flash-err" style="margin-bottom:1rem;"><?= adm_e($blogError) ?></div>
        <?php endif; ?>

        <!-- Search -->
        <form method="GET" class="flex gap-2 mb-5">
            <input type="hidden" name="tab" value="blog">
            <input type="text" name="bs" value="<?= adm_e($_GET['bs'] ?? '') ?>" placeholder="Search blog posts..." class="input" style="max-width:300px;">
            <button type="submit" class="btn-p">Search</button>
        </form>

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:var(--cyan);"><?= $blogTotal ?? 0 ?></div>
                <div style="font-size:.75rem;color:var(--muted);">Total Posts</div>
            </div>
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:#00FF94;"><?= isset($blogPosts) ? count(array_filter($blogPosts, fn($p) => $p['is_published'])) : 0 ?></div>
                <div style="font-size:.75rem;color:var(--muted);">Published</div>
            </div>
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:var(--pink);"><?= isset($blogPosts) ? count(array_filter($blogPosts, fn($p) => !$p['is_published'])) : 0 ?></div>
                <div style="font-size:.75rem;color:var(--muted);">Drafts</div>
            </div>
        </div>

        <!-- Blog Posts Table -->
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
            <table>
                <thead>
                    <tr>
                        <th>Post</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th style="text-align:center;">❤️</th>
                        <th style="text-align:center;">💬</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($blogPosts)): ?>
                    <?php foreach ($blogPosts as $bp): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <?php if ($bp['image_url']): ?>
                                <img src="<?= adm_e($bp['image_url']) ?>" alt="" style="width:48px;height:48px;border-radius:8px;object-fit:cover;flex-shrink:0;border:1px solid var(--border);">
                                <?php else: ?>
                                <div style="width:48px;height:48px;border-radius:8px;background:var(--bg2);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">📝</div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-weight:600;color:var(--text);max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= adm_e($bp['title']) ?></div>
                                    <div style="font-size:.72rem;color:var(--muted);max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= adm_e($bp['excerpt'] ?? '') ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span style="background:rgba(0,229,255,.1);color:var(--cyan);border:1px solid rgba(0,229,255,.2);padding:2px 8px;border-radius:5px;font-size:.72rem;font-weight:600;"><?= adm_e($bp['category']) ?></span>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                                <input type="hidden" name="blog_id" value="<?= $bp['id'] ?>">
                                <button type="submit" name="toggle_blog" style="background:none;border:none;cursor:pointer;padding:0;">
                                    <?php if ($bp['is_published']): ?>
                                    <span style="background:rgba(0,255,148,.1);color:#00FF94;border:1px solid rgba(0,255,148,.25);padding:3px 10px;border-radius:6px;font-size:.72rem;font-weight:700;">● Published</span>
                                    <?php else: ?>
                                    <span style="background:rgba(255,159,28,.1);color:#FF9F1C;border:1px solid rgba(255,159,28,.25);padding:3px 10px;border-radius:6px;font-size:.72rem;font-weight:700;">○ Draft</span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        </td>
                        <td style="text-align:center;"><span class="mono" style="color:var(--pink);font-size:.85rem;font-weight:700;"><?= number_format($bp['likes_count'] ?? 0) ?></span></td>
                        <td style="text-align:center;"><span class="mono" style="color:var(--cyan);font-size:.85rem;font-weight:700;"><?= number_format($bp['comments_count'] ?? 0) ?></span></td>
                        <td style="font-size:.78rem;color:var(--muted);"><?= date('M j, Y', strtotime($bp['created_at'])) ?></td>
                        <td>
                            <div class="flex gap-1">
                                <button onclick='openBlogModal("edit", <?= htmlspecialchars(json_encode($bp)) ?>)' class="btn-o" style="padding:4px 10px;font-size:.75rem;">Edit</button>
                                <form method="POST" onsubmit="return confirm('Delete this blog post?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="blog_id" value="<?= $bp['id'] ?>">
                                    <button type="submit" name="delete_blog" class="btn-red" style="font-size:.75rem;">Del</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;padding:3rem;color:var(--muted);">No blog posts yet. Click "+ New Post" to create one.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Manage Comments -->
        <div style="margin-top:2.5rem;margin-bottom:1.5rem;">
            <h2 style="font-size:1.2rem;font-weight:800;display:flex;align-items:center;gap:10px;">
                💬 Recent Comments
                <span style="background:rgba(255,255,255,.05);padding:2px 8px;border-radius:20px;font-size:.75rem;font-weight:500;color:var(--muted);"><?= count($blogComments ?? []) ?> recent</span>
            </h2>
        </div>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:2rem;">
            <table>
                <thead>
                    <tr>
                        <th style="width:200px;">User</th>
                        <th>Comment</th>
                        <th>Post</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($blogComments)): ?>
                    <?php foreach ($blogComments as $bc): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;color:var(--text);"><?= adm_e($bc['user_name']) ?></div>
                            <div style="font-size:.72rem;color:var(--muted);"><?= adm_e($bc['user_email']) ?></div>
                        </td>
                        <td>
                            <div style="font-size:.85rem;color:#e2e8f0;line-height:1.4;max-width:400px;"><?= nl2br(adm_e($bc['content'])) ?></div>
                        </td>
                        <td>
                            <div style="font-size:.75rem;color:var(--cyan);max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= adm_e($bc['post_title']) ?>">
                                <?= adm_e($bc['post_title']) ?>
                            </div>
                        </td>
                        <td style="font-size:.78rem;color:var(--muted);white-space:nowrap;"><?= date('M j, H:i', strtotime($bc['created_at'])) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this comment?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="comment_id" value="<?= $bc['id'] ?>">
                                <button type="submit" name="delete_comment" class="btn-red" style="font-size:.72rem;padding:4px 8px;">🗑 Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;padding:2.5rem;color:var(--muted);">No comments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Blog Modal -->
        <div id="blogModal" class="modal" onclick="if(event.target===this)closeBlogModal()">
            <div class="modal-box" style="max-width:700px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                    <h2 id="blogModalTitle" style="font-size:1.1rem;font-weight:800;margin:0;">New Blog Post</h2>
                    <button onclick="closeBlogModal()" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.2rem;">✕</button>
                </div>
                <form method="POST">
                            <?= csrfField() ?>
                    <input type="hidden" name="blog_edit_id" id="blogEditId" value="">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Title *</label>
                            <input type="text" name="blog_title" id="blogTitle" class="field-input" required placeholder="e.g. Best AI Tools for 2025">
                        </div>
                        <div>
                            <label class="field-label">Category</label>
                            <input type="text" name="blog_category" id="blogCategory" class="field-input" placeholder="e.g. Productivity" value="General">
                        </div>
                        <div>
                            <label class="field-label">Read Time</label>
                            <input type="text" name="blog_read_time" id="blogReadTime" class="field-input" placeholder="e.g. 5 min read" value="5 min read">
                        </div>
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Excerpt (Short Description)</label>
                            <textarea name="blog_excerpt" id="blogExcerpt" class="field-input" rows="2" placeholder="Brief summary of the post..."></textarea>
                        </div>
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Featured Image URL</label>
                            <input type="url" name="blog_image" id="blogImage" class="field-input" placeholder="https://images.unsplash.com/...">
                        </div>
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Content (HTML) *</label>
                            <textarea name="blog_content" id="blogContent" class="field-input" rows="12" required placeholder="<h2>Section Title</h2><p>Your content here...</p>" style="font-family:'JetBrains Mono',monospace;font-size:.8rem;"></textarea>
                        </div>
                    </div>

                    <!-- Published Toggle -->
                    <div style="display:flex;align-items:center;gap:1.5rem;margin-bottom:1.25rem;padding:1rem;background:var(--bg2);border-radius:10px;border:1px solid var(--border);">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="blog_published" id="blogPublished" value="1" checked style="width:18px;height:18px;accent-color:var(--cyan);">
                            <span style="font-size:.85rem;font-weight:600;color:var(--text);">Publish immediately</span>
                        </label>
                    </div>

                    <!-- Share with Subscribers Radio -->
                    <div style="padding:1rem;background:linear-gradient(135deg,rgba(0,229,255,.05),rgba(123,47,255,.05));border-radius:10px;border:1px solid rgba(0,229,255,.15);margin-bottom:1.25rem;">
                        <div style="font-size:.75rem;font-weight:700;color:var(--cyan);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.75rem;">
                            📧 Share with Newsletter Subscribers
                        </div>
                        <div style="display:flex;gap:1.5rem;">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:8px 16px;border-radius:8px;border:1px solid var(--border);background:var(--bg2);transition:all .2s;" id="notifyYesLabel">
                                <input type="radio" name="notify_subscribers" value="yes" id="notifyYes" style="width:16px;height:16px;accent-color:var(--cyan);">
                                <span style="font-size:.85rem;font-weight:600;color:var(--text);">✅ Yes, send email</span>
                            </label>
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:8px 16px;border-radius:8px;border:1px solid var(--border);background:var(--bg2);transition:all .2s;" id="notifyNoLabel">
                                <input type="radio" name="notify_subscribers" value="no" id="notifyNo" checked style="width:16px;height:16px;accent-color:var(--pink);">
                                <span style="font-size:.85rem;font-weight:600;color:var(--text);">❌ No, don't send</span>
                            </label>
                        </div>
                        <div style="font-size:.72rem;color:var(--muted);margin-top:.5rem;">
                            When "Yes" is selected, all active newsletter subscribers will receive an email notification about this post.
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" name="save_blog" class="btn-p" style="flex:1;">💾 Save Blog Post</button>
                        <button type="button" onclick="closeBlogModal()" class="btn-o">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================== REVIEWS -->
        <?php elseif ($tab === 'reviews'): ?>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:1.5rem;">Pending Reviews</h1>
        <?php if (empty($items)): ?>
        <div style="text-align:center;padding:4rem;color:var(--muted);">✅ No pending reviews!</div>
        <?php else: ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
            <table>
                <thead><tr><th>Tool</th><th>User</th><th>Rating</th><th>Comment</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $rev): ?>
                    <tr>
                        <td style="color:var(--cyan);"><?= adm_e($rev['tool_name']) ?></td>
                        <td><?= adm_e($rev['user_name']??'Anon') ?><br><span style="font-size:.72rem;color:var(--muted);"><?= adm_e($rev['user_email']??'') ?></span></td>
                        <td class="mono" style="color:#FF9F1C;"><?= $rev['rating'] ?>★</td>
                        <td style="max-width:250px;color:var(--muted);font-size:.82rem;"><?= adm_e(substr($rev['comment']??'',0,120)) ?></td>
                        <td style="font-size:.78rem;color:var(--muted);"><?= timeAgo($rev['created_at']) ?></td>
                        <td>
                            <form method="POST">
                            <?= csrfField() ?>
                                <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                <button type="submit" name="approve_review" class="btn-p" style="font-size:.75rem;padding:4px 10px;">Approve</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- ============================== GIVEAWAYS -->
        <?php elseif ($tab === 'giveaways'): ?>
        <?php
        // View entries for a specific giveaway
        $viewEntries = isset($_GET['entries']) ? (int)$_GET['entries'] : 0;
        $entryData   = [];
        $entryGiveaway = null;
        if ($viewEntries) {
            $entryGiveaway = $pdo->prepare("SELECT * FROM giveaways WHERE id = ?");
            $entryGiveaway->execute([$viewEntries]);
            $entryGiveaway = $entryGiveaway->fetch();
            if ($entryGiveaway) {
                $entryData = $pdo->prepare("SELECT * FROM giveaway_entries WHERE giveaway_id = ? ORDER BY is_winner DESC, created_at DESC");
                $entryData->execute([$viewEntries]);
                $entryData = $entryData->fetchAll();
            }
        }
        ?>

        <?php if ($viewEntries && $entryGiveaway): ?>
        <!-- ENTRIES VIEW -->
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
            <a href="?tab=giveaways" style="color:var(--muted);font-size:.9rem;">← Back to Giveaways</a>
            <h1 style="font-size:1.5rem;font-weight:800;">Entries: <?= adm_e($entryGiveaway['title']) ?></h1>
        </div>
        <div style="display:flex;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
            <div class="stat-card" style="flex:1;min-width:140px;text-align:center;">
                <div style="font-size:2rem;font-weight:700;color:var(--cyan);"><?= count($entryData) ?></div>
                <div style="font-size:.78rem;color:var(--muted);">Total Entries</div>
            </div>
            <div class="stat-card" style="flex:1;min-width:140px;text-align:center;">
                <div style="font-size:2rem;font-weight:700;color:#00FF94;"><?= count(array_filter($entryData, fn($e) => $e['is_winner'])) ?></div>
                <div style="font-size:.78rem;color:var(--muted);">Winners</div>
            </div>
            <div class="stat-card" style="flex:1;min-width:140px;text-align:center;">
                <div style="font-size:2rem;font-weight:700;color:var(--pink);"><?= count(array_filter($entryData, fn($e) => $e['bonus_points'] > 0)) ?></div>
                <div style="font-size:.78rem;color:var(--muted);">Bonus Entries</div>
            </div>
        </div>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Email</th>
                        <th>Bonus Points</th>
                        <th>Shared</th>
                        <th>Used Chat</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entryData as $i => $e): ?>
                    <tr style="<?= $e['is_winner'] ? 'background:rgba(0,255,148,.05);' : '' ?>">
                        <td style="color:var(--muted);font-size:.8rem;"><?= $i+1 ?></td>
                        <td><?= adm_e($e['email']) ?></td>
                        <td style="text-align:center;">
                            <span class="mono" style="color:var(--cyan);">+<?= $e['bonus_points'] ?></span>
                        </td>
                        <td style="text-align:center;"><?= $e['shared_site'] ? '✅' : '—' ?></td>
                        <td style="text-align:center;"><?= $e['used_chat'] ? '✅' : '—' ?></td>
                        <td style="color:var(--muted);font-size:.8rem;"><?= date('M j, Y', strtotime($e['created_at'])) ?></td>
                        <td>
                            <?php if ($e['is_winner']): ?>
                            <span style="color:#00FF94;font-weight:600;font-size:.82rem;">🏆 Winner</span>
                            <?php else: ?>
                            <span style="color:var(--muted);font-size:.82rem;">Entered</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($entryData)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:2rem;">No entries yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
        <!-- GIVEAWAYS LIST -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
            <h1 style="font-size:1.5rem;font-weight:800;margin:0;">Giveaways</h1>
            <button onclick="openNewGiveaway()"
                    class="btn-p" style="font-size:.85rem;">+ Create Giveaway</button>
        </div>

        <!-- CREATE/EDIT GIVEAWAY FORM -->
        <div id="createGiveawayForm" class="hidden" style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <h3 id="giveawayFormTitle" style="font-weight:700;margin-bottom:1.25rem;font-size:1rem;">🎁 New Giveaway</h3>
            <form method="POST">
                            <?= csrfField() ?>
                <input type="hidden" name="giveaway_edit_id" id="giveaway_edit_id" value="0">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                    <div style="grid-column:1/-1;">
                        <label class="field-label">Giveaway Title *</label>
                        <input type="text" name="giveaway_title" id="g_title" class="field-input" required
                               placeholder="e.g. ChatGPT Plus Subscription Giveaway">
                    </div>
                    <div style="grid-column:1/-1;">
                        <label class="field-label">Description</label>
                        <textarea name="giveaway_desc" id="g_desc" class="field-input" rows="2"
                                  placeholder="e.g. Win a free 1-month ChatGPT Plus subscription worth $20!"></textarea>
                    </div>
                    <div>
                        <label class="field-label">Prize *</label>
                        <input type="text" name="giveaway_prize" id="g_prize" class="field-input" required placeholder="e.g. 1-Month ChatGPT Plus" list="prizeOptions">
                        <datalist id="prizeOptions">
                            <option value="1-Month ChatGPT Plus ($20 value)">
                            <option value="1-Month Claude Pro ($20 value)">
                            <option value="1-Month Midjourney Basic ($10 value)">
                            <option value="1-Month GitHub Copilot ($10 value)">
                            <option value="1-Month Jasper AI ($49 value)">
                            <option value="$50 OpenAI API Credits">
                            <option value="$50 Amazon Gift Card">
                        </datalist>
                    </div>
                    <div>
                        <label class="field-label">Sponsor / Brand</label>
                        <input type="text" name="giveaway_sponsor" id="g_sponsor" class="field-input"
                               placeholder="e.g. AI Tools Directory">
                    </div>
                    <div>
                        <label class="field-label">End Date & Time *</label>
                        <input type="datetime-local" name="giveaway_end_date" id="g_end_date" class="field-input" required>
                    </div>
                    <div>
                        <label class="field-label">Disclaimer</label>
                        <input type="text" name="giveaway_disclaimer" id="g_discl" class="field-input"
                               value="This giveaway is not affiliated with any AI company mentioned.">
                    </div>
                    <div style="grid-column:1/-1;">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.85rem;color:var(--text);">
                            <input type="checkbox" name="notify_subscribers" value="yes" id="g_notify"> 📧 Notify newsletter subscribers about this giveaway
                        </label>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:flex-end;">
                    <button type="button" onclick="closeGiveawayForm()" class="btn-o" style="font-size:.85rem;">Cancel</button>
                    <button type="submit" name="save_giveaway" class="btn-p" style="font-size:.85rem;">🚀 Save Giveaway</button>
                </div>
            </form>
        </div>

        <?php if (empty($items)): ?>
        <div style="text-align:center;padding:3rem;color:var(--muted);background:var(--card);border:1px solid var(--border);border-radius:12px;">
            <div style="font-size:2.5rem;margin-bottom:1rem;">🎁</div>
            <div style="font-weight:600;margin-bottom:.5rem;">No giveaways yet</div>
            <div style="font-size:.85rem;">Click <strong style="color:var(--cyan);">+ Create Giveaway</strong> above to launch your first one.</div>
        </div>
        <?php endif; ?>

        <?php foreach ($items as $g): ?>
        <div class="stat-card mb-4">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                <div style="flex:1;min-width:200px;">
                    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.25rem;">
                        <div style="font-weight:700;font-size:1rem;"><?= adm_e($g['title']) ?></div>
                        <?php if ($g['is_active']): ?>
                        <span style="background:rgba(0,255,148,.15);color:#00FF94;font-size:.7rem;font-weight:600;padding:2px 8px;border-radius:20px;border:1px solid rgba(0,255,148,.3);">ACTIVE</span>
                        <?php else: ?>
                        <span style="background:rgba(255,60,172,.1);color:#FF3CAC;font-size:.7rem;font-weight:600;padding:2px 8px;border-radius:20px;border:1px solid rgba(255,60,172,.3);">PAUSED</span>
                        <?php endif; ?>
                        <?php if ($g['winner_announced']): ?>
                        <span style="background:rgba(0,229,255,.1);color:var(--cyan);font-size:.7rem;font-weight:600;padding:2px 8px;border-radius:20px;border:1px solid rgba(0,229,255,.3);">WINNER PICKED</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:.82rem;color:var(--muted);">🏆 Prize: <?= adm_e($g['prize']) ?></div>
                    <div style="font-size:.78rem;color:var(--muted);">📅 Ends: <?= date('M j, Y H:i', strtotime($g['end_date'])) ?></div>
                    <?php if ($g['sponsor']): ?>
                    <div style="font-size:.78rem;color:var(--muted);">🤝 Sponsor: <?= adm_e($g['sponsor']) ?></div>
                    <?php endif; ?>
                    <div class="mono" style="color:var(--cyan);font-size:.85rem;margin-top:.5rem;font-weight:600;">
                        <?= $g['entries'] ?> entries
                    </div>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-start;">
                    <a href="?tab=giveaways&entries=<?= $g['id'] ?>" class="btn-o" style="font-size:.8rem;">
                        👥 View Entries
                    </a>
                    <!-- Edit Giveaway -->
                    <button onclick="editGiveaway(<?= $g['id'] ?>, '<?= adm_e(addslashes($g['title'])) ?>', '<?= adm_e(addslashes($g['description'])) ?>', '<?= adm_e(addslashes($g['prize'])) ?>', '<?= adm_e(addslashes($g['sponsor'])) ?>', '<?= date('Y-m-d\TH:i', strtotime($g['end_date'])) ?>', '<?= adm_e(addslashes($g['disclaimer'])) ?>')" class="btn-o" style="font-size:.8rem;">✏️ Edit</button>
                    <!-- Toggle On/Off -->
                    <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                        <input type="hidden" name="giveaway_id" value="<?= $g['id'] ?>">
                        <button type="submit" name="toggle_giveaway" class="btn-o" style="font-size:.8rem;<?= $g['is_active'] ? 'color:#FF3CAC;border-color:#FF3CAC;' : 'color:#00FF94;border-color:#00FF94;' ?>">
                            <?= $g['is_active'] ? '⏸ Pause' : '▶ Activate' ?>
                        </button>
                    </form>
                    <!-- Pick Winner / Reset Winner -->
                    <?php if (!$g['winner_announced']): ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Pick a random winner from <?= $g['entries'] ?> entries?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="giveaway_id" value="<?= $g['id'] ?>">
                        <button type="submit" name="pick_winner" class="btn-p" style="font-size:.8rem;" <?= $g['entries'] == 0 ? 'disabled title="No entries yet"' : '' ?>>
                            🎲 Pick Winner
                        </button>
                    </form>
                    <?php else: ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Reset winner? This will clear the current winner so you can pick again.')">
                        <?= csrfField() ?>
                        <input type="hidden" name="giveaway_id" value="<?= $g['id'] ?>">
                        <button type="submit" name="reset_winner" class="btn-o" style="font-size:.8rem;color:#FF9F1C;border-color:#FF9F1C;">
                            🔄 Reset Winner
                        </button>
                    </form>
                    <?php endif; ?>
                    <!-- Delete -->
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this giveaway and all its entries?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="giveaway_id" value="<?= $g['id'] ?>">
                        <button type="submit" name="delete_giveaway" class="btn-red" style="font-size:.8rem;">🗑️</button>
                    </form>
                </div>
            </div>
            <!-- Winner info if announced -->
            <?php if ($g['winner_announced']): ?>
            <?php
            $winnerRow = $pdo->prepare("SELECT email, created_at FROM giveaway_entries WHERE giveaway_id = ? AND is_winner = 1 LIMIT 1");
            $winnerRow->execute([$g['id']]);
            $winnerRow = $winnerRow->fetch();
            ?>
            <?php if ($winnerRow): ?>
            <div style="margin-top:1rem;padding:.75rem 1rem;background:rgba(0,255,148,.07);border:1px solid rgba(0,255,148,.25);border-radius:8px;font-size:.85rem;">
                🏆 <strong style="color:#00FF94;">Winner:</strong> <?= adm_e($winnerRow['email']) ?>
                <span style="color:var(--muted);margin-left:.5rem;font-size:.78rem;">picked on <?= date('M j, Y', strtotime($winnerRow['created_at'])) ?></span>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- ============================== NEWSLETTER -->
        <?php elseif ($tab === 'ads'): ?>
        <!-- ADS MANAGER -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
            <h1 style="font-size:1.5rem;font-weight:800;margin:0;">📢 Ads Manager</h1>
            <button onclick="document.getElementById('createAdForm').classList.toggle('hidden')" class="btn-p" style="font-size:.85rem;">+ Create Ad</button>
        </div>

        <!-- CREATE AD FORM -->
        <div id="createAdForm" class="hidden" style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:1.75rem;margin-bottom:1.5rem;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                <h3 style="font-weight:800;font-size:1.05rem;margin:0;">📢 New Advertisement</h3>
                <button type="button" onclick="document.getElementById('createAdForm').classList.add('hidden')" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.2rem;">✕</button>
            </div>
            <form method="POST">
                            <?= csrfField() ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem;">
                    <!-- Label -->
                    <div>
                        <label class="field-label">Ad Label / Name</label>
                        <input type="text" name="ad_label" class="field-input" placeholder="e.g. Sidebar Banner #1" value="My Ad">
                    </div>
                    <!-- Position -->
                    <div>
                        <label class="field-label">Position *</label>
                        <select name="ad_position" class="field-input" id="adPositionSelect" onchange="updatePosDesc()">
                            <option value="between_cards">📍 Between Tool Cards</option>
                            <option value="header">📍 Header (All Pages)</option>
                            <option value="sidebar">📍 Sidebar (Tools Page)</option>
                            <option value="content">📍 Content (Tool Detail)</option>
                            <option value="footer">📍 Footer (All Pages)</option>
                        </select>
                        <div id="positionDesc" style="font-size:.72rem;color:var(--muted);margin-top:4px;">Appears between every 9 tool cards on the Tools Directory page.</div>
                    </div>
                    <!-- Type -->
                    <div>
                        <label class="field-label">Ad Type *</label>
                        <select name="ad_type" class="field-input" id="adTypeSelect" onchange="switchAdType(this.value)">
                            <option value="custom_image">🖼️ Image Banner</option>
                            <option value="custom_code">💻 Custom HTML Code</option>
                            <option value="adsense">💰 Google AdSense</option>
                        </select>
                    </div>
                </div>

                <!-- Date Scheduling -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                    <div>
                        <label class="field-label">Start Date (optional)</label>
                        <input type="date" name="ad_start_date" class="field-input">
                    </div>
                    <div>
                        <label class="field-label">End Date (optional)</label>
                        <input type="date" name="ad_end_date" class="field-input">
                    </div>
                </div>

                <!-- IMAGE type fields -->
                <div id="adImageWrap" style="margin-bottom:1rem;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                        <div>
                            <label class="field-label">Banner Image URL *</label>
                            <input type="url" name="ad_image_url" id="adImageUrl" class="field-input" placeholder="https://example.com/banner.jpg" oninput="previewBanner()">
                            <div style="font-size:.72rem;color:var(--muted);margin-top:4px;">Recommended: 728×90 (leaderboard) or 300×250 (rectangle)</div>
                        </div>
                        <div>
                            <label class="field-label">Click-through URL *</label>
                            <input type="url" name="ad_link_url" id="adLinkUrl" class="field-input" placeholder="https://advertiser-website.com">
                        </div>
                    </div>
                    <!-- Image Preview -->
                    <div id="bannerPreview" style="display:none;margin-top:.75rem;padding:.75rem;background:#0A1020;border-radius:10px;border:1px dashed rgba(0,229,255,.2);">
                        <div style="font-size:.65rem;color:#334155;font-family:'JetBrains Mono',monospace;margin-bottom:6px;letter-spacing:.08em;">PREVIEW</div>
                        <img id="bannerPreviewImg" src="" alt="Preview" style="max-width:100%;max-height:120px;object-fit:contain;border-radius:8px;display:block;margin:0 auto;">
                    </div>
                </div>

                <!-- CUSTOM CODE type fields -->
                <div id="adCodeWrap" style="margin-bottom:1rem;display:none;">
                    <label class="field-label">Custom HTML / Banner Code *</label>
                    <textarea name="ad_custom_code" class="field-input" rows="5"
                              placeholder='<a href="https://partner.com" target="_blank"><img src="https://banner.jpg" style="width:100%;border-radius:8px;" /></a>'
                              style="font-family:\'JetBrains Mono\',monospace;font-size:.8rem;"></textarea>
                    <div style="font-size:.72rem;color:var(--muted);margin-top:4px;">Paste any HTML — banner image tags, affiliate links, or ad network embed codes.</div>
                </div>

                <!-- ADSENSE type fields -->
                <div id="adSenseWrap" style="margin-bottom:1rem;display:none;">
                    <label class="field-label">Google AdSense Ad Unit Code *</label>
                    <textarea name="ad_adsense_code" class="field-input" rows="5"
                              placeholder='<ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-XXXX" data-ad-slot="XXXX" data-ad-format="auto" data-full-width-responsive="true"></ins><script>(adsbygoogle = window.adsbygoogle || []).push({});</script>'
                              style="font-family:\'JetBrains Mono\',monospace;font-size:.8rem;"></textarea>
                    <div style="font-size:.72rem;color:var(--muted);margin-top:4px;">
                        Get from <a href="https://adsense.google.com" target="_blank" style="color:var(--cyan);">Google AdSense</a> → Ads → By ad unit → Display ads.
                    </div>
                </div>

                <div style="display:flex;gap:.75rem;justify-content:flex-end;">
                    <button type="button" onclick="document.getElementById('createAdForm').classList.add('hidden')" class="btn-o" style="font-size:.85rem;">Cancel</button>
                    <button type="submit" name="create_ad" class="btn-p" style="font-size:.85rem;">🚀 Save & Activate Ad</button>
                </div>
            </form>
        </div>

        <!-- AdSense Quick Setup Banner -->
        <div style="background:rgba(0,229,255,.04);border:1px solid rgba(0,229,255,.2);border-radius:12px;padding:1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
            <div style="font-size:1.5rem;">💰</div>
            <div style="flex:1;min-width:200px;">
                <div style="font-weight:600;font-size:.9rem;color:white;margin-bottom:2px;">Enable Google AdSense Auto-Ads</div>
                <div style="font-size:.78rem;color:var(--muted);">Open <code style="color:var(--cyan);">config.php</code> and set your publisher ID + <code style="color:var(--cyan);">ADSENSE_ENABLED = true</code> to activate automatic AdSense on all ad slots.</div>
            </div>
            <a href="https://adsense.google.com" target="_blank" class="btn-o" style="font-size:.8rem;color:var(--cyan);border-color:var(--cyan);">Apply for AdSense →</a>
        </div>

        <!-- Ads Stats Summary -->
        <?php
        $totalAds   = count($items ?? []);
        $activeAds  = count(array_filter($items ?? [], fn($a) => $a['is_active']));
        $totalImps  = array_sum(array_column($items ?? [], 'impressions'));
        $totalClks  = array_sum(array_column($items ?? [], 'clicks'));
        $overallCtr = $totalImps > 0 ? round($totalClks / $totalImps * 100, 2) : 0;
        ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.75rem;margin-bottom:1.5rem;">
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:var(--cyan);"><?= $totalAds ?></div>
                <div style="font-size:.72rem;color:var(--muted);">Total Ads</div>
            </div>
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:#00FF94;"><?= $activeAds ?></div>
                <div style="font-size:.72rem;color:var(--muted);">Active</div>
            </div>
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:var(--purple);"><?= number_format($totalImps) ?></div>
                <div style="font-size:.72rem;color:var(--muted);">Impressions</div>
            </div>
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:var(--pink);"><?= number_format($totalClks) ?></div>
                <div style="font-size:.72rem;color:var(--muted);">Clicks</div>
            </div>
            <div class="stat-card" style="text-align:center;">
                <div class="mono" style="font-size:1.5rem;color:#FF9F1C;"><?= $overallCtr ?>%</div>
                <div style="font-size:.72rem;color:var(--muted);">CTR</div>
            </div>
        </div>

        <!-- Ads List -->
        <?php
        $positions = ['between_cards'=>'📍 Between Cards','header'=>'📍 Header','sidebar'=>'📍 Sidebar','content'=>'📍 Content','footer'=>'📍 Footer'];
        $adsByPos  = [];
        foreach (($items ?? []) as $ad) $adsByPos[$ad['position']][] = $ad;
        ?>

        <?php if (empty($items)): ?>
        <div style="text-align:center;padding:3rem;color:var(--muted);background:var(--card);border:1px solid var(--border);border-radius:12px;">
            <div style="font-size:2.5rem;margin-bottom:1rem;">📢</div>
            <div style="font-weight:600;margin-bottom:.5rem;">No ads yet</div>
            <div style="font-size:.85rem;">Click <strong style="color:var(--cyan);">+ Create Ad</strong> above to add your first advertisement.</div>
        </div>
        <?php endif; ?>

        <?php foreach ($positions as $posKey => $posLabel): ?>
        <?php if (!empty($adsByPos[$posKey])): ?>
        <div style="margin-bottom:1.5rem;">
            <div style="font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:.75rem;">
                <?= $posLabel ?> — <?= count($adsByPos[$posKey]) ?> ad(s)
            </div>
            <?php foreach ($adsByPos[$posKey] as $ad): ?>
            <div class="stat-card mb-3" style="<?= $ad['is_active'] ? '' : 'opacity:.5;' ?>">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                    <div style="flex:1;min-width:200px;">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;flex-wrap:wrap;">
                            <!-- Type badge -->
                            <span style="font-size:.68rem;font-weight:700;padding:2px 9px;border-radius:20px;border:1px solid;
                                <?= $ad['ad_type'] === 'adsense' ? 'background:rgba(0,229,255,.1);color:var(--cyan);border-color:rgba(0,229,255,.3);' :
                                   ($ad['ad_type'] === 'custom_image' ? 'background:rgba(123,47,255,.1);color:#A78BFA;border-color:rgba(123,47,255,.3);' :
                                    'background:rgba(255,159,28,.1);color:#FF9F1C;border-color:rgba(255,159,28,.3);') ?>">
                                <?= strtoupper(str_replace('_',' ',$ad['ad_type'])) ?>
                            </span>
                            <!-- Status badge -->
                            <?php if ($ad['is_active']): ?>
                            <span style="background:rgba(0,255,148,.1);color:#00FF94;font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px;border:1px solid rgba(0,255,148,.3);">● LIVE</span>
                            <?php else: ?>
                            <span style="background:rgba(255,60,172,.1);color:#FF3CAC;font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px;border:1px solid rgba(255,60,172,.3);">⏸ PAUSED</span>
                            <?php endif; ?>
                            <span style="color:var(--muted);font-size:.72rem;">ID #<?= $ad['id'] ?></span>
                            <!-- Stats -->
                            <span class="mono" style="font-size:.68rem;color:var(--muted);">👁 <?= number_format($ad['impressions']) ?></span>
                            <span class="mono" style="font-size:.68rem;color:var(--muted);">🖱 <?= number_format($ad['clicks']) ?></span>
                            <?php if ($ad['impressions'] > 0): ?>
                            <span class="mono" style="font-size:.68rem;color:var(--cyan);">CTR: <?= round($ad['clicks']/$ad['impressions']*100,2) ?>%</span>
                            <?php endif; ?>
                        </div>
                        <!-- Content preview -->
                        <?php if ($ad['ad_type'] === 'custom_image' && !empty($ad['image_url'])): ?>
                        <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
                            <img src="<?= adm_e($ad['image_url']) ?>" alt="Ad Preview" loading="lazy"
                                 style="max-height:50px;max-width:200px;object-fit:contain;border-radius:6px;border:1px solid var(--border);">
                            <code style="font-size:.7rem;color:var(--muted);"><?= adm_e(substr($ad['redirect_url'] ?? '', 0, 60)) ?></code>
                        </div>
                        <?php elseif (!empty($ad['adsense_code'])): ?>
                        <code style="font-size:.7rem;color:var(--muted);display:block;background:#0A1020;padding:.4rem .7rem;border-radius:6px;word-break:break-all;max-height:48px;overflow:hidden;">
                            <?= adm_e(substr($ad['adsense_code'], 0, 160)) ?><?= strlen($ad['adsense_code']) > 160 ? '…' : '' ?>
                        </code>
                        <?php endif; ?>
                        <!-- Date range -->
                        <?php if ($ad['start_date'] || $ad['end_date']): ?>
                        <div style="font-size:.7rem;color:var(--muted);margin-top:.25rem;">
                            📅 <?= $ad['start_date'] ?: 'Now' ?> → <?= $ad['end_date'] ?: 'No end' ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <!-- Actions -->
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-start;">
                        <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="ad_id" value="<?= $ad['id'] ?>">
                            <button type="submit" name="toggle_ad" class="btn-o" style="font-size:.78rem;<?= $ad['is_active'] ? 'color:#FF3CAC;border-color:#FF3CAC;' : 'color:#00FF94;border-color:#00FF94;' ?>">
                                <?= $ad['is_active'] ? '⏸ Pause' : '▶ Activate' ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this ad permanently?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="ad_id" value="<?= $ad['id'] ?>">
                            <button type="submit" name="delete_ad" class="btn-red" style="font-size:.78rem;">🗑 Delete</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>


        <?php elseif ($tab === 'promotions'): ?>
        <!-- ============================== PROMOTIONS TAB -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
            <h1 style="font-size:1.5rem;font-weight:800;margin:0;">🏷️ Promotions & Deals</h1>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <a href="<?= SITE_URL ?>/deals.php" target="_blank" class="btn-p" style="font-size:.8rem;">👁️ View Public Page</a>
                <button onclick="openPromoModal(0)" class="btn-p" style="font-size:.8rem;">➕ Add Promotion</button>
            </div>
        </div>

        <?php if ($promoError): ?>
        <div style="background:rgba(255,159,28,.1);border:1px solid rgba(255,159,28,.3);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <div style="font-weight:700;color:#FF9F1C;margin-bottom:.5rem;">⚠️ Setup Required</div>
            <div style="font-size:.85rem;color:var(--muted);">Run <code style="color:var(--cyan);background:#0D1526;padding:2px 8px;border-radius:4px;">promotions-setup.sql</code> in phpMyAdmin first.</div>
        </div>
        <?php else: ?>

        <!-- Stats Bar -->
        <?php
        $promoStats = [
            'total'    => count($promos),
            'active'   => count(array_filter($promos, fn($p) => $p['is_active'])),
            'featured' => count(array_filter($promos, fn($p) => $p['is_featured'])),
            'expiring' => count(array_filter($promos, fn($p) => $p['expires_at'] && strtotime($p['expires_at']) - time() < 86400 * 3 && strtotime($p['expires_at']) > time())),
            'clicks'   => array_sum(array_column($promos, 'click_count')),
        ];
        ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:1rem;margin-bottom:1.5rem;">
            <?php foreach ([['Total','total','#00E5FF'],['Active','active','#00FF94'],['Featured','featured','#A78BFA'],['Expiring Soon','expiring','#FF9F1C'],['Total Clicks','clicks','#FF3CAC']] as [$lbl,$key,$color]): ?>
            <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:1rem;text-align:center;">
                <div style="font-size:1.5rem;font-weight:900;color:<?= $color ?>;"><?= $promoStats[$key] ?></div>
                <div style="font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-top:2px;"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Promotion Cards Grid -->
        <?php if (empty($promos)): ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:3rem;text-align:center;color:var(--muted);">
            <div style="font-size:2.5rem;margin-bottom:.75rem;">🏷️</div>
            <div style="font-weight:700;color:#fff;margin-bottom:.5rem;">No promotions yet</div>
            <div style="font-size:.85rem;margin-bottom:1.25rem;">Add your first AI tool promotion or deal!</div>
            <button onclick="openPromoModal(0)" class="btn-p">➕ Add First Promotion</button>
        </div>
        <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1.25rem;">
            <?php foreach ($promos as $p): ?>
            <?php
                $isActive = (bool)$p['is_active'];
                $isExpiring = $p['expires_at'] && strtotime($p['expires_at']) - time() < 86400*3 && strtotime($p['expires_at']) > time();
                $isExpired = $p['expires_at'] && strtotime($p['expires_at']) < time();
                $logoBg = $p['tool_logo'] ?: 'https://ui-avatars.com/api/?name='.urlencode(substr($p['tool_name'],0,2)).'&background=0D1526&color=00E5FF&size=80';
            ?>
            <div style="background:var(--card);border:1px solid <?= $isActive && !$isExpired ? 'var(--border)' : 'rgba(255,60,172,.2)' ?>;border-radius:14px;overflow:hidden;position:relative;<?= !$isActive || $isExpired ? 'opacity:.65;' : '' ?>">
                <?php if ($p['is_featured']): ?>
                <div style="background:rgba(0,229,255,.12);border-bottom:1px solid rgba(0,229,255,.2);padding:4px 1rem;font-size:.68rem;font-weight:700;color:#00E5FF;letter-spacing:.06em;">⭐ FEATURED</div>
                <?php endif; ?>
                <?php if ($isExpired): ?>
                <div style="background:rgba(255,60,172,.1);border-bottom:1px solid rgba(255,60,172,.2);padding:4px 1rem;font-size:.68rem;font-weight:700;color:var(--pink);">❌ EXPIRED</div>
                <?php elseif ($isExpiring): ?>
                <div style="background:rgba(255,159,28,.1);border-bottom:1px solid rgba(255,159,28,.2);padding:4px 1rem;font-size:.68rem;font-weight:700;color:#FF9F1C;">⚡ EXPIRING SOON</div>
                <?php endif; ?>

                <div style="padding:1.25rem;">
                    <div style="display:flex;align-items:center;gap:.875rem;margin-bottom:.875rem;">
                        <img src="<?= adm_e($logoBg) ?>" alt="<?= adm_e($p['tool_name']) ?>" style="width:44px;height:44px;border-radius:10px;object-fit:contain;background:#fff;padding:3px;" onerror="this.style.display='none'">
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:.9rem;color:#fff;"><?= adm_e($p['tool_name']) ?></div>
                            <div style="font-size:.7rem;color:var(--muted);margin-top:1px;"><?= adm_e($p['deal_type']) ?></div>
                        </div>
                        <?php if ($p['badge']): ?>
                        <div style="background:<?= adm_e($p['badge_color']) ?>22;color:<?= adm_e($p['badge_color']) ?>;border:1px solid <?= adm_e($p['badge_color']) ?>44;font-size:.65rem;font-weight:800;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;">
                            <?= adm_e($p['badge']) ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div style="font-weight:700;font-size:.95rem;color:#E2E8F0;margin-bottom:.375rem;line-height:1.3;"><?= adm_e($p['title']) ?></div>
                    <div style="font-size:.8rem;color:var(--muted);margin-bottom:.75rem;line-height:1.5;"><?= adm_e($p['short_desc']) ?></div>

                    <?php if ($p['promo_code']): ?>
                    <div style="background:rgba(0,229,255,.06);border:1.5px dashed rgba(0,229,255,.3);border-radius:7px;padding:.4rem .875rem;margin-bottom:.75rem;font-family:monospace;font-size:.9rem;font-weight:800;color:#00E5FF;display:flex;justify-content:space-between;">
                        <span><?= adm_e($p['promo_code']) ?></span>
                        <span style="font-size:.7rem;color:var(--muted);font-weight:400;font-family:inherit;">Promo Code</span>
                    </div>
                    <?php endif; ?>

                    <div style="display:flex;align-items:center;justify-content:space-between;font-size:.75rem;color:var(--muted);margin-bottom:.875rem;">
                        <span><?= $p['expires_at'] ? '⏰ Expires '.date('M d, Y', strtotime($p['expires_at'])) : '✅ No Expiry' ?></span>
                        <span style="color:#A78BFA;">👆 <?= number_format($p['click_count']) ?> clicks</span>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                        <button onclick="openPromoModal(<?= $p['id'] ?>)" class="btn-o" style="font-size:.75rem;flex:1;">✏️ Edit</button>
                        <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="promo_id" value="<?= $p['id'] ?>">
                            <button type="submit" name="toggle_promo" class="btn-o" style="font-size:.75rem;<?= $isActive ? 'color:var(--pink);border-color:var(--pink);' : 'color:var(--green);border-color:var(--green);' ?>">
                                <?= $isActive ? '⏸ Pause' : '▶ Activate' ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="promo_id" value="<?= $p['id'] ?>">
                            <button type="submit" name="toggle_promo_featured" class="btn-o" style="font-size:.75rem;<?= $p['is_featured'] ? 'color:#FF9F1C;border-color:#FF9F1C;' : '' ?>">
                                <?= $p['is_featured'] ? '★ Unfeature' : '☆ Feature' ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this promotion permanently?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="promo_id" value="<?= $p['id'] ?>">
                            <button type="submit" name="delete_promo" class="btn-red" style="font-size:.75rem;">🗑</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- ====== ADD/EDIT PROMOTION MODAL ====== -->
        <div id="promo-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:1000;overflow-y:auto;padding:2rem 1rem;">
            <div style="background:#0D1526;border:1px solid #1A2540;border-radius:16px;max-width:680px;margin:0 auto;padding:2rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
                    <h2 id="promo-modal-title" style="font-size:1.2rem;font-weight:800;margin:0;">➕ Add Promotion</h2>
                    <button onclick="closePromoModal()" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.4rem;line-height:1;">×</button>
                </div>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="save_promo" value="1">
                    <input type="hidden" name="promo_id" id="promo-id" value="0">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Promotion Title *</label>
                            <input type="text" name="promo_title" id="pm-title" class="field-input" placeholder="e.g. ChatGPT Plus — 20% Off Annual Plan" required>
                        </div>
                        <div>
                            <label class="field-label">AI Tool Name *</label>
                            <input type="text" name="tool_name" id="pm-tool" class="field-input" placeholder="e.g. ChatGPT" required>
                        </div>
                        <div>
                            <label class="field-label">Deal Type</label>
                            <select name="deal_type" id="pm-type" class="field-input">
                                <?php foreach (['Discount','Free Trial','LTD','Flash Sale','Coupon','Bundle','Other'] as $dt): ?>
                                <option value="<?= $dt ?>"><?= $dt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Short Description * (max 300 chars)</label>
                            <input type="text" name="promo_short_desc" id="pm-sdesc" class="field-input" placeholder="One-line summary shown on the public deals page" maxlength="300" required>
                        </div>
                        <div style="grid-column:1/-1;">
                            <label class="field-label">Full Description</label>
                            <textarea name="promo_description" id="pm-desc" class="field-input" rows="3" placeholder="Detailed description (optional)"></textarea>
                        </div>
                        <div>
                            <label class="field-label">Badge Text</label>
                            <input type="text" name="promo_badge" id="pm-badge" class="field-input" placeholder="e.g. 50% OFF, FREE Trial">
                        </div>
                        <div>
                            <label class="field-label">Badge Color</label>
                            <div style="display:flex;gap:.5rem;align-items:center;">
                                <input type="color" name="badge_color" id="pm-color" value="#00E5FF" style="width:48px;height:38px;border-radius:8px;border:1px solid var(--border);cursor:pointer;background:none;padding:2px;">
                                <input type="text" id="pm-color-text" class="field-input" style="flex:1;" value="#00E5FF" oninput="document.getElementById('pm-color').value=this.value">
                            </div>
                        </div>
                        <div>
                            <label class="field-label">Discount %</label>
                            <input type="number" name="discount_pct" id="pm-disc" class="field-input" min="0" max="100" value="0" placeholder="0 = no fixed %">
                        </div>
                        <div>
                            <label class="field-label">Promo / Coupon Code</label>
                            <input type="text" name="promo_code" id="pm-code" class="field-input" placeholder="e.g. SAVE30">
                        </div>
                        <div>
                            <label class="field-label">Tool Logo URL</label>
                            <input type="url" name="tool_logo" id="pm-logo" class="field-input" placeholder="https://logo.clearbit.com/example.com">
                        </div>
                        <div>
                            <label class="field-label">CTA / Affiliate URL</label>
                            <input type="url" name="tool_url" id="pm-url" class="field-input" placeholder="https://example.com/offer">
                        </div>
                        <div>
                            <label class="field-label">Start Date</label>
                            <input type="datetime-local" name="starts_at" id="pm-start" class="field-input">
                        </div>
                        <div>
                            <label class="field-label">Expiry Date</label>
                            <input type="datetime-local" name="expires_at" id="pm-expires" class="field-input">
                        </div>
                        <div>
                            <label class="field-label">Sort Order</label>
                            <input type="number" name="sort_order" id="pm-sort" class="field-input" value="0" placeholder="Higher = shown first">
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem;padding-top:1.25rem;">
                            <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem;">
                                <input type="checkbox" name="is_featured" id="pm-featured" style="width:16px;height:16px;">
                                ⭐ Featured Deal
                            </label>
                        </div>
                    </div>
                    <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--border);">
                        <button type="button" onclick="closePromoModal()" class="btn-o">Cancel</button>
                        <button type="submit" class="btn-p">💾 Save Promotion</button>
                    </div>
                </form>
            </div>
        </div>

        <?php elseif ($tab === 'sponsors'): ?>
        <!-- ============================== SPONSORS TAB -->
        <?php
        $statusColors = ['pending'=>'#FF9F1C','reviewing'=>'#A78BFA','approved'=>'#00E5FF','active'=>'#00FF94','completed'=>'#64748B','rejected'=>'#FF3CAC'];
        $pkgLabels = ['featured_listing'=>'⭐ Featured Listing','homepage_banner'=>'📢 Homepage Banner','newsletter_sponsor'=>'📧 Newsletter','tool_launch'=>'🚀 Tool Launch','category_sponsor'=>'🏆 Category Sponsor','blog_sponsored'=>'✍️ Sponsored Blog','custom'=>'🎯 Custom'];
        $sfNow = $_GET['sf'] ?? '';
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
            <h1 style="font-size:1.5rem;font-weight:800;margin:0;">📣 Sponsorship Manager</h1>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <a href="<?= SITE_URL ?>/advertise.php" target="_blank" class="btn-p" style="font-size:.8rem;">👁️ View Public Page</a>
            </div>
        </div>

        <?php if ($sponsorError): ?>
        <div style="background:rgba(255,159,28,.1);border:1px solid rgba(255,159,28,.3);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <div style="font-weight:700;color:#FF9F1C;margin-bottom:.5rem;">⚠️ Setup Required</div>
            <div style="font-size:.85rem;color:var(--muted);">Run <code style="color:var(--cyan);background:#0D1526;padding:2px 8px;border-radius:4px;">sponsorship-setup.sql</code> first.</div>
        </div>
        <?php else: ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:1rem;margin-bottom:1.5rem;">
            <?php foreach ([
                ['Total','total','#00E5FF'],['Pending','pending','#FF9F1C'],
                ['Active','active','#00FF94'],['Revenue','revenue','#A78BFA'],['Clicks','clicks','#FF3CAC']
            ] as [$lbl,$key,$col]): ?>
            <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:1rem;text-align:center;">
                <div style="font-size:1.5rem;font-weight:900;color:<?= $col ?>;">
                    <?= $key === 'revenue' ? '$'.number_format($sponsorStats[$key]??0,0) : number_format($sponsorStats[$key]??0) ?>
                </div>
                <div style="font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-top:2px;"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Status filter tabs -->
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem;">
            <?php foreach ([''=> 'All',  'pending'=>'Pending','reviewing'=>'Reviewing','approved'=>'Approved','active'=>'Active','completed'=>'Completed','rejected'=>'Rejected'] as $sv => $sl): ?>
            <a href="?tab=sponsors&sf=<?= $sv ?>" style="padding:5px 14px;border-radius:20px;font-size:.78rem;font-weight:600;text-decoration:none;
                background:<?= $sfNow===$sv ? 'rgba(0,229,255,.15)':'rgba(255,255,255,.04)' ?>;
                border:1px solid <?= $sfNow===$sv ? 'rgba(0,229,255,.4)':'var(--border)' ?>;
                color:<?= $sfNow===$sv ? '#00E5FF':'var(--muted)' ?>;">
                <?= $sl ?>
                <?php if($sv): ?><span style="font-size:.7rem;opacity:.7;">(<?= $sponsorStats[$sv] ?? 0 ?>)</span><?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($sponsorships)): ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;padding:3rem;text-align:center;color:var(--muted);">
            <div style="font-size:2.5rem;margin-bottom:.75rem;">📣</div>
            <div style="font-weight:700;color:#fff;margin-bottom:.5rem;">No sponsorship inquiries yet</div>
            <div style="font-size:.85rem;">Share the <a href="<?= SITE_URL ?>/advertise.php" target="_blank" style="color:var(--cyan);">Advertise page</a> to attract sponsors.</div>
        </div>
        <?php else: ?>

        <!-- Sponsorship Cards -->
        <div style="display:flex;flex-direction:column;gap:1rem;">
            <?php foreach ($sponsorships as $s):
                $sColor = $statusColors[$s['status']] ?? '#64748B';
                $pkgLabel = $pkgLabels[$s['package_type']] ?? ucwords(str_replace('_',' ',$s['package_type']));
                $logo = $s['company_logo'] ?: $s['tool_logo'] ?: 'https://ui-avatars.com/api/?name='.urlencode(substr($s['company_name'],0,2)).'&background=0D1526&color=00E5FF&size=80';
            ?>
            <div style="background:var(--card);border:1px solid var(--border);border-radius:14px;overflow:hidden;">
                <!-- Card header bar -->
                <div style="background:<?= $sColor ?>18;border-bottom:1px solid <?= $sColor ?>33;padding:.5rem 1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div style="display:flex;align-items:center;gap:.75rem;">
                        <span style="background:<?= $sColor ?>22;color:<?= $sColor ?>;border:1px solid <?= $sColor ?>44;font-size:.65rem;font-weight:800;padding:3px 10px;border-radius:20px;text-transform:uppercase;letter-spacing:.06em;"><?= ucfirst($s['status']) ?></span>
                        <span style="font-size:.75rem;color:var(--muted);">#<?= $s['id'] ?> · <?= date('M d, Y', strtotime($s['created_at'])) ?></span>
                        <?php if ($s['is_public']): ?><span style="background:rgba(0,255,148,.15);color:#00FF94;font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:10px;">🌐 Public</span><?php endif; ?>
                    </div>
                    <span style="background:rgba(255,255,255,.06);border:1px solid var(--border);font-size:.7rem;color:#CBD5E1;padding:3px 10px;border-radius:20px;"><?= $pkgLabel ?></span>
                </div>

                <div style="padding:1.25rem;display:grid;grid-template-columns:auto 1fr auto;gap:1.25rem;align-items:start;">
                    <!-- Logo -->
                    <img src="<?= adm_e($logo) ?>" alt="<?= adm_e($s['company_name']) ?>" style="width:52px;height:52px;border-radius:12px;object-fit:contain;background:#fff;padding:3px;" onerror="this.style.display='none'">

                    <!-- Details -->
                    <div>
                        <div style="font-weight:800;font-size:1rem;color:#fff;margin-bottom:.25rem;"><?= adm_e($s['company_name']) ?></div>
                        <div style="font-size:.82rem;color:var(--muted);margin-bottom:.5rem;">
                            <?= adm_e($s['contact_name']) ?> · <a href="mailto:<?= adm_e($s['contact_email']) ?>" style="color:var(--cyan);text-decoration:none;"><?= adm_e($s['contact_email']) ?></a>
                            <?php if($s['website_url']): ?> · <a href="<?= adm_e($s['website_url']) ?>" target="_blank" style="color:var(--muted);font-size:.78rem;">🔗 Site</a><?php endif; ?>
                        </div>
                        <?php if ($s['tool_name']): ?><div style="font-size:.8rem;color:#CBD5E1;margin-bottom:.375rem;">🤖 <strong><?= adm_e($s['tool_name']) ?></strong></div><?php endif; ?>
                        <?php if ($s['tagline']): ?><div style="font-size:.8rem;color:var(--muted);font-style:italic;margin-bottom:.375rem;">"<?= adm_e($s['tagline']) ?>"</div><?php endif; ?>
                        <?php if ($s['description']): ?><div style="font-size:.8rem;color:var(--muted);line-height:1.5;max-width:500px;"><?= adm_e(mb_strimwidth($s['description'],0,160,'…')) ?></div><?php endif; ?>
                        <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.625rem;">
                            <?php if($s['budget']): ?><span style="background:rgba(0,255,148,.1);color:#00FF94;font-size:.72rem;padding:2px 8px;border-radius:8px;">💰 $<?= adm_e($s['budget']) ?></span><?php endif; ?>
                            <span style="background:rgba(255,255,255,.06);color:#CBD5E1;font-size:.72rem;padding:2px 8px;border-radius:8px;">👆 <?= number_format($s['clicks']) ?> clicks</span>
                            <?php if($s['invoice_ref']): ?><span style="background:rgba(123,47,255,.12);color:#A78BFA;font-size:.72rem;padding:2px 8px;border-radius:8px;">🧾 <?= adm_e($s['invoice_ref']) ?></span><?php endif; ?>
                            <?php if($s['starts_at']): ?><span style="font-size:.72rem;color:var(--muted);">📅 <?= date('M d',strtotime($s['starts_at'])) ?> – <?= $s['ends_at'] ? date('M d',strtotime($s['ends_at'])) : '∞' ?></span><?php endif; ?>
                        </div>
                    </div>

                    <!-- Action buttons -->
                    <div style="display:flex;flex-direction:column;gap:.5rem;align-items:flex-end;">
                        <button type="button" onclick="openSponsorModal(<?= $s['id'] ?>)" class="btn-o" style="font-size:.75rem;width:100%;">✏️ Manage</button>
                        <form method="POST" style="display:inline;width:100%;">
                            <?= csrfField() ?>
                            <input type="hidden" name="sponsor_id" value="<?= $s['id'] ?>">
                            <button type="submit" name="toggle_sponsor_public" value="1" class="btn-o" style="font-size:.75rem;width:100%;<?= $s['is_public'] ? 'color:#00FF94;border-color:#00FF94;' : '' ?>">
                                <?= $s['is_public'] ? '🌐 Hide' : '🌐 Show' ?>
                            </button>
                        </form>
                        <?php if ($s['cta_url']): ?>
                        <a href="<?= adm_e($s['cta_url']) ?>" target="_blank" class="btn-o" style="font-size:.72rem;text-decoration:none;text-align:center;">↗ CTA URL</a>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;width:100%;" onsubmit="return confirm('Delete this sponsorship inquiry permanently?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="sponsor_id" value="<?= $s['id'] ?>">
                            <button type="submit" name="delete_sponsor" value="1" class="btn-red" style="font-size:.75rem;width:100%;">🗑 Delete</button>
                        </form>
                    </div>
                </div>
                <?php if ($s['admin_notes']): ?>
                <div style="background:rgba(123,47,255,.06);border-top:1px solid rgba(123,47,255,.15);padding:.6rem 1.25rem;font-size:.78rem;color:#A78BFA;">
                    📝 Admin note: <?= adm_e($s['admin_notes']) ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Manage Modal (hidden, shown by JS) -->
            <div id="smodal-<?= $s['id'] ?>" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.8);z-index:2000;overflow-y:auto;padding:2rem 1rem;">
                <div style="background:#0D1526;border:1px solid #1A2540;border-radius:16px;max-width:560px;margin:0 auto;padding:2rem;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
                        <h2 style="font-size:1.1rem;font-weight:800;margin:0;">📣 Manage: <?= adm_e($s['company_name']) ?></h2>
                        <button onclick="closeSponsorModal(<?= $s['id'] ?>)" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.4rem;line-height:1;">×</button>
                    </div>
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="update_sponsor_status" value="1">
                        <input type="hidden" name="sponsor_id" value="<?= $s['id'] ?>">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                            <div>
                                <label class="field-label">Status</label>
                                <select name="s_status" class="field-input">
                                    <?php foreach (['pending','reviewing','approved','active','completed','rejected'] as $sv): ?>
                                    <option value="<?= $sv ?>" <?= $s['status']===$sv?'selected':'' ?>><?= ucfirst($sv) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="field-label">Priority (higher=first)</label>
                                <input type="number" name="s_priority" class="field-input" value="<?= (int)$s['priority'] ?>">
                            </div>
                            <div>
                                <label class="field-label">Campaign Start</label>
                                <input type="datetime-local" name="s_starts" class="field-input" value="<?= $s['starts_at'] ? date('Y-m-d\TH:i', strtotime($s['starts_at'])) : '' ?>">
                            </div>
                            <div>
                                <label class="field-label">Campaign End</label>
                                <input type="datetime-local" name="s_ends" class="field-input" value="<?= $s['ends_at'] ? date('Y-m-d\TH:i', strtotime($s['ends_at'])) : '' ?>">
                            </div>
                            <div style="grid-column:1/-1;">
                                <label class="field-label">Invoice Reference</label>
                                <input type="text" name="invoice_ref" class="field-input" value="<?= adm_e($s['invoice_ref']) ?>" placeholder="e.g. INV-2026-0042">
                            </div>
                            <div style="grid-column:1/-1;">
                                <label class="field-label">Admin Notes</label>
                                <textarea name="admin_notes" class="field-input" rows="3" placeholder="Internal notes..."><?= adm_e($s['admin_notes']) ?></textarea>
                            </div>
                        </div>
                        <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--border);">
                            <button type="button" onclick="closeSponsorModal(<?= $s['id'] ?>)" class="btn-o">Cancel</button>
                            <button type="submit" class="btn-p">💾 Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php elseif ($tab === 'benchmarks'): ?>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
            <h1 style="font-size:1.5rem;font-weight:800;margin:0;">🏆 Benchmark Manager</h1>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <a href="?tab=benchmarks&view=leaderboard" class="btn-o" style="font-size:.8rem;<?= ($bmView??'')==='leaderboard'?'color:var(--cyan);border-color:var(--cyan);':'' ?>">📊 Live Leaderboard</a>
                <a href="?tab=benchmarks&view=models" class="btn-o" style="font-size:.8rem;<?= ($bmView??'models')==='models'?'color:var(--cyan);border-color:var(--cyan);':'' ?>">🤖 Models</a>
                <a href="?tab=benchmarks&view=categories" class="btn-o" style="font-size:.8rem;<?= ($bmView??'')==='categories'?'color:var(--cyan);border-color:var(--cyan);':'' ?>">📁 Categories</a>
                <a href="<?= SITE_URL ?>/benchmarks.php" target="_blank" class="btn-p" style="font-size:.8rem;">👁️ View Public Page</a>
            </div>
        </div>

        <?php if (!empty($bmError) && ($bmView??'models') !== 'leaderboard'): ?>
        <div style="background:rgba(255,159,28,.1);border:1px solid rgba(255,159,28,.3);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <div style="font-weight:700;color:#FF9F1C;margin-bottom:.5rem;">⚠️ Setup Required</div>
            <div style="font-size:.85rem;color:var(--muted);">Run <code style="color:var(--cyan);background:#0D1526;padding:2px 8px;border-radius:4px;">benchmark-setup.sql</code> in phpMyAdmin first.</div>
        </div>

        <?php elseif (($bmView??'') === 'leaderboard'): ?>
        <!-- ===== LIVE LEADERBOARD VIEW ===== -->
        <div style="background:rgba(0,229,255,.04);border:1px solid rgba(0,229,255,.15);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;">
            <div>
                <div style="font-weight:700;color:#00E5FF;font-size:.9rem;margin-bottom:.2rem;">📊 March 2026 Real Benchmark Data</div>
                <div style="font-size:.75rem;color:#64748b;">Sources: Epoch AI, Scale AI, llm-stats.com · Independently verified</div>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <a href="https://llm-stats.com" target="_blank" style="font-size:.72rem;color:#00E5FF;text-decoration:none;background:rgba(0,229,255,.08);border:1px solid rgba(0,229,255,.2);padding:3px 10px;border-radius:6px;">llm-stats.com ↗</a>
                <a href="https://epoch.ai" target="_blank" style="font-size:.72rem;color:#A78BFA;text-decoration:none;background:rgba(123,47,255,.08);border:1px solid rgba(123,47,255,.2);padding:3px 10px;border-radius:6px;">epoch.ai ↗</a>
            </div>
        </div>

        <!-- Stats cards -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.75rem;margin-bottom:1.5rem;">
            <?php
            $lbModels = [
                ['Claude Opus 4.6','anthropic','🇺🇸',91.3,99.8,80.8,53.1,null,95.2],
                ['Gemini 3.1 Pro','google','🇺🇸',94.3,null,80.6,51.4,26.3,88.3],
                ['GPT-5.4','openai','🇺🇸',92.8,null,73.3,null,47.6,79.3],
                ['GPT-5.2','openai','🇺🇸',92.4,100,80.0,27.8,40.3,71.7],
                ['Gemini 3 Pro','google','🇺🇸',91.9,100,76.2,null,null,75.2],
                ['Gemini 3 Flash','google','🇺🇸',90.4,99.7,78.0,null,null,75.1],
                ['Claude Sonnet 4.6','anthropic','🇺🇸',89.9,79.6,79.6,49.0,null,65.2],
                ['Kimi K2.5','moonshot','🇨🇳',87.6,96.1,76.8,50.2,null,68.9],
                ['Claude Opus 4.5','anthropic','🇺🇸',87.0,80.9,80.9,62.3,null,75.3],
                ['GLM-5','zhipu','🇨🇳',null,null,77.8,null,null,76.2],
                ['GPT-5.1','openai','🇺🇸',88.1,94.0,76.3,null,26.7,53.6],
                ['Qwen3.5-397B','alibaba','🇨🇳',88.4,null,76.4,null,null,57.8],
                ['Claude Sonnet 4.5','anthropic','🇺🇸',83.4,87.0,null,null,null,52.5],
                ['GLM-4.7','zhipu','🇨🇳',85.7,95.7,73.8,null,33.3,49.0],
                ['Claude Opus 4.1','anthropic','🇺🇸',80.9,78.0,74.5,null,43.3,48.9],
                ['Claude Opus 4','anthropic','🇺🇸',79.6,75.5,72.5,null,39.2,44.4],
                ['MiniMax M2.5','minimax','🇨🇳',null,null,80.2,null,null,45.4],
                ['GLM-4.6','zhipu','🇨🇳',81.0,93.9,68.0,null,null,54.4],
                ['o3','openai','🇺🇸',87.7,96.7,71.7,null,null,null],
                ['Gemini 2.5 Pro','google','🇺🇸',84.0,92.0,63.8,18.8,null,null],
                ['Claude 3.7 Sonnet','anthropic','🇺🇸',84.8,60.0,70.3,null,null,null],
                ['DeepSeek-R1','deepseek','🇨🇳',71.5,79.8,49.2,null,null,null],
                ['Llama 3.3 70B','meta','🇺🇸',null,null,null,null,null,null],
                ['GPT-4.5','openai','🇺🇸',null,null,null,null,null,null],
                ['DeepSeek-V3','deepseek','🇨🇳',null,null,null,null,null,null],
            ];
            // Compute averages
            foreach ($lbModels as &$lbm) {
                $scores = array_filter(array_slice($lbm, 3), fn($v) => $v !== null);
                $lbm['avg'] = count($scores) ? round(array_sum($scores)/count($scores), 1) : 0;
            }
            unset($lbm);
            usort($lbModels, fn($a,$b) => $b['avg'] <=> $a['avg']);
            $top = $lbModels[0];
            $provCount = count(array_unique(array_column($lbModels, 1)));
            foreach ([
                ['Models Ranked', count($lbModels), '#00E5FF', '🏆'],
                ['Providers',     $provCount,        '#7B2FFF', '🏢'],
                ['Top Model',     substr($top[0],0,12).'..',    '#FF9F1C', '🥇'],
                ['Top Avg Score', $top['avg'].'%',   '#00FF94', '⭐'],
                ['Benchmarks',    6,                 '#FF3CAC', '📊'],
                ['Updated',       'Mar 2026',        '#F472B6', '📅'],
            ] as [$lbl,$val,$col,$ico]): ?>
            <div class="stat-card" style="text-align:center;">
                <div style="font-size:1.2rem;margin-bottom:.25rem;"><?= $ico ?></div>
                <div class="mono" style="font-size:1.2rem;font-weight:700;color:<?= $col ?>;"><?= $val ?></div>
                <div style="font-size:.65rem;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Leaderboard Table -->
        <?php
        $pcols = ['openai'=>'#00E5FF','anthropic'=>'#FF9F1C','google'=>'#34A853','meta'=>'#1877F2','mistral'=>'#FF7000','deepseek'=>'#4D9FFF','moonshot'=>'#A78BFA','zhipu'=>'#F472B6','alibaba'=>'#FF6A00','minimax'=>'#00FF94'];
        $catLabels = ['GPQA','AIME 25','SWE-bench','HLE','FrontierMath','Code Arena'];
        $catColors = ['#00E5FF','#FF9F1C','#00FF94','#7B2FFF','#FF3CAC','#F472B6'];
        $medals = ['🥇','🥈','🥉'];
        ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;">
        <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:.8rem;min-width:800px;">
            <thead>
                <tr style="background:rgba(0,0,0,.3);border-bottom:1px solid var(--border);">
                    <th style="padding:.75rem 1rem;text-align:left;color:var(--muted);font-size:.68rem;text-transform:uppercase;font-weight:700;white-space:nowrap;">#</th>
                    <th style="padding:.75rem 1rem;text-align:left;color:var(--muted);font-size:.68rem;text-transform:uppercase;font-weight:700;">Model</th>
                    <th style="padding:.75rem .5rem;text-align:left;color:var(--muted);font-size:.68rem;text-transform:uppercase;font-weight:700;">Origin</th>
                    <th style="padding:.75rem .5rem;text-align:left;color:var(--muted);font-size:.68rem;text-transform:uppercase;font-weight:700;">Provider</th>
                    <?php foreach ($catLabels as $i => $cl): ?>
                    <th style="padding:.75rem .5rem;text-align:center;color:<?= $catColors[$i] ?>;font-size:.65rem;text-transform:uppercase;font-weight:700;"><?= $cl ?></th>
                    <?php endforeach; ?>
                    <th style="padding:.75rem 1rem;text-align:center;color:var(--cyan);font-size:.68rem;text-transform:uppercase;font-weight:700;">Avg %</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lbModels as $i => $m):
                $pc = $pcols[$m[1]] ?? '#64748b';
                $catScores = array_slice($m, 3, 6);
            ?>
            <tr style="border-bottom:1px solid rgba(255,255,255,.04);" onmouseover="this.style.background='rgba(255,255,255,.02)'" onmouseout="this.style.background='transparent'">
                <td style="padding:.625rem 1rem;color:var(--muted);font-size:.8rem;">
                    <?= $i < 3 ? $medals[$i] : '<span style="font-family:monospace;font-size:.72rem;color:#475569;">#'.($i+1).'</span>' ?>
                </td>
                <td style="padding:.625rem 1rem;font-weight:700;color:#e2e8f0;white-space:nowrap;"><?= adm_e($m[0]) ?></td>
                <td style="padding:.625rem .5rem;font-size:1rem;"><?= $m[2] ?></td>
                <td style="padding:.625rem .5rem;">
                    <span style="background:<?= $pc ?>12;border:1px solid <?= $pc ?>30;color:<?= $pc ?>;font-size:.62rem;font-weight:700;padding:2px 8px;border-radius:4px;text-transform:capitalize;white-space:nowrap;"><?= adm_e($m[1]) ?></span>
                </td>
                <?php foreach ($catScores as $ci => $sv):
                    $cc = $catColors[$ci]; ?>
                <td style="padding:.625rem .5rem;text-align:center;font-family:monospace;font-weight:700;font-size:.8rem;color:<?= $cc ?>;">
                    <?= $sv !== null ? $sv.'%' : '<span style="color:#334155;">—</span>' ?>
                </td>
                <?php endforeach; ?>
                <td style="padding:.625rem 1rem;text-align:center;">
                    <span style="font-family:monospace;font-size:.95rem;font-weight:800;color:<?= $pc ?>;"><?= $m['avg'] > 0 ? $m['avg'].'%' : '<span style="color:#334155;">—</span>' ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        </div>

        <!-- Benchmark legend -->
        <div style="display:flex;gap:.625rem;flex-wrap:wrap;margin-top:1rem;">
            <?php
            $bmDescs = ['GPQA'=>'PhD science','AIME 25'=>'Competition math','SWE-bench'=>'GitHub issues','HLE'=>"Humanity's Last Exam",'FrontierMath'=>'Expert math','Code Arena'=>'Coding Elo'];
            foreach ($catLabels as $ci => $cl): ?>
            <div style="display:flex;align-items:center;gap:.375rem;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-radius:8px;padding:.375rem .75rem;">
                <div style="width:8px;height:8px;border-radius:50%;background:<?= $catColors[$ci] ?>;flex-shrink:0;"></div>
                <span style="font-size:.7rem;color:<?= $catColors[$ci] ?>;font-weight:700;"><?= $cl ?></span>
                <span style="font-size:.65rem;color:#475569;"><?= $bmDescs[$cl] ?? '' ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <?php elseif (($bmView??'models') === 'categories'): ?>
        <!-- CATEGORIES VIEW -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">Add / Edit Category</div>
                <form method="POST">
                            <?= csrfField() ?>
                    <input type="hidden" name="cat_id" id="editCatId" value="0">
                    <div style="margin-bottom:.75rem;">
                        <label class="field-label">Icon (emoji)</label>
                        <input type="text" name="cat_icon" id="editCatIcon" class="field-input" value="📊" style="width:80px;">
                    </div>
                    <div style="margin-bottom:.75rem;">
                        <label class="field-label">Category Name *</label>
                        <input type="text" name="cat_name" id="editCatName" class="field-input" required placeholder="e.g. MMLU">
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="field-label">Description</label>
                        <textarea name="cat_desc" id="editCatDesc" class="field-input" rows="2" placeholder="What does this benchmark test?"></textarea>
                    </div>
                    <button type="submit" name="save_bench_cat" class="btn-p" style="font-size:.85rem;">💾 Save Category</button>
                </form>
            </div>
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">Existing Categories</div>
                <?php foreach ($bmCats as $bc): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem 0;border-bottom:1px solid var(--border);">
                    <span style="font-size:.85rem;color:#e2e8f0;"><?= adm_e($bc['icon']) ?> <?= adm_e($bc['name']) ?></span>
                    <button onclick="editCat(<?= $bc['id'] ?>,'<?= addslashes($bc['name']) ?>','<?= addslashes($bc['description']??'') ?>','<?= $bc['icon'] ?>')"
                            class="btn-o" style="font-size:.72rem;padding:.25rem .625rem;">Edit</button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php else: ?>
        <!-- MODELS VIEW -->

        <!-- Add/Edit Model Form -->
        <div class="stat-card" style="margin-bottom:1.5rem;">
            <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;" id="benchFormTitle">➕ Add New Benchmark Model</div>
            <form method="POST">
                            <?= csrfField() ?>
                <input type="hidden" name="bench_id" id="editBenchId" value="0">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.875rem;margin-bottom:1rem;">
                    <div>
                        <label class="field-label">Model Name *</label>
                        <input type="text" name="bench_name" id="editBenchName" class="field-input" required placeholder="e.g. GPT-4o">
                    </div>
                    <div>
                        <label class="field-label">Provider</label>
                        <input type="text" name="bench_provider" id="editBenchProv" class="field-input" placeholder="e.g. OpenAI">
                    </div>
                    <div>
                        <label class="field-label">Release Date</label>
                        <input type="date" name="bench_date" id="editBenchDate" class="field-input">
                    </div>
                    <div>
                        <label class="field-label">Brand Color</label>
                        <div style="display:flex;gap:.5rem;align-items:center;">
                            <input type="color" name="bench_color" id="editBenchColor" value="#00E5FF"
                                   style="width:44px;height:36px;border-radius:6px;border:1px solid var(--border);background:transparent;cursor:pointer;">
                            <input type="text" id="editBenchColorText" value="#00E5FF" class="field-input"
                                   style="flex:1;" oninput="document.getElementById('editBenchColor').value=this.value">
                        </div>
                    </div>
                    <div>
                        <label class="field-label">Logo URL</label>
                        <input type="text" name="bench_logo" id="editBenchLogo" class="field-input" placeholder="https://...">
                    </div>
                    <div style="display:flex;align-items:flex-end;gap:.75rem;">
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.82rem;color:#e2e8f0;">
                            <input type="checkbox" name="bench_featured" id="editBenchFeat"> Featured
                        </label>
                    </div>
                </div>
                <div style="margin-bottom:1rem;">
                    <label class="field-label">Notes</label>
                    <textarea name="bench_notes" id="editBenchNotes" class="field-input" rows="2" placeholder="Any notes about this model..."></textarea>
                </div>
                <div style="display:flex;gap:.5rem;">
                    <button type="submit" name="save_benchmark" class="btn-p" style="font-size:.85rem;">💾 Save Model</button>
                    <button type="button" onclick="resetBenchForm()" class="btn-o" style="font-size:.85rem;">✕ Reset</button>
                </div>
            </form>
        </div>

        <!-- Models List with Score Entry -->
        <?php foreach ($bmModels as $bm):
            $bmColor = $bm['color'] ?: '#00E5FF';
            $isEditing = ($bmEditModel && $bmEditModel['id'] == $bm['id']);
        ?>
        <div class="stat-card" style="margin-bottom:1rem;border-color:<?= $isEditing ? $bmColor.'55' : 'var(--border)' ?>;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:<?= $isEditing?'1rem':'0' ?>;">
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <div style="width:10px;height:10px;border-radius:50%;background:<?= $bmColor ?>;flex-shrink:0;"></div>
                    <div>
                        <div style="font-weight:700;color:#e2e8f0;"><?= adm_e($bm['model_name']) ?></div>
                        <div style="font-size:.75rem;color:var(--muted);">
                            <?= adm_e($bm['provider']) ?>
                            <?php if ($bm['release_date']): ?> · <?= date('M Y', strtotime($bm['release_date'])) ?><?php endif; ?>
                            <?php if ($bm['is_featured']): ?> · <span style="color:var(--cyan);">★ Featured</span><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                    <a href="?tab=benchmarks&bench=<?= $bm['id'] ?>" class="btn-o" style="font-size:.75rem;color:#FF9F1C;border-color:#FF9F1C;">📊 Edit Scores</a>
                    <button onclick="loadBenchEdit(<?= $bm['id'] ?>,'<?= addslashes($bm['model_name']) ?>','<?= addslashes($bm['provider']??'') ?>','<?= $bm['release_date']??'' ?>','<?= $bmColor ?>','<?= addslashes($bm['logo_url']??'') ?>',<?= $bm['is_featured'] ?>,'<?= addslashes($bm['notes']??'') ?>')"
                            class="btn-o" style="font-size:.75rem;">✏️ Edit</button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete <?= addslashes($bm['model_name']) ?>?')">
                        <input type="hidden" name="bench_id" value="<?= $bm['id'] ?>">
                        <button name="delete_benchmark" class="btn-red" style="font-size:.75rem;">🗑</button>
                    </form>
                </div>
            </div>

            <!-- Score entry panel (shown when editing this model) -->
            <?php if ($isEditing): ?>
            <div style="border-top:1px solid var(--border);padding-top:1rem;">
                <div style="font-size:.8rem;font-weight:700;color:var(--muted);margin-bottom:.875rem;text-transform:uppercase;">📊 Benchmark Scores for <?= adm_e($bm['model_name']) ?></div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:.75rem;">
                    <?php foreach ($bmCats as $bc):
                        $existing = $bmScores[$bm['id']][$bc['id']] ?? null;
                    ?>
                    <form method="POST" style="background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:10px;padding:.875rem;">
                        <input type="hidden" name="score_bench_id" value="<?= $bm['id'] ?>">
                        <input type="hidden" name="score_cat_id" value="<?= $bc['id'] ?>">
                        <div style="font-weight:700;font-size:.82rem;color:#e2e8f0;margin-bottom:.625rem;"><?= adm_e($bc['icon']) ?> <?= adm_e($bc['name']) ?></div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 60px;gap:.4rem;margin-bottom:.5rem;">
                            <div>
                                <label class="field-label" style="font-size:.65rem;">Score</label>
                                <input type="number" name="score_value" step="0.01" min="0" max="9999"
                                       value="<?= $existing ? $existing['score'] : '' ?>"
                                       class="field-input" style="font-size:.82rem;" placeholder="e.g. 88.7" required>
                            </div>
                            <div>
                                <label class="field-label" style="font-size:.65rem;">Max Score</label>
                                <input type="number" name="score_max" step="0.01" min="1"
                                       value="<?= $existing ? $existing['max_score'] : '100' ?>"
                                       class="field-input" style="font-size:.82rem;">
                            </div>
                            <div>
                                <label class="field-label" style="font-size:.65rem;">Unit</label>
                                <input type="text" name="score_unit" value="<?= adm_e($existing['unit'] ?? '%') ?>"
                                       class="field-input" style="font-size:.82rem;">
                            </div>
                        </div>
                        <div style="margin-bottom:.5rem;">
                            <label class="field-label" style="font-size:.65rem;">Source URL (optional)</label>
                            <input type="text" name="score_source" value="<?= adm_e($existing['source_url'] ?? '') ?>"
                                   class="field-input" style="font-size:.78rem;" placeholder="https://...">
                        </div>
                        <?php if ($existing): ?>
                        <div style="font-size:.68rem;color:var(--cyan);margin-bottom:.5rem;">
                            Current: <?= $existing['score'] ?><?= $existing['unit'] ?> / <?= $existing['max_score'] ?>
                        </div>
                        <?php endif; ?>
                        <button type="submit" name="save_score" class="btn-p" style="font-size:.72rem;width:100%;padding:.35rem;">
                            <?= $existing ? '🔄 Update' : '➕ Add' ?> Score
                        </button>
                    </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
            <!-- Score preview bars -->
            <?php $hasScores = !empty($bmScores[$bm['id']]); ?>
            <?php if ($hasScores): ?>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem;">
                <?php foreach ($bmCats as $bc):
                    $sc = $bmScores[$bm['id']][$bc['id']] ?? null;
                    if (!$sc) continue;
                    $pct = round(($sc['score']/$sc['max_score'])*100);
                ?>
                <div style="display:flex;align-items:center;gap:.375rem;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);border-radius:6px;padding:.25rem .625rem;">
                    <span style="font-size:.65rem;color:var(--muted);"><?= adm_e($bc['icon']) ?> <?= adm_e($bc['name']) ?></span>
                    <span class="mono" style="font-size:.72rem;font-weight:700;color:<?= $bmColor ?>;"><?= $sc['score'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div style="margin-top:.75rem;font-size:.75rem;color:var(--muted);">No scores yet — click 📊 Edit Scores to add benchmark data.</div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if (empty($bmModels)): ?>
        <div style="text-align:center;padding:3rem;background:var(--card);border:1px solid var(--border);border-radius:12px;color:var(--muted);">
            <div style="font-size:2.5rem;margin-bottom:1rem;">🏆</div>
            <div style="font-weight:600;margin-bottom:.5rem;">No benchmark models yet</div>
            <div style="font-size:.85rem;">Use the form above to add your first AI model benchmark.</div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php elseif ($tab === 'analytics'): ?>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:1.5rem;">📈 Analytics Dashboard</h1>

        <?php if (!empty($an['error'])): ?>
        <div style="background:rgba(255,159,28,.1);border:1px solid rgba(255,159,28,.3);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <div style="font-weight:700;color:#FF9F1C;margin-bottom:.5rem;">⚠️ Setup Required</div>
            <div style="font-size:.85rem;color:var(--muted);">Run <code style="color:var(--cyan);background:#0D1526;padding:2px 8px;border-radius:4px;">analytics-setup.sql</code> in phpMyAdmin to create the analytics tables.</div>
        </div>
        <?php else: ?>

        <!-- Top Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:1rem;margin-bottom:1.5rem;">
            <?php foreach ([
                ['Total Pageviews', number_format($an['total_pageviews']), '#00E5FF','👁️'],
                ['Today',           number_format($an['today_pageviews']), '#00FF94','📅'],
                ['Total Sessions',  number_format($an['total_sessions']),  '#A78BFA','👥'],
                ['Today Sessions',  number_format($an['today_sessions']),  '#FF9F1C','🆕'],
                ['New Visitors',    number_format($an['new_visitors']),    '#FF3CAC','⭐'],
                ['Total Events',    number_format($an['total_events']),    '#00E5FF','⚡'],
            ] as [$lbl,$val,$col,$ico]): ?>
            <div class="stat-card" style="text-align:center;">
                <div style="font-size:1.3rem;margin-bottom:.25rem;"><?= $ico ?></div>
                <div class="mono" style="font-size:1.5rem;font-weight:700;color:<?= $col ?>;"><?= $val ?></div>
                <div style="font-size:.72rem;color:var(--muted);"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- 14-Day Trend + Page Types -->
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:1rem;margin-bottom:1.5rem;">
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">📊 14-Day Traffic</div>
                <div style="overflow-x:auto;">
                <table style="font-size:.78rem;width:100%;">
                    <thead><tr>
                        <th style="text-align:left;padding:4px 8px;color:var(--muted);">Date</th>
                        <th style="text-align:center;color:var(--cyan);">Pageviews</th>
                        <th style="text-align:center;color:#A78BFA;">Sessions</th>
                        <th style="text-align:right;color:var(--muted);">Avg PV/Session</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($an['daily'] as $row): ?>
                    <tr style="border-top:1px solid var(--border);">
                        <td style="padding:5px 8px;color:var(--muted);"><?= date('M j, D', strtotime($row['day'])) ?></td>
                        <td style="text-align:center;color:var(--cyan);" class="mono"><?= number_format($row['pageviews']) ?></td>
                        <td style="text-align:center;color:#A78BFA;" class="mono"><?= number_format($row['sessions']) ?></td>
                        <td style="text-align:right;color:var(--muted);" class="mono"><?= $row['sessions'] > 0 ? round($row['pageviews']/$row['sessions'],1) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($an['daily'])): ?><tr><td colspan="4" style="text-align:center;color:var(--muted);padding:1.5rem;">No data yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">📄 Page Types</div>
                <?php
                $totalPv = max(1, $an['total_pageviews']);
                $ptColors = ['home'=>'#00E5FF','tools'=>'#A78BFA','tool_detail'=>'#00FF94','compare'=>'#FF9F1C','chat'=>'#FF3CAC','blog'=>'#F472B6','giveaway'=>'#34D399','other'=>'#64748b'];
                foreach ($an['page_types'] as $pt):
                    $pct = round($pt['cnt']/$totalPv*100);
                    $col = $ptColors[$pt['page_type']] ?? '#64748b'; ?>
                <div style="margin-bottom:.75rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:4px;">
                        <span style="color:#e2e8f0;text-transform:capitalize;"><?= adm_e(str_replace('_',' ',$pt['page_type'])) ?></span>
                        <span class="mono" style="color:<?= $col ?>;"><?= $pct ?>%</span>
                    </div>
                    <div style="background:#1e293b;border-radius:20px;height:6px;">
                        <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:20px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Device + Browser + OS + Screen -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-bottom:1.5rem;">

            <!-- Devices -->
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">📱 Devices</div>
                <?php
                $totalSess = max(1, $an['total_sessions']);
                $devIcons = ['desktop'=>'🖥️','mobile'=>'📱','tablet'=>'📟','bot'=>'🤖'];
                $devColors= ['desktop'=>'#00E5FF','mobile'=>'#00FF94','tablet'=>'#FF9F1C','bot'=>'#64748b'];
                foreach ($an['devices'] as $d):
                    $pct = round($d['cnt']/$totalSess*100);
                    $col = $devColors[$d['device_type']] ?? '#64748b'; ?>
                <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">
                    <div style="font-size:1.2rem;"><?= $devIcons[$d['device_type']] ?? '💻' ?></div>
                    <div style="flex:1;">
                        <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:3px;">
                            <span style="color:#e2e8f0;text-transform:capitalize;"><?= adm_e($d['device_type']) ?></span>
                            <span class="mono" style="color:<?= $col ?>;"><?= $pct ?>% (<?= number_format($d['cnt']) ?>)</span>
                        </div>
                        <div style="background:#1e293b;border-radius:20px;height:5px;">
                            <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:20px;"></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Browsers -->
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">🌐 Browsers</div>
                <?php $bColors=['Chrome'=>'#4285F4','Firefox'=>'#FF7139','Safari'=>'#006CFF','Edge'=>'#0078D4','Opera'=>'#FF1B2D','Other'=>'#64748b'];
                foreach ($an['browsers'] as $b):
                    $pct = round($b['cnt']/$totalSess*100);
                    $col = $bColors[$b['browser']] ?? '#64748b'; ?>
                <div style="margin-bottom:.625rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:3px;">
                        <span style="color:#e2e8f0;"><?= adm_e($b['browser']) ?></span>
                        <span class="mono" style="color:<?= $col ?>;"><?= $pct ?>% (<?= number_format($b['cnt']) ?>)</span>
                    </div>
                    <div style="background:#1e293b;border-radius:20px;height:5px;">
                        <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:20px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Operating Systems -->
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">💻 Operating Systems</div>
                <?php $osColors=['Windows'=>'#00A4EF','macOS'=>'#A2AAAD','Android'=>'#3DDC84','iOS'=>'#555','Linux'=>'#FCC624','iPadOS'=>'#555','Other'=>'#64748b'];
                foreach ($an['os'] as $o):
                    $pct = round($o['cnt']/$totalSess*100);
                    $col = $osColors[$o['os']] ?? '#64748b'; ?>
                <div style="margin-bottom:.625rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:3px;">
                        <span style="color:#e2e8f0;"><?= adm_e($o['os']) ?></span>
                        <span class="mono" style="color:<?= $col ?>;"><?= $pct ?>% (<?= number_format($o['cnt']) ?>)</span>
                    </div>
                    <div style="background:#1e293b;border-radius:20px;height:5px;">
                        <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:20px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Screen Resolutions -->
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">🖥️ Screen Resolutions</div>
                <?php foreach ($an['screens'] as $s):
                    $pct = round($s['cnt']/$totalSess*100); ?>
                <div style="display:flex;justify-content:space-between;font-size:.78rem;padding:.3rem 0;border-bottom:1px solid var(--border);">
                    <span class="mono" style="color:#e2e8f0;"><?= adm_e($s['res']) ?></span>
                    <span style="color:var(--muted);"><?= number_format($s['cnt']) ?> (<?= $pct ?>%)</span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($an['screens'])): ?><div style="text-align:center;color:var(--muted);padding:1rem;font-size:.8rem;">No data yet</div><?php endif; ?>
            </div>
        </div>

        <!-- Top Pages + Referrers -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">📄 Top Pages</div>
                <?php foreach ($an['top_pages'] as $p):
                    $url = parse_url($p['page_url'], PHP_URL_PATH) . (parse_url($p['page_url'], PHP_URL_QUERY) ? '?'.parse_url($p['page_url'], PHP_URL_QUERY) : '');
                    $url = substr($url ?: $p['page_url'], -60); ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.4rem 0;border-bottom:1px solid var(--border);gap:.5rem;">
                    <span style="font-size:.75rem;color:#94a3b8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;" title="<?= adm_e($p['page_url']) ?>"><?= adm_e($url) ?></span>
                    <span class="mono" style="color:var(--cyan);font-size:.78rem;flex-shrink:0;"><?= number_format($p['views']) ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($an['top_pages'])): ?><div style="text-align:center;color:var(--muted);padding:1rem;font-size:.8rem;">No data yet</div><?php endif; ?>
            </div>
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">🔗 Top Referrers</div>
                <?php foreach ($an['top_referrers'] as $r):
                    $domain = parse_url($r['referrer'], PHP_URL_HOST) ?: $r['referrer'];
                    $domain = substr($domain, 0, 40); ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.4rem 0;border-bottom:1px solid var(--border);gap:.5rem;">
                    <span style="font-size:.75rem;color:#94a3b8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;"><?= adm_e($domain) ?></span>
                    <span class="mono" style="color:#A78BFA;font-size:.78rem;flex-shrink:0;"><?= number_format($r['visits']) ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($an['top_referrers'])): ?><div style="text-align:center;color:var(--muted);padding:1rem;font-size:.8rem;">No referrers yet — share your site!</div><?php endif; ?>
            </div>
        </div>

        <!-- Searches + Events -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">🔍 Top Search Queries</div>
                <?php foreach ($an['searches'] as $s): ?>
                <div style="display:flex;justify-content:space-between;padding:.4rem 0;border-bottom:1px solid var(--border);">
                    <span style="font-size:.78rem;color:#e2e8f0;"><?= adm_e($s['event_label']) ?></span>
                    <span class="mono" style="color:var(--cyan);font-size:.78rem;"><?= number_format($s['cnt']) ?>×</span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($an['searches'])): ?><div style="text-align:center;color:var(--muted);padding:1rem;font-size:.8rem;">No searches yet</div><?php endif; ?>
            </div>
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">⚡ Top Events</div>
                <?php
                $evColors=['tool_click'=>'#00FF94','tool_visit'=>'#00E5FF','search'=>'#A78BFA','filter'=>'#FF9F1C','tool_compare'=>'#FF3CAC','chat_message'=>'#F472B6','ad_click'=>'#FCD34D','page_scroll'=>'#64748b'];
                foreach ($an['top_events'] as $ev):
                    $col = $evColors[$ev['event_type']] ?? '#64748b'; ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.4rem 0;border-bottom:1px solid var(--border);gap:.5rem;">
                    <div>
                        <span style="font-size:.7rem;font-weight:600;color:<?= $col ?>;text-transform:uppercase;"><?= adm_e(str_replace('_',' ',$ev['event_type'])) ?></span>
                        <span style="font-size:.72rem;color:var(--muted);margin-left:.4rem;"><?= adm_e(substr($ev['event_label'],0,30)) ?></span>
                    </div>
                    <span class="mono" style="color:<?= $col ?>;font-size:.78rem;flex-shrink:0;"><?= number_format($ev['cnt']) ?>×</span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($an['top_events'])): ?><div style="text-align:center;color:var(--muted);padding:1rem;font-size:.8rem;">No events yet</div><?php endif; ?>
            </div>
        </div>

        <!-- Languages + Connection -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
        <div class="stat-card">
            <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">🌍 Languages</div>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
                <?php foreach ($an['languages'] as $l): ?>
                <div style="background:#0D1526;border:1px solid var(--border);border-radius:8px;padding:.4rem .875rem;font-size:.78rem;display:flex;gap:.5rem;align-items:center;">
                    <span style="color:#e2e8f0;"><?= adm_e($l['language']) ?></span>
                    <span class="mono" style="color:var(--cyan);"><?= number_format($l['cnt']) ?></span>
                </div>
                <?php endforeach; ?>
                <?php if (empty($an['languages'])): ?><div style="color:var(--muted);font-size:.8rem;">No data yet</div><?php endif; ?>
            </div>
        </div>

        <!-- Connection Types -->
        <div class="stat-card">
            <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">📶 Connection Types</div>
            <?php
            $connColors = ['4g'=>'#00FF94','3g'=>'#FF9F1C','2g'=>'#FF3CAC','slow-2g'=>'#FF3CAC','wifi'=>'#00E5FF','ethernet'=>'#A78BFA','other'=>'#64748b'];
            $connIcons  = ['4g'=>'📶','3g'=>'📱','2g'=>'📡','slow-2g'=>'🐌','wifi'=>'📡','ethernet'=>'🔌','other'=>'🌐'];
            if (!empty($an['connections'])): foreach ($an['connections'] as $c):
                $col = $connColors[strtolower($c['conn_type'])] ?? '#64748b';
                $ico = $connIcons[strtolower($c['conn_type'])]  ?? '🌐';
                $pct = round($c['cnt'] / max(1,$an['total_sessions']) * 100); ?>
            <div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-radius:8px;padding:.75rem;margin-bottom:.5rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.4rem;">
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <span><?= $ico ?></span>
                        <span style="font-weight:600;color:#e2e8f0;font-size:.85rem;text-transform:uppercase;"><?= adm_e($c['conn_type']) ?></span>
                        <span style="font-size:.7rem;color:var(--muted);">(<?= $pct ?>%)</span>
                    </div>
                    <span class="mono" style="color:<?= $col ?>;font-size:.82rem;"><?= number_format($c['cnt']) ?> users</span>
                </div>
                <div style="display:flex;gap:1rem;font-size:.72rem;color:var(--muted);">
                    <span>⚡ Avg Speed: <strong style="color:<?= $col ?>;"><?= $c['avg_speed'] ?> Mbps</strong></span>
                    <span>⏱ Avg RTT: <strong style="color:<?= $col ?>;"><?= $c['avg_rtt'] ?>ms</strong></span>
                    <?php if ($c['save_data_users'] > 0): ?>
                    <span>💾 Data Saver: <strong style="color:#FF9F1C;"><?= $c['save_data_users'] ?></strong></span>
                    <?php endif; ?>
                </div>
                <div style="background:#1e293b;border-radius:20px;height:4px;margin-top:.5rem;">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:20px;"></div>
                </div>
            </div>
            <?php endforeach;
            else: ?>
            <div style="text-align:center;color:var(--muted);padding:1.5rem;font-size:.82rem;">
                <div style="font-size:1.5rem;margin-bottom:.5rem;">📶</div>
                No connection data yet.<br>
                <span style="font-size:.75rem;">Note: Connection API is supported in Chrome/Edge/Android. Not available in Safari/Firefox.</span>
            </div>
            <?php endif; ?>
        </div>
        </div>

        <!-- Recent Visitors -->
        <div class="stat-card">
            <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">👥 Recent Visitors <span style="color:var(--muted);font-weight:400;font-size:.75rem;">(last 20 sessions)</span></div>
            <div style="overflow-x:auto;">
            <table>
                <thead><tr>
                    <th>#</th><th>Time</th><th>Device</th><th>Browser</th><th>OS</th>
                    <th>Screen</th><th>Lang</th><th>Connection</th><th>Pages</th><th>Events</th><th>New?</th><th>Referrer</th>
                </tr></thead>
                <tbody>
                <?php foreach ($an['recent'] as $i => $v):
                    $devIcon = ['desktop'=>'🖥️','mobile'=>'📱','tablet'=>'📟','bot'=>'🤖'][$v['device_type']] ?? '💻'; ?>
                <tr>
                    <td style="color:var(--muted);font-size:.72rem;"><?= $i+1 ?></td>
                    <td style="color:var(--muted);font-size:.72rem;white-space:nowrap;"><?= date('M j H:i', strtotime($v['last_seen'])) ?></td>
                    <td style="text-align:center;"><?= $devIcon ?></td>
                    <td style="font-size:.75rem;color:#94a3b8;"><?= adm_e($v['browser']) ?></td>
                    <td style="font-size:.75rem;color:#94a3b8;"><?= adm_e($v['os']) ?></td>
                    <td class="mono" style="font-size:.72rem;color:var(--muted);"><?= $v['screen_width'] ?>×<?= $v['screen_height'] ?></td>
                    <td style="font-size:.72rem;color:var(--muted);"><?= adm_e($v['language']) ?></td>
                    <td class="mono" style="font-size:.72rem;color:#00FF94;"><?= adm_e($v['conn_type'] ?? '') ?: '—' ?><?= !empty($v['conn_downlink']) ? ' '.$v['conn_downlink'].'M' : '' ?></td>
                    <td class="mono" style="text-align:center;color:var(--cyan);"><?= $v['total_pageviews'] ?></td>
                    <td class="mono" style="text-align:center;color:#A78BFA;"><?= $v['total_events'] ?></td>
                    <td style="text-align:center;"><?= $v['is_new_visitor'] ? '<span style="color:#00FF94;font-size:.7rem;">NEW</span>' : '<span style="color:#475569;font-size:.7rem;">RET</span>' ?></td>
                    <td style="font-size:.7rem;color:var(--muted);max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= adm_e($v['referrer']) ?>"><?= $v['referrer'] ? adm_e(parse_url($v['referrer'],PHP_URL_HOST) ?: $v['referrer']) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($an['recent'])): ?><tr><td colspan="11" style="text-align:center;color:var(--muted);padding:2rem;">No visitors tracked yet. Visit the site to see data appear here.</td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endif; ?>

        <?php elseif ($tab === 'cookies'): ?>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:1.5rem;">🍪 Cookie Consent Analytics</h1>

        <?php if (!empty($cookieStats['error'])): ?>
        <div style="background:rgba(255,159,28,.1);border:1px solid rgba(255,159,28,.3);border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;">
            <div style="font-weight:700;color:#FF9F1C;margin-bottom:.5rem;">⚠️ Setup Required</div>
            <div style="font-size:.85rem;color:var(--muted);margin-bottom:1rem;"><?= adm_e($cookieStats['error']) ?></div>
            <div style="font-size:.8rem;color:var(--muted);">Run <code style="color:var(--cyan);background:#0D1526;padding:2px 8px;border-radius:4px;">cookie-setup.sql</code> in phpMyAdmin to create the cookie consent tracking table.</div>
        </div>
        <?php else: ?>

        <!-- Stats Grid -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:1rem;margin-bottom:1.5rem;">
            <?php
            $cStats = [
                ['Total Consents',   $cookieStats['total'],        '#00E5FF', '🍪'],
                ['Today',            $cookieStats['today'],         '#00FF94', '📅'],
                ['This Week',        $cookieStats['this_week'],     '#A78BFA', '📆'],
                ['Accepted All',     $cookieStats['accepted_all'],  '#00FF94', '✅'],
                ['Rejected All',     $cookieStats['rejected_all'],  '#FF3CAC', '🚫'],
                ['Custom Choice',    $cookieStats['custom'],        '#FF9F1C', '⚙️'],
            ];
            foreach ($cStats as [$label,$val,$color,$icon]): ?>
            <div class="stat-card" style="text-align:center;">
                <div style="font-size:1.4rem;margin-bottom:.25rem;"><?= $icon ?></div>
                <div class="mono" style="font-size:1.6rem;font-weight:700;color:<?= $color ?>;"><?= number_format($val) ?></div>
                <div style="font-size:.72rem;color:var(--muted);margin-top:2px;"><?= $label ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Consent Rate Bars -->
        <div class="stat-card" style="margin-bottom:1.5rem;">
            <div style="font-weight:700;font-size:.9rem;margin-bottom:1.25rem;">Cookie Category Acceptance Rates</div>
            <?php
            $total = max(1, $cookieStats['total']);
            $cats = [
                ['🔒 Necessary',    $total,                        $total,   '#00FF94'],
                ['📊 Analytics',    $cookieStats['analytics_on'],  $total,   '#A78BFA'],
                ['📢 Marketing',    $cookieStats['marketing_on'],  $total,   '#FF9F1C'],
                ['⚙️ Preferences',  $cookieStats['prefs_on'],      $total,   '#00E5FF'],
            ];
            foreach ($cats as [$label,$val,$tot,$color]):
                $pct = $tot > 0 ? round($val/$tot*100) : 0; ?>
            <div style="margin-bottom:.875rem;">
                <div style="display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:5px;">
                    <span style="color:#e2e8f0;"><?= $label ?></span>
                    <span class="mono" style="color:<?= $color ?>;"><?= $pct ?>% (<?= number_format($val) ?>)</span>
                </div>
                <div style="background:#1e293b;border-radius:20px;height:8px;overflow:hidden;">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $color ?>;border-radius:20px;transition:width .8s ease;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Consent Action Breakdown -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
            <!-- Pie-style breakdown -->
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">Consent Actions</div>
                <?php
                $actions = [
                    ['✅ Accepted All',  $cookieStats['accepted_all'], '#00FF94'],
                    ['🚫 Rejected All',  $cookieStats['rejected_all'], '#FF3CAC'],
                    ['⚙️ Custom/Updated',$cookieStats['custom'],       '#FF9F1C'],
                ];
                foreach ($actions as [$label,$val,$color]):
                    $pct = $total > 0 ? round($val/$total*100) : 0; ?>
                <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">
                    <div style="width:10px;height:10px;border-radius:50%;background:<?= $color ?>;flex-shrink:0;"></div>
                    <div style="flex:1;font-size:.8rem;color:#e2e8f0;"><?= $label ?></div>
                    <div class="mono" style="font-size:.8rem;color:<?= $color ?>;"><?= $pct ?>%</div>
                    <div style="font-size:.78rem;color:var(--muted);">(<?= number_format($val) ?>)</div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Daily trend -->
            <div class="stat-card">
                <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">Last 14 Days</div>
                <?php if (!empty($cookieDaily)): ?>
                <div style="overflow-x:auto;">
                <table style="font-size:.75rem;width:100%;">
                    <thead><tr>
                        <th style="text-align:left;padding:4px 8px;color:var(--muted);">Date</th>
                        <th style="text-align:center;color:#00FF94;">✅</th>
                        <th style="text-align:center;color:#FF3CAC;">🚫</th>
                        <th style="text-align:center;color:#FF9F1C;">⚙️</th>
                        <th style="text-align:center;color:var(--muted);">Total</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($cookieDaily as $row): ?>
                    <tr style="border-top:1px solid var(--border);">
                        <td style="padding:4px 8px;color:var(--muted);"><?= date('M j', strtotime($row['day'])) ?></td>
                        <td style="text-align:center;color:#00FF94;"><?= $row['accepted'] ?></td>
                        <td style="text-align:center;color:#FF3CAC;"><?= $row['rejected'] ?></td>
                        <td style="text-align:center;color:#FF9F1C;"><?= $row['custom'] ?></td>
                        <td style="text-align:center;color:var(--cyan);" class="mono"><?= $row['total'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php else: ?>
                <div style="text-align:center;color:var(--muted);padding:1rem;font-size:.8rem;">No data yet</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Consents Table -->
        <div class="stat-card">
            <div style="font-weight:700;font-size:.9rem;margin-bottom:1rem;">Recent Consent Records <span style="color:var(--muted);font-weight:400;font-size:.78rem;">(last 50)</span></div>
            <?php if (!empty($cookieRecent)): ?>
            <div style="overflow-x:auto;">
            <table>
                <thead><tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Action</th>
                    <th style="text-align:center;">📊</th>
                    <th style="text-align:center;">📢</th>
                    <th style="text-align:center;">⚙️</th>
                    <th>Browser</th>
                </tr></thead>
                <tbody>
                <?php foreach ($cookieRecent as $i => $c):
                    $actionColors = [
                        'accepted_all' => ['#00FF94','✅ Accepted All'],
                        'rejected_all' => ['#FF3CAC','🚫 Rejected All'],
                        'custom'       => ['#FF9F1C','⚙️ Custom'],
                        'updated'      => ['#00E5FF','🔄 Updated'],
                    ];
                    [$ac, $al] = $actionColors[$c['action']] ?? ['#94a3b8', $c['action']];
                    // Parse browser from UA
                    $ua = $c['user_agent'] ?? '';
                    $browser = str_contains($ua,'Chrome') ? 'Chrome' : (str_contains($ua,'Firefox') ? 'Firefox' : (str_contains($ua,'Safari') ? 'Safari' : (str_contains($ua,'Edge') ? 'Edge' : 'Other')));
                ?>
                <tr>
                    <td style="color:var(--muted);font-size:.75rem;"><?= $i+1 ?></td>
                    <td style="color:var(--muted);font-size:.75rem;"><?= date('M j, H:i', strtotime($c['created_at'])) ?></td>
                    <td><span style="color:<?= $ac ?>;font-size:.75rem;font-weight:600;"><?= $al ?></span></td>
                    <td style="text-align:center;"><?= $c['analytics']   ? '<span style="color:#00FF94;">✓</span>' : '<span style="color:#334155;">—</span>' ?></td>
                    <td style="text-align:center;"><?= $c['marketing']   ? '<span style="color:#00FF94;">✓</span>' : '<span style="color:#334155;">—</span>' ?></td>
                    <td style="text-align:center;"><?= $c['preferences'] ? '<span style="color:#00FF94;">✓</span>' : '<span style="color:#334155;">—</span>' ?></td>
                    <td style="color:var(--muted);font-size:.75rem;"><?= adm_e($browser) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php else: ?>
            <div style="text-align:center;color:var(--muted);padding:2rem;font-size:.85rem;">No consent records yet. They will appear here once users interact with the cookie banner.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php elseif ($tab === 'users'): ?>
        <!-- USERS TAB -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
            <h1 style="font-size:1.5rem;font-weight:800;margin:0;">👥 User Accounts</h1>
            <form method="GET" style="display:flex;gap:.5rem;">
                <input type="hidden" name="tab" value="users">
                <input type="text" name="us" value="<?= adm_e($_GET['us']??'') ?>" placeholder="Search by name or email..." class="field-input" style="width:240px;">
                <button type="submit" class="btn-p" style="font-size:.82rem;">Search</button>
                <?php if (!empty($_GET['us'])): ?><a href="?tab=users" class="btn-o" style="font-size:.82rem;">Clear</a><?php endif; ?>
            </form>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:1rem;margin-bottom:1.5rem;">
            <?php foreach ([
                ['Total Users',    $userTotal,  '#00E5FF', '👥'],
                ['New (7 days)',   $userNew7d,  '#00FF94', '🆕'],
                ['Active (30d)',   $userActive, '#A78BFA', '✅'],
            ] as [$lbl,$val,$col,$ico]): ?>
            <div class="stat-card" style="text-align:center;">
                <div style="font-size:1.3rem;margin-bottom:.25rem;"><?= $ico ?></div>
                <div class="mono" style="font-size:1.6rem;font-weight:700;color:<?= $col ?>;"><?= number_format($val) ?></div>
                <div style="font-size:.72rem;color:var(--muted);"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Users Table -->
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th style="text-align:left;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">#</th>
                    <th style="text-align:left;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">User</th>
                    <th style="text-align:left;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Email</th>
                    <th style="text-align:center;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Role</th>
                    <th style="text-align:center;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Credits</th>
                    <th style="text-align:center;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Status</th>
                    <th style="text-align:left;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Joined</th>
                    <th style="text-align:left;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Last Login</th>
                    <th style="text-align:center;padding:.75rem 1rem;color:var(--muted);font-size:.72rem;text-transform:uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($userList as $i => $u):
                $avatarColor = $u['avatar_color'] ?? '#00E5FF';
                $initials    = strtoupper(substr($u['name'] ?? 'U', 0, 2));
                $isAdmin     = $u['role'] === 'admin';
                $isActive    = $u['is_active'];
                $credits     = $u['chat_credits'] ?? 0;
            ?>
            <tr style="border-top:1px solid var(--border);<?= !$isActive ? 'opacity:.55;' : '' ?>">
                <!-- # -->
                <td style="padding:.625rem 1rem;font-size:.75rem;color:var(--muted);"><?= $i+1 ?></td>

                <!-- Avatar + Name -->
                <td style="padding:.625rem 1rem;">
                    <div style="display:flex;align-items:center;gap:.625rem;">
                        <div style="width:32px;height:32px;border-radius:50%;background:<?= $avatarColor ?>22;border:2px solid <?= $avatarColor ?>44;display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:800;color:<?= $avatarColor ?>;flex-shrink:0;">
                            <?= adm_e($initials) ?>
                        </div>
                        <span style="font-weight:600;color:#e2e8f0;font-size:.85rem;white-space:nowrap;"><?= adm_e($u['name'] ?? '—') ?></span>
                    </div>
                </td>

                <!-- Email -->
                <td style="padding:.625rem 1rem;font-size:.82rem;color:var(--muted);"><?= adm_e($u['email']) ?></td>

                <!-- Role -->
                <td style="padding:.625rem 1rem;text-align:center;">
                    <?php if ($isAdmin): ?>
                    <span style="background:rgba(0,229,255,.1);color:var(--cyan);font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:20px;border:1px solid rgba(0,229,255,.25);">ADMIN</span>
                    <?php else: ?>
                    <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <select name="new_role" class="field-input" style="font-size:.72rem;padding:3px 6px;border-radius:6px;" onchange="this.form.submit()">
                            <option value="user" <?= $u['role']==='user'?'selected':'' ?>>User</option>
                            <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Admin</option>
                        </select>
                        <button name="change_role" style="display:none;"></button>
                    </form>
                    <?php endif; ?>
                </td>

                <!-- Credits -->
                <td style="padding:.625rem 1rem;text-align:center;">
                    <div style="display:flex;align-items:center;gap:.375rem;justify-content:center;">
                        <span class="mono" style="color:var(--cyan);font-weight:700;font-size:.85rem;"><?= number_format($credits) ?></span>
                        <form method="POST" style="display:inline-flex;align-items:center;gap:.25rem;">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <input type="number" name="credits" min="1" max="9999" value="10" class="field-input" style="width:52px;font-size:.7rem;padding:2px 4px;border-radius:5px;text-align:center;">
                            <button name="add_credits" class="btn-o" style="font-size:.65rem;padding:2px 6px;color:#00FF94;border-color:#00FF94;" title="Add credits">+</button>
                        </form>
                    </div>
                </td>

                <!-- Status -->
                <td style="padding:.625rem 1rem;text-align:center;">
                    <?php if (!$isAdmin): ?>
                    <form method="POST" style="display:inline;">
                            <?= csrfField() ?>
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button name="toggle_user" class="btn-o" style="font-size:.7rem;padding:3px 8px;<?= $isActive ? 'color:#FF3CAC;border-color:#FF3CAC;' : 'color:#00FF94;border-color:#00FF94;' ?>">
                            <?= $isActive ? '⏸ Suspend' : '▶ Activate' ?>
                        </button>
                    </form>
                    <?php else: ?>
                    <span style="font-size:.72rem;color:#00FF94;">● Active</span>
                    <?php endif; ?>
                </td>

                <!-- Joined -->
                <td style="padding:.625rem 1rem;font-size:.75rem;color:var(--muted);white-space:nowrap;"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>

                <!-- Last Login -->
                <td style="padding:.625rem 1rem;font-size:.75rem;color:var(--muted);white-space:nowrap;">
                    <?= $u['last_login'] ? date('M j, Y H:i', strtotime($u['last_login'])) : '—' ?>
                </td>

                <!-- Actions -->
                <td style="padding:.625rem 1rem;text-align:center;">
                    <?php if (!$isAdmin): ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete user <?= addslashes(adm_e($u['email'])) ?>? This cannot be undone.')">
                        <?= csrfField() ?>
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button name="delete_user" class="btn-red" style="font-size:.72rem;padding:.25rem .5rem;">🗑</button>
                    </form>
                    <?php else: ?>
                    <span style="font-size:.7rem;color:#334155;">Protected</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($userList)): ?>
            <tr><td colspan="9" style="text-align:center;padding:2rem;color:var(--muted);">No users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
        </div>

        <?php elseif ($tab === 'newsletter'): ?>
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:1.5rem;">Newsletter Subscribers</h1>
        <?php
        $subs = $pdo->query("SELECT * FROM newsletter WHERE is_active=1 ORDER BY created_at DESC LIMIT 100")->fetchAll();
        ?>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
            <table>
                <thead><tr><th>Email</th><th>Date Subscribed</th></tr></thead>
                <tbody>
                    <?php foreach ($subs as $sub): ?>
                    <tr>
                        <td><?= adm_e($sub['email']) ?></td>
                        <td style="color:var(--muted);font-size:.82rem;"><?= date('M j, Y', strtotime($sub['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($subs)): ?>
                    <tr><td colspan="2" style="text-align:center;color:var(--muted);padding:2rem;">No subscribers yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>
</div>

<!-- ============================== ADD/EDIT TOOL MODAL -->
<div id="tool-modal" class="modal">
    <div class="modal-box">
        <div class="flex justify-between items-center mb-5">
            <h2 style="font-size:1.2rem;font-weight:700;" id="modal-title">Add Tool</h2>
            <button onclick="closeModal()" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:1.25rem;">×</button>
        </div>
        <form method="POST" id="tool-form">
            <?= csrfField() ?>
            <input type="hidden" name="save_tool" value="1">
            <input type="hidden" name="edit_id" id="edit-id" value="0">
            <div class="grid grid-cols-2 gap-3 mb-3">
                <div class="col-span-2">
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Tool Name *</label>
                    <input type="text" name="name" id="f-name" class="input" required placeholder="e.g. ChatGPT">
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Category</label>
                    <select name="category_id" id="f-cat" class="input">
                        <option value="">— Select —</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= adm_e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Pricing</label>
                    <select name="pricing" id="f-pricing" class="input">
                        <option>Free</option><option>Freemium</option><option>Paid</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Model Type</label>
                    <select name="model_type" id="f-type" class="input">
                        <?php foreach (['LLM (Large Language Model)','Image Generation','Video Generation','Audio / Speech AI','Multimodal AI','Code Generation AI','Chatbot AI','Productivity AI','Search AI'] as $mt): ?>
                        <option><?= $mt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Website URL</label>
                    <input type="url" name="website_url" id="f-url" class="input" placeholder="https://">
                </div>
                <div class="col-span-2">
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Logo URL</label>
                    <input type="url" name="logo_url" id="f-logo" class="input" placeholder="https://...">
                </div>
                <div class="col-span-2">
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Tags (comma-separated)</label>
                    <input type="text" name="tags" id="f-tags" class="input" placeholder="#coding, #free, #popular">
                </div>
                <div class="col-span-2">
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Short Description (max 300 chars)</label>
                    <input type="text" name="short_description" id="f-short" class="input" placeholder="One-line description">
                </div>
                <div class="col-span-2">
                    <label style="font-size:.72rem;font-weight:600;color:var(--muted);display:block;margin-bottom:4px;">Full Description *</label>
                    <textarea name="description" id="f-desc" class="input" rows="4" required style="resize:vertical;"></textarea>
                </div>
                <div class="flex items-center gap-4">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.85rem;">
                        <input type="checkbox" name="is_featured" id="f-featured"> Featured ⭐
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.85rem;">
                        <input type="checkbox" name="is_trending" id="f-trending"> Trending 🔥
                    </label>
                </div>
            </div>
            <div class="flex gap-3 justify-end pt-3" style="border-top:1px solid var(--border);">
                <button type="button" onclick="closeModal()" class="btn-o">Cancel</button>
                <button type="submit" class="btn-p">Save Tool</button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?= getNonce() ?>">
function editGiveaway(id, title, desc, prize, sponsor, end_date, discl) {
    document.getElementById('createGiveawayForm').classList.remove('hidden');
    document.getElementById('giveawayFormTitle').textContent = '✏️ Edit Giveaway';
    document.getElementById('giveaway_edit_id').value = id;
    document.getElementById('g_title').value = title;
    document.getElementById('g_desc').value = desc;
    document.getElementById('g_prize').value = prize;
    document.getElementById('g_sponsor').value = sponsor;
    document.getElementById('g_end_date').value = end_date;
    document.getElementById('g_discl').value = discl;
    document.getElementById('g_notify').checked = false;
    window.scrollTo({ top: document.getElementById('createGiveawayForm').offsetTop - 20, behavior: 'smooth' });
}
function openNewGiveaway() {
    document.getElementById('createGiveawayForm').classList.remove('hidden');
    document.getElementById('giveawayFormTitle').textContent = '🎁 New Giveaway';
    document.getElementById('giveaway_edit_id').value = '0';
    document.getElementById('g_title').value = '';
    document.getElementById('g_desc').value = '';
    document.getElementById('g_prize').value = '';
    document.getElementById('g_sponsor').value = '';
    document.getElementById('g_end_date').value = '';
    document.getElementById('g_discl').value = 'This giveaway is not affiliated with any AI company mentioned.';
    document.getElementById('g_notify').checked = true;
}
function closeGiveawayForm() {
    document.getElementById('createGiveawayForm').classList.add('hidden');
}

function openModal(mode, tool = null) {
    document.getElementById('tool-modal').classList.add('open');
    if (mode === 'edit' && tool) {
        document.getElementById('modal-title').textContent = 'Edit Tool';
        document.getElementById('edit-id').value = tool.id;
        document.getElementById('f-name').value  = tool.name || '';
        document.getElementById('f-short').value = tool.short_description || '';
        document.getElementById('f-desc').value  = tool.description || '';
        document.getElementById('f-url').value   = tool.website_url || '';
        document.getElementById('f-logo').value  = tool.logo_url || '';
        document.getElementById('f-tags').value  = tool.tags || '';
        document.getElementById('f-cat').value   = tool.category_id || '';
        document.getElementById('f-pricing').value = tool.pricing || 'Freemium';
        document.getElementById('f-type').value  = tool.model_type || 'LLM (Large Language Model)';
        document.getElementById('f-featured').checked = tool.is_featured == 1;
        document.getElementById('f-trending').checked = tool.is_trending == 1;
    } else {
        document.getElementById('modal-title').textContent = 'Add Tool';
        document.getElementById('edit-id').value = '0';
        document.getElementById('tool-form').reset();
    }
}
function closeModal() {
    document.getElementById('tool-modal').classList.remove('open');
}
document.getElementById('tool-modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Benchmark form helpers
function loadBenchEdit(id, name, prov, date, color, logo, featured, notes) {
    document.getElementById('editBenchId').value    = id;
    document.getElementById('editBenchName').value  = name;
    document.getElementById('editBenchProv').value  = prov;
    document.getElementById('editBenchDate').value  = date;
    document.getElementById('editBenchColor').value = color;
    document.getElementById('editBenchColorText').value = color;
    document.getElementById('editBenchLogo').value  = logo;
    document.getElementById('editBenchFeat').checked = featured == 1;
    document.getElementById('editBenchNotes').value = notes;
    document.getElementById('benchFormTitle').textContent = '✏️ Editing: ' + name;
    document.getElementById('editBenchName').scrollIntoView({behavior:'smooth', block:'center'});
}
function resetBenchForm() {
    document.getElementById('editBenchId').value    = '0';
    document.getElementById('editBenchName').value  = '';
    document.getElementById('editBenchProv').value  = '';
    document.getElementById('editBenchDate').value  = '';
    document.getElementById('editBenchColor').value = '#00E5FF';
    document.getElementById('editBenchColorText').value = '#00E5FF';
    document.getElementById('editBenchLogo').value  = '';
    document.getElementById('editBenchFeat').checked= false;
    document.getElementById('editBenchNotes').value = '';
    document.getElementById('benchFormTitle').textContent = '➕ Add New Benchmark Model';
}
document.getElementById('editBenchColor')?.addEventListener('input', function() {
    const t = document.getElementById('editBenchColorText');
    if (t) t.value = this.value;
});
function editCat(id, name, desc, icon) {
    document.getElementById('editCatId').value   = id;
    document.getElementById('editCatName').value = name;
    document.getElementById('editCatDesc').value = desc;
    document.getElementById('editCatIcon').value = icon;
}
// ---- Promotions Modal JS ----
var _promos = <?= json_encode(array_column($promos ?? [], null, 'id'), JSON_HEX_TAG) ?>;
function openPromoModal(id) {
    var m = document.getElementById('promo-modal');
    var isEdit = id > 0;
    document.getElementById('promo-modal-title').textContent = isEdit ? '✏️ Edit Promotion' : '➕ Add Promotion';
    document.getElementById('promo-id').value = id;
    if (isEdit && _promos[id]) {
        var p = _promos[id];
        document.getElementById('pm-title').value    = p.title || '';
        document.getElementById('pm-tool').value     = p.tool_name || '';
        document.getElementById('pm-type').value     = p.deal_type || 'Discount';
        document.getElementById('pm-sdesc').value    = p.short_desc || '';
        document.getElementById('pm-desc').value     = p.description || '';
        document.getElementById('pm-badge').value    = p.badge || '';
        document.getElementById('pm-color').value    = p.badge_color || '#00E5FF';
        document.getElementById('pm-color-text').value = p.badge_color || '#00E5FF';
        document.getElementById('pm-disc').value     = p.discount_pct || 0;
        document.getElementById('pm-code').value     = p.promo_code || '';
        document.getElementById('pm-logo').value     = p.tool_logo || '';
        document.getElementById('pm-url').value      = p.tool_url || '';
        document.getElementById('pm-sort').value     = p.sort_order || 0;
        document.getElementById('pm-featured').checked = p.is_featured == 1;
        document.getElementById('pm-start').value    = p.starts_at  ? p.starts_at.replace(' ','T').slice(0,16)  : '';
        document.getElementById('pm-expires').value  = p.expires_at ? p.expires_at.replace(' ','T').slice(0,16) : '';
    } else {
        ['pm-title','pm-tool','pm-sdesc','pm-desc','pm-badge','pm-code','pm-logo','pm-url'].forEach(function(el){ document.getElementById(el).value=''; });
        document.getElementById('pm-type').value    = 'Discount';
        document.getElementById('pm-disc').value    = 0;
        document.getElementById('pm-sort').value    = 0;
        document.getElementById('pm-color').value   = '#00E5FF';
        document.getElementById('pm-color-text').value = '#00E5FF';
        document.getElementById('pm-featured').checked = false;
        document.getElementById('pm-start').value   = '';
        document.getElementById('pm-expires').value = '';
    }
    m.style.display = 'block';
    document.body.style.overflow = 'hidden';
}
function closePromoModal() {
    document.getElementById('promo-modal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('pm-color') && document.getElementById('pm-color').addEventListener('input', function(){ document.getElementById('pm-color-text').value = this.value; });
// ---- Ad Form JS ----
function switchAdType(type) {
    document.getElementById('adImageWrap').style.display   = type === 'custom_image' ? 'block' : 'none';
    document.getElementById('adCodeWrap').style.display    = type === 'custom_code'  ? 'block' : 'none';
    document.getElementById('adSenseWrap').style.display   = type === 'adsense'      ? 'block' : 'none';
}
function previewBanner() {
    var url = document.getElementById('adImageUrl').value.trim();
    var wrap = document.getElementById('bannerPreview');
    var img  = document.getElementById('bannerPreviewImg');
    if (url) {
        img.src = url;
        wrap.style.display = 'block';
    } else {
        wrap.style.display = 'none';
    }
}
const _adPosDescMap = {
    'between_cards': 'Appears between every 9 tool cards on the Tools Directory page.',
    'header':        'Appears at the top of every page, above the navigation.',
    'sidebar':       'Appears in the left sidebar of the Tools Directory page.',
    'content':       'Appears inside individual Tool Detail pages.',
    'footer':        'Appears at the bottom of every page, above the site footer.'
};
function updatePosDesc() {
    var sel = document.getElementById('adPositionSelect');
    var desc = document.getElementById('positionDesc');
    if (sel && desc) desc.textContent = _adPosDescMap[sel.value] || '';
}
const posDescMap = {
    'between_cards': 'Appears between every 9 tool cards on the Tools Directory page.',
    'header':        'Appears at the top of every page, above the navigation.',
    'sidebar':       'Appears in the left sidebar of the Tools Directory page.',
    'content':       'Appears inside individual Tool Detail pages.',
    'footer':        'Appears at the bottom of every page, above the site footer.'
};
document.getElementById('adPositionSelect')?.addEventListener('change', function() {
    document.getElementById('positionDesc').textContent = posDescMap[this.value] || '';
});
function handlePrizeChange(sel) {
    const custom = document.getElementById('prizeCustom');
    const isCustom = sel.value === 'custom';
    custom.classList.toggle('hidden', !isCustom);
    custom.required = isCustom;
    // swap name so correct value is submitted
    if (isCustom) {
        custom.name = 'giveaway_prize';
        sel.name = 'giveaway_prize_type';
    } else {
        custom.name = 'giveaway_prize_custom';
        sel.name = 'giveaway_prize';
    }
}
// Blog modal functions
function openBlogModal(mode, data) {
    const m = document.getElementById('blogModal');
    if (!m) return;
    m.classList.add('open');
    document.getElementById('blogModalTitle').textContent = mode === 'edit' ? 'Edit Blog Post' : 'New Blog Post';
    document.getElementById('blogEditId').value = data?.id || '';
    document.getElementById('blogTitle').value = data?.title || '';
    document.getElementById('blogCategory').value = data?.category || 'General';
    document.getElementById('blogExcerpt').value = data?.excerpt || '';
    document.getElementById('blogImage').value = data?.image_url || '';
    document.getElementById('blogReadTime').value = data?.read_time || '5 min read';
    document.getElementById('blogContent').value = data?.content || '';
    document.getElementById('blogPublished').checked = data ? !!parseInt(data.is_published) : true;
    document.getElementById('notifyNo').checked = true;
}
function closeBlogModal() {
    const m = document.getElementById('blogModal');
    if (m) m.classList.remove('open');
}

// Sponsor modal functions
function openSponsorModal(id) {
    const m = document.getElementById('smodal-' + id);
    if (m) m.style.display = 'block';
}
function closeSponsorModal(id) {
    const m = document.getElementById('smodal-' + id);
    if (m) m.style.display = 'none';
}
</script>
</body>
</html>