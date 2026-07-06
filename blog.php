<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';

$slug = sanitize($_GET['post'] ?? '');
$pdo  = db();

// Fetch from database
$currentPost = null;
if ($slug) {
    // --- 0. AUTO-MIGRATION (Enterprise Portability) ---
    // Ensure engagement tables exist before we query them below.
    try {
        // Add count columns if missing (Individual exec for safety)
        try { @$pdo->exec("ALTER TABLE blog_posts ADD COLUMN likes_count INT DEFAULT 0"); } catch(Exception $e){}
        try { @$pdo->exec("ALTER TABLE blog_posts ADD COLUMN comments_count INT DEFAULT 0"); } catch(Exception $e){}

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_post_user (post_id, user_id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS blog_comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            user_id INT NOT NULL,
            content TEXT NOT NULL,
            is_approved TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        // Add updated_at if it's an existing table
        try { @$pdo->exec("ALTER TABLE blog_comments ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"); } catch(Exception $e){}
    } catch (Exception $e) { /* Silently continue */ }

    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE slug = ? AND is_published = 1 LIMIT 1");
    $stmt->execute([$slug]);
    $currentPost = $stmt->fetch();
    if (!$currentPost) {
        header('Location: ' . SITE_URL . '/blog');
        exit;
    }
}

// Get all published posts for listing
$posts = $pdo->query("SELECT * FROM blog_posts WHERE is_published = 1 ORDER BY created_at DESC")->fetchAll();

$pageTitle = $currentPost ? e($currentPost['title']) . ' — ' . SITE_NAME : 'Blog — ' . SITE_NAME;
$pageDesc  = $currentPost ? e($currentPost['excerpt']) : 'AI insights, comparisons, and guides from the team at ' . SITE_NAME;

if ($currentPost) {
    $canonicalUrl = SITE_URL . '/blog/' . urlencode($currentPost['slug']);
    $ogImage      = $currentPost['image_url'] ?: SITE_LOGO;
    $wordCount    = str_word_count(strip_tags($currentPost['content']));
    $schemaData   = [
        "@context" => "https://schema.org",
        "@type" => "Article",
        "headline" => $currentPost['title'],
        "image" => [ $ogImage ],
        "datePublished" => date('c', strtotime($currentPost['created_at'])),
        "dateModified" => date('c', strtotime($currentPost['updated_at'] ?? $currentPost['created_at'])),
        "wordCount" => $wordCount,
        "author" => [
            "@type" => "Organization",
            "name" => SITE_NAME,
            "url" => SITE_URL
        ]
    ];
    $schemaJson = json_encode($schemaData, JSON_UNESCAPED_SLASHES);

    // Breadcrumb schema for blog post
    $breadcrumbJson = breadcrumbSchema([
        ['name' => 'Home', 'url' => SITE_URL],
        ['name' => 'Blog', 'url' => SITE_URL . '/blog'],
        ['name' => $currentPost['title']]
    ]);
} else {
    $canonicalUrl = SITE_URL . '/blog';
}

include 'includes/header.php';
?>

<?php if ($currentPost): ?>
<!-- Single Post View -->
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
  <?php if (!empty($breadcrumbJson)): ?>
  <script type="application/ld+json"><?= $breadcrumbJson ?></script>
  <?php endif; ?>
  <!-- Breadcrumb -->
  <nav class="flex items-center gap-2 text-sm text-gray-500 mb-8">
    <a href="<?= SITE_URL ?>/" class="hover:text-cyan-400 transition-colors">Home</a>
    <span>/</span>
    <a href="<?= SITE_URL ?>/blog" class="hover:text-cyan-400 transition-colors">Blog</a>
    <span>/</span>
    <span class="text-gray-300"><?= e($currentPost['title']) ?></span>
  </nav>

  <!-- Header -->
  <div class="mb-8">
    <span class="inline-block bg-cyan-500/20 text-cyan-400 text-xs font-medium px-3 py-1 rounded-full border border-cyan-500/30 mb-4">
      <?= e($currentPost['category']) ?>
    </span>
    <h1 class="text-3xl sm:text-4xl font-bold text-white mb-4 leading-tight" style="font-family: 'Syne', sans-serif;">
      <?= e($currentPost['title']) ?>
    </h1>
    <div class="flex items-center gap-4 text-sm text-gray-400">
      <span>📅 <?= date('F j, Y', strtotime($currentPost['created_at'])) ?></span>
      <span>⏱️ <?= e($currentPost['read_time']) ?></span>
    </div>
  </div>

  <!-- Featured Image -->
  <?php if ($currentPost['image_url']): ?>
  <div class="rounded-2xl overflow-hidden mb-10 border border-white/10">
    <img src="<?= e($currentPost['image_url']) ?>" alt="<?= e($currentPost['title']) ?>"
         class="w-full h-72 object-cover">
  </div>
  <?php endif; ?>

  <!-- Content -->
  <div class="prose prose-invert prose-cyan max-w-none
              prose-h2:text-2xl prose-h2:font-bold prose-h2:text-white prose-h2:mt-10 prose-h2:mb-4
              prose-p:text-gray-300 prose-p:leading-relaxed prose-p:mb-4
              prose-ul:text-gray-300 prose-ul:space-y-2
              prose-li:text-gray-300
              prose-strong:text-white prose-strong:font-semibold">
    <?= $currentPost['content'] ?>
  </div>

  <!-- Engagement Section (Likes & Comments) -->
  <div class="mt-12 py-10 border-t border-white/10">
      <div class="flex items-center justify-between mb-8">
          <?php
          $hasLiked = false;
          if (isset($_SESSION['user_id'])) {
              $stmt = $pdo->prepare("SELECT 1 FROM blog_likes WHERE post_id = ? AND user_id = ?");
              $stmt->execute([$currentPost['id'], $_SESSION['user_id']]);
              $hasLiked = (bool)$stmt->fetch();
          }
          ?>
          <button id="likeBtn" data-id="<?= $currentPost['id'] ?>" data-liked="<?= $hasLiked ? '1' : '0' ?>"
                  class="flex items-center gap-3 px-6 py-3 rounded-2xl border transition-all duration-300 group
                         <?= $hasLiked ? 'bg-pink-500/10 border-pink-500/50 text-pink-400' : 'bg-white/5 border-white/10 text-gray-400 hover:border-pink-500/50 hover:text-pink-400' ?>">
              <svg class="w-6 h-6 transition-transform group-hover:scale-110" fill="<?= $hasLiked ? 'currentColor' : 'none' ?>" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
              </svg>
              <span class="font-bold text-lg" id="likeCount"><?= (int)($currentPost['likes_count'] ?? 0) ?></span>
              <span class="text-sm">Appreciate this post</span>
          </button>

          <div class="text-gray-500 text-sm italic">
              Share your thoughts below
          </div>
      </div>

      <!-- Comments Area -->
      <div class="space-y-8">
          <h3 class="text-2xl font-bold text-white flex items-center gap-3" style="font-family: 'Syne', sans-serif;">
              Comments <span class="text-gray-500 text-lg" id="commentCount">(<?= (int)($currentPost['comments_count'] ?? 0) ?>)</span>
          </h3>

          <!-- Comment Form -->
          <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
              <?php if (isset($_SESSION['user_id'])): ?>
                  <form id="commentForm" class="space-y-4">
                      <input type="hidden" name="action" value="post_comment">
                      <input type="hidden" name="post_id" value="<?= $currentPost['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                      <textarea name="content" rows="3" required placeholder="Write a comment..."
                                class="w-full bg-white/5 border border-white/10 rounded-xl p-4 text-white focus:outline-none focus:border-cyan-500 transition-colors placeholder-gray-600"></textarea>
                      <div class="flex justify-end">
                          <button type="submit" class="px-6 py-2 bg-cyan-500 text-black font-bold rounded-xl hover:bg-cyan-400 transition-colors">
                              Post Comment
                          </button>
                      </div>
                  </form>
              <?php else: ?>
                  <div class="text-center py-4">
                      <p class="text-gray-400 mb-4">You must be logged in to like or comment.</p>
                      <a href="login?redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="inline-block px-6 py-2 bg-white/10 hover:bg-white/20 text-white font-semibold rounded-xl transition-all">
                        Login / Register
                      </a>
                  </div>
              <?php endif; ?>
          </div>

          <!-- Comment List -->
          <div id="commentList" class="space-y-6">
              <?php
              $comments = $pdo->prepare("SELECT c.*, u.name as user_name FROM blog_comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? AND c.is_approved = 1 ORDER BY c.created_at DESC");
              $comments->execute([$currentPost['id']]);
              while ($comment = $comments->fetch()):
              ?>
                  <div class="flex gap-4 p-5 rounded-2xl border border-white/5 bg-white/[0.02]">
                      <div class="w-10 h-10 rounded-full bg-gradient-to-br from-cyan-500 to-purple-500 flex items-center justify-center text-white font-bold shrink-0">
                          <?= strtoupper(substr($comment['user_name'], 0, 1)) ?>
                      </div>
                      <div class="flex-1">
                          <div class="flex items-center justify-between mb-2">
                              <div>
                                  <h4 class="font-bold text-white leading-tight"><?= e($comment['user_name']) ?></h4>
                                  <span class="text-[10px] text-gray-500 uppercase tracking-widest font-semibold" id="comment-date-<?= $comment['id'] ?>">
                                      <?= timeAgo($comment['created_at']) ?><?= $comment['updated_at'] != $comment['created_at'] ? ' (Edited)' : '' ?>
                                  </span>
                              </div>
                              <?php if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$comment['user_id']): ?>
                                  <div class="flex gap-3">
                                      <button onclick="editComment(<?= $comment['id'] ?>)" class="text-xs text-gray-500 hover:text-cyan-400 transition-colors flex items-center gap-1">
                                          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                          Edit
                                      </button>
                                      <button onclick="deleteComment(<?= $comment['id'] ?>)" class="text-xs text-gray-500 hover:text-red-400 transition-colors flex items-center gap-1">
                                          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                          Delete
                                      </button>
                                  </div>
                              <?php endif; ?>
                          </div>
                          <div id="comment-body-<?= $comment['id'] ?>">
                              <p class="text-gray-300 text-sm leading-relaxed comment-content"><?= nl2br(e($comment['content'])) ?></p>
                          </div>
                          <div id="edit-form-<?= $comment['id'] ?>" class="hidden mt-2">
                              <textarea class="w-full bg-white/5 border border-white/10 rounded-xl p-3 text-sm text-white focus:outline-none focus:border-cyan-500 transition-colors" rows="2"><?= e($comment['content']) ?></textarea>
                              <div class="flex justify-end gap-2 mt-2">
                                  <button onclick="cancelEdit(<?= $comment['id'] ?>)" class="text-xs text-gray-400 hover:text-white px-3 py-1">Cancel</button>
                                  <button onclick="saveEdit(<?= $comment['id'] ?>)" class="text-xs bg-cyan-500 text-black font-bold px-3 py-1 rounded-lg hover:bg-cyan-400">Save</button>
                              </div>
                          </div>
                      </div>
                  </div>
              <?php endwhile; ?>
          </div>
      </div>
  </div>

  <!-- CTA -->
  <div class="mt-12 p-8 rounded-2xl border border-cyan-500/30 bg-cyan-500/5 text-center">
    <h3 class="text-xl font-bold text-white mb-2">Ready to explore AI tools?</h3>
    <p class="text-gray-400 mb-4">Browse our directory of 1000+ AI tools, compare models, and chat with our AI assistant.</p>
    <a href="<?= SITE_URL ?>/tools" class="inline-block bg-gradient-to-r from-cyan-500 to-purple-500 text-white font-semibold px-8 py-3 rounded-xl hover:opacity-90 transition-opacity">
      Browse AI Tools →
    </a>
  </div>

  <!-- Back -->
  <div class="mt-8">
    <a href="<?= SITE_URL ?>/blog" class="text-cyan-400 hover:text-cyan-300 transition-colors flex items-center gap-2">
      ← Back to Blog
    </a>
  </div>
