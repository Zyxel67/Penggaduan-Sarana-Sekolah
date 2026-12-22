<?php
/**
 * auth.php - Centralized authentication & session security.
 * Include this on EVERY page AFTER config.php.
 * Provides: secure session settings, CSRF protection, require_login() gate.
 */

// --- Secure session configuration (must be set BEFORE session_start) ---
ini_set('session.cookie_httponly', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_samesite', 'Strict');

$session_cookie_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');

session_set_cookie_params([
    'lifetime' => 0,            // session cookie (expires when browser closes)
    'path' => '/',
    'domain' => '',
    'secure' => $session_cookie_secure,
    'httponly' => true,
    'samesite' => 'Strict',
]);

session_start();

// --- CSRF protection ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Return the current CSRF token value.
 */
function csrf_token() {
    return $_SESSION['csrf_token'] ?? '';
}

/**
 * Render a hidden CSRF input field for use inside forms.
 */
function csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(csrf_token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}

/**
 * Validate a submitted CSRF token. Halts with 403 if invalid.
 */
function verify_csrf() {
    $post_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $post_token)) {
        http_response_code(403);
        exit('Token CSRF tidak valid. Permintaan ditolak.');
    }
}

function redirect_to_login() {
    $script_directory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if (basename($script_directory) === 'admin') {
        $script_directory = dirname($script_directory);
    }

    header('Location: ' . rtrim($script_directory, '/') . '/login.php');
    exit();
}

/**
 * Require a valid login. Redirects to login.php if not authenticated.
 * Use this at the top of every protected page.
 */
function require_login() {
    if (empty($_SESSION['user_id'])) {
        redirect_to_login();
    }
}

/**
 * Require admin access. Only Admin role (not Petugas, not Siswa).
 */
function require_admin() {
    if (empty($_SESSION['user_id'])) {
        redirect_to_login();
    }
    if (!empty($_SESSION['is_student'])) {
        header("Location: index.php");
        exit();
    }
    if ($_SESSION['hak'] !== 'Admin') {
        header("Location: ../petugas_reports.php");
        exit();
    }
}

/**
 * Require petugas or admin access. Blocks Siswa.
 * Petugas can view/interact but not delete.
 */
function require_petugas() {
    if (empty($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    if (!empty($_SESSION['is_student'])) {
        header("Location: index.php");
        exit();
    }
    if (!in_array($_SESSION['hak'] ?? '', ['Admin', 'Petugas'], true)) {
        header("Location: index.php");
        exit();
    }
}

/**
 * Redirect to dashboard if already logged in (used on login page).
 */
function require_guest() {
    if (!empty($_SESSION['user_id'])) {
        $destination = !empty($_SESSION['is_student'])
            ? "index.php"
            : (($_SESSION['hak'] ?? '') === 'Petugas' ? "petugas_reports.php" : "admin/dashboard.php");
        header("Location: " . $destination);
        exit();
    }
}