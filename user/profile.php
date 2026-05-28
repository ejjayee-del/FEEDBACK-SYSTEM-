<?php
require_once '../includes/user_session.php';
require_once __DIR__ . '/../database/database.php';

requireUser();
$uid = (int)$_SESSION['user_id'];

// Get user data
$stmt = $conn->prepare("
    SELECT u.user_id, u.username, u.anonymous_name, u.school_id, u.avatar,
           u.total_comments, u.status, u.created_at,
           (SELECT COUNT(*) + 1 FROM users WHERE total_comments > u.total_comments AND role='user' AND status='active') AS overall_rank
    FROM users u
    WHERE u.user_id = ? AND u.role = 'user'
");
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: dashboard.php');
    exit();
}

$rank = $user['overall_rank'] ?? 0;

// Get badge based on rank
function getBadge($rank) {
    if ($rank <= 0) return null;
    if ($rank == 1) return ['name' => '🥇 Gold Contributor', 'color' => '#ffd700', 'bg' => '#ffd70020'];
    if ($rank == 2) return ['name' => '🥈 Silver Contributor', 'color' => '#c0c0c0', 'bg' => '#c0c0c020'];
    if ($rank == 3) return ['name' => '🥉 Bronze Contributor', 'color' => '#cd7f32', 'bg' => '#cd7f3220'];
    if ($rank <= 10) return ['name' => '⭐ Top 10 Commenter', 'color' => '#9b59b6', 'bg' => '#9b59b620'];
    if ($rank <= 50) return ['name' => '📝 Active Commenter', 'color' => '#3498db', 'bg' => '#3498db20'];
    return ['name' => '🌱 Rising Star', 'color' => '#2ecc71', 'bg' => '#2ecc7120'];
}

$badge = getBadge($rank);

// Handle avatar upload
$avatar_message = '';
$avatar_message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Change password
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $user_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!password_verify($current_password, $user_data['password'])) {
            $avatar_message = 'Current password is incorrect.';
            $avatar_message_type = 'error';
        } elseif (strlen($new_password) < 6) {
            $avatar_message = 'New password must be at least 6 characters.';
            $avatar_message_type = 'error';
        } elseif ($new_password !== $confirm_password) {
            $avatar_message = 'New passwords do not match.';
            $avatar_message_type = 'error';
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $update->bind_param('si', $hashed_password, $uid);
            if ($update->execute()) {
                $avatar_message = 'Password changed successfully!';
                $avatar_message_type = 'success';
            } else {
                $avatar_message = 'Failed to change password.';
                $avatar_message_type = 'error';
            }
            $update->close();
        }
    }
    
    // Upload avatar
    if ($action === 'upload_avatar' && isset($_FILES['avatar'])) {
        $file = $_FILES['avatar'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $avatar_message = 'Upload failed. Error code: ' . $file['error'];
            $avatar_message_type = 'error';
        } elseif (!in_array($file['type'], $allowed_types)) {
            $avatar_message = 'Only JPG, PNG, GIF, and WEBP images are allowed.';
            $avatar_message_type = 'error';
        } elseif ($file['size'] > $max_size) {
            $avatar_message = 'Image must be less than 2MB.';
            $avatar_message_type = 'error';
        } else {
            // Create uploads directory if it doesn't exist
            $upload_dir = __DIR__ . '/../assets/uploads/avatars/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $uid . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Delete old avatar if exists
                if ($user['avatar'] && file_exists($upload_dir . $user['avatar'])) {
                    unlink($upload_dir . $user['avatar']);
                }
                
                // Update database
                $update = $conn->prepare("UPDATE users SET avatar = ? WHERE user_id = ?");
                $update->bind_param('si', $filename, $uid);
                if ($update->execute()) {
                    $user['avatar'] = $filename;
                    $avatar_message = 'Profile picture updated successfully!';
                    $avatar_message_type = 'success';
                } else {
                    $avatar_message = 'Failed to update database.';
                    $avatar_message_type = 'error';
                }
                $update->close();
            } else {
                $avatar_message = 'Failed to save image.';
                $avatar_message_type = 'error';
            }
        }
    }
    
    // Remove avatar
    if ($action === 'remove_avatar') {
        $upload_dir = __DIR__ . '/../assets/uploads/avatars/';
        if ($user['avatar'] && file_exists($upload_dir . $user['avatar'])) {
            unlink($upload_dir . $user['avatar']);
        }
        $update = $conn->prepare("UPDATE users SET avatar = NULL WHERE user_id = ?");
        $update->bind_param('i', $uid);
        if ($update->execute()) {
            $user['avatar'] = null;
            $avatar_message = 'Profile picture removed.';
            $avatar_message_type = 'success';
        } else {
            $avatar_message = 'Failed to remove profile picture.';
            $avatar_message_type = 'error';
        }
        $update->close();
    }
}

