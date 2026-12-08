<?php
// pages/login.php — Handles customer and admin login.
// Validates credentials, enforces a rate limit, restores the saved cart,
// and sets an optional "remember email" cookie before redirecting by role.

require_once __DIR__ . '/../includes/bootstrap.php';

// Already logged in — send straight to the appropriate dashboard.
if (!empty($_SESSION['user'])) {
    $redirect = is_admin_or_staff() ? BASE_URL . '/admin/index.php' : BASE_URL . '/customer/shop.php';
    redirect($redirect);
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); // Reject any request that lacks a valid CSRF token.

    // ── Rate limiting ────────────────────────────────────────────────────────
    // Block further attempts for 60 seconds after 5 consecutive failures.
    // The counter resets automatically once the lockout window expires.
    if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
        if (time() - $_SESSION['last_login_attempt'] < 60) {
            $error = 'Too many failed attempts. Please try again after 60 seconds.';
        } else {
            $_SESSION['login_attempts'] = 0; // Lockout window passed — reset counter.
        }
    }

    if (empty($error)) {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Basic format check before hitting the database.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Enter a valid email address and password.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                $credentialsValid = $user && password_verify($password, $user['password']);
                if ($credentialsValid && ($user['account_status'] ?? 'approved') !== 'approved') {
                    $error = ($user['account_status'] ?? '') === 'pending'
                        ? 'Your account is awaiting administrator approval.'
                        : 'Your account was declined. Please contact the bakery administrator.';
                } elseif ($credentialsValid) {
                    // ── Successful login ─────────────────────────────────────
                    session_regenerate_id(true); // New session ID prevents session fixation.
                    $_SESSION['user'] = [
                        'id'         => (int)$user['id'],
                        'first_name' => $user['first_name'],
                        'last_name'  => $user['last_name'],
                        'name'       => $user['name'],
                        'email'      => $user['email'],
                        'role'       => $user['role'] // 'admin' or 'customer'
                    ];
                    $_SESSION['_last_active'] = time();
                    unset($_SESSION['login_attempts']); // Clear the failed-attempt counter.

                    // Restore the cart saved on previous logout (survives logout/login).
                    try {
                        $cartStmt = $pdo->prepare('SELECT cart_data FROM users WHERE id = ?');
                        $cartStmt->execute([$_SESSION['user']['id']]);
                        $savedCart = $cartStmt->fetchColumn();
                        if (!empty($savedCart)) {
                            $decoded = json_decode($savedCart, true);
                            if (is_array($decoded) && !empty($decoded)) {
                                $_SESSION['cart'] = $decoded;
                            }
                        }
                    } catch (Throwable $cartEx) {
                        // Non-fatal — log the error but let the login succeed.
                        error_log(date('[Y-m-d H:i:s] ') . 'Cart restore on login failed: ' . $cartEx->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
                    }

                    // ── Remember email cookie ────────────────────────────────
                    // Stores the email for 30 days if the checkbox was ticked;
                    // otherwise clears any existing cookie.
                    if (!empty($_POST['remember_email'])) {
                        $cookieParams = session_get_cookie_params();
                        setcookie(
                            'bakery_email',
                            $email,
                            time() + 60 * 60 * 24 * 30,
                            '/',
                            '',
                            (bool) ($cookieParams['secure'] ?? false),
                            true
                        );
                    } else {
                        setcookie('bakery_email', '', time() - 3600, '/'); // Expire the cookie immediately.
                    }

                    log_activity('Successful login: ' . $email);

                    // ── Post-login redirect ──────────────────────────────────
                    // Bounce the user back to the page they were trying to reach,
                    // or fall back to the role-appropriate default dashboard.
                    if (isset($_SESSION['redirect_after_login'])) {
                        $redirect = $_SESSION['redirect_after_login'];
                        unset($_SESSION['redirect_after_login']);
                        redirect($redirect);
                    } else {
                        redirect(in_array($user['role'], ['admin', 'staff'], true)
                            ? BASE_URL . '/admin/index.php'
                            : BASE_URL . '/customer/shop.php');
                    }
                } else {
                    // Wrong credentials — increment the rate-limit counter.
                    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                    $_SESSION['last_login_attempt'] = time();
                    $error = 'Email or password is incorrect.';
                }
            } catch (Throwable $ex) {
                error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
                $error = 'Unable to sign in right now. Please try again.';
            }
        }
    }
}

$pageTitle = 'Login';
require __DIR__ . '/../includes/header.php';
?>

<!-- LEFT NAVBAR (Sidebar Toggle) -->
<div class="auth-nav-left">
    <button class="auth-menu-btn" id="authMenuToggle" aria-label="Open menu">
        <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
</div>

<!-- RIGHT NAVBAR -->
<div class="auth-nav-right">
    <a href="<?= BASE_URL ?>/" class="auth-nav-link">
        <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10"/></svg>
        Home
    </a>
    <a href="<?= BASE_URL ?>/#about" class="auth-nav-link hide-sm">
        <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        About Us
    </a>
    <a href="<?= BASE_URL ?>/#contact" class="auth-nav-link hide-sm">
        <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        Contact Us
    </a>
    <a href="<?= BASE_URL ?>/pages/login.php" class="auth-nav-link" style="color: var(--accent); font-weight: 600;">
        <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
        Log In
    </a>
    <a href="<?= BASE_URL ?>/pages/register.php" class="auth-nav-cta">Register</a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('authMenuToggle');
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var headerSearch = document.querySelector('.header-search');
    var menuToggle = document.querySelector('.menu-toggle');
    var desktopNav = document.querySelector('.desktop-nav-pill');
    if (headerSearch) headerSearch.remove();
    if (menuToggle) menuToggle.remove();
    if (desktopNav) desktopNav.remove();
    if (btn && sidebar) {
        btn.addEventListener('click', function () {
            sidebar.classList.add('open');
            if (overlay) overlay.classList.add('active');
        });
    }
});
</script>

<section class="auth-card">
    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="AVmar Bakery" class="auth-card-logo">
    <p class="eyebrow" style="text-align: center;">WELCOME BACK</p>
    <h1 style="text-align: center;">Sign in</h1>
    <p class="muted" style="text-align: center;">Access your AVmar Bakery account.</p>

    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <!-- Added autocomplete="off" to prevent browser auto-filling -->
    <form method="post" class="form-stack" autocomplete="off">
        <?= csrf_field() ?>
        <label>Email address
            <input type="email" name="email" placeholder="Enter your email address" required maxlength="255" autocomplete="off">
        </label>
        <label>Password
            <div class="password-wrapper">
                <input type="password" name="password" placeholder="Enter your password" required autocomplete="new-password">
                <button type="button" class="password-toggle" aria-label="Toggle password visibility"></button>
            </div>
        </label>
        <label class="check">
            <input type="checkbox" name="remember_email" value="1">
            Remember my email
        </label>
        <button class="button full">Sign in</button>
    </form>

    <p class="form-note">New here? <a href="<?= BASE_URL ?>/pages/register.php" class="text-link">Create an account</a></p>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>