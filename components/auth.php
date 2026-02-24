<?php
/**
 * components/auth.php
 * Authentication & Authorization helpers
 * All protected pages must call requireLogin() or requireAdmin() at the top
 */

/**
 * Redirect unauthenticated users to login page.
 * Call this at the top of every protected page.
 */
function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Ensure the current user is an admin.
 * Calls requireLogin() first, then checks role.
 * Shows 403 page for non-admins — prevents URL manipulation.
 */
function requireAdmin(): void {
    requireLogin();

    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        include __DIR__ . '/../public/access_denied.php';
        exit;
    }
}

/**
 * Check if the current session user is an admin (for conditional UI rendering).
 */
function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Store a one-time flash message in the session.
 * @param string $type    Bootstrap alert type: success|danger|warning|info
 * @param string $message HTML-safe message string
 */
function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Retrieve and clear the flash message from session.
 * Returns null if no flash is set.
 */
function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // Clear after reading (one-time display)
        return $flash;
    }
    return null;
}

/**
 * Echo the flash alert HTML if a flash message exists.
 */
function renderFlash(): void {
    $flash = getFlash();
    if ($flash) {
        $type = htmlspecialchars($flash['type']);
        $msg  = $flash['message']; // May contain safe HTML like <strong>
        echo "<div class=\"alert alert-{$type} alert-dismissible fade show\" role=\"alert\">
                <i class=\"bi bi-info-circle me-2\"></i>{$msg}
                <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\" aria-label=\"Close\"></button>
              </div>";
    }
}

/**
 * Escape output to prevent XSS attacks.
 * Use this on ALL user-supplied data before echoing to HTML.
 * @param string $str Raw string
 * @return string HTML-escaped string
 */
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
