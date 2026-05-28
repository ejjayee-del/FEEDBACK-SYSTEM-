<?php
/**
 * api_auth.php – detects which session (admin/user) the API caller uses.
 */
require_once __DIR__ . '/helpers.php';

function startApiSession(): ?string {
    $context = $_SERVER['HTTP_X_AUTH_CONTEXT'] ?? $_POST['auth_context'] ?? $_GET['auth_context'] ?? null;

    if ($context === 'admin') {
        session_name('ADMIN_SESSION');
        session_start();
        if (isset($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'admin') return 'admin';
        return null;
    }
    if ($context === 'user') {
        session_name('USER_SESSION');
        session_start();
        if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user') return 'user';
        return null;
    }

    // Fallback
    if (isset($_COOKIE['USER_SESSION'])) {
        session_name('USER_SESSION'); session_start();
        if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user') return 'user';
        session_write_close(); $_SESSION = [];
    }
    if (isset($_COOKIE['ADMIN_SESSION'])) {
        session_name('ADMIN_SESSION'); session_start();
        if (isset($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'admin') return 'admin';
    }
    return null;
}

function getApiUserId(): int {
    if (($_SESSION['role'] ?? '') === 'admin') return (int)($_SESSION['admin_id'] ?? 0);
    return (int)($_SESSION['user_id'] ?? 0);
}
?>