</div>

<?php else: ?>
<!-- Blog Listing -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
  <!-- Header -->
  <div class="text-center mb-14">
    <h1 class="text-4xl sm:text-5xl font-bold text-white mb-4" style="font-family: 'Syne', sans-serif;">
      AI <span class="text-gradient">Insights</span>
    </h1>
    <p class="text-gray-400 text-lg max-w-2xl mx-auto">
      Guides, comparisons, and deep-dives into the world of artificial intelligence tools and models.
    </p>
  </div>

  <?php if (!empty($posts)): ?>
  <!-- Featured Post (first post) -->
  <div class="mb-12">
    <a href="<?= SITE_URL ?>/blog/<?= e($posts[0]['slug']) ?>" class="group block rounded-2xl overflow-hidden border border-white/10 hover:border-cyan-500/50 transition-all card-hover bg-white/5">
      <div class="md:flex">
        <div class="md:w-1/2">
          <img src="<?= e($posts[0]['image_url']) ?>" alt="<?= e($posts[0]['title']) ?>"
               class="w-full h-64 md:h-full object-cover group-hover:scale-105 transition-transform duration-500">
        </div>
        <div class="p-8 md:w-1/2 flex flex-col justify-center">
          <span class="inline-block bg-purple-500/20 text-purple-400 text-xs font-medium px-3 py-1 rounded-full border border-purple-500/30 mb-4 w-fit">
            ⭐ Featured
          </span>
          <h2 class="text-2xl font-bold text-white mb-3 group-hover:text-cyan-400 transition-colors" style="font-family: 'Syne', sans-serif;">
            <?= e($posts[0]['title']) ?>
          </h2>
          <p class="text-gray-400 mb-4 leading-relaxed"><?= e($posts[0]['excerpt']) ?></p>
          <div class="flex items-center gap-4 text-sm text-gray-500">
            <span><?= date('F j, Y', strtotime($posts[0]['created_at'])) ?></span>
            <span><?= e($posts[0]['read_time']) ?></span>
          </div>
        </div>
      </div>
    </a>
  </div>

  <!-- Post Grid -->
  <?php if (count($posts) > 1): ?>
  <div class="grid md:grid-cols-3 gap-6">
    <?php foreach (array_slice($posts, 1) as $post): ?>
    <a href="<?= SITE_URL ?>/blog/<?= e($post['slug']) ?>" class="group block rounded-2xl overflow-hidden border border-white/10 hover:border-cyan-500/50 transition-all card-hover bg-white/5">
      <div class="overflow-hidden">
        <img src="<?= e($post['image_url']) ?>" alt="<?= e($post['title']) ?>"
             class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-500">
      </div>
      <div class="p-6">
        <span class="inline-block bg-cyan-500/20 text-cyan-400 text-xs font-medium px-2 py-1 rounded-full border border-cyan-500/30 mb-3">
          <?= e($post['category']) ?>
        </span>
        <h3 class="text-lg font-bold text-white mb-2 group-hover:text-cyan-400 transition-colors" style="font-family: 'Syne', sans-serif;">
          <?= e($post['title']) ?>
        </h3>
        <p class="text-gray-400 text-sm mb-4 leading-relaxed line-clamp-3"><?= e($post['excerpt']) ?></p>
        <div class="flex items-center justify-between text-xs text-gray-500">
          <span><?= date('F j, Y', strtotime($post['created_at'])) ?></span>
          <span><?= e($post['read_time']) ?></span>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php else: ?>
  <div class="text-center py-16">
    <div class="text-5xl mb-4">📝</div>
    <h2 class="text-xl font-bold text-white mb-2">No posts yet</h2>
    <p class="text-gray-400">Check back soon for AI insights and guides.</p>
  </div>
  <?php endif; ?>

  <!-- Newsletter CTA -->
  <div class="mt-16 p-8 sm:p-12 rounded-2xl border border-purple-500/30 bg-purple-500/5 text-center">
    <h3 class="text-2xl font-bold text-white mb-2" style="font-family: 'Syne', sans-serif;">Never Miss an AI Update</h3>
    <p class="text-gray-400 mb-6">Get weekly AI tool roundups, model comparisons, and industry news straight to your inbox.</p>
    <form id="blogNewsletterForm" class="flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="email" name="email" placeholder="your@email.com" required
             class="flex-1 px-4 py-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder-gray-500 focus:outline-none focus:border-purple-500">
      <button type="submit" class="px-6 py-3 bg-gradient-to-r from-purple-500 to-pink-500 text-white font-semibold rounded-xl hover:opacity-90 transition-opacity whitespace-nowrap">
        Subscribe Free
      </button>
    </form>
    <div id="blogNewsletterMsg" class="mt-3 text-sm hidden"></div>
  </div>
