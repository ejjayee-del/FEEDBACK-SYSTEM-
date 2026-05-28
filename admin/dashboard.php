<?php
require_once '../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';
requireAdmin();

// Set active page
$active_page = 'dashboard';

$total_posts    = $conn->query("SELECT COUNT(*) AS c FROM posts")->fetch_assoc()['c'];
$total_users    = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='user'")->fetch_assoc()['c'];
$total_comments = $conn->query("SELECT COUNT(*) AS c FROM comments")->fetch_assoc()['c'];
$total_cats     = 0;
$catCount      = $conn->query("SELECT COUNT(*) AS c FROM categories");
if ($catCount) {
    $total_cats = $catCount->fetch_assoc()['c'];
}

// Recent activity
$recent = $conn->query("
    SELECT c.comment_text, c.created_at, u.anonymous_name, p.title AS post_title
    FROM comments c
    JOIN users u ON c.user_id = u.user_id
    JOIN posts p ON c.post_id = p.post_id
    ORDER BY c.created_at DESC LIMIT 5
");

// Top commenter
$top_user = $conn->query("
    SELECT username, anonymous_name, total_comments,
           RANK() OVER (ORDER BY total_comments DESC) AS rnk
    FROM users WHERE role='user' AND status='active'
    ORDER BY total_comments DESC LIMIT 1
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard – FeedbackHub</title>
  <style>
    :root {
      --font: 'Helvetica Neue', Helvetica, Arial, sans-serif;
      --bg-primary: #f0f2f5;
      --bg-surface: #fff;
      --bg-nav: rgba(255, 255, 255, 0.95);
      --bg-header: #fff;
      --card-bg: #fff;
      --text-primary: #1c1e21;
      --text-secondary: #65676b;
      --text-muted: #8a8d91;
      --border: #dadde1;
      --shadow: 0 1px 2px rgba(0,0,0,0.1);
      --accent: #1877f2;
      --accent-hover: #166fe5;
      --button-bg: #e4e6ea;
      --button-border: #dadde1;
      --logout-bg: #dc3545;
      --logout-hover: #c82333;
      --logout-text: #ffffff;
      --active-bg: #1877f2;
      --active-text: #ffffff;
    }

    [data-theme='dark'] {
      --bg-primary: #18191a;
      --bg-surface: #242526;
      --bg-nav: rgba(36, 37, 38, 0.95);
      --bg-header: #242526;
      --card-bg: #242526;
      --text-primary: #e4e6ea;
      --text-secondary: #b0b3b8;
      --text-muted: #8a8d91;
      --border: #3e4042;
      --shadow: 0 1px 2px rgba(0,0,0,0.3);
      --accent: #4267b2;
      --accent-hover: #365899;
      --button-bg: #3a3b3c;
      --button-border: #3e4042;
      --logout-bg: #dc3545;
      --logout-hover: #c82333;
      --logout-text: #ffffff;
      --active-bg: #4267b2;
      --active-text: #ffffff;
    }
    
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      min-height: 100vh;
      font-family: var(--font);
      background: var(--bg-primary);
      color: var(--text-primary);
      font-size: 16px;
      line-height: 1.6;
      padding-bottom: 120px;
      transition: background .3s ease, color .3s ease;
    }
    
    /* Navbar Styles */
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
    
    /* Hamburger open animation */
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
      border: 1px solid transparent;
      color: var(--text-secondary);
      background: rgba(255,255,255,0.65);
      transition: transform .2s ease, background .2s ease, color .2s ease;
      text-decoration: none;
      font-weight: 500;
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
    
    /* Logout Button - RED with WHITE text */
    .logout-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 24px;
      border-radius: 40px;
      background: var(--logout-bg);
      color: var(--logout-text) !important;
      border: none;
      font-weight: 600;
      transition: all 0.2s ease;
      text-decoration: none;
    }
    
    .logout-btn:hover {
      background: var(--logout-hover);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
      color: var(--logout-text) !important;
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
      
      .dashboard-two-column {
        grid-template-columns: 1fr;
        gap: 20px;
      }
      
      .stats-grid {
        gap: 15px;
      }
      
      .stat-card {
        padding: 20px;
      }
      
      .admin-card-body {
        padding: 20px;
      }
      
      .admin-card-header {
        padding: 15px 20px;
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
      width: min(1200px, calc(100% - 32px));
      margin: 0 auto;
      padding: 28px 0 0;
      position: relative;
      z-index: 1;
    }
    
    /* Page Header */
    .page-header {
      display: flex;
      flex-direction: column;
      gap: 8px;
      padding: 26px 28px;
      background: var(--bg-header);
      border-radius: 28px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.08);
      margin-bottom: 28px;
    }
    .page-header h1 { font-size: 28px; margin-bottom: 8px; }
    .page-header p { font-size: 14px; color: var(--text-secondary); }
    
    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 25px;
      margin-bottom: 25px;
    }
    
    .stat-card {
      background: var(--bg-surface);
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      text-align: center;
      transition: all 0.3s ease;
      cursor: pointer;
      border: 1px solid rgba(255,255,255,0.75);
    }
    
    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
      background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(24, 119, 242, 0.05) 100%);
    }
    
    .stat-icon { font-size: 40px; margin-bottom: 12px; }
    .stat-number { font-size: 32px; font-weight: 800; color: var(--accent); margin-bottom: 8px; }
    .stat-label { font-size: 14px; color: var(--text-secondary); }
    
    /* Two Column Layout */
    .dashboard-two-column {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 25px;
      margin-top: 0;
    }
    
    /* Admin Cards */
    .admin-card {
      background: var(--bg-surface);
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
      overflow: hidden;
      border: 1px solid rgba(255,255,255,0.75);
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
    
    /* Button Styles */
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 16px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 500;
      text-decoration: none;
      transition: all 0.2s ease;
      cursor: pointer;
      border: none;
    }
    
    .btn-primary {
      background: #1a73e8;
      color: white;
    }
    
    .btn-primary:hover {
      background: #1557b0;
      transform: translateY(-2px);
    }
    
    .btn-secondary {
      background: #f0f2f5;
      color: #1a1a2e;
    }
    
    .btn-secondary:hover {
      background: #e4e6eb;
      transform: translateY(-2px);
    }
    
    .btn-sm {
      padding: 6px 12px;
      font-size: 12px;
    }
    
    /* Recent Comments */
    .comment-item-list {
      display: flex;
      flex-direction: column;
    }
    
    .comment-item {
      padding: 12px 0;
      border-bottom: 1px solid var(--border);
    }
    
    .comment-item:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }
    
    .comment-author {
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 4px;
    }
    
    .comment-author span {
      color: var(--text-secondary);
      font-weight: 400;
    }
    
    .comment-text {
      font-size: 13px;
      color: #444;
      margin: 3px 0;
    }
    
    [data-theme='dark'] .comment-text {
      color: var(--text-secondary);
    }
    
    .comment-date {
      font-size: 11px;
      color: #aaa;
    }
    
    /* Quick Actions */
    .quick-actions {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    
    /* Top Commenter */
    .top-commenter {
      margin-top: 20px;
      padding: 14px;
      background: rgba(24, 119, 242, 0.05);
      border-radius: 10px;
    }
    
    .top-commenter-label {
      font-size: 12px;
      color: var(--text-secondary);
      margin-bottom: 6px;
    }
    
    .top-commenter-name {
      font-weight: 700;
      margin-bottom: 4px;
    }
    
    .top-commenter-count {
      font-size: 13px;
      color: #444;
    }
    
    [data-theme='dark'] .top-commenter-count {
      color: var(--text-secondary);
    }
    
    /* Dark Mode */
    [data-theme='dark'] .stat-card,
    [data-theme='dark'] .admin-card {
      border: 1px solid rgba(255,255,255,0.1);
    }
    
    [data-theme='dark'] .stat-card:hover {
      background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(66, 103, 178, 0.1) 100%);
    }
    
    [data-theme='dark'] .admin-card:hover {
      background: linear-gradient(135deg, var(--bg-surface) 0%, rgba(66, 103, 178, 0.08) 100%);
    }
    
    [data-theme='dark'] .top-commenter {
      background: rgba(66, 103, 178, 0.1);
    }
    
    .badge-pill {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
      background: var(--accent);
      color: white;
    }
  </style>
