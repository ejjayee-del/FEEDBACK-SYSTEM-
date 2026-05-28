<?php
// user_navbar.php — updated warm illustrated-app design
// Includes: top navbar + fixed bottom navigation bar with theme toggle
require_once __DIR__ . '/../database/database.php';
$unread = getUnreadNotificationCount((int)$_SESSION['user_id'], $conn);
$rank   = getUserRank((int)$_SESSION['user_id'], $conn);
$badge  = getBadgeForRank($rank);

// Detect active page for bottom nav highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$is_dashboard = ($current_page === 'dashboard.php');
$is_activity  = ($current_page === 'my_comments.php');
$is_leaderboard = ($current_page === 'leaderboard.php');
?>
<!-- ═══ TOP NAVBAR ═══════════════════════════════════════════ -->
<nav class="navbar" id="mainNavbar">
  <a href="<?= getBaseUrl() ?>/user/dashboard.php" class="navbar-brand">💬 FeedbackHub</a>

  <div class="navbar-menu">
    <a href="<?= getBaseUrl() ?>/user/leaderboard.php">🏆 Leaderboard</a>
    <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($_SESSION['username']) ?>">👤 Profile</a>

    <!-- Notification bell -->
    <div class="notif-wrapper" style="position:relative;">
      <button class="post-btn notif-bell-btn" id="notifBellBtn" title="Notifications" style="min-height:44px;min-width:44px;justify-content:center;">
        🔔<?php if ($unread > 0): ?><span class="notif-dot"><?= $unread ?></span><?php endif; ?>
      </button>
      <div class="notif-dropdown" id="notifDropdown" style="display:none;"></div>
    </div>

    <!-- User badge -->
    <div class="user-badge">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
      <span><?= htmlspecialchars($_SESSION['username']) ?></span>
      <?php if ($badge): echo renderBadgePill($badge); endif; ?>
    </div>

    <button id="themeToggle" class="theme-toggle-btn" data-theme-toggle aria-label="Toggle light/dark mode">🌙</button>
    <a href="<?= getBaseUrl() ?>/auth/user_logout.php" class="btn btn-danger btn-sm">Logout</a>
  </div>
</nav>

<nav class="bottom-nav" role="navigation" aria-label="Main navigation">

  <!-- Coloring (placeholder) -->
  <a href="#" class="bottom-nav-item <?= (!$is_dashboard && !$is_activity) ? '' : '' ?>"
     title="Coloring – coming soon" aria-label="Coloring feature coming soon">
    <span class="nav-icon" aria-hidden="true">🎨</span>
    <span class="bottom-nav-label">Coloring</span>
  </a>

  <!-- Home / Feed -->
  <a href="<?= getBaseUrl() ?>/user/dashboard.php"
     class="bottom-nav-item <?= $is_dashboard ? 'active' : '' ?>"
     title="Home feed" aria-label="Home feed">
    <span class="nav-icon" aria-hidden="true">🏠</span>
    <span class="bottom-nav-label">Home</span>
  </a>

  <!-- Theme Toggle (center) -->
  <div class="bottom-nav-toggle" role="group" aria-label="Theme toggle">
    <span class="toggle-icon theme-icon-sun" data-theme-icon="sun" aria-hidden="true">☀️</span>
    <button class="theme-toggle-switch"
            id="themeToggle"
            data-theme-toggle
            aria-label="Toggle light/dark mode"
            role="switch"></button>
    <span class="toggle-icon theme-icon-moon" data-theme-icon="moon" aria-hidden="true">🌙</span>
  </div>

  <!-- Activity / My Comments -->
  <a href="<?= getBaseUrl() ?>/user/my_comments.php"
     class="bottom-nav-item <?= $is_activity ? 'active' : '' ?>"
     title="My comments &amp; activity" aria-label="Activity">
    <span class="nav-icon" aria-hidden="true">
      💬<?php if ($unread > 0): ?><sup style="font-size:10px;color:var(--danger);"><?= $unread ?></sup><?php endif; ?>
    </span>
    <span class="bottom-nav-label">Activity</span>
  </a>

  <!-- Profile shortcut -->
  <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($_SESSION['username']) ?>"
     class="bottom-nav-item"
     title="My profile" aria-label="My profile">
    <span class="nav-icon" aria-hidden="true">👤</span>
    <span class="bottom-nav-label">Profile</span>
  </a>

</nav>
