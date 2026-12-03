<?php
// includes/bootstrap.php — Loaded first by every page. Sets up session, DB, and helpers.

// Start a secure session (only once, even if this file is included twice).
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,       // cookie deleted when browser closes
        'path'     => '/',
        'httponly' => true,    // JS cannot read the session cookie (blocks XSS theft)
        'samesite' => 'Lax',  // cookie not sent on cross-site requests (blocks CSRF)
        'secure'   => !empty($_SERVER['HTTPS']), // HTTPS-only on live server
    ]);
    session_start();
}

// Defines the BASE_URL constant used for all links and redirects.
require_once __DIR__ . '/../config/app.php';

// Creates $pdo — the database connection used by every query in the project.
require_once __DIR__ . '/../config/database.php';

// General helpers: e(), redirect(), money(), csrf_*(), flash, uploads, validation.
require_once __DIR__ . '/functions.php';

// Auth helpers: login_user(), logout_user(), guard_*(), is_logged_in(), is_admin().
// Also runs session fingerprint check and idle timeout on every request.
// Must be loaded after functions.php (needs set_flash, redirect) and after database.php (needs $pdo).
require_once __DIR__ . '/auth.php';
