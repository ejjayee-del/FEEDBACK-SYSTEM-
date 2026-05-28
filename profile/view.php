<?php
/**
 * profile/view.php
 * Public profile – viewable by any logged-in user (student or admin).
 * Shows: username, anonymous_name, badge, rank, total_comments, top categories.
 * Never exposes school_id.
 */

// Try user session first, then admin
$sessionStarted = false;
if (isset($_COOKIE['USER_SESSION'])) {
    session_name('USER_SESSION'); session_start();
    if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'user') $sessionStarted = true;
    else { session_write_close(); $_SESSION = []; }
}
if (!$sessionStarted && isset($_COOKIE['ADMIN_SESSION'])) {
    session_name('ADMIN_SESSION'); session_start();
    if (isset($_SESSION['admin_id']) && $_SESSION['role'] === 'admin') $sessionStarted = true;
}
if (!$sessionStarted) {
    header('Location: /feedback_system/index.php'); exit();
}

require_once '../includes/helpers.php';
require_once __DIR__ . '/../database/database.php';

$viewerRole = $_SESSION['role'];
$targetUser = sanitize($_GET['username'] ?? '');

if (empty($targetUser)) { header('Location: /feedback_system/index.php'); exit(); }

// Fetch target user (never expose school_id)
$stmt = $conn->prepare("
    SELECT user_id, username, anonymous_name, avatar, total_comments, role, status, created_at
    FROM users WHERE username=? AND role='user'
");
$stmt->bind_param('s', $targetUser);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$profile) { ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Not Found</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .error-card { background: white; border-radius: 24px; padding: 48px; text-align: center; max-width: 400px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05); }
        .error-card h2 { font-size: 28px; margin-bottom: 12px; }
        .btn { display: inline-block; padding: 12px 24px; background: #2563eb; color: white; text-decoration: none; border-radius: 40px; margin-top: 20px; }
    </style>
</head>
<body>
<div class="error-card">
    <div style="font-size: 64px; margin-bottom: 16px;">👤</div>
    <h2>User not found</h2>
    <p style="color: #64748b;">The user you're looking for doesn't exist.</p>
    <a href="javascript:history.back()" class="btn">← Go Back</a>
</div>
</body>
</html>
<?php exit(); }

$profileUid  = (int)$profile['user_id'];
$rank        = getUserRank($profileUid, $conn);
$badgeData   = getBadgeForRank($rank);
$topCats     = getUserCategoryBreakdown($profileUid, $conn, 5);

// Get max comment count for bar scaling
$maxCat = !empty($topCats) ? max(array_column($topCats, 'comment_count')) : 1;

// Is this the viewer's own profile?
$isOwn = ($viewerRole === 'user' && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $profileUid);

// Back link
$backUrl = ($viewerRole === 'admin')
    ? getBaseUrl() . '/admin/manage_users.php'
    : getBaseUrl() . '/user/dashboard.php';

