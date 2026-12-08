<?php
// includes/functions.php — General helpers used across every page.


// ── e($value) ────────────────────────────────────────────────────────────────
// Escapes a value for safe HTML output. Prevents XSS attacks.
// Always use e() when printing user-supplied data in a page.
// e.g. echo e($user['name']);  instead of  echo $user['name'];
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}


// ── redirect(string $url) ────────────────────────────────────────────────────
// Sends the browser to a new URL and stops the current script.
// exit is required — without it the rest of the page would still run.
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}


// ── set_flash / get_flash ────────────────────────────────────────────────────
// Flash messages are one-time alerts stored in the session.
// set_flash() saves the message; get_flash() reads it once then deletes it.
// Used to show success/error banners after a redirect.
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']); // delete so it only shows once
    return $flash;
}


// ── money($amount) ───────────────────────────────────────────────────────────
// Formats a number as Philippine Peso. e.g. money(1500) → "₱1,500.00"
function money($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}


// ── make_order_id() ──────────────────────────────────────────────────────────
// Generates a unique order ID using the current timestamp + random suffix.
// e.g. ORD-20261203143022-847
function make_order_id(): string
{
    return 'ORD-' . date('YmdHis') . '-' . random_int(100, 999);
}


// ── log_activity(string $message) ────────────────────────────────────────────
// Appends a timestamped line to logs/activity.log.
// Used for key events: logins, order placements, etc.
function log_activity(string $message): void
{
    $line = date('[Y-m-d H:i:s] ') . $message . PHP_EOL;
    error_log($line, 3, __DIR__ . '/../logs/activity.log'); // mode 3 = append to file
}


// ── require_login / require_admin / require_customer ─────────────────────────
// These call the guard_* functions defined in includes/auth.php.
// They exist so all existing page files work without renaming anything.
function require_login(): void    { guard_login(); }
function require_customer(): void { guard_customer(); }
function require_admin(): void    { guard_admin(); }
function require_admin_or_staff(): void { guard_admin_or_staff(); }


// ── CSRF Protection ──────────────────────────────────────────────────────────
// CSRF (Cross-Site Request Forgery): an attacker tricks a logged-in user's
// browser into submitting a form on our site without their knowledge.
// Defence: embed a secret token in every form; reject any POST that lacks it.

// Returns the session CSRF token, generating one if it doesn't exist yet.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // 64-char random hex string
    }
    return $_SESSION['csrf_token'];
}

// Returns a hidden <input> tag to embed in every HTML form.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Call at the top of every POST handler. Stops the request with 403 if the
// token is missing or wrong. Uses hash_equals() to prevent timing attacks.
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request (CSRF check failed).');
    }
}


// ── File Upload Helpers ──────────────────────────────────────────────────────
// All three upload functions use the same security steps:
//   1. Check PHP's upload error code.
//   2. Confirm the file came via HTTP POST (is_uploaded_file).
//   3. Enforce a size limit.
//   4. Detect MIME type from file content — not the extension — to block
//      files like shell.php renamed to shell.jpg.
//   5. Generate a random filename to prevent guessing the URL.

// Saves a product image to uploads/products/. Returns the relative path or null.
function upload_product_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)
        throw new RuntimeException('Image upload failed.');
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']))
        throw new RuntimeException('Invalid uploaded image.');
    if ($file['size'] > 3 * 1024 * 1024)
        throw new RuntimeException('Image must be 3 MB or smaller.');

    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]))
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');

    $dir = dirname(__DIR__) . '/uploads/products/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir))
        throw new RuntimeException('Could not create upload directory.');
    if (!is_writable($dir))
        throw new RuntimeException('Upload directory is not writable.');

    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename))
        throw new RuntimeException('Could not save image.');

    return 'uploads/products/' . $filename;
}

// Saves a user profile photo to uploads/avatars/. Returns the relative path or null.
function upload_profile_photo(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)
        throw new RuntimeException('Photo upload failed.');
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']))
        throw new RuntimeException('Invalid uploaded file.');
    if ($file['size'] > 3 * 1024 * 1024)
        throw new RuntimeException('Photo must be 3 MB or smaller.');

    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]))
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');

    $dir = dirname(__DIR__) . '/uploads/avatars/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir))
        throw new RuntimeException('Could not create avatars directory.');
    if (!is_writable($dir))
        throw new RuntimeException('Avatars directory is not writable.');

    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename))
        throw new RuntimeException('Could not save photo.');

    return 'uploads/avatars/' . $filename;
}

// Saves a GCash/bank payment screenshot to uploads/payments/. Returns path or null.
function upload_payment_proof(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)
        throw new RuntimeException('Proof upload failed.');
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']))
        throw new RuntimeException('Invalid uploaded file.');
    if ($file['size'] > 4 * 1024 * 1024) // 4 MB — screenshots can be larger
        throw new RuntimeException('Image must be 4 MB or smaller.');

    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]))
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');

    $dir = dirname(__DIR__) . '/uploads/payments/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir))
        throw new RuntimeException('Could not create payments directory.');
    if (!is_writable($dir))
        throw new RuntimeException('Payments directory is not writable.');

    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename))
        throw new RuntimeException('Could not save proof.');

    return 'uploads/payments/' . $filename;
}


// ── validate_product(array $data, array $validCategoryIds) ───────────────────
// Server-side validation for the product form in admin/products_inventory.php.
// Returns an array of error strings — empty array means valid.
// Browser validation can be bypassed; this is the authoritative check.
function validate_product(array $data, array $validCategoryIds): array
{
    $errors = [];

    if (trim($data['name'] ?? '') === '')
        $errors[] = 'Product name is required.';

    if (!in_array((int)($data['category_id'] ?? 0), $validCategoryIds, true))
        $errors[] = 'Choose a valid category.';

    if (!is_numeric($data['price'] ?? null) || (float) $data['price'] <= 0)
        $errors[] = 'Price must be greater than zero.';

    if (filter_var($data['stock'] ?? null, FILTER_VALIDATE_INT) === false || (int) $data['stock'] < 0)
        $errors[] = 'Stock must be a non-negative whole number.';

    if (filter_var($data['low_stock_threshold'] ?? null, FILTER_VALIDATE_INT) === false
        || (int) $data['low_stock_threshold'] < 0)
        $errors[] = 'Low-stock threshold must be a non-negative whole number.';

    return $errors;
}
