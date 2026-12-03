<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$user    = $_SESSION['user'];
$isAdmin = ($user['role'] ?? '') === 'admin';
$errors  = [];
$success = '';

$stmt = $pdo->prepare('SELECT first_name, last_name, username, email, phone, address_line, barangay, city, province, zip, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

// ── Handle POST ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    // 1. Personal info + photo
    if ($action === 'info') {
        $first    = trim($_POST['first_name'] ?? '');
        $last     = trim($_POST['last_name']  ?? '');
        $username = trim($_POST['username']   ?? '');
        $email    = trim($_POST['email']      ?? '');
        $phone    = trim($_POST['phone']      ?? '');

        if ($first    === '')                              $errors[] = 'First name is required.';
        if ($last     === '')                              $errors[] = 'Last name is required.';
        if ($username === '')                              $errors[] = 'Username is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))   $errors[] = 'Enter a valid email address.';

        if (!$errors) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ? LIMIT 1');
            $dup->execute([$email, $username, $user['id']]);
            if ($dup->fetch()) $errors[] = 'That email or username is already taken.';
        }

        $newPhoto = null;
        if (!empty($_FILES['profile_photo']['name'])) {
            try {
                $newPhoto = upload_profile_photo($_FILES['profile_photo']);
                if ($newPhoto && !empty($profile['profile_photo'])) {
                    $oldFile = __DIR__ . '/../' . $profile['profile_photo'];
                    if (file_exists($oldFile)) @unlink($oldFile);
                }
            } catch (Throwable $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if (!$errors) {
            $photoSql   = $newPhoto ? ', profile_photo = ?' : '';
            $photoParam = $newPhoto ? [$newPhoto] : [];
            $params = array_merge([$first, $last, $first.' '.$last, $username, $email, $phone], $photoParam, [$user['id']]);
            $pdo->prepare("UPDATE users SET first_name=?, last_name=?, name=?, username=?, email=?, phone=?{$photoSql} WHERE id=?")
                ->execute($params);

            $_SESSION['user']['first_name'] = $first;
            $_SESSION['user']['last_name']  = $last;
            $_SESSION['user']['name']       = $first . ' ' . $last;
            $_SESSION['user']['email']      = $email;

            $success = 'Profile updated successfully.';
            $stmt->execute([$user['id']]);
            $profile = $stmt->fetch();
        }
    }

    // 2. Delivery address
    if ($action === 'address') {
        $pdo->prepare('UPDATE users SET address_line=?, barangay=?, city=?, province=?, zip=? WHERE id=?')
            ->execute([
                trim($_POST['address_line'] ?? ''),
                trim($_POST['barangay']     ?? ''),
                trim($_POST['city']         ?? ''),
                trim($_POST['province']     ?? ''),
                trim($_POST['zip']          ?? ''),
                $user['id']
            ]);
        $success = 'Delivery address saved.';
        $stmt->execute([$user['id']]);
        $profile = $stmt->fetch();
    }

    // 3. Password
    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $row = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $row->execute([$user['id']]);
        $hash = $row->fetchColumn();

        if (!password_verify($current, $hash)) $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 6)                  $errors[] = 'New password must be at least 6 characters.';
        if ($new !== $confirm)                 $errors[] = 'Passwords do not match.';

        if (!$errors) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $success = 'Password changed successfully.';
        }
    }
}

$pageTitle  = 'Edit Profile';
$firstName  = $profile['first_name'];
$lastName   = $profile['last_name'];
$initial    = strtoupper(substr($firstName, 0, 1));
$photoUrl   = !empty($profile['profile_photo'])
    ? BASE_URL . '/' . e($profile['profile_photo'])
    : null;

// Which tab to show: POST action, or ?tab= query param, default 'info'
$activeTab = $_POST['action'] ?? ($_GET['tab'] ?? 'info');
if (!in_array($activeTab, ['info', 'address', 'password'])) $activeTab = 'info';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">MY ACCOUNT</p><h1>Edit Profile</h1></div>
    <a href="<?= BASE_URL ?>/pages/profile.php" class="button small secondary">← Back to Profile</a>
</div>

<?php if ($success): ?>
    <div class="alert success" style="max-width:600px; margin: 0 auto 16px;"><?= e($success) ?></div>
