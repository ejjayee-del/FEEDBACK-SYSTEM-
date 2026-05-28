<?php
require_once '../includes/user_session.php';
require_once __DIR__ . '/../database/database.php';
requireUser();

$uid = (int)$_SESSION['user_id'];
$username_display = htmlspecialchars($_SESSION['username']);
$first_name = explode(' ', $username_display)[0];

// Get top 100 with avatar
$top = $conn->query("
    SELECT user_id, username, anonymous_name, avatar, total_comments,
           RANK() OVER (ORDER BY total_comments DESC) AS overall_rank
    FROM users
    WHERE role='user' AND status='active'
    ORDER BY total_comments DESC
    LIMIT 100
");

// Get current user rank and avatar
$myRank = getUserRank($uid, $conn);
$myBadge = getBadgeForRank($myRank);

$stmt = $conn->prepare("SELECT total_comments, avatar FROM users WHERE user_id=?");
$stmt->bind_param('i', $uid); 
$stmt->execute();
$myRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

$myAvatarUrl = $myRow['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $myRow['avatar'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Leaderboard – FeedbackHub</title>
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
            --gold: #ffd700;
            --silver: #c0c0c0;
            --bronze: #cd7f32;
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
            
            .leaderboard-table th,
            .leaderboard-table td {
                padding: 10px 12px;
            }
            
            .user-cell {
                gap: 8px;
            }
            
            .user-avatar-small {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }
            
            .badge-cell {
                min-width: 100px;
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
            
            .your-rank-header {
                flex-direction: column;
                text-align: center;
            }
            
            .your-rank-stats {
                justify-content: center;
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
            margin-bottom: 28px;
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

        /* Your Rank Card */
        .your-rank-card {
            background: linear-gradient(135deg, var(--bg-surface), var(--accent-soft));
            border-radius: var(--radius-md);
            padding: 24px;
            margin-bottom: 28px;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-md);
        }

        .your-rank-header {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .your-rank-avatar {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent-hover));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            color: white;
            overflow: hidden;
        }

        .your-rank-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .your-rank-info h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .your-rank-stats {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .rank-stat {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .rank-stat strong {
            color: var(--accent);
            font-size: 18px;
        }

        /* Leaderboard Card */
        .leaderboard-card {
            background: var(--bg-surface);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .leaderboard-header {
            padding: 20px 25px 15px 25px;
            border-bottom: 1px solid var(--border-light);
        }

        .leaderboard-header h2 {
            font-size: 18px;
            font-weight: 600;
        }

        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
        }

        .leaderboard-table th,
        .leaderboard-table td {
            padding: 14px 20px;
            text-align: left;
            border-bottom: 1px solid var(--border-light);
        }

        .leaderboard-table th {
            font-weight: 600;
            color: var(--text-secondary);
            background: rgba(0,0,0,0.02);
        }

        .rank-cell {
            font-weight: 700;
            width: 70px;
        }

        .rank-1 { color: var(--gold); font-size: 20px; }
        .rank-2 { color: var(--silver); font-size: 18px; }
        .rank-3 { color: var(--bronze); font-size: 18px; }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar-small {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--accent);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            overflow: hidden;
        }

        .user-avatar-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-name {
            font-weight: 600;
            color: var(--accent);
            text-decoration: none;
        }

        .user-name:hover {
            text-decoration: underline;
        }

        .you-badge {
            background: var(--warning);
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 8px;
        }

        .badge-cell {
            min-width: 140px;
        }

        .badge-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .comment-count {
            font-weight: 700;
            color: var(--accent);
        }

        .highlight-row {
            background: rgba(245, 158, 11, 0.1);
            border-left: 3px solid var(--warning);
        }

        body.dark .highlight-row {
            background: rgba(245, 158, 11, 0.2);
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
        <a href="dashboard.php">🏠 Home</a>
        <a href="../profile/view.php?username=<?= urlencode($_SESSION['username']) ?>">👤 Profile</a>
        <a href="leaderboard.php" class="active">🏆 Leaderboard</a>
        <a href="my_comments.php">💬 My Activity</a>
        <?php
        // Get avatar for navbar
        $nav_avatar_query = $conn->prepare("SELECT avatar FROM users WHERE user_id = ?");
        $nav_avatar_query->bind_param('i', $uid);
        $nav_avatar_query->execute();
        $nav_avatar = $nav_avatar_query->get_result()->fetch_assoc();
        $nav_avatar_url = $nav_avatar['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $nav_avatar['avatar'] : null;
        $nav_avatar_query->close();
        ?>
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
        <h1>🏆 Leaderboard</h1>
        <p>Top 100 most active commenters</p>
    </div>

    <!-- Your Rank Card -->
    <div class="your-rank-card">
        <div class="your-rank-header">
            <div class="your-rank-avatar">
                <?php if ($myAvatarUrl): ?>
                    <img src="<?= $myAvatarUrl ?>" alt="Avatar">
                <?php else: ?>
                    <?= strtoupper(substr($first_name, 0, 1)) ?>
                <?php endif; ?>
            </div>
            <div class="your-rank-info">
                <h3>Your Standing</h3>
                <div class="your-rank-stats">
                    <div class="rank-stat">
                        Rank: <strong>#<?= $myRank ?: '?' ?></strong>
                    </div>
                    <div class="rank-stat">
                        Comments: <strong><?= $myRow['total_comments'] ?? 0 ?></strong>
                    </div>
                </div>
                <?php if ($myBadge && is_array($myBadge)): ?>
                    <div style="margin-top: 8px;">
                        <span class="badge-pill" style="background: <?= $myBadge['bg'] ?>; color: <?= $myBadge['color'] ?>;">
                            <?= htmlspecialchars($myBadge['name']) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Leaderboard Table -->
    <div class="leaderboard-card">
        <div class="leaderboard-header">
            <h2>📊 Top 100 Students</h2>
        </div>
        <div style="overflow-x: auto;">
            <table class="leaderboard-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Badge</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $top->fetch_assoc()):
                        $r = (int)$row['overall_rank'];
                        $badgeData = getBadgeForRank($r);
                        $isMe = $row['user_id'] == $uid;
                        $avatarUrl = $row['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $row['avatar'] : null;
                        
                        $rankClass = '';
                        $rankIcon = '';
                        if ($r == 1) {
                            $rankClass = 'rank-1';
                            $rankIcon = '🥇';
                        } elseif ($r == 2) {
                            $rankClass = 'rank-2';
                            $rankIcon = '🥈';
                        } elseif ($r == 3) {
                            $rankClass = 'rank-3';
                            $rankIcon = '🥉';
                        }
                    ?>
                        <tr class="<?= $isMe ? 'highlight-row' : '' ?>">
                            <td class="rank-cell">
                                <span class="<?= $rankClass ?>">
                                    <?= $rankIcon ?> #<?= $r ?>
                                </span>
                            </div>
                            <td>
                                <div class="user-cell">
                                    <div class="user-avatar-small">
                                        <?php if ($avatarUrl): ?>
                                            <img src="<?= $avatarUrl ?>" alt="Avatar">
                                        <?php else: ?>
                                            <?= strtoupper(substr($row['anonymous_name'], 0, 1)) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($row['username']) ?>" class="user-name">
                                            <?= htmlspecialchars($row['anonymous_name']) ?>
                                        </a>
                                        <?php if ($isMe): ?>
                                            <span class="you-badge">You</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                             </div>
                            <td class="badge-cell">
                                <?php if ($badgeData && is_array($badgeData)): ?>
                                    <span class="badge-pill" style="background: <?= $badgeData['bg'] ?>; color: <?= $badgeData['color'] ?>;">
                                        <?= htmlspecialchars($badgeData['name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 12px;">–</span>
                                <?php endif; ?>
                             </div>
                            <td class="comment-count"><?= $row['total_comments'] ?> </div>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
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