<?php
// Simple router for the admin portal. If the user is authenticated, send to dashboard;
// otherwise, send to login page. This avoids Apache 403 when hitting /admin/ directly.

// Try to include auth check if available, but fail-safe to login.
$isAuthed = false;
try {
    if (file_exists(__DIR__ . '/includes/auth_check.php')) {
        require_once __DIR__ . '/includes/auth_check.php';
        // Many auth_check.php files redirect automatically if not logged in.
        // If it doesn't, set $isAuthed based on session.
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $isAuthed = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }
} catch (Throwable $e) {
    $isAuthed = false;
}

if ($isAuthed && file_exists(__DIR__ . '/dashboard.php')) {
    header('Location: dashboard.php');
    exit;
}

// Default: go to login
header('Location: login.php');
exit;
?>