$avatar_url = $user['avatar'] ? getBaseUrl() . '/assets/uploads/avatars/' . $user['avatar'] : null;

$username_display = htmlspecialchars($_SESSION['username']);
$first_name = explode(' ', $username_display)[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>My Profile – FeedbackHub</title>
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
            --danger-hover: #b91c1c;
            --success: #10b981;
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
        .logout-btn:hover { background: var(--danger-hover) !important; }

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
            .profile-header { padding: 24px; }
            .profile-avatar { width: 100px; height: 100px; }
            .profile-avatar .initials { font-size: 36px; }
            .stats-grid { gap: 20px; }
            .info-row { flex-direction: column; gap: 6px; }
            .info-label { width: 100%; }
            .navbar-logo { height: 28px; }
            .navbar-brand { font-size: 16px; }
            .theme-toggle-btn { width: 40px; height: 40px; font-size: 20px; }
        }

        .main-container { max-width: 1000px; margin: 0 auto; padding: 28px 24px; }
        
        .profile-header { background: var(--bg-surface); border-radius: var(--radius-lg); padding: 40px; margin-bottom: 24px; border: 1px solid var(--border-light); box-shadow: var(--shadow-md); text-align: center; }
        .profile-avatar { width: 120px; height: 120px; border-radius: 50%; margin: 0 auto 20px; overflow: hidden; position: relative; cursor: pointer; background: linear-gradient(135deg, var(--accent), var(--accent-hover)); display: flex; align-items: center; justify-content: center; }
        .profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .profile-avatar .initials { font-size: 48px; font-weight: 700; color: white; }
        .avatar-upload-btn { position: absolute; bottom: 0; right: 0; background: var(--accent); color: white; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid var(--bg-surface); }
        .avatar-upload-btn:hover { background: var(--accent-hover); }
        
        .profile-header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
        .anonymous-name { color: var(--text-muted); font-size: 14px; margin-bottom: 20px; }
        
        .stats-grid { display: flex; justify-content: center; gap: 40px; flex-wrap: wrap; margin: 20px 0; }
        .stat-item { text-align: center; }
        .stat-number { font-size: 28px; font-weight: 800; color: var(--accent); }
        .stat-label { font-size: 12px; color: var(--text-muted); }
        
        .rank-badge { display: inline-block; padding: 8px 20px; border-radius: 40px; font-size: 14px; font-weight: 600; margin-bottom: 20px; }
        
        .info-card { background: var(--bg-surface); border-radius: var(--radius-md); border: 1px solid var(--border-light); overflow: hidden; margin-bottom: 24px; }
        .info-card-header { padding: 20px 25px 15px 25px; border-bottom: 1px solid var(--border-light); }
        .info-card-header h2 { font-size: 18px; font-weight: 600; }
        .info-card-body { padding: 25px; }
        
        .info-row { display: flex; padding: 12px 0; border-bottom: 1px solid var(--border-light); }
        .info-row:last-child { border-bottom: none; }
        .info-label { width: 130px; font-weight: 600; color: var(--text-secondary); }
        .info-value { flex: 1; color: var(--text-primary); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: var(--text-secondary); }
        .form-group input { width: 100%; padding: 12px 16px; border-radius: 12px; border: 1px solid var(--border-light); background: var(--bg-primary); color: var(--text-primary); font-size: 14px; }
        .form-group input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 40px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; border: none; transition: all 0.2s ease; }
        .btn-primary { background: var(--accent); color: white; }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-2px); }
        .btn-secondary { background: var(--bg-primary); color: var(--text-primary); border: 1px solid var(--border-light); }
        .btn-secondary:hover { background: var(--accent-soft); transform: translateY(-2px); }
        .btn-danger { background: var(--danger); color: white; }
        .btn-danger:hover { background: var(--danger-hover); transform: translateY(-2px); }
        
        .alert { padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        body.dark .alert-success { background: #155724; color: #d4edda; }
        body.dark .alert-error { background: #721c24; color: #f8d7da; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: var(--bg-surface); border-radius: var(--radius-lg); padding: 30px; max-width: 400px; width: 90%; text-align: center; }
        .modal-content h3 { margin-bottom: 20px; }
        .modal-buttons { display: flex; gap: 12px; justify-content: center; margin-top: 20px; }
    </style>
</head>
<body>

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
        <a href="profile.php" class="active">👤 Profile</a>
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
    <?php if ($avatar_message): ?>
        <div class="alert alert-<?= $avatar_message_type ?>"><?= htmlspecialchars($avatar_message) ?></div>
    <?php endif; ?>

    <div class="profile-header">
        <div class="profile-avatar" onclick="document.getElementById('avatarInput').click()">
            <?php if ($avatar_url): ?>
                <img src="<?= $avatar_url ?>" alt="Avatar">
            <?php else: ?>
                <div class="initials"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
            <?php endif; ?>
            <div class="avatar-upload-btn">
                <i class="fas fa-camera"></i>
            </div>
        </div>
        
        <form id="avatarForm" method="POST" enctype="multipart/form-data" style="display: none;">
            <input type="hidden" name="action" value="upload_avatar">
            <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" onchange="this.form.submit()">
        </form>
        
        <h1><?= htmlspecialchars($user['username']) ?></h1>
        <div class="anonymous-name"><i class="fas fa-mask"></i> Appears as: <?= htmlspecialchars($user['anonymous_name']) ?></div>
        
        <?php if ($badge && is_array($badge)): ?>
            <div class="rank-badge" style="background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>;"><?= htmlspecialchars($badge['name']) ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-item"><div class="stat-number"><?= $user['total_comments'] ?></div><div class="stat-label">Comments</div></div>
            <div class="stat-item"><div class="stat-number">#<?= $rank ?: '?' ?></div><div class="stat-label">Rank</div></div>
            <div class="stat-item"><div class="stat-number"><?= date('M Y', strtotime($user['created_at'])) ?></div><div class="stat-label">Member Since</div></div>
        </div>
        
        <?php if ($avatar_url): ?>
            <button class="btn btn-danger btn-sm" onclick="showRemoveModal()" style="margin-top: 10px; padding: 6px 16px; font-size: 12px;">
                <i class="fas fa-trash"></i> Remove Photo
            </button>
        <?php endif; ?>
    </div>

    <!-- Account Information -->
    <div class="info-card">
        <div class="info-card-header"><h2><i class="fas fa-info-circle"></i> Account Information</h2></div>
        <div class="info-card-body">
            <div class="info-row"><div class="info-label">Username</div><div class="info-value"><?= htmlspecialchars($user['username']) ?></div></div>
            <div class="info-row"><div class="info-label">Anonymous Name</div><div class="info-value"><?= htmlspecialchars($user['anonymous_name']) ?></div></div>
            <div class="info-row"><div class="info-label">School ID</div><div class="info-value"><span style="font-family: monospace;">••••••••</span> <span style="font-size: 11px; color: var(--text-muted);"><i class="fas fa-lock"></i> Hidden from public</span></div></div>
            <div class="info-row"><div class="info-label">Status</div><div class="info-value"><span style="display: inline-block; padding: 4px 12px; border-radius: 20px; background: #d4edda; color: #155724; font-size: 12px;"><i class="fas fa-check-circle"></i> <?= ucfirst($user['status']) ?></span></div></div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="info-card">
        <div class="info-card-header"><h2><i class="fas fa-key"></i> Change Password</h2></div>
        <div class="info-card-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required placeholder="Enter current password">
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="6" placeholder="Min. 6 characters">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required placeholder="Confirm new password">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button>
            </form>
        </div>
    </div>

    <!-- View Public Profile Link -->
    <div class="info-card">
        <div class="info-card-body" style="text-align: center;">
            <p style="margin-bottom: 12px; color: var(--text-muted);">Your public profile is visible to other users.</p>
            <a href="<?= getBaseUrl() ?>/profile/view.php?username=<?= urlencode($user['username']) ?>" class="btn btn-secondary">
                <i class="fas fa-external-link-alt"></i> View Public Profile
            </a>
        </div>
    </div>
</div>

<!-- Remove Avatar Modal -->
<div id="removeModal" class="modal">
    <div class="modal-content">
        <h3>Remove Profile Picture?</h3>
        <p>Are you sure you want to remove your profile picture?</p>
        <div class="modal-buttons">
            <form method="POST">
                <input type="hidden" name="action" value="remove_avatar">
                <button type="submit" class="btn btn-danger">Yes, Remove</button>
            </form>
            <button class="btn btn-secondary" onclick="closeRemoveModal()">Cancel</button>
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
    
    function showRemoveModal() {
        document.getElementById('removeModal').style.display = 'flex';
    }
    
    function closeRemoveModal() {
        document.getElementById('removeModal').style.display = 'none';
    }
    
    function toggleTheme() {
        const html = document.documentElement;
        const current = html.getAttribute('data-theme');
        const newTheme = current === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-theme', newTheme);
        localStorage.setItem('feedbackhub_theme', newTheme);
    }
    
    const savedTheme = localStorage.getItem('feedbackhub_theme');
    if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);
    
    window.onclick = function(event) {
        const modal = document.getElementById('removeModal');
        if (event.target === modal) {
            closeRemoveModal();
        }
    }
</script>
</body>
</html>