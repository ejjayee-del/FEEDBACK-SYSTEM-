<?php
require_once '../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';
requireAdmin();

$active_page = 'users';

$editUser = null;
$editError = '';
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT user_id, username, anonymous_name, school_id, status FROM users WHERE user_id = ? AND role='user'");
    $stmt->bind_param('i', $uid = intval($_GET['edit']));
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$editUser) {
        header('Location: manage_users.php'); exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user_id']) && is_numeric($_POST['edit_user_id'])) {
    $uid = intval($_POST['edit_user_id']);
    $newUsername = sanitize($_POST['username'] ?? '');
    $newSchoolId = sanitize($_POST['school_id'] ?? '');

    if ($newUsername === '' || $newSchoolId === '') {
        $editError = 'Both username and school ID are required.';
    } else {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
        $stmt->bind_param('si', $newUsername, $uid);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $editError = 'Username already taken.';
        }
        $stmt->close();
    }

    if (!$editError) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE school_id = ? AND user_id != ?");
        $stmt->bind_param('si', $newSchoolId, $uid);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $editError = 'School ID already assigned to another student.';
        }
        $stmt->close();
    }

    if (!$editError) {
        $upd = $conn->prepare("UPDATE users SET username = ?, anonymous_name = ?, school_id = ? WHERE user_id = ? AND role = 'user'");
        $upd->bind_param('sssi', $newUsername, $newUsername, $newSchoolId, $uid);
        if ($upd->execute()) {
            header('Location: manage_users.php?msg=updated'); exit();
        }
        $editError = 'Update failed. Please try again.';
        $upd->close();
    }
}

// Toggle status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $uid = intval($_GET['toggle']);
    $conn->query("UPDATE users SET status = IF(status='active','inactive','active') WHERE user_id=$uid AND role='user'");
    header('Location: manage_users.php'); exit();
}

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $uid = intval($_GET['delete']);
    $del = $conn->prepare("DELETE FROM users WHERE user_id=? AND role='user'");
    $del->bind_param('i', $uid); $del->execute(); $del->close();
    header('Location: manage_users.php?msg=deleted'); exit();
}

$search = sanitize($_GET['search'] ?? '');
$where  = '';
if ($search) {
    $s = $conn->real_escape_string($search);
    $where = "AND (u.username LIKE '%$s%' OR u.anonymous_name LIKE '%$s%' OR u.school_id LIKE '%$s%')";
}