</div>
<?php endif; ?>

<script>
const form = document.getElementById('blogNewsletterForm');
if (form) {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    const msg = document.getElementById('blogNewsletterMsg');
    const originalText = btn.textContent;

    btn.disabled = true;
    btn.textContent = 'Subscribing...';
    msg.classList.add('hidden');

    try {
      const fd = new FormData(form);
      const res = await fetch('<?= SITE_URL ?>/newsletter', { method: 'POST', body: fd });
      
      if (!res.ok) throw new Error('Network response was not ok');
      
      const data = await res.json();
      msg.textContent = data.message;
      msg.className = 'mt-3 text-sm ' + (data.success ? 'text-green-400' : 'text-red-400');
      msg.classList.remove('hidden');
      
      if (data.success) {
        form.reset();
      }
    } catch (err) {
      msg.textContent = '❌ Connection error. Please try again.';
      msg.className = 'mt-3 text-sm text-red-400';
      msg.classList.remove('hidden');
      console.error('Newsletter Error:', err);
    } finally {
      btn.disabled = false;
      btn.textContent = originalText;
    }
  });
}

// Blog Engagement Logic
const likeBtn = document.getElementById('likeBtn');
if (likeBtn) {
    likeBtn.addEventListener('click', async () => {
        const postId = likeBtn.dataset.id;
        const fd = new FormData();
        fd.append('action', 'toggle_like');
        fd.append('post_id', postId);
        fd.append('csrf_token', '<?= csrfToken() ?>');

        const res = await fetch('api/blog-actions', { method: 'POST', body: fd });
        const data = await res.json();
        
        if (data.success) {
            const isLiked = data.status === 'liked';
            likeBtn.dataset.liked = isLiked ? '1' : '0';
            document.getElementById('likeCount').textContent = data.count;
            
            // Toggle styles
            if (isLiked) {
                likeBtn.classList.add('bg-pink-500/10', 'border-pink-500/50', 'text-pink-400');
                likeBtn.classList.remove('bg-white/5', 'border-white/10', 'text-gray-400');
                likeBtn.querySelector('svg').setAttribute('fill', 'currentColor');
            } else {
                likeBtn.classList.remove('bg-pink-500/10', 'border-pink-500/50', 'text-pink-400');
                likeBtn.classList.add('bg-white/5', 'border-white/10', 'text-gray-400');
                likeBtn.querySelector('svg').setAttribute('fill', 'none');
            }
        } else if (data.message === 'Auth_Required') {
            window.location.href = data.login_url + '?redirect=' + encodeURIComponent(window.location.href);
        } else {
            alert(data.message);
        }
    });
}

