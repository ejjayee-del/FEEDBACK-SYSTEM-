<?php
require_once '../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';
requireAdmin();

$active_page = 'leaderboard';

$filter_post = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;
$all_posts   = $conn->query("SELECT post_id, title FROM posts ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$post_title  = '';

if ($filter_post > 0) {
    // Per-post leaderboard: rank users by comment count on this specific post
    $stmt = $conn->prepare("
        SELECT u.user_id, u.username, u.anonymous_name, u.total_comments AS global_comments,
               COUNT(c.comment_id) AS post_comments
        FROM comments c
        JOIN users u ON c.user_id = u.user_id
        WHERE c.post_id = ? AND u.role = 'user'
        GROUP BY u.user_id
        ORDER BY post_comments DESC
        LIMIT 100
    ");
    $stmt->bind_param('i', $filter_post);
    $stmt->execute();
    $board = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $pt = $conn->prepare("SELECT title FROM posts WHERE post_id=?");
    $pt->bind_param('i', $filter_post); $pt->execute();
    $post_title = $pt->get_result()->fetch_assoc()['title'] ?? '';
    $pt->close();
} else {
    // Overall leaderboard top 100
    $board = $conn->query("
        SELECT user_id, username, anonymous_name, total_comments,
               RANK() OVER (ORDER BY total_comments DESC) AS overall_rank
        FROM users WHERE role='user' AND status='active'
        ORDER BY total_comments DESC LIMIT 100
    ")->fetch_all(MYSQLI_ASSOC);
}

// Helper function for user rank if not already defined
if (!function_exists('getUserRank')) {
    function getUserRank($user_id, $conn) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) + 1 as rank 
            FROM users 
            WHERE total_comments > (SELECT total_comments FROM users WHERE user_id = ?)
        ");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $rank = $result->fetch_assoc()['rank'] ?? 0;
        $stmt->close();
        return $rank;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard – FeedbackHub Admin</title>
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
            
            .leaderboard-table {
                display: block;
                overflow-x: auto;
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
        
        .page-header p strong {
            color: var(--accent);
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
        
        /* Leaderboard Table */
        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .leaderboard-table th,
        .leaderboard-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .leaderboard-table th {
            font-weight: 600;
            color: var(--text-secondary);
            background: rgba(0,0,0,0.02);
        }
        
        .rank-cell {
            font-weight: 700;
        }
        
        .rank-medal {
            margin-left: 4px;
        }
        
        .username-link {
            color: var(--accent);
            text-decoration: none;
            font-size: 13px;
        }
        
        .username-link:hover {
            text-decoration: underline;
        }
        
        .badge-cell {
            min-width: 120px;
        }
        
        .comment-count {
            font-weight: 700;
            font-size: 15px;
        }
        
        .profile-btn {
            background: rgba(24, 119, 242, 0.1);
            color: var(--accent);
            font-size: 11px;
        }
        
        .profile-btn:hover {
            background: var(--accent);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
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
        <h1>🏆 <?= $filter_post ? 'Per-Post Leaderboard' : 'Overall Leaderboard' ?></h1>
        <p><?= $filter_post ? 'Rankings for: <strong>' . htmlspecialchars($post_title) . '</strong>' : 'Top 100 most active commenters across all posts' ?></p>
    </div>

    <!-- Filter Card -->
    <div class="admin-card">
        <div class="admin-card-body">
            <form method="GET" class="filter-form">
                <label class="filter-label">Per-Post View:</label>
                <select name="post_id" class="filter-select">
                    <option value="0">— Overall Leaderboard —</option>
                    <?php foreach ($all_posts as $ap): ?>
                        <option value="<?= $ap['post_id'] ?>" <?= $filter_post == $ap['post_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(substr($ap['title'], 0, 60)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">📊 View Rankings</button>
                <?php if ($filter_post): ?>
                    <a href="leaderboard.php" class="btn btn-secondary">🌍 Overall Rankings</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Leaderboard Card -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2><?= $filter_post ? '📊 Post Rankings' : '📊 Top 100 Students' ?></h2>
            <span style="font-size: 13px; color: var(--text-secondary);"><?= count($board) ?> students ranked</span>
        </div>
        <div class="admin-card-body" style="overflow-x: auto;">
            <?php if (empty($board)): ?>
                <div class="empty-state">
                    <p>No data available yet.</p>
                </div>
            <?php else: ?>
                <table class="leaderboard-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Anonymous Name</th>
                            <th>Username (Admin Only)</th>
                            <th>Badge</th>
                            <th><?= $filter_post ? 'Post Comments' : 'Total Comments' ?></th>
                            <?php if ($filter_post): ?>
                                <th>Global Total</th>
                            <?php endif; ?>
                            <th>Analytics</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($board as $i => $row):
                            $rank  = $filter_post ? ($i + 1) : (int)($row['overall_rank'] ?? $i+1);
                            $gRank = $filter_post ? getUserRank((int)$row['user_id'], $conn) : $rank;
                            $badgeData = function_exists('getBadgeForRank') ? getBadgeForRank($gRank) : null;
                            $cmt   = $filter_post ? $row['post_comments'] : $row['total_comments'];
                            
                            $medal = '';
                            if ($rank == 1) $medal = '🥇';
                            elseif ($rank == 2) $medal = '🥈';
                            elseif ($rank == 3) $medal = '🥉';
                        ?>
                        <tr>
                            <td class="rank-cell">
                                <strong>#<?= $rank ?></strong>
                                <?php if ($medal): ?>
                                    <span class="rank-medal"><?= $medal ?></span>
                                <?php endif; ?>
                             </div>
                            <td><?= htmlspecialchars($row['anonymous_name']) ?></td>
                            <td>
                                <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($row['username']) ?>"
                                   class="username-link">
                                    <?= htmlspecialchars($row['username']) ?>
                                </a>
                             </div>
                            <td class="badge-cell">
                                <?php if ($badgeData && is_array($badgeData)): ?>
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; background: <?= $badgeData['bg'] ?>; color: <?= $badgeData['color'] ?>;">
                                        <?= htmlspecialchars($badgeData['name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); font-size: 12px;">–</span>
                                <?php endif; ?>
                             </div>
                            <td><span class="comment-count"><?= $cmt ?></span> </div>
                            <?php if ($filter_post): ?>
                                <td><?= $row['global_comments'] ?></td>
                            <?php endif; ?>
                            <td>
                                <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($row['username']) ?>"
                                   class="btn btn-sm profile-btn">
                                    📊 View Profile
                                </a>
                             </div>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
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