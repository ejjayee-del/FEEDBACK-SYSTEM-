<?php
require_once '../includes/user_session.php';
require_once __DIR__ . '/../database/database.php';
requireUser();

$uid = (int)$_SESSION['user_id'];
$username_display = htmlspecialchars($_SESSION['username']);
$first_name = explode(' ', $username_display)[0];

// Get user rank
$rank_stmt = $conn->prepare("
    SELECT COUNT(*) + 1 as rank 
    FROM users 
    WHERE total_comments > (SELECT total_comments FROM users WHERE user_id = ?) AND role = 'user' AND status = 'active'
");
$rank_stmt->bind_param('i', $uid);
$rank_stmt->execute();
$rank_result = $rank_stmt->get_result();
$rank = $rank_result->fetch_assoc()['rank'] ?? 0;
$rank_stmt->close();

// Get user avatar
$avatar_stmt = $conn->prepare("SELECT avatar FROM users WHERE user_id = ?");
$avatar_stmt->bind_param('i', $uid);
$avatar_stmt->execute();
$user_avatar = $avatar_stmt->get_result()->fetch_assoc();
$avatar_stmt->close();
$avatar_url = $user_avatar['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $user_avatar['avatar'] : null;

// Get badge based on rank
function getBadge($rank) {
    if ($rank <= 0) return null;
    if ($rank == 1) return ['name' => '🥇 Gold Contributor', 'color' => '#ffd700', 'bg' => '#ffd70020'];
    if ($rank == 2) return ['name' => '🥈 Silver Contributor', 'color' => '#c0c0c0', 'bg' => '#c0c0c020'];
    if ($rank == 3) return ['name' => '🥉 Bronze Contributor', 'color' => '#cd7f32', 'bg' => '#cd7f3220'];
    if ($rank <= 10) return ['name' => '⭐ Top 10 Commenter', 'color' => '#2563eb', 'bg' => '#2563eb20'];
    if ($rank <= 100) return ['name' => '📝 Commenter', 'color' => '#64748b', 'bg' => '#f1f5f9'];
    return ['name' => '🌱 Rising Star', 'color' => '#2ecc71', 'bg' => '#2ecc7120'];
}

$badge = getBadge($rank);

// Get user's comments with reply counts
$stmt = $conn->prepare("
    SELECT c.comment_id, c.comment_text, c.created_at, c.is_anonymous,
           p.title AS post_title, p.post_id,
           (SELECT COUNT(*) FROM comments WHERE parent_comment_id = c.comment_id) AS reply_count
    FROM comments c
    JOIN posts p ON c.post_id = p.post_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->bind_param('i', $uid);
$stmt->execute();
$my_comments = $stmt->get_result();
$stmt->close();

// Get total comment count
$total_stmt = $conn->prepare("SELECT total_comments FROM users WHERE user_id = ?");
$total_stmt->bind_param('i', $uid);
$total_stmt->execute();
$total_count = $total_stmt->get_result()->fetch_assoc()['total_comments'] ?? 0;
$total_stmt->close();

// Get category breakdown (simplified version without helper function)
$cat_stmt = $conn->prepare("
    SELECT c.name, c.icon, COUNT(*) as comment_count
    FROM comments cm
    JOIN post_categories pc ON cm.post_id = pc.post_id
    JOIN categories c ON pc.category_id = c.category_id
    WHERE cm.user_id = ?
    GROUP BY c.category_id
    ORDER BY comment_count DESC
    LIMIT 5
");
$cat_stmt->bind_param('i', $uid);
$cat_stmt->execute();
$topCats = $cat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cat_stmt->close();

$maxCat = !empty($topCats) ? max(array_column($topCats, 'comment_count')) : 1;

// Get avatar for navbar
$nav_avatar_stmt = $conn->prepare("SELECT avatar FROM users WHERE user_id = ?");
$nav_avatar_stmt->bind_param('i', $uid);
$nav_avatar_stmt->execute();
$nav_avatar = $nav_avatar_stmt->get_result()->fetch_assoc();
$nav_avatar_url = $nav_avatar['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $nav_avatar['avatar'] : null;
$nav_avatar_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>My Comments – FeedbackHub</title>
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
            --button-bg: #e4e6ea;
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
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
            
            .two-column {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .stats-grid {
                gap: 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .comments-table {
                display: block;
                overflow-x: auto;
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
            
            .page-header {
                padding: 24px;
                text-align: center;
            }
            
            .admin-card-body {
                padding: 20px;
            }
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 28px 24px;
        }

        /* Page Header */
        .page-header {
            background: var(--bg-surface);
            border-radius: var(--radius-lg);
            padding: 32px 36px;
            margin-bottom: 32px;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-md);
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--text-primary), var(--accent));
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
        }

        .page-header p {
            color: var(--text-muted);
            font-size: 14px;
        }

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
            border: 1px solid var(--border-light);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 800;
            color: var(--accent);
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-secondary);
        }

        /* Two Column Layout */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        /* Admin Cards */
        .admin-card {
            background: var(--bg-surface);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            border: 1px solid var(--border-light);
        }

        .admin-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .admin-card-header {
            padding: 20px 25px 15px 25px;
            border-bottom: 1px solid var(--border-light);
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

        /* Badge */
        .rank-badge {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 40px;
            font-size: 18px;
            font-weight: 700;
        }

        /* Analytics Bar */
        .analytics-bar-bg {
            background: var(--border-light);
            border-radius: 6px;
            height: 10px;
            overflow: hidden;
        }

        .analytics-bar-fill {
            height: 10px;
            border-radius: 6px;
            background: var(--accent);
            transition: width 0.6s ease;
        }

        /* Comments Table */
        .comments-table {
            width: 100%;
            border-collapse: collapse;
        }

        .comments-table th,
        .comments-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-light);
        }

        .comments-table th {
            font-weight: 600;
            color: var(--text-secondary);
            background: rgba(0,0,0,0.02);
        }

        .post-link {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
        }

        .post-link:hover {
            text-decoration: underline;
        }

        .visibility-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }

        .visibility-anonymous {
            background: rgba(37, 99, 235, 0.1);
            color: var(--accent);
        }

        .visibility-named {
            background: var(--border-light);
            color: var(--text-secondary);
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

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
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
            background: var(--bg-primary);
            color: var(--text-primary);
            border: 1px solid var(--border-light);
        }

        .btn-secondary:hover {
            background: var(--accent-soft);
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Avatar in Your Badge Card */
        .badge-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 16px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-hover));
        }

        .badge-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .badge-avatar .initials {
            font-size: 32px;
            font-weight: 700;
            color: white;
        }
    </style>