const commentForm = document.getElementById('commentForm');
if (commentForm) {
    commentForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(commentForm);
        const submitBtn = commentForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="animate-spin">🌀</span> Posting...';

        try {
            const res = await fetch('api/blog-actions', { method: 'POST', body: fd });
            const data = await res.json();
            
            if (data.success) {
                // Prepend new comment to list
                const list = document.getElementById('commentList');
                const html = `
                    <div class="flex gap-4 p-5 rounded-2xl border border-white/5 bg-white/[0.02] transform transition-all duration-500 scale-95 opacity-0">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-cyan-500 to-purple-500 flex items-center justify-center text-white font-bold shrink-0">
                            ${data.data.initials}
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between mb-2">
                                <div>
                                    <h4 class="font-bold text-white leading-tight">${data.data.user_name}</h4>
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest font-semibold" id="comment-date-${data.data.id}">
                                        ${data.data.date}
                                    </span>
                                </div>
                                <div class="flex gap-3">
                                    <button onclick="editComment(${data.data.id})" class="text-xs text-gray-500 hover:text-cyan-400 transition-colors flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        Edit
                                    </button>
                                    <button onclick="deleteComment(${data.data.id})" class="text-xs text-gray-500 hover:text-red-400 transition-colors flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Delete
                                    </button>
                                </div>
                            </div>
                            <div id="comment-body-${data.data.id}">
                                <p class="text-gray-300 text-sm leading-relaxed comment-content">${data.data.content}</p>
                            </div>
                            <div id="edit-form-${data.data.id}" class="hidden mt-2">
                                <textarea class="w-full bg-white/5 border border-white/10 rounded-xl p-3 text-sm text-white focus:outline-none focus:border-cyan-500 transition-colors" rows="2">${data.data.content_raw || data.data.content.replace(/<br\s*\/?>/gi, '')}</textarea>
                                <div class="flex justify-end gap-2 mt-2">
                                    <button onclick="cancelEdit(${data.data.id})" class="text-xs text-gray-400 hover:text-white px-3 py-1">Cancel</button>
                                    <button onclick="saveEdit(${data.data.id})" class="text-xs bg-cyan-500 text-black font-bold px-3 py-1 rounded-lg hover:bg-cyan-400">Save</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                list.insertAdjacentHTML('afterbegin', html);
                
                // Animation
                const newComment = document.getElementById(`new-comment-${data.data.id}`);
                setTimeout(() => {
                    newComment.classList.remove('scale-95', 'opacity-0');
                    newComment.classList.add('scale-100', 'opacity-100');
                }, 10);

                commentForm.reset();
                
                // Update comment count
                const countEl = document.getElementById('commentCount');
                const currentCount = parseInt(countEl.textContent.replace('(', '').replace(')', ''));
                countEl.textContent = `(${currentCount + 1})`;

            } else {
                alert(data.message);
            }
        } catch (err) {
            alert('Something went wrong. Please try again.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Post Comment';
        }
    });
}

// User Comment Management
function editComment(id) {
    document.getElementById(`comment-body-${id}`).classList.add('hidden');
    document.getElementById(`edit-form-${id}`).classList.remove('hidden');
}

function cancelEdit(id) {
    document.getElementById(`comment-body-${id}`).classList.remove('hidden');
    document.getElementById(`edit-form-${id}`).classList.add('hidden');
}

async function saveEdit(id) {
    const textarea = document.querySelector(`#edit-form-${id} textarea`);
    const content = textarea.value.trim();
    if (content.length < 2) return alert('Comment is too short');

    const fd = new FormData();
    fd.append('action', 'update_comment');
    fd.append('comment_id', id);
    fd.append('content', content);
    fd.append('csrf_token', '<?= csrfToken() ?>');

    try {
        const res = await fetch('api/blog-actions', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            document.querySelector(`#comment-body-${id} .comment-content`).innerHTML = data.content;
            document.getElementById(`comment-date-${id}`).innerText += ' (Edited)';
            cancelEdit(id);
        } else {
            alert(data.message);
        }
    } catch (err) {
        alert('Failed to save changes');
    }
}

async function deleteComment(id) {
    if (!confirm('Are you sure you want to delete this comment?')) return;

    const fd = new FormData();
    fd.append('action', 'delete_comment');
    fd.append('comment_id', id);
    fd.append('csrf_token', '<?= csrfToken() ?>');

    try {
        const res = await fetch('api/blog-actions', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            // Remove from DOM
            const el = document.getElementById(`comment-body-${id}`).closest('.flex.gap-4');
            el.style.opacity = '0';
            el.style.transform = 'scale(0.95)';
            setTimeout(() => el.remove(), 500);

            // Update count
            const countEl = document.getElementById('commentCount');
            const currentCount = parseInt(countEl.textContent.replace('(', '').replace(')', ''));
            countEl.textContent = `(${Math.max(0, currentCount - 1)})`;
        } else {
            alert(data.message);
        }
    } catch (err) {
        alert('Failed to delete comment');
    }
}
</script>

<?php ?>
</div><!-- end page-content -->
<?php include 'includes/footer.php'; ?>
