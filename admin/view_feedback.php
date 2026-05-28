<?php
require_once '../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';
requireAdmin();

$active_page = 'feedback';

$admin_id = (int)$_SESSION['admin_id'];

// Filter by post
$filter_post = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;

// Build post list for filter dropdown
$all_posts = $conn->query("SELECT post_id, title FROM posts ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Fetch posts with comments
$where = $filter_post > 0 ? "WHERE p.post_id=$filter_post" : "";
$posts = $conn->query("
    SELECT p.post_id, p.title, p.created_at,
           COUNT(c.comment_id) AS total_comments
    FROM posts p
    LEFT JOIN comments c ON c.post_id=p.post_id
    $where
    GROUP BY p.post_id ORDER BY p.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Define the render function ONCE globally
function renderAdminComment($c, $conn, $admin_id, $level=0): void {
    $isAdm = $c['role'] === 'admin';
    $displayName = $isAdm ? $c['username'] : ($c['is_anonymous'] ? $c['anonymous_name'] : $c['username']);
    $rank = !$isAdm ? getUserRank((int)$c['user_id'], $conn) : null;
    $badgeData = $rank ? (function_exists('getBadgeForRank') ? getBadgeForRank($rank) : null) : null;
    $indent = $level > 0 ? '<div class="comment-thread">' : '';
    $endin  = $level > 0 ? '</div>' : '';
    echo $indent;
    ?>
    <div class="comment-item level-<?= $level ?>">
        <div class="comment-meta">
            <div class="comment-author">
                <div class="user-avatar <?= $isAdm ? 'admin-badge' : '' ?>">
                    <?= strtoupper(substr($displayName, 0, 1)) ?>
                </div>
                <div>
                    <?php if (!$isAdm): ?>
                        <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($c['username']) ?>"
                           class="audit-tag author-name"
                           title="Audit: username=<?= htmlspecialchars($c['username']) ?> | school_id=<?= htmlspecialchars($c['school_id'] ?? 'N/A') ?>">
                            <?= htmlspecialchars($displayName) ?>
                        </a>
                    <?php else: ?>
                        <strong class="author-name"><?= htmlspecialchars($displayName) ?></strong>
                        <span class="admin-tag">Admin</span>
                    <?php endif; ?>
                    <?php if ($badgeData && is_array($badgeData)): ?>
                        <span class="badge-pill" style="background: <?= $badgeData['bg'] ?>; color: <?= $badgeData['color'] ?>;">
                            <?= htmlspecialchars($badgeData['name']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="comment-actions">
                <span class="comment-time"><?= date('M d, Y h:i A', strtotime($c['created_at'])) ?></span>
                <button class="btn btn-danger btn-sm" onclick="adminDeleteComment(<?= $c['comment_id'] ?>)">🗑 Delete</button>
            </div>
        </div>
        <div class="comment-text">
            <?= nl2br(htmlspecialchars($c['comment_text'])) ?>
        </div>
        <div class="reply-section">
            <button class="btn btn-secondary btn-sm" onclick="toggleAdminReply(<?= $c['comment_id'] ?>, <?= $c['post_id'] ?? 0 ?>)">
                ↩ Reply as Admin
            </button>
            <div id="admin-reply-<?= $c['comment_id'] ?>" style="display: none; margin-top: 8px;">
                <textarea id="admin-reply-text-<?= $c['comment_id'] ?>" rows="2"
                          class="reply-textarea"
                          placeholder="Reply as admin..."></textarea>
                <button class="btn btn-primary btn-sm" style="margin-top: 4px;"
                        onclick="submitAdminReply(<?= $c['comment_id'] ?>, <?= $c['post_id'] ?? 0 ?>)">Send Reply</button>
            </div>
        </div>
    </div>
    <?php
    foreach ($c['children'] as $child) {
        $child['post_id'] = $c['post_id'] ?? 0;
        renderAdminComment($child, $conn, $admin_id, $level + 1);
    }
    echo $endin;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Feedback – FeedbackHub Admin</title>
    <style>
        :root {
            --font: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            --bg-primary: #f0f2f5;
            --bg-surface: #fff;
            --bg-nav: rgba(255, 255, 255, 0.95);
            --text-primary: #1c1e21;
            --text-secondary: #65676b;
            --border: #dadde1;
            --accent: #1877f2;
            --accent-hover: #166fe5;
            --button-bg: #e4e6ea;
            --logout-bg: #dc3545;
            --logout-hover: #c82333;
            --success-bg: #d4edda;
            --success-text: #155724;
            --audit-bg: #fff3cd;
            --audit-text: #856404;
            --thread-border: #e4e6ea;
            --active-bg: #1877f2;
            --active-text: #ffffff;
            --logout-text: #ffffff;
        }

        [data-theme='dark'] {
            --bg-primary: #18191a;
            --bg-surface: #242526;
            --bg-nav: rgba(36, 37, 38, 0.95);
            --text-primary: #e4e6ea;
            --text-secondary: #b0b3b8;
            --border: #3e4042;
            --accent: #4267b2;
            --accent-hover: #365899;
            --button-bg: #3a3b3c;
            --logout-bg: #dc3545;
            --logout-hover: #c82333;
            --success-bg: #155724;
            --success-text: #d4edda;
            --audit-bg: #3a2a0a;
            --audit-text: #ffd966;
            --thread-border: #3e4042;
            --active-bg: #4267b2;
            --active-text: #ffffff;
            --logout-text: #ffffff;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: var(--font);
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
            padding-bottom: 120px;
        }
        
        /* Navbar */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 16px 24px;
            backdrop-filter: blur(18px);
            background: var(--bg-nav);
            border-bottom: 1px solid var(--border);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .navbar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .navbar-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 20px;
            color: var(--text-primary);
            text-decoration: none;
        }
        
        .navbar-logo {
            height: 35px;
            width: auto;
            object-fit: contain;
        }
        
        .theme-toggle-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid var(--border);
            background: var(--button-bg);
            color: var(--text-primary);
            display: grid;
            place-items: center;
            font-size: 24px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .theme-toggle-btn:hover {
            transform: scale(1.05);
            background: var(--accent);
            color: white;
        }
        
        /* Hamburger Menu Button */
        .hamburger-btn {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            transition: all 0.2s ease;
            color: var(--text-primary);
        }
        
        .hamburger-btn:hover {
            background: var(--button-bg);
        }
        
        .hamburger-icon {
            width: 24px;
            height: 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .hamburger-icon span {
            display: block;
            height: 2px;
            width: 100%;
            background: currentColor;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
        
        .hamburger-btn.open .hamburger-icon span:nth-child(1) {
            transform: translateY(11px) rotate(45deg);
        }
        
        .hamburger-btn.open .hamburger-icon span:nth-child(2) {
            opacity: 0;
        }
        
        .hamburger-btn.open .hamburger-icon span:nth-child(3) {
            transform: translateY(-11px) rotate(-45deg);
        }
        
        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            transition: all 0.3s ease;
        }
        
        .navbar-menu a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 999px;
            color: var(--text-secondary);
            background: rgba(255,255,255,0.65);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        
        /* Active link styling */
        .navbar-menu a.active {
            background: var(--active-bg);
            color: var(--active-text);
            border-color: var(--active-bg);
        }
        
        .navbar-menu a.active:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
        }
        
        [data-theme='dark'] .navbar-menu a {
            background: rgba(255,255,255,0.08);
        }
        
        [data-theme='dark'] .navbar-menu a.active {
            background: var(--active-bg);
            color: var(--active-text);
        }
        
        .navbar-menu a:hover {
            transform: translateY(-2px);
            background: var(--button-bg);
            color: var(--text-primary);
        }
        
        .logout-btn {
            background: var(--logout-bg) !important;
            color: var(--logout-text) !important;
            border-radius: 40px;
            padding: 10px 24px;
        }
        
        .logout-btn:hover {
            background: var(--logout-hover) !important;
            transform: translateY(-2px);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: row;
                flex-wrap: wrap;
                padding: 12px 16px;
            }
            
            .navbar-left {
                flex: 1;
                justify-content: space-between;
            }
            
            .hamburger-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .navbar-menu {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid var(--border);
            }
            
            .navbar-menu.show {
                display: flex;
            }
            
            .navbar-menu a,
            .navbar-menu .logout-btn {
                justify-content: center;
                padding: 12px 18px;
            }
            
            .admin-card-body {
                padding: 20px;
            }
            
            .admin-card-header {
                padding: 15px 20px;
                flex-direction: column;
                align-items: flex-start;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-select {
                width: 100%;
            }
            
            .comment-thread {
                margin-left: 16px;
                padding-left: 8px;
            }
            
            .comment-text {
                margin-left: 0;
            }
            
            .reply-section {
                margin-left: 0;
            }
            
            .navbar-logo {
                height: 28px;
            }
            
            .navbar-brand {
                font-size: 16px;
            }
            
            .theme-toggle-btn {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
        }
        
        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 28px 24px;
        }
        
        /* Page Header */
        .page-header {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 26px 28px;
            background: var(--bg-surface);
            border-radius: 28px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            margin-bottom: 28px;
            border: 1px solid rgba(255,255,255,0.75);
        }
        
        .page-header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }
        
        .page-header p {
            font-size: 14px;
            color: var(--text-secondary);
        }
        
        /* Admin Cards - Consistent 25px padding */
        .admin-card {
            background: var(--bg-surface);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.75);
            margin-bottom: 25px;
        }
        
        .admin-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(24, 119, 242, 0.03) 100%);
        }
        
        .admin-card-header {
            padding: 20px 25px 15px 25px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .admin-card-header h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .admin-card-body {
            padding: 25px;
        }
        
        /* Filter Form */
        .filter-form {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-label {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .filter-select {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 14px;
            min-width: 250px;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(24, 119, 242, 0.1);
        }
        
        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
        }
        
        .btn-primary {
            background: var(--accent);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: var(--button-bg);
            color: var(--text-primary);
        }
        
        .btn-danger {
            background: var(--logout-bg);
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .btn-warning {
            background: var(--audit-bg);
            color: var(--audit-text);
        }
        
        .btn-warning:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }
        
        /* Audit Tag */
        .audit-tag {
            font-size: 11px;
            background: var(--audit-bg);
            color: var(--audit-text);
            padding: 3px 10px;
            border-radius: 12px;
            cursor: help;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s ease;
        }
        
        .audit-tag:hover {
            transform: translateY(-1px);
            opacity: 0.9;
        }
        
        /* Comment Thread */
        .comment-thread {
            margin-left: 32px;
            border-left: 2px solid var(--thread-border);
            padding-left: 12px;
        }
        
        /* Comment Item */
        .comment-item {
            background: var(--bg-surface);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }
        
        .comment-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .comment-item.level-0 {
            background: var(--bg-surface);
        }
        
        .comment-item.level-1 {
            background: rgba(0,0,0,0.02);
        }
        
        [data-theme='dark'] .comment-item.level-1 {
            background: rgba(255,255,255,0.03);
        }
        
        /* User Avatar */
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent), var(--accent-hover));
            color: white;
            font-size: 13px;
        }
        
        .admin-badge {
            background: linear-gradient(135deg, #ff8c00, #ff6b00);
        }
        
        .comment-meta {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 8px;
        }
        
        .comment-author {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .author-name {
            font-weight: 600;
        }
        
        .admin-tag {
            background: linear-gradient(135deg, #ff8c00, #ff6b00);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
        }
        
        .comment-time {
            font-size: 11px;
            color: var(--text-secondary);
        }
        
        .comment-actions {
            display: flex;
            gap: 6px;
            align-items: center;
        }
        
        .comment-text {
            margin: 12px 0 0 42px;
            font-size: 14px;
            color: var(--text-primary);
            line-height: 1.5;
        }
        
        .reply-section {
            margin: 12px 0 0 42px;
        }
        
        .reply-textarea {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 13px;
            resize: vertical;
        }
        
        .reply-textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(24, 119, 242, 0.1);
        }
        
        .badge-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
        }
        
        /* Post Stats */
        .post-stats {
            display: flex;
            gap: 12px;
            align-items: center;
            font-size: 13px;
            color: var(--text-secondary);
            flex-wrap: wrap;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="navbar-left">
        <a href="dashboard.php" class="navbar-brand">
            <img src="../assets/images/logo.png" alt="Logo" class="navbar-logo" onerror="this.style.display='none'">
            FeedbackHub Admin
        </a>
        <button class="theme-toggle-btn" onclick="toggleTheme()">🌓</button>
    </div>
    
    <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu">
        <div class="hamburger-icon">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </button>
    
    <div class="navbar-menu" id="navbarMenu">
        <a href="dashboard.php" class="<?= $active_page == 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a>
        <a href="manage_posts.php" class="<?= $active_page == 'posts' ? 'active' : '' ?>">📝 Posts</a>
        <a href="manage_users.php" class="<?= $active_page == 'users' ? 'active' : '' ?>">👥 Users</a>
        <a href="leaderboard.php" class="<?= $active_page == 'leaderboard' ? 'active' : '' ?>">🏆 Leaderboard</a>
        <a href="manage_categories.php" class="<?= $active_page == 'categories' ? 'active' : '' ?>">🏷️ Categories</a>
        <a href="view_feedback.php" class="<?= $active_page == 'feedback' ? 'active' : '' ?>">💬 Feedback</a>
        <a href="<?= getBaseUrl() ?>/auth/admin_logout.php" class="logout-btn">🚪 Logout</a>
    </div>
</nav>

<div class="main-container">
    <div class="page-header">
        <h1>💬 Feedback Monitor</h1>
        <p>View and moderate all student comments. Hover on usernames for audit trail.</p>
    </div>

    <!-- Filter Card -->
    <div class="admin-card">
        <div class="admin-card-body">
            <form method="GET" action="view_feedback.php" class="filter-form">
                <label class="filter-label">Filter by Post:</label>
                <select name="post_id" class="filter-select">
                    <option value="0">— All Posts —</option>
                    <?php foreach ($all_posts as $ap): ?>
                        <option value="<?= $ap['post_id'] ?>" <?= $filter_post == $ap['post_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(substr($ap['title'], 0, 60)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">📊 Filter</button>
                <?php if ($filter_post): ?>
                    <a href="view_feedback.php" class="btn btn-secondary">Clear</a>
                    <a href="leaderboard.php?post_id=<?= $filter_post ?>" class="btn btn-warning">🏆 Per-Post Leaderboard</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if (empty($posts)): ?>
        <div class="admin-card">
            <div class="admin-card-body">
                <div class="empty-state">
                    <p>No posts found.</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>📄 <?= htmlspecialchars($post['title']) ?></h2>
                <div class="post-stats">
                    <span>💬 <?= $post['total_comments'] ?> comments</span>
                    <span>📅 <?= date('M d, Y', strtotime($post['created_at'])) ?></span>
                    <a href="manage_posts.php?edit=<?= $post['post_id'] ?>" class="btn btn-secondary btn-sm">✏️ Edit Post</a>
                </div>
            </div>
            <div class="admin-card-body">
                <?php
                // Fetch all comments for this post flat; thread with PHP
                $cmt_q = $conn->query("
                    SELECT c.comment_id, c.parent_comment_id, c.comment_text,
                           c.is_anonymous, c.created_at, c.user_id, c.post_id,
                           u.username, u.anonymous_name, u.school_id, u.role
                    FROM comments c JOIN users u ON c.user_id=u.user_id
                    WHERE c.post_id={$post['post_id']}
                    ORDER BY c.created_at ASC
                ");
                $all_cmts = $cmt_q->fetch_all(MYSQLI_ASSOC);

                // Build tree
                $tree = []; $map = [];
                foreach ($all_cmts as &$c) { $c['children'] = []; $map[$c['comment_id']] = &$c; }
                unset($c);
                foreach ($all_cmts as &$c) {
                    if ($c['parent_comment_id']) $map[$c['parent_comment_id']]['children'][] = &$c;
                    else $tree[] = &$c;
                }
                unset($c);

                // Pass post_id down
                foreach ($tree as &$c) { $c['post_id'] = $post['post_id']; }
                unset($c);

                if (empty($tree)) {
                    echo '<div class="empty-state"><p>No comments yet on this post.</p></div>';
                } else {
                    foreach ($tree as $c) renderAdminComment($c, $conn, $admin_id);
                }
                ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
const AUTH_CONTEXT = 'admin';
const BASE = '<?= getBaseUrl() ?>';

function adminDeleteComment(cid) {
  if (!confirm('Delete this comment and all its replies?')) return;
  fetch(BASE + '/api/comments.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded','X-Auth-Context':'admin'},
    body:`action=delete_comment&comment_id=${cid}&auth_context=admin`
  }).then(r=>r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.message);
  });
}

