<?php
// Authentication and role control for the Light Studios admin backend.

// Start the session only if it has not already been started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether the user is authenticated.
if (empty($_SESSION['authenticated'])) {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';

    // Allow the login page to load without authentication.
    if (basename($script) !== 'login.php') {
        $loginPath = strpos($script, '/app/') !== false
            ? '/app/login.php'
            : '../login.php';

        header('Location: ' . $loginPath);
        exit;
    }
}

// Set viewer as the default role if no role exists.
if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = 'viewer';
}

// Return the current user's role.
function currentRole(): string
{
    return $_SESSION['role'] ?? 'viewer';
}

// Return the current username.
function currentUsername(): string
{
    return $_SESSION['username'] ?? '';
}

// Check whether the current user is an administrator.
function isAdmin(): bool
{
    return currentRole() === 'admin';
}

// Allow only administrators to perform protected actions.
function requireAdmin(): void
{
    if (!isAdmin()) {
        http_response_code(403);

        die(
            '<div style="font-family:sans-serif;padding:40px;text-align:center;">
                <h2>Access denied</h2>
                <p>Your current role is <b>Viewer</b>. Only <b>Admin</b> can perform this action.</p>
                <a href="javascript:history.back()">&larr; Go back</a>
            </div>'
        );
    }
}