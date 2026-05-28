<?php
/**
 * index.php – Root landing page with dynamic login (Admin/Student toggle)
 * The login form action changes based on which role button is active.
 * No automatic redirection – user stays on page until submitting credentials.
 */

// Check for existing sessions (but don't auto-redirect to keep the landing visible)
session_name('ADMIN_SESSION');
session_start();
$admin_logged_in = isset($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'admin';
session_write_close();

session_name('USER_SESSION');
session_start();
$user_logged_in = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user';
session_write_close();

// If already logged in, redirect to respective dashboard
if ($admin_logged_in) {
    header('Location: admin/dashboard.php');
    exit();
}
if ($user_logged_in) {
    header('Location: user/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>Feedback Hub | Dynamic Login Portal</title>
  <!-- Google Fonts & Font Awesome -->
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
      --bg-card: #ffffff;
      --text-primary: #0f172a;
      --text-secondary: #334155;
      --text-muted: #64748b;
      --border-light: #e2e8f0;
      --accent-blue: #2563eb;
      --accent-blue-dark: #1d4ed8;
      --accent-soft: #eff6ff;
      --accent-admin: #dc2626;
      --accent-admin-dark: #b91c1c;
      --accent-admin-soft: #fef2f2;
      --shadow-sm: 0 1px 2px rgba(0,0,0,0.05), 0 1px 1px rgba(0,0,0,0.03);
      --shadow-md: 0 4px 6px -2px rgba(0,0,0,0.05), 0 10px 15px -3px rgba(0,0,0,0.05);
      --shadow-lg: 0 20px 25px -5px rgba(0,0,0,0.05), 0 8px 10px -6px rgba(0,0,0,0.02);
      --radius-lg: 24px;
      --radius-md: 16px;
      transition: background-color 0.25s ease, color 0.2s, border-color 0.2s;
    }

    body.dark {
      --bg-body: #0f172a;
      --bg-surface: #1e293b;
      --bg-card: #1e293b;
      --text-primary: #f1f5f9;
      --text-secondary: #cbd5e1;
      --text-muted: #94a3b8;
      --border-light: #334155;
      --accent-soft: #1e293b;
      --accent-admin-soft: #2d1b1f;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: var(--bg-body);
      color: var(--text-primary);
      line-height: 1.5;
      min-height: 100vh;
    }

    /* Mobile Menu Button */
    .mobile-menu-btn {
      display: none;
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 1100;
      background: var(--bg-surface);
      border: 1px solid var(--border-light);
      border-radius: 50%;
      width: 44px;
      height: 44px;
      cursor: pointer;
      align-items: center;
      justify-content: center;
      box-shadow: var(--shadow-md);
      color: var(--text-primary);
    }

    .mobile-menu-btn i {
      font-size: 20px;
    }

    /* top buttons row (admin + student) */
    .top-actions {
      position: fixed;
      top: 20px;
      right: 24px;
      display: flex;
      gap: 14px;
      z-index: 1100;
      transition: all 0.3s ease;
    }

    .role-pill {
      font-family: 'Inter', sans-serif;
      font-weight: 600;
      font-size: 0.85rem;
      padding: 8px 22px;
      border-radius: 40px;
      border: none;
      cursor: pointer;
      transition: all 0.2s ease;
      background: var(--bg-surface);
      color: var(--text-primary);
      box-shadow: var(--shadow-md);
      display: flex;
      align-items: center;
      gap: 8px;
      border: 1px solid var(--border-light);
      backdrop-filter: blur(2px);
    }

    .role-pill.admin-btn {
      background: var(--accent-admin);
      color: white;
      border: none;
      box-shadow: 0 4px 10px rgba(220,38,38,0.2);
    }

    .role-pill.admin-btn:hover {
      background: var(--accent-admin-dark);
      transform: translateY(-2px);
    }

    .role-pill.student-btn {
      background: var(--accent-blue);
      color: white;
      border: none;
      box-shadow: 0 4px 10px rgba(37,99,235,0.2);
    }

    .role-pill.student-btn:hover {
      background: var(--accent-blue-dark);
      transform: translateY(-2px);
    }

    .role-pill.active {
      transform: scale(0.96);
      box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
      opacity: 0.9;
    }

    /* theme toggle left */
    .theme-toggle-left {
      position: fixed;
      top: 20px;
      left: 24px;
      z-index: 1100;
    }

    .theme-icon-pill {
      background: var(--bg-surface);
      border: 1px solid var(--border-light);
      border-radius: 40px;
      padding: 8px 16px;
      font-size: 1rem;
      cursor: pointer;
      box-shadow: var(--shadow-sm);
      color: var(--text-primary);
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 500;
      transition: 0.2s;
    }

    /* TWO COLUMN LAYOUT */
    .two-col-container {
      display: flex;
      min-height: 100vh;
      width: 100%;
      max-width: 1400px;
      margin: 0 auto;
      padding: 0 40px;
      align-items: center;
      gap: 48px;
    }

    /* LEFT COLUMN */
    .left-hero {
      flex: 1.1;
      padding: 80px 0 60px;
    }

    .community-chip {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: var(--bg-surface);
      padding: 6px 18px;
      border-radius: 100px;
      margin-bottom: 32px;
      border: 1px solid var(--border-light);
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--text-secondary);
    }

    .left-hero h1 {
      font-size: 3.4rem;
      font-weight: 800;
      line-height: 1.2;
      letter-spacing: -0.02em;
      background: linear-gradient(135deg, var(--text-primary) 0%, var(--accent-blue) 80%);
      background-clip: text;
      -webkit-background-clip: text;
      color: transparent;
      margin-bottom: 20px;
    }

    body.dark .left-hero h1 {
      background: linear-gradient(135deg, #e2e8f0, #60a5fa);
      background-clip: text;
    }

    .hero-description {
      font-size: 1.1rem;
      color: var(--text-secondary);
      max-width: 90%;
      margin-bottom: 40px;
      line-height: 1.5;
    }

    .stats-inline {
      display: flex;
      flex-wrap: wrap;
      gap: 28px;
      margin: 32px 0 24px;
    }

    .stat-mini {
      background: var(--bg-surface);
      border-radius: 20px;
      padding: 16px 20px;
      min-width: 110px;
      text-align: center;
      border: 1px solid var(--border-light);
      box-shadow: var(--shadow-sm);
    }

    .stat-number-lg {
      font-size: 1.9rem;
      font-weight: 800;
      color: var(--accent-blue);
    }

    body.dark .stat-number-lg {
      color: #7ab3ff;
    }

    .stat-label-sm {
      font-size: 0.7rem;
      font-weight: 600;
      text-transform: uppercase;
      color: var(--text-muted);
      letter-spacing: 0.3px;
    }

    .feature-tag-list {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-top: 40px;
    }

    .feature-tag {
      background: var(--accent-soft);
      color: var(--accent-blue);
      padding: 6px 16px;
      border-radius: 40px;
      font-size: 0.75rem;
      font-weight: 600;
      border: 1px solid var(--border-light);
    }

    /* RIGHT COLUMN: DYNAMIC LOGIN CARD */
    .right-login {
      flex: 0.9;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 40px 0;
    }

    .login-card {
      background: var(--bg-surface);
      border-radius: 36px;
      padding: 40px 32px;
      width: 100%;
      max-width: 440px;
      border: 1px solid var(--border-light);
      box-shadow: var(--shadow-lg);
      transition: transform 0.2s, border-color 0.2s;
    }

    .login-card.admin-active {
      border-top: 4px solid var(--accent-admin);
    }
    .login-card.student-active {
      border-top: 4px solid var(--accent-blue);
    }

    .welcome-badge {
      text-align: center;
      margin-bottom: 8px;
      transition: all 0.2s;
    }
    .admin-active .welcome-badge i {
      background: var(--accent-admin-soft);
      color: var(--accent-admin);
    }
    .student-active .welcome-badge i {
      background: var(--accent-soft);
      color: var(--accent-blue);
    }

    .welcome-badge i {
      font-size: 2rem;
      background: var(--accent-soft);
      padding: 12px;
      border-radius: 60px;
      transition: all 0.2s;
    }

    .login-card h2 {
      font-size: 1.8rem;
      font-weight: 700;
      text-align: center;
      margin: 12px 0 6px;
    }

    .role-indicator {
      text-align: center;
      font-size: 0.75rem;
      font-weight: 600;
      padding: 4px 12px;
      border-radius: 30px;
      display: inline-block;
      width: auto;
      margin: 0 auto 12px;
      background: var(--accent-soft);
      color: var(--accent-blue);
    }
    .admin-active .role-indicator {
      background: var(--accent-admin-soft);
      color: var(--accent-admin);
    }

    .login-sub {
      text-align: center;
      font-size: 0.85rem;
      color: var(--text-muted);
      margin-bottom: 28px;
    }

    .input-field {
      margin-bottom: 20px;
    }

    .input-field label {
      display: block;
      font-size: 0.75rem;
      font-weight: 600;
      margin-bottom: 6px;
      color: var(--text-secondary);
    }

    .input-field input {
      width: 100%;
      padding: 12px 18px;
      border-radius: 60px;
      border: 1px solid var(--border-light);
      background: var(--bg-body);
      color: var(--text-primary);
      font-family: 'Inter', monospace;
      font-size: 0.9rem;
      transition: 0.2s;
    }

    .input-field input:focus {
      outline: none;
      border-color: var(--accent-blue);
      box-shadow: 0 0 0 3px rgba(37,99,235,0.2);
    }
    .admin-active .input-field input:focus {
      border-color: var(--accent-admin);
      box-shadow: 0 0 0 3px rgba(220,38,38,0.2);
    }

    .forgot-row {
      text-align: right;
      margin-bottom: 24px;
    }

    .forgot-row a {
      font-size: 0.7rem;
      color: var(--accent-blue);
      text-decoration: none;
      font-weight: 500;
    }
    .admin-active .forgot-row a {
      color: var(--accent-admin);
    }

    .login-button {
      width: 100%;
      border: none;
      padding: 12px;
      border-radius: 60px;
      font-weight: 700;
      font-size: 1rem;
      color: white;
      cursor: pointer;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .login-button.admin-login-btn {
      background: var(--accent-admin);
    }
    .login-button.admin-login-btn:hover {
      background: var(--accent-admin-dark);
      transform: scale(0.98);
    }
    .login-button.student-login-btn {
      background: var(--accent-blue);
    }
    .login-button.student-login-btn:hover {
      background: var(--accent-blue-dark);
      transform: scale(0.98);
    }

    .auth-footer {
      margin-top: 24px;
      text-align: center;
      font-size: 0.75rem;
      color: var(--text-muted);
    }
    .auth-footer a {
      color: var(--accent-blue);
      text-decoration: none;
      font-weight: 600;
    }
    .admin-active .auth-footer a {
      color: var(--accent-admin);
    }

    /* Responsive Styles */
    @media (max-width: 900px) {
      .two-col-container {
        flex-direction: column;
        padding: 100px 24px 60px;
        gap: 32px;
      }
      .left-hero {
        text-align: center;
        padding: 0;
      }
      .hero-description {
        max-width: 100%;
      }
      .stats-inline {
        justify-content: center;
      }
      .feature-tag-list {
        justify-content: center;
      }
      .right-login {
        width: 100%;
        padding: 0 0 40px;
      }
    }

    @media (max-width: 768px) {
      .mobile-menu-btn {
        display: flex;
      }
      
      .top-actions {
        position: fixed;
        top: 70px;
        right: 20px;
        flex-direction: column;
        gap: 10px;
        background: var(--bg-surface);
        padding: 16px;
        border-radius: 20px;
        border: 1px solid var(--border-light);
        box-shadow: var(--shadow-lg);
        transform: translateX(120%);
        transition: transform 0.3s ease;
      }
      
      .top-actions.show {
        transform: translateX(0);
      }
      
      .role-pill {
        width: 100%;
        justify-content: center;
      }
      
      .theme-toggle-left {
        top: 20px;
        left: 20px;
      }
      
      .theme-icon-pill {
        padding: 6px 12px;
        font-size: 0.85rem;
      }
    }

    @media (max-width: 500px) {
      .left-hero h1 {
        font-size: 2.3rem;
      }
      .login-card {
        padding: 28px 20px;
      }
      .role-pill {
        padding: 5px 14px;
        font-size: 0.7rem;
      }
    }
  </style>
</head>
<body>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" id="mobileMenuBtn">
  <i class="fas fa-bars"></i>
</button>

<!-- TOP: Admin + Student buttons (dynamic role selector) -->
<div class="top-actions" id="topActions">
  <button class="role-pill admin-btn" id="adminTopBtn"><i class="fas fa-shield-haltered"></i> Admin</button>
  <button class="role-pill student-btn" id="studentTopBtn"><i class="fas fa-graduation-cap"></i> Student</button>
</div>

<!-- Theme toggle left side -->
<div class="theme-toggle-left">
  <button class="theme-icon-pill" id="globalThemeToggle"><i class="fas fa-moon"></i> <span id="themeText">Dark</span></button>
</div>

<!-- MAIN TWO COLUMN LAYOUT -->
<div class="two-col-container">
  <!-- LEFT COLUMN: Hero content -->
  <div class="left-hero">
    <div class="community-chip">
      <i class="fas fa-globe-americas"></i> <span>NORSU-BSC Feedback Community</span>
    </div>
    <h1>Your feedback journey starts here</h1>
    <p class="hero-description">
      An anonymous feedback platform connecting students and administration — share your voice, shape your school.<br>
      You can comment your feelings without anyone knowing your identity. Even the admin wouldn't know who you are.
    </p>
    
    <div class="stats-inline">
      <div class="stat-mini">
        <div class="stat-number-lg">100%</div>
        <div class="stat-label-sm">Anonymous</div>
      </div>
      <div class="stat-mini">
        <div class="stat-number-lg">10+</div>
        <div class="stat-label-sm">Categories</div>
      </div>
      <div class="stat-mini">
        <div class="stat-number-lg">100%</div>
        <div class="stat-label-sm">Trendster</div>
      </div>
    </div>

    <div class="feature-tag-list">
      <span class="feature-tag"><i class="fas fa-lock"></i> Anonymous feedback</span>
      <span class="feature-tag"><i class="fas fa-trophy"></i> Gamified leaderboard</span>
      <span class="feature-tag"><i class="fas fa-chart-line"></i> Personal analytics</span>
      <span class="feature-tag"><i class="fas fa-tags"></i> Post categories</span>
      <span class="feature-tag"><i class="fas fa-bell"></i> Notifications</span>
    </div>
  </div>

  <!-- RIGHT COLUMN: DYNAMIC LOGIN FORM -->
  <div class="right-login">
    <div class="login-card" id="loginCard">
      <div class="welcome-badge">
        <i class="fas fa-arrow-right-to-bracket" id="badgeIcon"></i>
      </div>
      <h2 id="formTitle">Welcome dear users!</h2>
      <div style="text-align: center;">
        <span class="role-indicator" id="roleIndicator">🎓 Student Access</span>
      </div>
      <div class="login-sub" id="loginSub">
        <strong>Log in to your account</strong>
      </div>
      
      <!-- Dynamic form: action changes based on selected role - AUTOCOMPLETE OFF -->
      <form id="loginForm" method="POST" autocomplete="off">
        <div class="input-field">
          <label><i class="fas fa-user"></i> <span id="usernameLabel">Username</span></label>
          <input type="text" id="username" name="username" placeholder="Enter your username" 
                 autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" required>
        </div>
        <div class="input-field">
          <label><i class="fas fa-key"></i> Password</label>
          <input type="password" id="password" name="password" placeholder="Enter your password" 
                 autocomplete="new-password" required>
        </div>
        <div class="forgot-row">
          <a href="#" id="forgotPasswordLink"><i class="fas fa-question-circle"></i> Forgot password?</a>
        </div>
        <button type="submit" id="loginBtn" class="login-button"><i class="fas fa-sign-in-alt"></i> <span id="btnText">Log in</span></button>
      </form>
      
      <div class="auth-footer">
        <p id="registerPrompt">New here? <a href="auth/register.php">Create an account</a></p>
        <p style="margin-top: 6px;"><a href="#" id="backHomeLink">← Back to home</a></p>
      </div>
    </div>
  </div>
</div>

<script>
  (function() {
    // ---------- MOBILE MENU TOGGLE ----------
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const topActions = document.getElementById('topActions');
    let menuOpen = false;
    
    if (mobileMenuBtn && topActions) {
      mobileMenuBtn.addEventListener('click', function() {
        menuOpen = !menuOpen;
        topActions.classList.toggle('show', menuOpen);
        this.innerHTML = menuOpen ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
      });
      
      // Close menu when clicking outside
      document.addEventListener('click', function(event) {
        if (!topActions.contains(event.target) && !mobileMenuBtn.contains(event.target) && menuOpen) {
          menuOpen = false;
          topActions.classList.remove('show');
          mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        }
      });
    }
    
    // ---------- DARK MODE ----------
    const themeToggle = document.getElementById('globalThemeToggle');
    const themeSpan = document.getElementById('themeText');
    
    function applyTheme(theme) {
      if (theme === 'dark') {
        document.body.classList.add('dark');
        localStorage.setItem('eduTheme', 'dark');
        if (themeSpan) themeSpan.innerText = 'Light';
        if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-sun"></i> <span id="themeText">Light</span>';
      } else {
        document.body.classList.remove('dark');
        localStorage.setItem('eduTheme', 'light');
        if (themeSpan) themeSpan.innerText = 'Dark';
        if (themeToggle) themeToggle.innerHTML = '<i class="fas fa-moon"></i> <span id="themeText">Dark</span>';
      }
    }
    
    const storedTheme = localStorage.getItem('eduTheme');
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
    
    // ---------- CLEAR AUTOFILL FIELDS ----------
    function clearFormFields() {
      const usernameField = document.getElementById('username');
      const passwordField = document.getElementById('password');
      
      if (usernameField) {
        usernameField.value = '';
        usernameField.removeAttribute('readonly');
      }
      if (passwordField) passwordField.value = '';
    }
    
    clearFormFields();
    
    document.addEventListener('visibilitychange', function() {
      if (!document.hidden) {
        clearFormFields();
      }
    });
    
    window.addEventListener('pageshow', function(event) {
      if (event.persisted) {
        clearFormFields();
      }
    });
    
    // Forgot password link
    const forgotLink = document.getElementById('forgotPasswordLink');
    if (forgotLink) {
      forgotLink.addEventListener('click', (e) => {
        e.preventDefault();
        window.location.href = 'auth/forgot_password.php';
      });
    }
    
    // Back to home link
    const backHomeLink = document.getElementById('backHomeLink');
    if (backHomeLink) {
      backHomeLink.addEventListener('click', (e) => {
        e.preventDefault();
        window.location.href = 'index.php';
      });
    }
    
    // ---------- DYNAMIC LOGIC: Active role (admin or student) ----------
    let activeRole = 'student';
    
    const adminBtn = document.getElementById('adminTopBtn');
    const studentBtn = document.getElementById('studentTopBtn');
    const loginCard = document.getElementById('loginCard');
    const badgeIcon = document.getElementById('badgeIcon');
    const formTitle = document.getElementById('formTitle');
    const roleIndicator = document.getElementById('roleIndicator');
    const loginSub = document.getElementById('loginSub');
    const usernameLabelSpan = document.getElementById('usernameLabel');
    const loginBtnElem = document.getElementById('loginBtn');
    const btnTextSpan = document.getElementById('btnText');
    const loginForm = document.getElementById('loginForm');
    const registerPrompt = document.getElementById('registerPrompt');
    
    function updateLoginPanelUI() {
      const isAdmin = (activeRole === 'admin');
      
      loginCard.classList.remove('admin-active', 'student-active');
      if (isAdmin) {
        loginCard.classList.add('admin-active');
      } else {
        loginCard.classList.add('student-active');
      }
      
      if (isAdmin) {
        badgeIcon.className = 'fas fa-shield-haltered';
        formTitle.innerText = 'Admin Control Panel';
        roleIndicator.innerHTML = '<i class="fas fa-shield-alt"></i> Administrator Login';
        loginSub.innerHTML = '<strong>Secure admin access only</strong>';
        usernameLabelSpan.innerText = 'Admin Username';
        btnTextSpan.innerText = 'Admin Login';
        loginBtnElem.classList.remove('student-login-btn');
        loginBtnElem.classList.add('admin-login-btn');
        const usernameInput = document.getElementById('username');
        if (usernameInput) usernameInput.placeholder = 'admin_username';
        registerPrompt.innerHTML = 'Admin accounts are created by the system. <a href="index.php">← Back</a>';
      } else {
        badgeIcon.className = 'fas fa-graduation-cap';
        formTitle.innerText = 'Student Portal';
        roleIndicator.innerHTML = '<i class="fas fa-graduation-cap"></i> Student Access';
        loginSub.innerHTML = '<strong>Log in to share anonymous feedback</strong>';
        usernameLabelSpan.innerText = 'Username';
        btnTextSpan.innerText = 'Student Login';
        loginBtnElem.classList.remove('admin-login-btn');
        loginBtnElem.classList.add('student-login-btn');
        const usernameInput = document.getElementById('username');
        if (usernameInput) usernameInput.placeholder = 'your_username';
        registerPrompt.innerHTML = 'New here? <a href="auth/register.php">Create an account</a>';
      }
      
      if (isAdmin) {
        loginForm.action = 'auth/admin_login.php';
      } else {
        loginForm.action = 'auth/user_login.php';
      }
      
      clearFormFields();
    }
    
    function setActiveRole(role) {
      activeRole = role;
      if (role === 'admin') {
        adminBtn.classList.add('active');
        studentBtn.classList.remove('active');
      } else {
        studentBtn.classList.add('active');
        adminBtn.classList.remove('active');
      }
      updateLoginPanelUI();
    }
    
    if (adminBtn) {
      adminBtn.addEventListener('click', (e) => {
        e.preventDefault();
        setActiveRole('admin');
        // Close mobile menu after selection
        if (topActions && menuOpen) {
          menuOpen = false;
          topActions.classList.remove('show');
          if (mobileMenuBtn) mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        }
      });
    }
    if (studentBtn) {
      studentBtn.addEventListener('click', (e) => {
        e.preventDefault();
        setActiveRole('student');
        // Close mobile menu after selection
        if (topActions && menuOpen) {
          menuOpen = false;
          topActions.classList.remove('show');
          if (mobileMenuBtn) mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
        }
      });
    }
    
    setActiveRole('student');
  })();
</script>
</body>
</html>