$first_name = explode(' ', $profile['username'])[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= htmlspecialchars($profile['username']) ?>'s Profile – FeedbackHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --bg-primary: #f8fafc;
            --bg-surface: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --accent-soft: #eff6ff;
            --button-bg: #e4e6ea;
            --danger: #dc2626;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1);
            --radius-lg: 24px;
            --radius-md: 16px;
            --radius-sm: 12px;
        }

        body.dark {
            --bg-primary: #0f172a;
            --bg-surface: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --border-light: #334155;
            --accent-soft: #1e293b;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.5;
            min-height: 100vh;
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
        }
        body.dark .navbar { background: rgba(30, 41, 59, 0.95); }
        .navbar-left { display: flex; align-items: center; gap: 20px; }
        .navbar-brand { display: inline-flex; align-items: center; gap: 12px; font-weight: 700; font-size: 20px; color: var(--text-primary); text-decoration: none; }
        .navbar-logo { height: 35px; width: auto; }
        .theme-toggle-btn { width: 44px; height: 44px; border-radius: 50%; border: 1px solid var(--border-light); background: var(--bg-surface); color: var(--text-primary); display: grid; place-items: center; font-size: 24px; cursor: pointer; }
        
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
        .hamburger-btn:hover { background: var(--button-bg); }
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
        .hamburger-btn.open .hamburger-icon span:nth-child(1) { transform: translateY(11px) rotate(45deg); }
        .hamburger-btn.open .hamburger-icon span:nth-child(2) { opacity: 0; }
        .hamburger-btn.open .hamburger-icon span:nth-child(3) { transform: translateY(-11px) rotate(-45deg); }
        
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
        body.dark .navbar-menu a { background: rgba(255,255,255,0.08); }
        .navbar-menu a:hover { transform: translateY(-2px); background: var(--bg-primary); color: var(--text-primary); }
        .navbar-menu a.active { background: var(--accent); color: white; }
        
        .user-badge { display: flex; align-items: center; gap: 10px; padding: 8px 16px; background: var(--accent-soft); border-radius: 40px; border: 1px solid var(--border-light); }
        .user-avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--accent); color: white; display: grid; place-items: center; font-weight: 700; overflow: hidden; }
        .user-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .logout-btn { background: var(--danger) !important; color: white !important; }
        .logout-btn:hover { background: #b91c1c !important; }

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
            .profile-card { padding: 24px; }
            .profile-avatar { width: 80px; height: 80px; font-size: 36px; }
            .stats-grid { gap: 20px; }
            .navbar-logo { height: 28px; }
            .navbar-brand { font-size: 16px; }
            .theme-toggle-btn { width: 40px; height: 40px; font-size: 20px; }
        }

        .main-container { max-width: 1000px; margin: 0 auto; padding: 28px 24px; }
        
        .back-link { display: inline-flex; align-items: center; gap: 6px; color: var(--accent); text-decoration: none; font-size: 14px; margin-bottom: 20px; }
        .back-link:hover { text-decoration: underline; }
        
        .profile-card { background: var(--bg-surface); border-radius: var(--radius-lg); padding: 40px; margin-bottom: 24px; border: 1px solid var(--border-light); box-shadow: var(--shadow-md); }
        .profile-avatar { width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, var(--accent), var(--accent-hover)); color: white; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; overflow: hidden; }
        .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .profile-header h1 { font-size: 28px; font-weight: 700; text-align: center; margin-bottom: 8px; }
        .anonymous-name { text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 20px; }
        
        .stats-grid { display: flex; justify-content: center; gap: 40px; flex-wrap: wrap; margin: 20px 0; }
        .stat-item { text-align: center; }
        .stat-number { font-size: 28px; font-weight: 800; color: var(--accent); }
        .stat-label { font-size: 12px; color: var(--text-muted); }
        
        .rank-badge { display: inline-block; padding: 8px 20px; border-radius: 40px; font-size: 14px; font-weight: 600; margin-bottom: 20px; text-align: center; }
        
        .info-card { background: var(--bg-surface); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; margin-bottom: 24px; }
        .info-card-header { padding: 20px 25px 15px 25px; border-bottom: 1px solid var(--border-light); }
        .info-card-header h2 { font-size: 18px; font-weight: 600; }
        .info-card-body { padding: 25px; }
        
        .category-item { margin-bottom: 16px; }
        .category-header { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 13px; }
        .category-name { font-weight: 600; }
        .analytics-bar-bg { background: var(--border-light); border-radius: 6px; height: 10px; overflow: hidden; }
        .analytics-bar-fill { height: 10px; border-radius: 6px; background: var(--accent); transition: width 0.6s ease; }
        
        .info-row { display: flex; padding: 12px 0; border-bottom: 1px solid var(--border-light); }
        .info-row:last-child { border-bottom: none; }
        .info-label { width: 130px; font-weight: 600; color: var(--text-secondary); }
        .info-value { flex: 1; color: var(--text-primary); }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="navbar-left">
        <a href="<?= getBaseUrl() ?>/user/dashboard.php" class="navbar-brand">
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
        <a href="<?= getBaseUrl() ?>/user/dashboard.php">🏠 Home</a>
        <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($_SESSION['username'] ?? '') ?>" class="active">👤 Profile</a>
        <a href="<?= getBaseUrl() ?>/user/leaderboard.php">🏆 Leaderboard</a>
        <a href="<?= getBaseUrl() ?>/user/my_comments.php">💬 My Activity</a>
        <?php
        // Get avatar for navbar
        $nav_avatar_query = $conn->prepare("SELECT avatar FROM users WHERE user_id = ?");
        $nav_avatar_query->bind_param('i', $profileUid);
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
        <a href="<?= getBaseUrl() ?>/auth/user_logout.php" class="logout-btn">🚪 Logout</a>
    </div>
