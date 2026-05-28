<?php
require_once '../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';
requireAdmin();

$active_page = 'categories';
$msg = '';

// Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'add') {
    $name = sanitize($_POST['name'] ?? '');
    $icon = sanitize($_POST['icon'] ?? '📂');
    if (empty($name)) {
        $msg = 'error:Category name is required.';
    } else {
        $ins = $conn->prepare("INSERT INTO categories (name, icon) VALUES (?,?)");
        $ins->bind_param('ss', $name, $icon);
        if ($ins->execute()) { header('Location: manage_categories.php?msg=added'); exit(); }
        else $msg = 'error:Category name already exists.';
        $ins->close();
    }
}

// Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'edit') {
    $cid  = intval($_POST['category_id']);
    $name = sanitize($_POST['name'] ?? '');
    $icon = sanitize($_POST['icon'] ?? '📂');
    $upd  = $conn->prepare("UPDATE categories SET name=?, icon=? WHERE category_id=?");
    $upd->bind_param('ssi', $name, $icon, $cid); $upd->execute(); $upd->close();
    header('Location: manage_categories.php?msg=updated'); exit();
}

// Delete
if (isset($_GET['delete'])) {
    $cid = intval($_GET['delete']);
    $del = $conn->prepare("DELETE FROM categories WHERE category_id=?");
    $del->bind_param('i', $cid); $del->execute(); $del->close();
    header('Location: manage_categories.php?msg=deleted'); exit();
}

$cats = $conn->query("
    SELECT c.*, COUNT(pc.post_id) AS post_count
    FROM categories c LEFT JOIN post_categories pc ON pc.category_id=c.category_id
    GROUP BY c.category_id ORDER BY c.name ASC
")->fetch_all(MYSQLI_ASSOC);

$edit_cat = null;
if (isset($_GET['edit'])) {
    foreach ($cats as $c) { if ($c['category_id'] == $_GET['edit']) { $edit_cat = $c; break; } }
}

$icons = ['📂','📚','🏛️','🍽️','🎉','📖','💻','🚗','🏠','🎓','💬','⚽','🎨','🔬','🏥'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories – FeedbackHub Admin</title>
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
            
            .categories-two-column {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .admin-card-body {
                padding: 20px;
            }
            
            .admin-card-header {
                padding: 15px 20px;
            }
            
            .categories-table {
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
        }
        
        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 28px 24px;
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
            background: #f8d7da;
            color: #721c24;
        }
        
        [data-theme='dark'] .alert-error {
            background: #721c24;
            color: #f8d7da;
        }
        
        /* Two Column Layout */
        .categories-two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-top: 0;
        }
        
        /* Admin Cards - Consistent 25px padding */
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
        
        /* Icon Picker */
        .icon-picker {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }
        
        .icon-btn {
            font-size: 22px;
            background: none;
            border: 2px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            padding: 6px 10px;
            transition: all 0.2s ease;
        }
        
        .icon-btn:hover {
            transform: scale(1.1);
            background: var(--button-bg);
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
        
        /* Categories Table */
        .categories-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .categories-table th,
        .categories-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .categories-table th {
            font-weight: 600;
            color: var(--text-secondary);
        }
        
        .categories-table td:first-child {
            text-align: center;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .in-use-badge {
            font-size: 11px;
            color: var(--text-muted);
            background: var(--button-bg);
            padding: 4px 8px;
            border-radius: 12px;
            display: inline-block;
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
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ Category <?= htmlspecialchars($_GET['msg']) ?>.</div>
    <?php endif; ?>
    <?php if ($msg && str_starts_with($msg,'error:')): ?>
        <div class="alert alert-error"><?= htmlspecialchars(substr($msg,6)) ?></div>
    <?php endif; ?>

    <div class="categories-two-column">
        <!-- Add / Edit Form -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2><?= $edit_cat ? '✏️ Edit Category' : '➕ Add Category' ?></h2>
                <?php if ($edit_cat): ?>
                    <a href="manage_categories.php" class="btn btn-secondary btn-sm">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="admin-card-body">
                <form method="POST" action="manage_categories.php">
                    <input type="hidden" name="form_action" value="<?= $edit_cat ? 'edit' : 'add' ?>">
                    <?php if ($edit_cat): ?>
                        <input type="hidden" name="category_id" value="<?= $edit_cat['category_id'] ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="name" required maxlength="50"
                               value="<?= htmlspecialchars($edit_cat['name'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Icon (emoji)</label>
                        <div class="icon-picker" id="iconPicker">
                            <?php foreach ($icons as $ic): ?>
                                <button type="button" class="icon-btn" data-icon="<?= $ic ?>"
                                        style="font-size:22px;border:2px solid <?= ($edit_cat['icon']??'📂')===$ic ? 'var(--accent)' : 'transparent' ?>;background:<?= ($edit_cat['icon']??'📂')===$ic ? 'rgba(24,119,242,0.1)' : 'none' ?>;"
                                        onclick="selectIcon(this,'<?= $ic ?>')"><?= $ic ?></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="icon" id="iconInput" value="<?= htmlspecialchars($edit_cat['icon'] ?? '📂') ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <?= $edit_cat ? '💾 Save Changes' : '➕ Add Category' ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- Categories list -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>🏷️ All Categories (<?= count($cats) ?>)</h2>
            </div>
            <div class="admin-card-body">
                <?php if (empty($cats)): ?>
                    <p style="color: var(--text-secondary); text-align: center; padding: 20px;">No categories yet.</p>
                <?php else: ?>
                    <table class="categories-table">
                        <thead>
                            <tr>
                                <th>Icon</th>
                                <th>Name</th>
                                <th>Posts</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cats as $c): ?>
                            <tr>
                                <td style="font-size:22px;"><?= $c['icon'] ?></td>
                                <td style="font-weight:600;"><?= htmlspecialchars($c['name']) ?></td>
                                <td><?= $c['post_count'] ?></td>
                                <td class="action-buttons">
                                    <a href="manage_categories.php?edit=<?= $c['category_id'] ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
                                    <?php if ($c['post_count'] == 0): ?>
                                        <a href="manage_categories.php?delete=<?= $c['category_id'] ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Delete this category?')">🗑️ Delete</a>
                                    <?php else: ?>
                                        <span class="in-use-badge">🔒 In use</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function selectIcon(btn, icon) {
        document.querySelectorAll('.icon-btn').forEach(b => {
            b.style.borderColor = 'transparent';
            b.style.background = 'none';
        });
        btn.style.borderColor = '#1877f2';
        btn.style.background = 'rgba(24,119,242,0.1)';
        document.getElementById('iconInput').value = icon;
    }
    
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