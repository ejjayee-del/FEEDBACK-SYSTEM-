<?php
/**
 * admin_session.php – session management for admins (ADMIN_SESSION cookie)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

require_once __DIR__ . '/helpers.php';

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'admin';
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . getBaseUrl() . '/auth/admin_login.php');
        exit();
    }
}
?>