$users = $conn->query("
    SELECT u.user_id, u.username, u.anonymous_name, u.school_id,
           u.total_comments, u.status, u.created_at,
           RANK() OVER (ORDER BY u.total_comments DESC) AS overall_rank
    FROM users u
    WHERE u.role='user' $where
    ORDER BY u.total_comments DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users – FeedbackHub Admin</title>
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
            --error-bg: #f8d7da;
            --error-text: #721c24;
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
            --error-bg: #721c24;
            --error-text: #f8d7da;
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
            
            .users-table {
                display: block;
                overflow-x: auto;
            }
            
            .admin-card-body {
                padding: 20px;
            }
            
            .admin-card-header {
                padding: 15px 20px;
            }
            
            .page-header {
                padding: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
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
        
        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-primary);
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 14px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(24, 119, 242, 0.1);
        }
        
        /* Search Form */
        .search-form {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 1;
            min-width: 200px;
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 14px;
        }
        
        .search-input:focus {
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
        
        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: var(--success-bg);
            color: var(--success-text);
        }
        
        .alert-error {
            background: var(--error-bg);
            color: var(--error-text);
        }
        
        /* Users Table */
        .users-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .users-table th,
        .users-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .users-table th {
            font-weight: 600;
            color: var(--text-secondary);
            background: rgba(0,0,0,0.02);
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #e6f4ea;
            color: #137333;
        }
        
        .status-inactive {
            background: #fce8e6;
            color: #c5221f;
        }
        
        [data-theme='dark'] .status-active {
            background: rgba(19, 115, 51, 0.2);
            color: #4caf50;
        }
        
        [data-theme='dark'] .status-inactive {
            background: rgba(197, 34, 31, 0.2);
            color: #ef5350;
        }
        
        .rank-number {
            font-weight: 700;
            font-size: 14px;
        }
        
        .username-link {
            color: var(--accent);
            text-decoration: none;
            font-weight: 600;
        }
        
        .username-link:hover {
            text-decoration: underline;
        }
        
        .school-id {
            font-family: monospace;
            font-size: 13px;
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
        <h1>👥 Student Users</h1>
        <p>Audit trail: username → school ID mapping. Never exposed to students.</p>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
        <div class="alert alert-success">✅ User updated successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-success">✅ User deleted successfully.</div>
    <?php endif; ?>

    <?php if ($editUser): ?>
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>✏️ Edit Student</h2>
        </div>
        <div class="admin-card-body">
            <?php if ($editError): ?>
                <div class="alert alert-error"><?= htmlspecialchars($editError) ?></div>
            <?php endif; ?>
            <form method="POST" action="manage_users.php">
                <input type="hidden" name="edit_user_id" value="<?= (int)$editUser['user_id'] ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? $editUser['username']) ?>">
                </div>
                <div class="form-group">
                    <label>School ID</label>
                    <input type="text" name="school_id" required value="<?= htmlspecialchars($_POST['school_id'] ?? $editUser['school_id']) ?>">
                </div>
                <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                    <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                    <a href="manage_users.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="admin-card">
        <div class="admin-card-body">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" 
                       placeholder="Search username, anon name, school ID..."
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">🔍 Search</button>
                <?php if ($search): ?>
                    <a href="manage_users.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Users List -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2>📋 All Students (<?= count($users) ?>)</h2>
        </div>
        <div class="admin-card-body" style="overflow-x: auto;">
            <?php if (empty($users)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 40px;">No students found.</p>
            <?php else: ?>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Username</th>
                            <th>Anon Name (Public)</th>
                            <th>School ID 🔒</th>
                            <th>Badge</th>
                            <th>Comments</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u):
                            $rank = (int)$u['overall_rank'];
                            $badgeData = function_exists('getBadgeForRank') ? getBadgeForRank($rank) : null;
                        ?>
                        <tr style="<?= $u['status'] === 'inactive' ? 'opacity: 0.6;' : ''; ?>">
                            <td><span class="rank-number">#<?= $rank ?></span></td>
                            <td>
                                <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($u['username']) ?>"
                                   class="username-link">
                                    <?= htmlspecialchars($u['username']) ?>
                                </a>
                             </div>
                            <td><?= htmlspecialchars($u['anonymous_name']) ?></td>
                            <td><span class="school-id"><?= htmlspecialchars($u['school_id'] ?? '–') ?></span></td>
                            <td class="badge-cell">
                                <?php if ($badgeData && is_array($badgeData)): ?>
                                    <span class="status-badge" style="background: <?= $badgeData['bg'] ?>; color: <?= $badgeData['color'] ?>;">
                                        <?= htmlspecialchars($badgeData['name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); font-size: 12px;">–</span>
                                <?php endif; ?>
                             </div>
                            <td><strong><?= $u['total_comments'] ?></strong></td>
                            <td>
                                <span class="status-badge <?= $u['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                                    <?= ucfirst($u['status']) ?>
                                </span>
                             </div>
                            <td style="font-size: 12px; color: var(--text-secondary);"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                            <td class="action-buttons">
                                <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($u['username']) ?>"
                                   class="btn btn-sm" style="background: rgba(24, 119, 242, 0.1); color: var(--accent);">
                                    📊 Profile
                                </a>
                                <a href="manage_users.php?edit=<?= $u['user_id'] ?>"
                                   class="btn btn-sm btn-secondary">
                                    ✏️ Edit
                                </a>
                                <a href="manage_users.php?toggle=<?= $u['user_id'] ?>"
                                   class="btn btn-sm btn-secondary"
                                   onclick="return confirm('Toggle account status?')">
                                    <?= $u['status'] === 'active' ? '🚫 Deactivate' : '✅ Activate' ?>
                                </a>
                                <a href="manage_users.php?delete=<?= $u['user_id'] ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Permanently delete this user and all their comments?')">
                                    🗑️ Delete
                                </a>
                             </div>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                <table>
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