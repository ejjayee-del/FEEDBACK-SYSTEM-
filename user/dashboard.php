<?php
require_once '../includes/user_session.php';
require_once __DIR__ . '/../database/database.php';

requireUser();
$uid = (int)$_SESSION['user_id'];

$posts_query = $conn->prepare("
    SELECT
        p.post_id, p.title, p.content, p.created_at,
        u.anonymous_name AS author_name,
        (SELECT COUNT(*) FROM comments WHERE post_id=p.post_id) AS comment_count,
        (SELECT COUNT(*) FROM reactions WHERE post_id=p.post_id AND reaction_type='like') AS like_count,
        (SELECT COUNT(*) FROM reactions WHERE post_id=p.post_id AND reaction_type='dislike') AS dislike_count,
        (SELECT reaction_type FROM reactions WHERE post_id=p.post_id AND user_id=?) AS user_reaction
    FROM posts p
    JOIN users u ON p.admin_id=u.user_id
    ORDER BY p.created_at DESC
");
$posts_query->bind_param('i', $uid);
$posts_query->execute();
$posts = $posts_query->get_result();

$username_display = htmlspecialchars($_SESSION['username']);
$first_name = explode(' ', $username_display)[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>Feed – FeedbackHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    :root {
      --bg-primary: #f8fafc;
      --bg-surface: #ffffff;
      --bg-card: #ffffff;
      --text-primary: #0f172a;
      --text-secondary: #334155;
      --text-muted: #64748b;
      --border-light: #e2e8f0;
      --accent: #2563eb;
      --accent-hover: #1d4ed8;
      --accent-soft: #eff6ff;
      --danger: #dc2626;
      --danger-hover: #b91c1c;
      --success: #10b981;
      --warning: #f59e0b;
      --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
      --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
      --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
      --radius-lg: 24px;
      --radius-md: 16px;
      --radius-sm: 12px;
    }

    body.dark {
      --bg-primary: #0f172a;
      --bg-surface: #1e293b;
      --bg-card: #1e293b;
      --text-primary: #f1f5f9;
      --text-secondary: #cbd5e1;
      --text-muted: #94a3b8;
      --border-light: #334155;
      --accent-soft: #1e293b;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg-primary);
      color: var(--text-primary);
      line-height: 1.5;
      min-height: 100vh;
      padding-bottom: 40px;
    }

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
      background: rgba(255, 255, 255, 0.95);
      border-bottom: 1px solid var(--border-light);
      box-shadow: var(--shadow-sm);
    }

    body.dark .navbar {
      background: rgba(30, 41, 59, 0.95);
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
      border: 1px solid var(--border-light);
      background: var(--bg-surface);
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

    body.dark .navbar-menu a {
      background: rgba(255,255,255,0.08);
    }

    .navbar-menu a:hover {
      transform: translateY(-2px);
      background: var(--bg-primary);
      color: var(--text-primary);
    }

    .navbar-menu a.active {
      background: var(--accent);
      color: white;
    }

    .user-badge {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 16px;
      background: var(--accent-soft);
      border-radius: 40px;
      border: 1px solid var(--border-light);
    }

    .user-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: var(--accent);
      color: white;
      display: grid;
      place-items: center;
      font-weight: 700;
    }

    .logout-btn {
      background: var(--danger) !important;
      color: white !important;
    }

    .logout-btn:hover {
      background: var(--danger-hover) !important;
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
        border-top: 1px solid var(--border-light);
      }
      
      .navbar-menu.show {
        display: flex;
      }
      
      .navbar-menu a,
      .navbar-menu .logout-btn {
        justify-content: center;
        padding: 12px 18px;
      }
      
      .page-header {
        flex-direction: column;
        text-align: center;
        padding: 24px;
      }
      
      .post-header {
        flex-direction: column;
      }
      
      .post-buttons {
        flex-wrap: wrap;
      }
      
      .navbar-logo {
        height: 28px;
      }
      
      .child-comment {
        margin-left: 15px;
        padding-left: 8px;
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

    .main-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 28px 24px;
    }

    .page-header {
      background: var(--bg-surface);
      border-radius: var(--radius-lg);
      padding: 32px 36px;
      margin-bottom: 32px;
      border: 1px solid var(--border-light);
      box-shadow: var(--shadow-md);
      display: flex;
      align-items: center;
      gap: 24px;
      flex-wrap: wrap;
    }

    .page-header-sun {
      flex-shrink: 0;
    }

    .sun-svg, .moon-svg {
      width: 60px;
      height: 60px;
    }

    .page-header-text h1 {
      font-size: 28px;
      font-weight: 700;
      margin-bottom: 6px;
      background: linear-gradient(135deg, var(--text-primary), var(--accent));
      background-clip: text;
      -webkit-background-clip: text;
      color: transparent;
    }

    .page-header-text p {
      color: var(--text-muted);
      font-size: 14px;
    }

    .filter-pills {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 28px;
    }

    .filter-pill {
      padding: 10px 20px;
      border-radius: 40px;
      background: var(--bg-surface);
      border: 1px solid var(--border-light);
      color: var(--text-secondary);
      font-weight: 500;
      font-size: 14px;
      cursor: pointer;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .filter-pill:hover {
      transform: translateY(-2px);
      border-color: var(--accent);
    }

    .filter-pill.active {
      background: var(--accent);
      color: white;
      border-color: var(--accent);
    }

    .pill-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: currentColor;
      display: inline-block;
    }

    .post-card {
      background: var(--bg-surface);
      border-radius: var(--radius-md);
      margin-bottom: 24px;
      border: 1px solid var(--border-light);
      overflow: hidden;
      transition: all 0.3s ease;
      box-shadow: var(--shadow-sm);
    }

    .post-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-lg);
    }

    .post-header {
      padding: 20px 24px 12px 24px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      flex-wrap: wrap;
      gap: 12px;
      border-bottom: 1px solid var(--border-light);
    }

    .post-author {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .user-avatar.admin-badge {
      background: linear-gradient(135deg, #f59e0b, #d97706);
    }

    .post-author-info h4 {
      font-size: 15px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .badge-admin {
      background: linear-gradient(135deg, #f59e0b, #d97706);
      color: white;
      padding: 2px 8px;
      border-radius: 20px;
      font-size: 10px;
      font-weight: 600;
      margin-left: 6px;
    }

    .post-author-info span {
      font-size: 12px;
      color: var(--text-muted);
    }

    .category-tag {
      display: inline-block;
      padding: 4px 10px;
      background: var(--accent-soft);
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
      color: var(--accent);
      border: 1px solid var(--border-light);
    }

    .post-content {
      padding: 20px 24px;
    }

    .post-title {
      font-size: 20px;
      font-weight: 700;
      margin-bottom: 12px;
      color: var(--text-primary);
    }

    .post-text {
      color: var(--text-secondary);
      font-size: 14px;
      line-height: 1.6;
    }

    .post-hint {
      display: inline-block;
      margin-top: 10px;
      font-size: 12px;
      color: var(--accent);
      cursor: pointer;
      font-weight: 500;
    }

    .post-hint:hover {
      text-decoration: underline;
    }

    .post-stats {
      padding: 12px 24px;
      border-top: 1px solid var(--border-light);
      border-bottom: 1px solid var(--border-light);
      display: flex;
      gap: 20px;
      font-size: 13px;
      color: var(--text-muted);
    }

    .post-buttons {
      padding: 16px 24px;
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .post-btn {
      padding: 10px 20px;
      border-radius: 40px;
      background: var(--bg-primary);
      border: 1px solid var(--border-light);
      color: var(--text-secondary);
      font-weight: 500;
      font-size: 14px;
      cursor: pointer;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .post-btn:hover {
      transform: translateY(-2px);
      background: var(--accent-soft);
    }

    .active-like {
      background: #dbeafe;
      color: var(--accent);
      border-color: var(--accent);
    }

    .active-dislike {
      background: #fee2e2;
      color: var(--danger);
      border-color: var(--danger);
    }

    .comments-section {
      padding: 20px 24px;
      border-top: 1px solid var(--border-light);
      background: var(--bg-primary);
    }

    .comment-item {
      background: var(--bg-surface);
      border-radius: var(--radius-sm);
      padding: 14px 16px;
      margin-bottom: 12px;
      border: 1px solid var(--border-light);
    }

    .comment-item:last-child {
      margin-bottom: 0;
    }

    .comment-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 8px;
      flex-wrap: wrap;
      gap: 8px;
    }

    .comment-author {
      font-weight: 600;
      font-size: 13px;
      color: var(--accent);
      display: flex;
      align-items: center;
      gap: 6px;
      flex-wrap: wrap;
    }

    .comment-time {
      font-size: 11px;
      color: var(--text-muted);
    }

    .comment-text {
      font-size: 13px;
      color: var(--text-secondary);
      line-height: 1.5;
      margin-bottom: 10px;
    }

    .reply-btn {
      background: none;
      border: none;
      color: var(--accent);
      font-size: 11px;
      cursor: pointer;
      padding: 4px 8px;
      border-radius: 20px;
      transition: all 0.2s ease;
    }

    .reply-btn:hover {
      background: var(--accent-soft);
    }

    .reply-form {
      margin-top: 10px;
      display: none;
    }

    .reply-input {
      width: 100%;
      padding: 8px 12px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--border-light);
      background: var(--bg-primary);
      color: var(--text-primary);
      font-size: 13px;
      resize: vertical;
    }

    .reply-actions {
      display: flex;
      gap: 8px;
      margin-top: 8px;
      flex-wrap: wrap;
    }

    .child-comment {
      margin-left: 30px;
      border-left: 2px solid var(--border-light);
      padding-left: 12px;
      margin-top: 12px;
    }

    .comment-input {
      width: 100%;
      padding: 12px 16px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--border-light);
      background: var(--bg-surface);
      color: var(--text-primary);
      font-size: 14px;
      resize: vertical;
    }

    .comment-input:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: var(--text-muted);
    }

    .empty-state h3 {
      font-size: 20px;
      margin-bottom: 8px;
      color: var(--text-secondary);
    }

    .admin-comment-badge {
      background: linear-gradient(135deg, #f59e0b, #d97706);
      color: white;
      padding: 2px 6px;
      border-radius: 12px;
      font-size: 9px;
      font-weight: 600;
      margin-left: 6px;
    }

    .comment-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--accent-soft);
      flex-shrink: 0;
    }

    .comment-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .comment-avatar i {
      font-size: 24px;
      color: var(--accent);
    }

    .comment-author-wrapper {
      display: flex;
      align-items: center;
      gap: 10px;
    }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="navbar-left">
    <a href="dashboard.php" class="navbar-brand">
      <img src="../assets/images/logo.png" alt="Logo" class="navbar-logo" onerror="this.style.display='none'">
      FeedbackHub
    </a>
    <button class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Toggle theme">🌓</button>
  </div>
  
  <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu">
    <div class="hamburger-icon">
      <span></span>
      <span></span>
      <span></span>
    </div>
  </button>
  
  <div class="navbar-menu" id="navbarMenu">
    <a href="dashboard.php" class="active">🏠 Home</a>
    <a href="profile.php">👤 Profile</a>
    <a href="leaderboard.php">🏆 Leaderboard</a>
    <a href="my_comments.php">💬 My Activity</a>
    <div class="user-badge">
      <?php
        // Get avatar for navbar
        $nav_avatar_query = $conn->prepare("SELECT avatar FROM users WHERE user_id = ?");
        $nav_avatar_query->bind_param('i', $uid);
        $nav_avatar_query->execute();
        $nav_avatar = $nav_avatar_query->get_result()->fetch_assoc();
        $nav_avatar_url = $nav_avatar['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $nav_avatar['avatar'] : null;
        $nav_avatar_query->close();
        ?>
        <div class="user-avatar">
            <?php if ($nav_avatar_url): ?>
                <img src="<?= $nav_avatar_url ?>" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
            <?php else: ?>
                <?= strtoupper(substr($first_name, 0, 1)) ?>
            <?php endif; ?>
        </div>
      <span><?= htmlspecialchars($first_name) ?></span>
    </div>
    <a href="../auth/user_logout.php" class="logout-btn">🚪 Logout</a>
  </div>
</nav>

<div class="main-container">
  <div class="page-header">
    <div class="page-header-sun">
      <svg viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg" class="sun-svg" aria-hidden="true">
        <g stroke="#FFB830" stroke-width="2.5" stroke-linecap="round">
          <line x1="28" y1="4" x2="28" y2="10"/>
          <line x1="28" y1="46" x2="28" y2="52"/>
          <line x1="4" y1="28" x2="10" y2="28"/>
          <line x1="46" y1="28" x2="52" y2="28"/>
          <line x1="10.3" y1="10.3" x2="14.5" y2="14.5"/>
          <line x1="41.5" y1="41.5" x2="45.7" y2="45.7"/>
          <line x1="45.7" y1="10.3" x2="41.5" y2="14.5"/>
          <line x1="14.5" y1="41.5" x2="10.3" y2="45.7"/>
        </g>
        <circle cx="28" cy="28" r="13" fill="#FFD04A"/>
        <circle cx="24" cy="26" r="1.5" fill="#8B6914"/>
        <circle cx="32" cy="26" r="1.5" fill="#8B6914"/>
        <path d="M23 30.5 Q28 34.5 33 30.5" stroke="#8B6914" stroke-width="1.8" stroke-linecap="round" fill="none"/>
        <circle cx="21" cy="29" r="2.5" fill="#FFB3B3" opacity="0.5"/>
        <circle cx="35" cy="29" r="2.5" fill="#FFB3B3" opacity="0.5"/>
      </svg>
    </div>
    <div class="page-header-text">
      <h1>Hello, <?= htmlspecialchars($first_name) ?>! 👋</h1>
      <p>Share your thoughts anonymously – your voice matters</p>
    </div>
  </div>

  <div class="filter-pills">
    <button class="filter-pill active" onclick="filterPosts('all', this)">📋 All Posts</button>
    <button class="filter-pill" onclick="filterPosts('liked', this)">❤️ Liked</button>
    <button class="filter-pill" onclick="filterPosts('commented', this)">💬 Commented</button>
    <button class="filter-pill" onclick="filterPosts('recent', this)">🕐 Recent</button>
  </div>

  <?php if ($posts->num_rows === 0): ?>
    <div class="post-card">
      <div class="empty-state">
        <div style="font-size: 64px; margin-bottom: 16px;">📭</div>
        <h3>No posts yet</h3>
        <p>Check back later – the admin will post something soon!</p>
      </div>
    </div>
  <?php else: ?>
    <?php while ($post = $posts->fetch_assoc()):
      $cats_stmt = $conn->prepare("
          SELECT c.name, c.icon FROM post_categories pc
          JOIN categories c ON c.category_id=pc.category_id
          WHERE pc.post_id=?
      ");
      $cats_stmt->bind_param('i', $post['post_id']);
      $cats_stmt->execute();
      $cats = $cats_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $cats_stmt->close();

      $short_content = mb_substr(strip_tags($post['content']), 0, 120);
      if (mb_strlen($post['content']) > 120) $short_content .= '…';
    ?>
    <div class="post-card" data-post-id="<?= $post['post_id'] ?>" data-liked="<?= $post['user_reaction'] === 'like' ? '1' : '0' ?>" data-has-comment="<?= $post['comment_count'] > 0 ? '1' : '0' ?>">
      <div class="post-header">
        <div class="post-author">
          <div class="user-avatar admin-badge">A</div>
          <div class="post-author-info">
            <h4><?= htmlspecialchars($post['author_name']) ?> <span class="badge-admin">Admin</span></h4>
            <span><?= date('M d, Y – h:i A', strtotime($post['created_at'])) ?></span>
          </div>
        </div>
        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
          <?php foreach ($cats as $cat): ?>
            <span class="category-tag"><?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="post-content">
        <h3 class="post-title"><?= htmlspecialchars($post['title']) ?></h3>
        <p class="post-text"><?= nl2br(htmlspecialchars($short_content)) ?></p>
        <?php if (mb_strlen($post['content']) > 120): ?>
          <span class="post-hint" onclick="toggleFullContent(<?= $post['post_id'] ?>, this)">📖 Read more</span>
          <div id="full-content-<?= $post['post_id'] ?>" style="display: none;">
            <p class="post-text" style="margin-top: 12px;"><?= nl2br(htmlspecialchars(mb_substr($post['content'], 120))) ?></p>
          </div>
        <?php endif; ?>
      </div>

      <div class="post-stats">
        <span>❤️ <span id="likes-<?= $post['post_id'] ?>"><?= $post['like_count'] ?></span></span>
        <span>💔 <span id="dislikes-<?= $post['post_id'] ?>"><?= $post['dislike_count'] ?></span></span>
        <span>💬 <span id="ccount-<?= $post['post_id'] ?>"><?= $post['comment_count'] ?></span> comments</span>
      </div>

      <div class="post-buttons">
        <button class="post-btn react-btn <?= $post['user_reaction'] === 'like' ? 'active-like' : '' ?>"
                data-post-id="<?= $post['post_id'] ?>" data-reaction="like">❤️ Like</button>
        <button class="post-btn react-btn <?= $post['user_reaction'] === 'dislike' ? 'active-dislike' : '' ?>"
                data-post-id="<?= $post['post_id'] ?>" data-reaction="dislike">💔 Dislike</button>
        <button class="post-btn" onclick="toggleComments(<?= $post['post_id'] ?>)">💬 Comment</button>
      </div>

      <div class="comments-section" id="comments-<?= $post['post_id'] ?>" style="display: none;">
        <div class="comments-list" id="comments-list-<?= $post['post_id'] ?>">
          <div style="text-align: center; padding: 20px;">Click "Comment" to load comments</div>
        </div>
        <div class="comment-form-wrap" style="margin-top: 16px;">
          <textarea class="comment-input" id="ctext-<?= $post['post_id'] ?>" rows="2" placeholder="Write your feedback…"></textarea>
          <div style="display: flex; align-items: center; gap: 12px; margin-top: 10px; flex-wrap: wrap;">
            <label style="font-size: 13px; display: flex; align-items: center; gap: 6px;">
              <input type="checkbox" id="anon-<?= $post['post_id'] ?>" checked> 🔒 Post anonymously
            </label>
            <button class="post-btn" style="background: var(--accent); color: white;" onclick="submitComment(<?= $post['post_id'] ?>)">Send</button>
          </div>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  <?php endif; ?>
</div>

<script>
const BASE = '<?= getBaseUrl() ?>';
const currentUserId = <?= $uid ?>;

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

function toggleFullContent(postId, el) {
  const fullDiv = document.getElementById('full-content-' + postId);
  if (fullDiv.style.display === 'none') {
    fullDiv.style.display = 'block';
    el.textContent = '📖 Show less';
  } else {
    fullDiv.style.display = 'none';
    el.textContent = '📖 Read more';
  }
}

function toggleComments(postId) {
  const commentsDiv = document.getElementById(`comments-${postId}`);
  if (commentsDiv) {
    if (commentsDiv.style.display === 'none') {
      commentsDiv.style.display = 'block';
      loadComments(postId);
    } else {
      commentsDiv.style.display = 'none';
    }
  }
}

function filterPosts(type, btn) {
  document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');
  
  const cards = document.querySelectorAll('.post-card');
  cards.forEach(card => {
    let show = true;
    if (type === 'liked') show = card.dataset.liked === '1';
    else if (type === 'commented') show = card.dataset.hasComment === '1';
    card.style.display = show ? '' : 'none';
  });
}

function buildCommentTree(comments) {
  const map = {};
  const roots = [];
  
  comments.forEach(comment => {
    map[comment.comment_id] = { ...comment, children: [] };
  });
  
  comments.forEach(comment => {
    if (comment.parent_comment_id && map[comment.parent_comment_id]) {
      map[comment.parent_comment_id].children.push(map[comment.comment_id]);
    } else {
      roots.push(map[comment.comment_id]);
    }
  });
  
  return roots;
}

function renderComment(comment, postId) {
  const isOwner = comment.is_owner === true;
  const isAdmin = comment.is_admin === true;
  
  let adminBadge = '';
  if (isAdmin) {
    adminBadge = '<span class="admin-comment-badge">Admin</span>';
  }
  
  let ownerBadge = '';
  if (isOwner && !isAdmin) {
    ownerBadge = '<span style="background: var(--accent-soft); color: var(--accent); padding: 2px 6px; border-radius: 12px; font-size: 9px; margin-left: 6px;">You</span>';
  }
  
  // Get avatar URL if available
  let avatarHtml = '';
  if (comment.avatar) {
    avatarHtml = `<a href="${BASE}/profile/view.php?username=${encodeURIComponent(comment.username)}" style="display: flex;">
                    <img src="${comment.avatar}" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover;">
                  </a>`;
  } else {
    avatarHtml = `<a href="${BASE}/profile/view.php?username=${encodeURIComponent(comment.username)}" style="display: flex; color: var(--accent); text-decoration: none;">
                    <i class="fas fa-user-circle" style="font-size: 24px;"></i>
                  </a>`;
  }
  
  let html = `
    <div class="comment-item" data-comment-id="${comment.comment_id}">
      <div class="comment-header">
        <div class="comment-author">
          <div style="width: 28px; height: 28px; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; background: var(--accent-soft);">
            ${avatarHtml}
          </div>
          <div>
            <a href="${BASE}/profile/view.php?username=${encodeURIComponent(comment.username)}" style="font-weight: 600; color: var(--accent); text-decoration: none;">
              ${escapeHtml(comment.author)}
            </a>
            ${adminBadge}
            ${ownerBadge}
          </div>
        </div>
        <span class="comment-time">${comment.created_at}</span>
      </div>
      <div class="comment-text">${escapeHtml(comment.text)}</div>
      <button class="reply-btn" onclick="showReplyForm(${comment.comment_id}, ${postId})">↩️ Reply</button>
      <div id="reply-form-${comment.comment_id}" class="reply-form">
        <textarea id="reply-text-${comment.comment_id}" class="reply-input" rows="2" placeholder="Write your reply..."></textarea>
        <div class="reply-actions">
          <label style="font-size: 12px; display: flex; align-items: center; gap: 4px;">
            <input type="checkbox" id="reply-anon-${comment.comment_id}" checked> 🔒 Anonymous
          </label>
          <button class="post-btn" style="background: var(--accent); color: white; padding: 6px 12px; font-size: 12px;" onclick="submitReply(${comment.comment_id}, ${postId})">Post Reply</button>
          <button class="post-btn" style="padding: 6px 12px; font-size: 12px;" onclick="cancelReply(${comment.comment_id})">Cancel</button>
        </div>
      </div>
  `;
  
  if (comment.children && comment.children.length > 0) {
    html += `<div class="child-comment">`;
    comment.children.forEach(child => {
      html += renderComment(child, postId);
    });
    html += `</div>`;
  }
  
  html += `</div>`;
  return html;
}

function loadComments(postId) {
  const container = document.getElementById(`comments-list-${postId}`);
  if (!container) return;
  
  container.innerHTML = '<div style="text-align: center; padding: 20px;">Loading comments...</div>';
  
  fetch(`${BASE}/api/comments.php?action=get_comments&post_id=${postId}`)
    .then(r => r.json())
    .then(data => {
      console.log('Comments data:', data);
      if (data.success && data.comments && data.comments.length > 0) {
        const commentTree = buildCommentTree(data.comments);
        container.innerHTML = '';
        commentTree.forEach(comment => {
          container.innerHTML += renderComment(comment, postId);
        });
      } else {
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 13px; padding: 20px; text-align: center;">No comments yet. Be the first!</p>';
      }
    })
    .catch(error => {
      console.error('Error loading comments:', error);
      container.innerHTML = '<p style="color: var(--text-muted); font-size: 13px; padding: 20px; text-align: center;">Error loading comments. Please refresh the page.</p>';
    });
}

function showReplyForm(commentId, postId) {
  const form = document.getElementById(`reply-form-${commentId}`);
  if (form) {
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
  }
}

function cancelReply(commentId) {
  const form = document.getElementById(`reply-form-${commentId}`);
  if (form) {
    form.style.display = 'none';
    const textarea = document.getElementById(`reply-text-${commentId}`);
    if (textarea) textarea.value = '';
  }
}

function submitReply(commentId, postId) {
  const textarea = document.getElementById(`reply-text-${commentId}`);
  const text = textarea.value.trim();
  const isAnonymous = document.getElementById(`reply-anon-${commentId}`).checked;
  
  if (!text) {
    alert('Please enter a reply.');
    return;
  }
  
  fetch(`${BASE}/api/comments.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=reply_comment&post_id=${postId}&parent_comment_id=${commentId}&comment_text=${encodeURIComponent(text)}&is_anonymous=${isAnonymous ? 1 : 0}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      textarea.value = '';
      cancelReply(commentId);
      loadComments(postId);
      
      const countSpan = document.getElementById(`ccount-${postId}`);
      if (countSpan) {
        countSpan.textContent = parseInt(countSpan.textContent) + 1;
      }
      const card = document.querySelector(`.post-card[data-post-id="${postId}"]`);
      if (card) card.dataset.hasComment = '1';
    } else {
      alert(data.message || 'Failed to post reply');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  });
}

function submitComment(postId) {
  const textarea = document.getElementById(`ctext-${postId}`);
  const text = textarea.value.trim();
  const isAnonymous = document.getElementById(`anon-${postId}`).checked;
  
  if (!text) {
    alert('Please enter a comment.');
    return;
  }
  
  fetch(`${BASE}/api/comments.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=add_comment&post_id=${postId}&comment_text=${encodeURIComponent(text)}&is_anonymous=${isAnonymous ? 1 : 0}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      textarea.value = '';
      loadComments(postId);
      const countSpan = document.getElementById(`ccount-${postId}`);
      if (countSpan) {
        countSpan.textContent = parseInt(countSpan.textContent) + 1;
      }
      const card = document.querySelector(`.post-card[data-post-id="${postId}"]`);
      if (card) card.dataset.hasComment = '1';
    } else {
      alert(data.message || 'Failed to post comment');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  });
}

function handleReaction(postId, reactionType, btn) {
  fetch(`${BASE}/api/reactions.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=react&post_id=${postId}&reaction_type=${reactionType}`
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      const likesSpan = document.getElementById(`likes-${postId}`);
      const dislikesSpan = document.getElementById(`dislikes-${postId}`);
      
      if (likesSpan) likesSpan.textContent = data.likes || 0;
      if (dislikesSpan) dislikesSpan.textContent = data.dislikes || 0;
      
      const likeBtn = document.querySelector(`.react-btn[data-post-id="${postId}"][data-reaction="like"]`);
      const dislikeBtn = document.querySelector(`.react-btn[data-post-id="${postId}"][data-reaction="dislike"]`);
      
      if (data.toggled === 'on') {
        if (reactionType === 'like') {
          likeBtn.classList.add('active-like');
          dislikeBtn.classList.remove('active-dislike');
        } else {
          dislikeBtn.classList.add('active-dislike');
          likeBtn.classList.remove('active-like');
        }
      } else if (data.toggled === 'off') {
        likeBtn.classList.remove('active-like');
        dislikeBtn.classList.remove('active-dislike');
      } else if (data.toggled === 'switched') {
        if (reactionType === 'like') {
          likeBtn.classList.add('active-like');
          dislikeBtn.classList.remove('active-dislike');
        } else {
          dislikeBtn.classList.add('active-dislike');
          likeBtn.classList.remove('active-like');
        }
      }
      
      const card = document.querySelector(`.post-card[data-post-id="${postId}"]`);
      if (card) {
        if (data.toggled === 'on' && reactionType === 'like') {
          card.dataset.liked = '1';
        } else if (data.toggled === 'off' && reactionType === 'like') {
          card.dataset.liked = '0';
        } else if (data.toggled === 'switched') {
          card.dataset.liked = reactionType === 'like' ? '1' : '0';
        }
      }
    } else {
      alert(data.message || 'Failed to process reaction');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred. Please try again.');
  });
}

function escapeHtml(str) {
  if (!str) return '';
  return str.replace(/[&<>]/g, function(m) {
    if (m === '&') return '&amp;';
    if (m === '<') return '&lt;';
    if (m === '>') return '&gt;';
    return m;
  });
}

// Handle reactions
document.querySelectorAll('.react-btn').forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    const postId = this.dataset.postId;
    const reaction = this.dataset.reaction;
    handleReaction(postId, reaction, this);
  });
});

function toggleTheme() {
  const html = document.documentElement;
  const current = html.getAttribute('data-theme');
  const newTheme = current === 'dark' ? 'light' : 'dark';
  html.setAttribute('data-theme', newTheme);
  localStorage.setItem('feedbackhub_theme', newTheme);
}

const savedTheme = localStorage.getItem('feedbackhub_theme');
if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);
</script>
</body>
</html>