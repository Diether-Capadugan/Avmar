<?php
// pages/logout.php — Ends the session and redirects to the login page.
// logout_user() (in includes/auth.php) saves the cart, clears the session,
// expires the cookie, and destroys the session file.

require_once __DIR__ . '/../includes/bootstrap.php';

logout_user($pdo); // $pdo is passed so the cart can be saved before wiping

redirect(BASE_URL . '/pages/login.php');
