<?php
// Authentication and role control for the Light Studios admin backend.
session_start();

if (empty($_SESSION['authenticated'])) {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (basename($script) !== 'login.php') {
        header('Location: ' . (strpos($script, '/app/') !== false ? '/app/login.php' : '../login.php'));
        exit;
    }
}

if (!isset($_SESSION['role'])) {
    $_SESSION['role'] = 'viewer';
}

function currentRole() {
    return $_SESSION['role'] ?? 'viewer';
}

function currentUsername() {
    return $_SESSION['username'] ?? '';
}

function isAdmin() {
    return currentRole() === 'admin';
}

function requireAdmin() {
    if (!isAdmin()) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
                <h2>Access denied</h2>
                <p>Your current role is <b>Viewer</b>. Only <b>Admin</b> can perform this action.</p>
                <a href="javascript:history.back()">&larr; Go back</a>
             </div>');
    }
}
