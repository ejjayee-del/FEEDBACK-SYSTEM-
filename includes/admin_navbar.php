<?php
// admin_navbar.php
?>
<nav class="navbar" id="mainNavbar">
    <a href="<?= getBaseUrl() ?>/admin/dashboard.php" class="navbar-brand">
        <!-- Debug: Check if this text appears -->
        <?php echo "<!-- DEBUG: Image path is: " . getBaseUrl() . "/assets/images/logo.png -->"; ?>
        
        <img src="<?= getBaseUrl() ?>/assets/images/logo.png" alt="Logo" class="navbar-logo" 
             onerror="console.log('Logo failed to load'); this.style.border='2px solid red';">
        FeedbackHub Admin
    </a>
    <div class="navbar-menu">
        <a href="<?= getBaseUrl() ?>/admin/dashboard.php">📊 Dashboard</a>
        <a href="<?= getBaseUrl() ?>/admin/manage_posts.php">📝 Posts</a>
        <a href="<?= getBaseUrl() ?>/admin/manage_users.php">👥 Users</a>
        <a href="<?= getBaseUrl() ?>/admin/leaderboard.php">🏆 Leaderboard</a>
        <a href="<?= getBaseUrl() ?>/admin/manage_categories.php">🏷️ Categories</a>
        <a href="<?= getBaseUrl() ?>/admin/view_feedback.php">💬 Feedback</a>
        <button class="post-btn" id="themeToggle" title="Toggle dark/light mode">🌓</button>
        <div class="user-badge">
            <div class="user-avatar admin-badge">A</div>
            <span>Admin</span>
        </div>
        <a href="<?= getBaseUrl() ?>/auth/admin_logout.php" class="btn btn-danger btn-sm">🚪 Logout</a>
    </div>
</nav>