<?php endif; ?>
<?php foreach ($errors as $err): ?>
    <div class="alert error" style="max-width:600px; margin: 0 auto 8px;"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="profile-card">

    <!-- Avatar header (photo change lives here) -->
    <div class="profile-hero" style="padding-bottom: 24px;">
        <form method="post" enctype="multipart/form-data" id="avatarForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action"     value="info">
            <input type="hidden" name="first_name" value="<?= e($firstName) ?>">
            <input type="hidden" name="last_name"  value="<?= e($lastName) ?>">
            <input type="hidden" name="username"   value="<?= e($profile['username']) ?>">
            <input type="hidden" name="email"      value="<?= e($profile['email']) ?>">
            <input type="hidden" name="phone"      value="<?= e($profile['phone'] ?? '') ?>">
            <input type="file"   name="profile_photo" id="avatarInput" accept="image/jpeg,image/png,image/webp" style="display:none;">

            <button type="button" class="profile-avatar-btn" id="avatarBtn" title="Change photo">
                <div class="profile-avatar" id="avatarPreview">
                    <?php if ($photoUrl): ?>
                        <img src="<?= $photoUrl ?>" alt="Profile photo">
                    <?php else: ?>
                        <span><?= $initial ?></span>
                    <?php endif; ?>
                </div>
                <div class="profile-avatar-overlay">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </button>
        </form>

        <div class="profile-hero-info">
            <h2><?= e($firstName . ' ' . $lastName) ?></h2>
            <p class="muted" style="font-size:0.85rem;">Tap the photo to change it</p>
        </div>
    </div>

    <!-- Tabs -->
    <div class="profile-tabs">
        <button class="profile-tab <?= $activeTab === 'info'     ? 'active' : '' ?>" data-tab="info">Personal Info</button>
        <button class="profile-tab <?= $activeTab === 'address'  ? 'active' : '' ?>" data-tab="address">Delivery Address</button>
        <button class="profile-tab <?= $activeTab === 'password' ? 'active' : '' ?>" data-tab="password">Password</button>
    </div>

    <!-- Tab: Personal Info -->
    <div class="profile-tab-content <?= $activeTab === 'info' ? 'active' : '' ?>" id="tab-info">
        <form method="post" enctype="multipart/form-data" class="form-stack" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="info">
            <div class="form-grid">
                <label>First Name
                    <input type="text" name="first_name" required maxlength="100" value="<?= e($profile['first_name']) ?>">
                </label>
                <label>Last Name
                    <input type="text" name="last_name" required maxlength="100" value="<?= e($profile['last_name']) ?>">
                </label>
                <label>Username
                    <input type="text" name="username" required maxlength="100" value="<?= e($profile['username']) ?>">
                </label>
                <label>Email Address
                    <input type="email" name="email" required maxlength="255" value="<?= e($profile['email']) ?>">
                </label>
                <label style="grid-column:span 2;">Phone Number
                    <input type="text" name="phone" maxlength="30" placeholder="e.g. 0917 123 4567" value="<?= e($profile['phone'] ?? '') ?>">
                </label>
            </div>
            <button class="button" style="width:100%;">Save Changes</button>
        </form>
    </div>

    <!-- Tab: Delivery Address -->
    <div class="profile-tab-content <?= $activeTab === 'address' ? 'active' : '' ?>" id="tab-address">
        <form method="post" class="form-stack" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="address">
            <label>House No. / Street / Building
                <input type="text" name="address_line" maxlength="255" placeholder="e.g. 123 Rizal St., Purok 2" value="<?= e($profile['address_line'] ?? '') ?>">
            </label>
            <div class="form-grid">
                <label>Barangay
                    <input type="text" name="barangay" maxlength="100" placeholder="e.g. Brgy. San Jose" value="<?= e($profile['barangay'] ?? '') ?>">
                </label>
                <label>City / Municipality
                    <input type="text" name="city" maxlength="100" placeholder="e.g. Davao City" value="<?= e($profile['city'] ?? '') ?>">
                </label>
                <label>Province
                    <input type="text" name="province" maxlength="100" placeholder="e.g. Davao del Sur" value="<?= e($profile['province'] ?? '') ?>">
                </label>
                <label>ZIP Code
                    <input type="text" name="zip" maxlength="10" placeholder="e.g. 8000" value="<?= e($profile['zip'] ?? '') ?>">
                </label>
            </div>
            <button class="button" style="width:100%;">Save Address</button>
        </form>
    </div>

    <!-- Tab: Password -->
    <div class="profile-tab-content <?= $activeTab === 'password' ? 'active' : '' ?>" id="tab-password">
        <form method="post" class="form-stack" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Current Password
                <div class="password-wrapper">
                    <input type="password" name="current_password" required autocomplete="current-password">
                    <button type="button" class="password-toggle" aria-label="Toggle password visibility"></button>
                </div>
            </label>
            <label>New Password
                <div class="password-wrapper">
                    <input type="password" name="new_password" required minlength="6" autocomplete="new-password">
                    <button type="button" class="password-toggle" aria-label="Toggle password visibility"></button>
                </div>
            </label>
            <label>Confirm New Password
                <div class="password-wrapper">
                    <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password">
                    <button type="button" class="password-toggle" aria-label="Toggle password visibility"></button>
                </div>
            </label>
            <button class="button" style="width:100%;">Change Password</button>
        </form>
    </div>
</div>

<script>
(function () {
    // Avatar click → file input → auto-submit
    const avatarBtn   = document.getElementById('avatarBtn');
    const avatarInput = document.getElementById('avatarInput');
    const avatarForm  = document.getElementById('avatarForm');
    if (avatarBtn && avatarInput) {
        avatarBtn.addEventListener('click', () => avatarInput.click());
        avatarInput.addEventListener('change', function () {
            if (!this.files[0]) return;
            const reader = new FileReader();
            reader.onload = e => {
                document.getElementById('avatarPreview').innerHTML =
                    '<img src="' + e.target.result + '" alt="Preview">';
            };
            reader.readAsDataURL(this.files[0]);
            avatarForm.submit();
        });
    }

    // Tab switching
    const tabs  = document.querySelectorAll('.profile-tab');
    const panes = document.querySelectorAll('.profile-tab-content');
    function activateTab(id) {
        tabs.forEach(t  => t.classList.toggle('active', t.dataset.tab === id));
        panes.forEach(p => p.classList.toggle('active', p.id === 'tab-' + id));
    }
    tabs.forEach(t => t.addEventListener('click', () => activateTab(t.dataset.tab)));
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
