<?php
require_once __DIR__ . '/../includes/user_session.php';
require_once __DIR__ . '/../database/database.php';

if (isUserLoggedIn()) { header('Location: ../user/dashboard.php'); exit(); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = sanitize($_POST['username']   ?? '');
    $password   = $_POST['password']            ?? '';
    $confirm    = $_POST['confirm_password']    ?? '';
    $school_id  = sanitize($_POST['school_id']  ?? '');

    // Basic validation
    if (empty($username) || empty($password) || empty($confirm) || empty($school_id)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($username) < 4) {
        $error = 'Username must be at least 4 characters.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (containsProfanity($username, $conn)) {
        $error = 'Username contains inappropriate words.';
    } else {
        // Validate school ID against master list
        $s = $conn->prepare("SELECT school_id FROM master_students WHERE school_id = ?");
        $s->bind_param('s', $school_id); $s->execute();
        if ($s->get_result()->num_rows === 0) {
            $error = 'School ID not found in the student roster.';
        } else {
            $s->close();
            // Check if school ID already has an account
            $s2 = $conn->prepare("SELECT user_id FROM users WHERE school_id = ?");
            $s2->bind_param('s', $school_id); $s2->execute();
            if ($s2->get_result()->num_rows > 0) {
                $error = 'This School ID is already registered.';
            } else {
                $s2->close();
                // Check username uniqueness
                $s3 = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
                $s3->bind_param('s', $username); $s3->execute();
                if ($s3->get_result()->num_rows > 0) {
                    $error = 'Username already taken.';
                } else {
                    $s3->close();
                    // Generate unique anonymous name
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins  = $conn->prepare("INSERT INTO users (username, password, role, school_id, anonymous_name) VALUES (?, ?, 'user', ?, ?)");
                    $ins->bind_param('ssss', $username, $hash, $school_id, $username);
                    if ($ins->execute()) {
                        header('Location: user_login.php?registered=1'); exit();
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                    $ins->close();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Register – FeedbackHub</title>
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
            --accent-blue: #2563eb;
            --accent-blue-dark: #1d4ed8;
            --accent-soft: #eff6ff;
            --success-bg: #d4edda;
            --success-text: #155724;
            --error-bg: #f8d7da;
            --error-text: #721c24;
            --info-bg: #d1ecf1;
            --info-text: #0c5460;
            --shadow-lg: 0 20px 25px -5px rgba(0,0,0,0.05), 0 8px 10px -6px rgba(0,0,0,0.02);
        }

        body.dark {
            --bg-body: #0f172a;
            --bg-surface: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --border-light: #334155;
            --accent-soft: #1e293b;
            --success-bg: #155724;
            --success-text: #d4edda;
            --error-bg: #721c24;
            --error-text: #f8d7da;
            --info-bg: #0c5460;
            --info-text: #d1ecf1;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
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
            background: linear-gradient(135deg, var(--accent-blue), #60a5fa);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
        }

        .auth-card h2 {
            font-size: 2rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 8px;
            background: linear-gradient(135deg, var(--text-primary), var(--accent-blue));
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

        .alert-info {
            background: var(--info-bg);
            color: var(--info-text);
            border: 1px solid var(--border-light);
        }

        .alert-error {
            background: var(--error-bg);
            color: var(--error-text);
            border: 1px solid var(--border-light);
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
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-group small {
            display: block;
            margin-top: 6px;
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        /* Button */
        .btn-register {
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
            background: var(--accent-blue);
            margin-top: 8px;
        }

        .btn-register:hover {
            background: var(--accent-blue-dark);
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
            color: var(--accent-blue);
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
            <i class="fas fa-user-plus"></i>
        </div>
        <h2>Create Account</h2>
        <p class="subtitle">Join anonymously — your identity stays hidden</p>

        <div class="alert alert-info">
            <i class="fas fa-shield-alt"></i>
            <span>Your username will be visible as your commenter profile. Your real identity remains anonymous.</span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" autocomplete="off">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Username</label>
                <input type="text" name="username" required minlength="4" 
                       placeholder="Min. 4 characters" 
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       autocomplete="off" readonly onfocus="this.removeAttribute('readonly')">
            </div>

            <div class="form-group">
                <label><i class="fas fa-id-card"></i> School ID</label>
                <input type="text" name="school_id" required 
                       placeholder="e.g. 2026-00001" 
                       value="<?= htmlspecialchars($_POST['school_id'] ?? '') ?>"
                       autocomplete="off" readonly onfocus="this.removeAttribute('readonly')">
                <small><i class="fas fa-info-circle"></i> Must match your school's student roster. One account per ID.</small>
            </div>

            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <input type="password" name="password" required minlength="6" 
                       placeholder="Min. 6 characters" autocomplete="new-password">
            </div>

            <div class="form-group">
                <label><i class="fas fa-check-circle"></i> Confirm Password</label>
                <input type="password" name="confirm_password" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn-register">
                <i class="fas fa-arrow-right-to-bracket"></i> Register Anonymously
            </button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="user_login.php">Login here</a></p>
            <p style="margin-top: 8px;"><a href="../index.php"><i class="fas fa-home"></i> Back to home</a></p>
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
            localStorage.setItem('registerTheme', 'dark');
            if (themeText) themeText.innerText = 'Light';
            if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-sun"></i> <span id="themeText">Light</span>';
        } else {
            document.body.classList.remove('dark');
            localStorage.setItem('registerTheme', 'light');
            if (themeText) themeText.innerText = 'Dark';
            if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-moon"></i> <span id="themeText">Dark</span>';
        }
    }
    
    const storedTheme = localStorage.getItem('registerTheme');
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