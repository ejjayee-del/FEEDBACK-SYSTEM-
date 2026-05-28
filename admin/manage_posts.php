<?php
require_once '../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';
requireAdmin();

$active_page = 'posts';

// Get admin ID from session
$admin_id = null;
if (isset($_SESSION['user_id'])) {
    $admin_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['admin_id'])) {
    $admin_id = $_SESSION['admin_id'];
} elseif (isset($_SESSION['id'])) {
    $admin_id = $_SESSION['id'];
}

// Handle post deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $post_id = $_GET['delete'];
    
    // First delete category associations
    $del_cat = $conn->prepare("DELETE FROM post_categories WHERE post_id = ?");
    $del_cat->bind_param("i", $post_id);
    $del_cat->execute();
    $del_cat->close();
    
    // Then delete the post
    $stmt = $conn->prepare("DELETE FROM posts WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: manage_posts.php?msg=deleted");
    exit;
}

// Handle post creation/editing
$edit_post = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM posts WHERE post_id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_post = $result->fetch_assoc();
    $stmt->close();
    
    // Get current categories for this post
    if ($edit_post) {
        $cat_stmt = $conn->prepare("SELECT category_id FROM post_categories WHERE post_id = ?");
        $cat_stmt->bind_param("i", $edit_id);
        $cat_stmt->execute();
        $cat_result = $cat_stmt->get_result();
        $edit_post['categories'] = [];
        while ($row = $cat_result->fetch_assoc()) {
            $edit_post['categories'][] = $row['category_id'];
        }
        $cat_stmt->close();
    }
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['title']) && isset($_POST['content'])) {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $selected_categories = $_POST['categories'] ?? [];
        
        if (empty($title) || empty($content)) {
            $message = 'Please fill in all required fields.';
        } else {
            if (isset($_POST['post_id']) && !empty($_POST['post_id'])) {
                // Update existing post
                $post_id = $_POST['post_id'];
                $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ? WHERE post_id = ?");
                $stmt->bind_param("ssi", $title, $content, $post_id);
                
                if ($stmt->execute()) {
                    // Update categories - delete existing and insert new
                    $del_cat = $conn->prepare("DELETE FROM post_categories WHERE post_id = ?");
                    $del_cat->bind_param("i", $post_id);
                    $del_cat->execute();
                    $del_cat->close();
                    
                    // Insert new categories (multiple allowed)
                    if (!empty($selected_categories)) {
                        $ins_cat = $conn->prepare("INSERT INTO post_categories (post_id, category_id) VALUES (?, ?)");
                        foreach ($selected_categories as $cat_id) {
                            $ins_cat->bind_param("ii", $post_id, $cat_id);
                            $ins_cat->execute();
                        }
                        $ins_cat->close();
                    }
                    
                    $stmt->close();
                    header("Location: manage_posts.php?msg=updated");
                    exit;
                } else {
                    $message = 'Error updating post: ' . $conn->error;
                }
                $stmt->close();
            } else {
                // Create new post
                $stmt = $conn->prepare("INSERT INTO posts (title, content, admin_id, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->bind_param("ssi", $title, $content, $admin_id);
                
                if ($stmt->execute()) {
                    $post_id = $stmt->insert_id;
                    $stmt->close();
                    
                    // Insert categories (multiple allowed)
                    if (!empty($selected_categories)) {
                        $ins_cat = $conn->prepare("INSERT INTO post_categories (post_id, category_id) VALUES (?, ?)");
                        foreach ($selected_categories as $cat_id) {
                            $ins_cat->bind_param("ii", $post_id, $cat_id);
                            $ins_cat->execute();
                        }
                        $ins_cat->close();
                    }
                    
                    header("Location: manage_posts.php?msg=created");
                    exit;
                } else {
                    $message = 'Error creating post: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    } else {
        $message = 'Please fill in all required fields.';
    }
}

// Get all posts with their categories
$posts_query = "
    SELECT p.*, u.username,
           GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') as category_names,
           GROUP_CONCAT(DISTINCT c.category_id ORDER BY c.name SEPARATOR ',') as category_ids
    FROM posts p
    LEFT JOIN users u ON p.admin_id = u.user_id
    LEFT JOIN post_categories pc ON p.post_id = pc.post_id
    LEFT JOIN categories c ON pc.category_id = c.category_id
    GROUP BY p.post_id
    ORDER BY p.created_at DESC
";
$posts_result = $conn->query($posts_query);

// Get all categories for the multi-select dropdown
$all_categories = $conn->query("SELECT category_id, name, icon FROM categories ORDER BY name");

// Get success message from URL
$success_msg = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'created') $success_msg = 'Post created successfully!';
    if ($_GET['msg'] == 'updated') $success_msg = 'Post updated successfully!';
    if ($_GET['msg'] == 'deleted') $success_msg = 'Post deleted successfully!';
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Posts - Admin Panel</title>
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
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .posts-table {
                display: block;
                overflow-x: auto;
            }
            
            .form-card, .posts-card {
                padding: 20px;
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
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .page-header h1 {
            font-size: 28px;
        }
        
        /* Form Styles */
        .form-card, .posts-card {
            background: var(--bg-surface);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 28px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .form-card h2, .posts-card h2 {
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-primary);
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 14px;
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }
        
        /* Category Checkbox Group */
        .category-checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding: 16px;
            border: 2px solid var(--border);
            border-radius: 12px;
            background: var(--bg-primary);
            min-height: 120px;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .category-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--bg-surface);
            border-radius: 30px;
            border: 1px solid var(--border);
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
        }
        
        .category-checkbox:hover {
            background: var(--accent);
            color: white;
            transform: translateY(-2px);
            border-color: var(--accent);
        }
        
        .category-checkbox input {
            width: 18px;
            height: 18px;
            margin: 0;
            cursor: pointer;
        }
        
        .category-checkbox span {
            cursor: pointer;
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
        
        /* Posts Table */
        .posts-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .posts-table th,
        .posts-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        .posts-table th {
            font-weight: 600;
            color: var(--text-secondary);
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .category-badge {
            display: inline-block;
            padding: 4px 10px;
            background: linear-gradient(135deg, rgba(24, 119, 242, 0.1), rgba(24, 119, 242, 0.05));
            border-radius: 20px;
            font-size: 11px;
            margin: 2px;
            white-space: nowrap;
            border: 1px solid rgba(24, 119, 242, 0.2);
        }
        
        .info-note {
            margin-top: 8px;
            padding: 8px 12px;
            background: rgba(24, 119, 242, 0.05);
            border-radius: 8px;
            font-size: 12px;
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
        <h1>📝 Manage Posts</h1>
        <button class="btn btn-primary" onclick="toggleForm()">+ Create New Post</button>
    </div>
    
    <?php if ($success_msg): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    
    <?php if ($message): ?>
        <div class="alert alert-error"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <!-- Post Form -->
    <div id="postForm" style="display: <?= $edit_post ? 'block' : 'none' ?>;">
        <div class="form-card">
            <h2><?= $edit_post ? '✏️ Edit Post' : '📝 Create New Post' ?></h2>
            <form method="POST" action="">
                <?php if ($edit_post): ?>
                    <input type="hidden" name="post_id" value="<?= $edit_post['post_id'] ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?= $edit_post ? htmlspecialchars($edit_post['title']) : '' ?>">
                </div>
                
                <div class="form-group">
                    <label for="categories">📌 Select Categories (You can select MULTIPLE) *</label>
                    <div class="category-checkbox-group">
                        <?php if ($all_categories && $all_categories->num_rows > 0): ?>
                            <?php while ($cat = $all_categories->fetch_assoc()): ?>
                                <label class="category-checkbox">
                                    <input type="checkbox" name="categories[]" value="<?= $cat['category_id'] ?>"
                                        <?= ($edit_post && in_array($cat['category_id'], $edit_post['categories'] ?? [])) ? 'checked' : '' ?>>
                                    <span><?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?></span>
                                </label>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="color: var(--text-secondary);">No categories found. Please <a href="manage_categories.php">create categories</a> first.</p>
                        <?php endif; ?>
                    </div>
                    <div class="info-note">
                        💡 <strong>Note:</strong> You can select MULTIPLE categories for this post. The same category can be used across MANY posts. Check as many as you want!
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea id="content" name="content" required><?= $edit_post ? htmlspecialchars($edit_post['content']) : '' ?></textarea>
                </div>
                
                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">💾 Save Post</button>
                    <button type="button" class="btn btn-secondary" onclick="cancelEdit()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Posts List -->
    <div class="posts-card">
        <h2>📋 All Posts</h2>
         <?php if ($posts_result && $posts_result->num_rows > 0): ?>
            <table class="posts-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Categories (Multiple allowed)</th>
                        <th>Content Preview</th>
                        <th>Created By</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($post = $posts_result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $post['post_id'] ?></td>
                            <td><?= htmlspecialchars(substr($post['title'], 0, 50)) ?><?= strlen($post['title']) > 50 ? '...' : '' ?></td>
                            <td>
                                <?php 
                                $categories = explode(', ', $post['category_names'] ?? '');
                                if (!empty($categories) && $post['category_names']):
                                    foreach ($categories as $cat_name):
                                        if (!empty($cat_name)):
                                ?>
                                    <span class="category-badge">📌 <?= htmlspecialchars($cat_name) ?></span>
                                <?php 
                                        endif;
                                    endforeach;
                                else:
                                ?>
                                    <span class="category-badge" style="background: rgba(220,53,69,0.1); border-color: rgba(220,53,69,0.2);">No categories</span>
                                <?php endif; ?>
                              </div>
                            <td><?= htmlspecialchars(substr($post['content'], 0, 80)) ?><?= strlen($post['content']) > 80 ? '...' : '' ?></td>
                            <td><?= htmlspecialchars($post['username'] ?? 'Admin') ?></td>
                            <td><?= date('M d, Y', strtotime($post['created_at'])) ?></td>
                            <td class="action-buttons">
                                <a href="?edit=<?= $post['post_id'] ?>" class="btn btn-sm btn-secondary">✏️ Edit</a>
                                <a href="?delete=<?= $post['post_id'] ?>" class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this post?')">🗑️ Delete</a>
                             </div>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div class="info-note" style="margin-top: 16px;">
                📌 <strong>Notice:</strong> Categories can be reused across multiple posts. The "Posts" count in the Categories page shows how many posts are using each category.
            </div>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-secondary); padding: 40px;">No posts found. Click "Create New Post" to add one.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleForm() {
        const form = document.getElementById('postForm');
        if (form.style.display === 'none') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }
    
    function cancelEdit() {
        window.location.href = 'manage_posts.php';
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