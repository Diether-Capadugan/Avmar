<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$user    = $_SESSION['user'];
$isAdmin = ($user['role'] ?? '') === 'admin';
$isManagement = is_admin_or_staff();

$stmt = $pdo->prepare('SELECT first_name, last_name, username, email, phone, address_line, barangay, city, province, zip, profile_photo FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

$firstName = $profile['first_name'];
$lastName  = $profile['last_name'];
$initial   = strtoupper(substr($firstName, 0, 1));
$photoUrl  = !empty($profile['profile_photo'])
    ? BASE_URL . '/' . e($profile['profile_photo'])
    : null;

$hasAddress = !empty($profile['address_line']);

$pageTitle = 'My Profile';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">MY ACCOUNT</p><h1>Profile</h1></div>
    <a href="<?= BASE_URL ?>/pages/profile_edit.php" class="button small secondary">Edit Profile</a>
</div>

<div class="profile-card">

    <!-- Avatar + name -->
    <div class="profile-hero">
        <div class="profile-avatar">
            <?php if ($photoUrl): ?>
                <img src="<?= $photoUrl ?>" alt="<?= e($firstName) ?>">
            <?php else: ?>
                <span><?= $initial ?></span>
            <?php endif; ?>
        </div>
        <div class="profile-hero-info">
            <h2><?= e(trim($firstName . ' ' . $lastName)) ?></h2>
            <p class="muted"><?= e($profile['email']) ?></p>
            <?php if (!empty($profile['phone'])): ?>
                <p class="muted" style="font-size:0.85rem; margin-top:2px;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" style="vertical-align:-2px; margin-right:3px;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <?= e($profile['phone']) ?>
                </p>
            <?php endif; ?>
            <?php if ($isManagement): ?>
                <span class="status processing" style="margin-top:8px; display:inline-block;"><?= $isAdmin ? 'Administrator' : 'Staff' ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Info rows -->
    <div class="profile-info-section">
        <p class="eyebrow" style="margin-bottom:14px;">Account Details</p>
        <div class="profile-info-grid">
            <div class="profile-info-item">
                <span class="profile-info-label">First Name</span>
                <span class="profile-info-value"><?= e($firstName) ?></span>
            </div>
            <div class="profile-info-item">
                <span class="profile-info-label">Last Name</span>
                <span class="profile-info-value"><?= e($lastName) ?></span>
            </div>
            <div class="profile-info-item">
                <span class="profile-info-label">Username</span>
                <span class="profile-info-value"><?= e($profile['username']) ?></span>
            </div>
            <div class="profile-info-item">
                <span class="profile-info-label">Email</span>
                <span class="profile-info-value"><?= e($profile['email']) ?></span>
            </div>
            <div class="profile-info-item" style="grid-column:span 2;">
                <span class="profile-info-label">Phone</span>
                <span class="profile-info-value"><?= !empty($profile['phone']) ? e($profile['phone']) : '<span class="muted">—</span>' ?></span>
            </div>
        </div>
    </div>

    <!-- Delivery address -->
    <div class="profile-info-section">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
            <p class="eyebrow" style="margin:0;">Delivery Address</p>
            <a href="<?= BASE_URL ?>/pages/profile_edit.php?tab=address" class="muted" style="font-size:0.82rem; font-weight:600;">Edit →</a>
        </div>
        <?php if ($hasAddress): ?>
            <div class="profile-info-grid">
                <div class="profile-info-item" style="grid-column:span 2;">
                    <span class="profile-info-label">Street / Building</span>
                    <span class="profile-info-value"><?= e($profile['address_line']) ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">Barangay</span>
                    <span class="profile-info-value"><?= e($profile['barangay'] ?: '—') ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">City / Municipality</span>
                    <span class="profile-info-value"><?= e($profile['city'] ?: '—') ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">Province</span>
                    <span class="profile-info-value"><?= e($profile['province'] ?: '—') ?></span>
                </div>
                <div class="profile-info-item">
                    <span class="profile-info-label">ZIP Code</span>
                    <span class="profile-info-value"><?= e($profile['zip'] ?: '—') ?></span>
                </div>
            </div>
        <?php else: ?>
            <p class="muted" style="font-size:0.9rem;">No delivery address saved yet.
                <a href="<?= BASE_URL ?>/pages/profile_edit.php?tab=address" style="color:var(--accent); font-weight:600;">Add one →</a>
            </p>
        <?php endif; ?>
    </div>

    <!-- Actions -->
    <div class="profile-actions">
        <?php if ($isManagement): ?>
            <a href="<?= BASE_URL ?>/admin/index.php" class="button" style="width:100%;">Go to Admin Dashboard</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/customer/orders.php" class="button" style="width:100%;">View My Orders</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/pages/logout.php" class="button secondary" style="width:100%; color:var(--danger); border-color:rgba(255,59,48,0.2);">Logout</a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
