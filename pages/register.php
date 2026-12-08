<?php
// pages/register.php — New customer account registration.
// Validates all fields, checks for duplicate email/username, hashes the
// password, inserts the user, then redirects to login with a success flash.

require_once __DIR__ . '/../includes/bootstrap.php';

// Already logged in — send straight to the appropriate dashboard.
if (!empty($_SESSION['user'])) {
    $redirect = is_admin_or_staff() ? BASE_URL . '/admin/index.php' : BASE_URL . '/customer/shop.php';
    redirect($redirect);
}

$errors = [];
$first_name = $last_name = $username = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); // Reject any request that lacks a valid CSRF token.

    // Sanitize all text inputs before validation.
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    // ── Field validation ─────────────────────────────────────────────────────
    if ($first_name === '' || $last_name === '') $errors[] = 'First and last name are required.';
    if ($username === '') $errors[] = 'Username is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            // ── Uniqueness check ─────────────────────────────────────────────
            // Prevent duplicate accounts by checking both email and username
            // in a single query before attempting the INSERT.
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
            $stmt->execute([$email, $username]);
            if ($stmt->fetch()) {
                $errors[] = 'Email or username is already taken.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT); // bcrypt hash
                $name = $first_name . ' ' . $last_name; // Composite display name

                $pdo->prepare('INSERT INTO users (first_name, last_name, username, email, password, role, account_status, name) VALUES (?,?,?,?,?,"customer","pending",?)')
                    ->execute([$first_name, $last_name, $username, $email, $hashed, $name]);

                log_activity('New account created: ' . $email);
                set_flash('success', 'Account created. It is pending administrator approval; you can log in after it is approved.');
                redirect(BASE_URL . '/pages/login.php');
            }
        } catch (Throwable $ex) {
            error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
            $errors[] = 'Unable to create account right now. Please try again.';
        }
    }
}

$pageTitle = 'Create Account';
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
    <a href="<?= BASE_URL ?>/pages/login.php" class="auth-nav-link">
        <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
        Log In
    </a>
    <a href="<?= BASE_URL ?>/pages/register.php" class="auth-nav-cta" style="font-weight: 700;">Register</a>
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

<section class="auth-card wide">
    <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="AVmar Bakery" class="auth-card-logo">
    <p class="eyebrow" style="text-align: center;">JOIN AVMAR BAKERY</p>
    <h1 style="text-align: center;">Create account</h1>
    <p class="muted" style="text-align: center; margin-bottom: 24px;">Start ordering your favorite baked goods today.</p>

    <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>

    <!-- Added autocomplete="off" to prevent browser auto-filling -->
    <form method="post" class="form-grid" autocomplete="off">
        <?= csrf_field() ?>
        
        <label>First name
            <input type="text" name="first_name" placeholder="Enter first name" required maxlength="100" autocomplete="off">
        </label>
        <label>Last name
            <input type="text" name="last_name" placeholder="Enter last name" required maxlength="100" autocomplete="off">
        </label>
        
        <label>Username
            <input type="text" name="username" placeholder="Choose a username" required maxlength="100" autocomplete="off">
        </label>
        <label>Email
            <input type="email" name="email" placeholder="Enter your email" required maxlength="255" autocomplete="off">
        </label>
        
        <label>Password
            <div class="password-wrapper">
                <input type="password" name="password" placeholder="Create a password" required minlength="6" autocomplete="new-password">
                <button type="button" class="password-toggle" aria-label="Toggle password visibility"></button>
            </div>
        </label>
        <label>Confirm password
            <div class="password-wrapper">
                <input type="password" name="confirm_password" placeholder="Confirm your password" required minlength="6" autocomplete="new-password">
                <button type="button" class="password-toggle" aria-label="Toggle password visibility"></button>
            </div>
        </label>
        
        <div class="span-two" style="margin-top: 12px;">
            <button class="button full">Create account</button>
        </div>
    </form>

    <p class="form-note">Already have an account? <a href="<?= BASE_URL ?>/pages/login.php" class="text-link">Log in</a></p>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>