</nav>

<div class="main-container">
    <a href="<?= $backUrl ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back</a>

    <!-- Profile Header -->
    <div class="profile-card">
        <?php
          $avatar_url = !empty($profile['avatar']) ? getBaseUrl() . '/assets/uploads/avatars/' . $profile['avatar'] : null;
        ?>
          <div class="profile-avatar">
              <?php if ($avatar_url): ?>
                  <img src="<?= $avatar_url ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
              <?php else: ?>
                  <?= strtoupper(substr($profile['username'], 0, 1)) ?>
              <?php endif; ?>
          </div>
        <div class="profile-header">
            <h1><?= htmlspecialchars($profile['username']) ?></h1>
            <div class="anonymous-name">
                <i class="fas fa-mask"></i> Appears as: <?= htmlspecialchars($profile['anonymous_name']) ?>
            </div>
            
            <?php if ($badgeData && is_array($badgeData)): ?>
                <div style="text-align: center;">
                    <div class="rank-badge" style="background: <?= $badgeData['bg'] ?>; color: <?= $badgeData['color'] ?>; display: inline-block;">
                        <?= htmlspecialchars($badgeData['name']) ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?= $profile['total_comments'] ?></div>
                    <div class="stat-label">Total Comments</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">#<?= $rank ?: '?' ?></div>
                    <div class="stat-label">Global Rank</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?= date('M Y', strtotime($profile['created_at'])) ?></div>
                    <div class="stat-label">Member Since</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Topic Activity -->
    <div class="info-card">
        <div class="info-card-header">
            <h2><i class="fas fa-chart-pie"></i> <?= $isOwn ? 'My' : htmlspecialchars($profile['username']) . "'s" ?> Topic Activity</h2>
        </div>
        <div class="info-card-body">
            <?php if (empty($topCats)): ?>
                <p style="color: var(--text-muted); text-align: center; padding: 20px;">No comments yet.</p>
            <?php else: ?>
                <?php foreach ($topCats as $cat): 
                    $pct = $maxCat > 0 ? round(($cat['comment_count'] / $maxCat) * 100) : 0;
                ?>
                    <div class="category-item">
                        <div class="category-header">
                            <span class="category-name"><?= htmlspecialchars($cat['icon']) ?> <?= htmlspecialchars($cat['name']) ?></span>
                            <span><?= $cat['comment_count'] ?> comment<?= $cat['comment_count'] != 1 ? 's' : '' ?></span>
                        </div>
                        <div class="analytics-bar-bg">
                            <div class="analytics-bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Account Info (only shown if viewing own profile) -->
    <?php if ($isOwn): ?>
    <div class="info-card">
        <div class="info-card-header">
            <h2><i class="fas fa-cog"></i> Account Settings</h2>
        </div>
        <div class="info-card-body">
            <div class="info-row">
                <div class="info-label">Username</div>
                <div class="info-value"><?= htmlspecialchars($profile['username']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Anonymous Name</div>
                <div class="info-value"><?= htmlspecialchars($profile['anonymous_name']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">School ID</div>
                <div class="info-value">
                    <span style="font-family: monospace;">••••••••</span>
                    <span style="font-size: 11px; color: var(--text-muted); margin-left: 8px;">
                        <i class="fas fa-lock"></i> Hidden from public
                    </span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Account Status</div>
                <div class="info-value">
                    <span style="display: inline-block; padding: 4px 12px; border-radius: 20px; background: #d4edda; color: #155724; font-size: 12px;">
                        <i class="fas fa-check-circle"></i> <?= ucfirst($profile['status']) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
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
        
        const menuLinks = navbarMenu.querySelectorAll('a');
        menuLinks.forEach(link => {
            link.addEventListener('click', function() {
                hamburgerBtn.classList.remove('open');
                navbarMenu.classList.remove('show');
            });
        });
    }
    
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