</head>
<body>

<!-- Navbar -->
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
        <a href="dashboard.php">🏠 Home</a>
        <a href="profile.php">👤 Profile</a>
        <a href="leaderboard.php">🏆 Leaderboard</a>
        <a href="my_comments.php" class="active">💬 My Activity</a>
        <div class="user-badge">
            <div class="user-avatar">
                <?php if ($nav_avatar_url): ?>
                    <img src="<?= $nav_avatar_url ?>" alt="Avatar">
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
        <h1>💬 My Activity</h1>
        <p>Your comment history and topic analytics</p>
    </div>

    <!-- Stats row -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">💬</div>
            <div class="stat-number"><?= $total_count ?></div>
            <div class="stat-label">Total Comments</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🏆</div>
            <div class="stat-number"><?= $rank ? '#' . $rank : '–' ?></div>
            <div class="stat-label">Overall Rank</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🏷️</div>
            <div class="stat-number"><?= count($topCats) ?></div>
            <div class="stat-label">Topics Engaged</div>
        </div>
    </div>

    <div class="two-column">
        <!-- Badge -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>🏅 Your Badge</h2>
            </div>
            <div class="admin-card-body" style="text-align: center;">
                <div class="badge-avatar">
                    <?php if ($avatar_url): ?>
                        <img src="<?= $avatar_url ?>" alt="Avatar">
                    <?php else: ?>
                        <div class="initials"><?= strtoupper(substr($first_name, 0, 1)) ?></div>
                    <?php endif; ?>
                </div>
                <?php if ($badge && is_array($badge)): ?>
                    <div class="rank-badge" style="background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>;">
                        <?= htmlspecialchars($badge['name']) ?>
                    </div>
                    <p style="margin-top: 12px; color: var(--text-secondary); font-size: 13px;">
                        Ranked #<?= $rank ?> overall
                    </p>
                <?php else: ?>
                    <p style="color: var(--text-secondary);">Post more comments to earn a badge!</p>
                <?php endif; ?>
                <a href="leaderboard.php" class="btn btn-secondary btn-sm" style="margin-top: 16px;">
                    🏆 View Leaderboard
                </a>
            </div>
        </div>

        <!-- Topic analytics -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>📊 My Topic Activity</h2>
            </div>
            <div class="admin-card-body">
                <?php if (empty($topCats)): ?>
                    <p style="color: var(--text-secondary); font-size: 14px;">Start commenting to see your topic breakdown!</p>
                <?php else: ?>
                    <?php foreach ($topCats as $cat):
                        $pct = $maxCat > 0 ? round(($cat['comment_count'] / $maxCat) * 100) : 0;
                    ?>
                        <div style="margin-bottom: 16px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 13px;">
                                <span style="font-weight: 600;"><?= htmlspecialchars($cat['icon']) ?> <?= htmlspecialchars($cat['name']) ?></span>
                                <span style="color: var(--text-muted);"><?= $cat['comment_count'] ?> comment<?= $cat['comment_count'] != 1 ? 's' : '' ?></span>
                            </div>
                            <div class="analytics-bar-bg">
                                <div class="analytics-bar-fill" style="width: <?= $pct ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Comment history -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>🕐 Comment History</h2>
        </div>
        <div class="admin-card-body" style="overflow-x: auto;">
            <?php if ($my_comments->num_rows === 0): ?>
                <div class="empty-state">
                    <div style="font-size: 48px; margin-bottom: 16px;">💬</div>
                    <h3>No comments yet</h3>
                    <p>Go to the feed and share your thoughts!</p>
                    <a href="dashboard.php" class="btn btn-primary btn-sm" style="margin-top: 16px;">Go to Feed</a>
                </div>
            <?php else: ?>
                <table class="comments-table">
                    <thead>
                        <tr>
                            <th>Post</th>
                            <th>Comment</th>
                            <th>Visibility</th>
                            <th>Replies</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($c = $my_comments->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <a href="dashboard.php#post-<?= $c['post_id'] ?>" class="post-link">
                                        <?= htmlspecialchars(substr($c['post_title'], 0, 50)) ?><?= strlen($c['post_title']) > 50 ? '…' : '' ?>
                                    </a>
                                 </div>
                                <td>
                                    <div style="font-size: 13px; color: var(--text-secondary); max-width: 300px;">
                                        "<?= htmlspecialchars(substr($c['comment_text'], 0, 80)) ?><?= strlen($c['comment_text']) > 80 ? '…' : '' ?>"
                                    </div>
                                 </div>
                                <td>
                                    <span class="visibility-badge <?= $c['is_anonymous'] ? 'visibility-anonymous' : 'visibility-named' ?>">
                                        <?= $c['is_anonymous'] ? '🔒 Anonymous' : '👤 Named' ?>
                                    </span>
                                 </div>
                                <td><?= $c['reply_count'] ?> </div>
                                <td><span style="font-size: 12px; color: var(--text-muted);"><?= date('M d, Y', strtotime($c['created_at'])) ?></span> </div>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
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