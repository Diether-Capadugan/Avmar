<?php
// includes/bootstrap.php — Loaded first by every page. Sets up session, DB, and helpers.

// Start a secure session (only once, even if this file is included twice).
if (session_status() === PHP_SESSION_NONE) {
    $httpsValue = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    $isSecureRequest = in_array($httpsValue, ['on', '1'], true)
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;

    session_set_cookie_params([
        'lifetime' => 0,       // cookie deleted when browser closes
        'path'     => '/',
        'httponly' => true,    // JS cannot read the session cookie (blocks XSS theft)
        'samesite' => 'Lax',  // cookie not sent on cross-site requests (blocks CSRF)
        'secure'   => $isSecureRequest,
    ]);
    session_start();
}

// Defines the BASE_URL constant used for all links and redirects.
require_once __DIR__ . '/../config/app.php';

// Creates $pdo — the database connection used by every query in the project.
require_once __DIR__ . '/../config/database.php';

// General helpers: e(), redirect(), money(), csrf_*(), flash, uploads, validation.
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/mailer.php';

// Auth helpers: login_user(), logout_user(), guard_*(), is_logged_in(), is_admin().
// Also enforces the idle timeout on every request.
// Must be loaded after functions.php (needs set_flash, redirect) and after database.php (needs $pdo).
require_once __DIR__ . '/auth.php';