</head>
<body>

<!-- Navbar with Hamburger Menu -->
<nav class="navbar">
  <div class="navbar-left">
    <a href="dashboard.php" class="navbar-brand">
      <img src="../assets/images/logo.png" alt="Logo" class="navbar-logo" onerror="this.style.display='none'">
      FeedbackHub Admin
    </a>
    <button class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Toggle theme">
      🌓
    </button>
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
    <h1>📊 Admin Dashboard</h1>
    <p>Overview of the feedback system</p>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">📝</div>
      <div class="stat-number"><?= $total_posts ?></div>
      <div class="stat-label">Total Posts</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-number"><?= $total_users ?></div>
      <div class="stat-label">Registered Students</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">💬</div>
      <div class="stat-number"><?= $total_comments ?></div>
      <div class="stat-label">Total Comments</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon">🏷️</div>
      <div class="stat-number"><?= $total_cats ?></div>
      <div class="stat-label">Categories</div>
    </div>
  </div>

  <div class="dashboard-two-column">
    <div class="admin-card">
      <div class="admin-card-header">
        <h2>🕐 Recent Comments</h2>
        <a href="view_feedback.php" class="btn btn-sm btn-primary">View All</a>
      </div>
      <div class="admin-card-body">
        <?php if ($recent->num_rows === 0): ?>
          <p style="color: var(--text-secondary);">No comments yet.</p>
        <?php else: ?>
          <div class="comment-item-list">
            <?php while ($r = $recent->fetch_assoc()): ?>
            <div class="comment-item">
              <div class="comment-author"><?= htmlspecialchars($r['anonymous_name']) ?>
                <span>on <em><?= htmlspecialchars($r['post_title']) ?></em></span>
              </div>
              <div class="comment-text">"<?= htmlspecialchars(substr($r['comment_text'],0,80)) ?>..."</div>
              <div class="comment-date"><?= date('M d, Y h:i A', strtotime($r['created_at'])) ?></div>
            </div>
            <?php endwhile; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="admin-card">
      <div class="admin-card-header"><h2>⚡ Quick Actions</h2></div>
      <div class="admin-card-body">
        <div class="quick-actions">
          <a href="manage_posts.php?action=create" class="btn btn-primary">📝 Create New Post</a>
          <a href="manage_categories.php" class="btn btn-secondary">🏷️ Manage Categories</a>
          <a href="manage_users.php" class="btn btn-secondary">👥 Manage Users</a>
          <a href="leaderboard.php" class="btn btn-secondary">🏆 Full Leaderboard</a>
          <a href="view_feedback.php" class="btn btn-secondary">💬 View All Feedback</a>
        </div>
        <?php if ($top_user): ?>
        <div class="top-commenter">
          <div class="top-commenter-label">🏆 Top Commenter</div>
          <div class="top-commenter-name"><?= htmlspecialchars($top_user['anonymous_name']) ?></div>
          <div class="top-commenter-count"><?= $top_user['total_comments'] ?> comments</div>
          <?php 
            if (function_exists('getBadgeForRank')) {
                $badgeData = getBadgeForRank((int)$top_user['rnk']);
                if ($badgeData && is_array($badgeData)) {
                    echo '<span class="badge-pill" style="margin-top:8px; display:inline-block; background:' . $badgeData['bg'] . '; color:' . $badgeData['color'] . ';">' . $badgeData['name'] . '</span>';
                } else {
                    echo '<span class="badge-pill" style="margin-top:8px; display:inline-block;">⭐ Top ' . $top_user['rnk'] . '</span>';
                }
            } else {
                $rank = (int)$top_user['rnk'];
                $badge = $rank == 1 ? '🥇 Gold Contributor' : ($rank == 2 ? '🥈 Silver Contributor' : ($rank == 3 ? '🥉 Bronze Contributor' : '⭐ Top ' . $rank));
                echo '<span class="badge-pill" style="margin-top:8px; display:inline-block;">' . $badge . '</span>';
            }
          ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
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
    
    // Close menu when a link is clicked (for better UX)
    const menuLinks = navbarMenu.querySelectorAll('a');
    menuLinks.forEach(link => {
      link.addEventListener('click', function() {
        hamburgerBtn.classList.remove('open');
        navbarMenu.classList.remove('show');
      });
    });
  }
  
  // Close menu when clicking outside (optional)
  document.addEventListener('click', function(event) {
    if (!navbarMenu.contains(event.target) && !hamburgerBtn.contains(event.target)) {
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