function toggleAdminReply(cid, postId) {
  const el = document.getElementById('admin-reply-' + cid);
  if (el) {
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
    el.dataset.postId = postId;
  }
}

function submitAdminReply(cid, postId) {
  const textarea = document.getElementById('admin-reply-text-' + cid);
  if (!textarea) return;
  const text = textarea.value.trim();
  if (!text) return;
  const params = new URLSearchParams({
    action:'reply_comment', post_id:postId,
    parent_comment_id:cid, comment_text:text, auth_context:'admin'
  });
  fetch(BASE + '/api/comments.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded','X-Auth-Context':'admin'},
    body:params.toString()
  }).then(r=>r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.message);
  });
}

function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    if (currentTheme === 'light') {
        html.setAttribute('data-theme', 'dark');
        localStorage.setItem('theme', 'dark');
    } else {
        html.setAttribute('data-theme', 'light');
        localStorage.setItem('theme', 'light');
    }
}

// Hamburger menu functionality
const hamburgerBtn = document.getElementById('hamburgerBtn');
const navbarMenu = document.getElementById('navbarMenu');

if (hamburgerBtn && navbarMenu) {
    hamburgerBtn.addEventListener('click', function() {
        this.classList.toggle('open');
        navbarMenu.classList.toggle('show');
    });
    
    // Close menu when a link is clicked
    const menuLinks = navbarMenu.querySelectorAll('a');
    menuLinks.forEach(link => {
        link.addEventListener('click', function() {
            hamburgerBtn.classList.remove('open');
            navbarMenu.classList.remove('show');
        });
    });
}

// Close menu when clicking outside
document.addEventListener('click', function(event) {
    if (navbarMenu && hamburgerBtn && !navbarMenu.contains(event.target) && !hamburgerBtn.contains(event.target)) {
        hamburgerBtn.classList.remove('open');
        navbarMenu.classList.remove('show');
    }
});

const savedTheme = localStorage.getItem('theme');
if (savedTheme) {
    document.documentElement.setAttribute('data-theme', savedTheme);
}
</script>

</body>
</html>