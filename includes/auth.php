<?php
// includes/auth.php — All authentication logic.
// Loaded by bootstrap.php on every request. The checks at the top run automatically.

// ── Idle timeout (30 minutes) ────────────────────────────────────────────────
// Automatically logs out users who have been inactive for over 30 minutes.
define('SESSION_IDLE_SECONDS', 1800);

if (!empty($_SESSION['user'])) {
    if (isset($_SESSION['_last_active'])
        && (time() - $_SESSION['_last_active']) > SESSION_IDLE_SECONDS) {
        // Session expired — destroy it and redirect to login.
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ' . BASE_URL . '/pages/login.php?timeout=1');
        exit;
    }
    // Still active — reset the idle clock.
    $_SESSION['_last_active'] = time();
}

if (!empty($_SESSION['user']['id'])) {
    $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $roleStmt->execute([$_SESSION['user']['id']]);
    $currentRole = $roleStmt->fetchColumn();
    if ($currentRole === false) {
        logout_user();
        header('Location: ' . BASE_URL . '/pages/login.php');
        exit;
    }
    $_SESSION['user']['role'] = $currentRole;
}


// ── login_user(array $user, PDO $pdo) ────────────────────────────────────────
// Called by login.php after password_verify() passes.
// 1. Regenerates the session ID — prevents session fixation attacks.
// 2. Writes the user data into $_SESSION.
// 3. Records the last-active timestamp.
// 4. Restores the user's saved cart from the database.
function login_user(array $user, $pdo): void
{
    session_regenerate_id(true); // assign a new session ID, delete the old one

    $_SESSION['user'] = [
        'id'         => (int) $user['id'],
        'first_name' => $user['first_name'],
        'last_name'  => $user['last_name'],
        'name'       => $user['name'],
        'email'      => $user['email'],
        'role'       => $user['role'], // 'admin' or 'customer'
    ];

    $_SESSION['_last_active'] = time();

    // Restore cart saved from previous logout.
    try {
        $stmt = $pdo->prepare('SELECT cart_data FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user']['id']]);
        $saved = $stmt->fetchColumn();
        if (!empty($saved)) {
            $decoded = json_decode($saved, true);
            if (is_array($decoded) && !empty($decoded)) {
                $_SESSION['cart'] = $decoded;
            }
        }
    } catch (Throwable $ex) {
        error_log(date('[Y-m-d H:i:s] ') . 'Cart restore failed: ' . $ex->getMessage() . PHP_EOL,
            3, __DIR__ . '/../logs/error.log');
    }
}


// ── logout_user(?PDO $pdo) ───────────────────────────────────────────────────
// Called by logout.php.
// 1. Saves the current cart to the DB so it survives the logout.
// 2. Clears $_SESSION.
// 3. Expires the session cookie in the browser.
// 4. Destroys the server-side session file.
function logout_user($pdo = null): void
{
    // Save cart before wiping the session.
    if ($pdo !== null && !empty($_SESSION['user']['id'])) {
        try {
            $pdo->prepare('UPDATE users SET cart_data = ? WHERE id = ?')
                ->execute([json_encode($_SESSION['cart'] ?? []), $_SESSION['user']['id']]);
        } catch (Throwable $ex) {
            error_log(date('[Y-m-d H:i:s] ') . 'Cart save failed: ' . $ex->getMessage() . PHP_EOL,
                3, __DIR__ . '/../logs/error.log');
        }
    }

    $_SESSION = [];

    // Tell the browser to delete the session cookie.
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}


// ── is_logged_in() ───────────────────────────────────────────────────────────
// Returns true if a user is currently logged in.
function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}


// ── is_admin() ───────────────────────────────────────────────────────────────
// Returns true if the logged-in user has the 'admin' role.
function is_admin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

function is_admin_or_staff(): bool
{
    return in_array($_SESSION['user']['role'] ?? '', ['admin', 'staff'], true);
}


// ── guard_login() ────────────────────────────────────────────────────────────
// Redirects to login if the visitor is not authenticated.
// Saves the intended URL so login.php can bounce them back after success.
// Place at the top of any page that requires a logged-in user.
function guard_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = BASE_URL . $_SERVER['REQUEST_URI'];
        set_flash('error', 'Please log in to continue.');
        redirect(BASE_URL . '/pages/login.php');
    }
}


// ── guard_admin() ────────────────────────────────────────────────────────────
// Returns 403 if the visitor is not an admin.
// Place at the top of every admin page.
function guard_admin(): void
{
    guard_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied. Administrator account required.');
    }
}

function guard_admin_or_staff(): void
{
    guard_login();
    if (!is_admin_or_staff()) {
        http_response_code(403);
        exit('Access denied. Staff or administrator account required.');
    }
}


// ── guard_customer() ─────────────────────────────────────────────────────────
// Redirects admins away from customer-only pages (cart, checkout, orders).
// Place at the top of customer-only pages.
function guard_customer(): void
{
    guard_login();
    if (is_admin_or_staff()) {
        set_flash('error', 'Staff and administrators cannot place orders. Use a customer account.');
        redirect(BASE_URL . '/admin/index.php');
    }
}
