<?php
/**
 * user_session.php – session management for regular users (USER_SESSION cookie)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('USER_SESSION');
    session_start();
}

require_once __DIR__ . '/helpers.php';

function isUserLoggedIn(): bool {
    return isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user';
}

function requireUser(): void {
    if (!isUserLoggedIn()) {
        header('Location: ' . getBaseUrl() . '/auth/user_login.php');
        exit();
    }
}
?>
