<?php
require_once __DIR__ . '/../includes/admin_session.php';
require_once __DIR__ . '/../database/database.php';

if (isAdminLoggedIn()) { header('Location: ../admin/dashboard.php'); exit(); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT user_id, username, password FROM users WHERE username = ? AND role = 'admin'");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    
    $admin = $stmt->get_result()->fetch_assoc();
    
    $stmt->close();

    if (!$admin || !password_verify($password, $admin['password'])) {
        $error = 'Invalid admin credentials.';
    } else {
        $_SESSION['admin_id']  = $admin['user_id'];
        $_SESSION['username']  = $admin['username'];
        $_SESSION['role']      = 'admin';
        header('Location: ../admin/dashboard.php'); exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Admin Login – FeedbackHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg-body: #f8fafc;
            --bg-surface: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --accent-soft: #eff6ff;
            --admin-accent: #dc2626;
            --admin-accent-hover: #b91c1c;
            --admin-soft: #fef2f2;
            --shadow-lg: 0 20px 25px -5px rgba(0,0,0,0.05), 0 8px 10px -6px rgba(0,0,0,0.02);
            --radius-lg: 24px;
        }

        body.dark {
            --bg-body: #0f172a;
            --bg-surface: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --border-light: #334155;
            --accent-soft: #1e293b;
            --admin-soft: #2d1b1f;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg-body);
            color: var(--text-primary);
            line-height: 1.5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* Theme toggle */
        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 24px;
            z-index: 1100;
        }

        .theme-icon-pill {
            background: var(--bg-surface);
            border: 1px solid var(--border-light);
            border-radius: 40px;
            padding: 8px 16px;
            font-size: 1rem;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: 0.2s;
        }

        .theme-icon-pill:hover {
            transform: translateY(-2px);
        }

        /* Auth Container */
        .auth-container {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
        }

        .auth-card {
            background: var(--bg-surface);
            border-radius: 36px;
            padding: 48px 40px;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-lg);
        }

        .logo-icon {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo-icon i {
            font-size: 3rem;
            background: linear-gradient(135deg, var(--admin-accent), #ef4444);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
        }

        .auth-card h2 {
            font-size: 2rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--text-primary), var(--admin-accent));
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
        }

        .subtitle {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 28px;
        }

        /* Alert styles */
        .alert {
            padding: 12px 16px;
            border-radius: 16px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid var(--border-light);
        }

        body.dark .alert-error {
            background: #721c24;
            color: #f8d7da;
        }

        .alert i {
            font-size: 1rem;
        }

        /* Form styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--text-secondary);
        }

        .form-group label i {
            margin-right: 6px;
            width: 16px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border-radius: 16px;
            border: 1px solid var(--border-light);
            background: var(--bg-body);
            color: var(--text-primary);
            font-family: 'Inter', monospace;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--admin-accent);
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }

        /* Button */
        .btn-login {
            width: 100%;
            border: none;
            padding: 14px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 1rem;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--admin-accent);
            margin-top: 8px;
        }

        .btn-login:hover {
            background: var(--admin-accent-hover);
            transform: translateY(-2px);
        }

        /* Footer */
        .auth-footer {
            margin-top: 28px;
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .auth-footer a {
            color: var(--admin-accent);
            text-decoration: none;
            font-weight: 600;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 600px) {
            .auth-card {
                padding: 32px 24px;
            }
            
            .auth-card h2 {
                font-size: 1.6rem;
            }
            
            .theme-toggle {
                top: 12px;
                right: 12px;
            }
            
            .theme-icon-pill {
                padding: 6px 12px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>

<!-- Theme Toggle -->
<div class="theme-toggle">
    <button class="theme-icon-pill" id="themeToggle"><i class="fas fa-moon"></i> <span id="themeText">Dark</span></button>
</div>

<div class="auth-container">
    <div class="auth-card">
        <div class="logo-icon">
            <i class="fas fa-shield-haltered"></i>
        </div>
        <h2>Admin Login</h2>
        <p class="subtitle">Manage posts and feedback</p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="admin_login.php" autocomplete="off">
            <div class="form-group">
                <label><i class="fas fa-user-shield"></i> Admin Username</label>
                <input type="text" name="username" required autofocus
                       placeholder="Enter admin username"
                       autocomplete="off" readonly onfocus="this.removeAttribute('readonly')">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-key"></i> Password</label>
                <input type="password" name="password" required 
                       placeholder="Enter password" autocomplete="new-password">
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Login as Admin
            </button>
        </form>

        <div class="auth-footer">
            <p><a href="../index.php"><i class="fas fa-home"></i> Back to home</a></p>
        </div>
    </div>
</div>

<script>
    // Dark mode toggle
    const themeToggle = document.getElementById('themeToggle');
    const themeText = document.getElementById('themeText');
    
    function applyTheme(theme) {
        if (theme === 'dark') {
            document.body.classList.add('dark');
            localStorage.setItem('adminLoginTheme', 'dark');
            if (themeText) themeText.innerText = 'Light';
            if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-sun"></i> <span id="themeText">Light</span>';
        } else {
            document.body.classList.remove('dark');
            localStorage.setItem('adminLoginTheme', 'light');
            if (themeText) themeText.innerText = 'Dark';
            if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-moon"></i> <span id="themeText">Dark</span>';
        }
    }
    
    const storedTheme = localStorage.getItem('adminLoginTheme');
    if (storedTheme === 'dark') applyTheme('dark');
    else if (storedTheme === 'light') applyTheme('light');
    else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) applyTheme('dark');
    else applyTheme('light');
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const isDark = document.body.classList.contains('dark');
            applyTheme(isDark ? 'light' : 'dark');
        });
    }
    
    // Clear readonly fields on focus
    document.querySelectorAll('input[readonly]').forEach(input => {
        input.addEventListener('focus', function() {
            this.removeAttribute('readonly');
        });
    });
</script>
</body>
</html>