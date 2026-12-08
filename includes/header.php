<?php
require_once __DIR__ . '/notification_state.php';

$pageTitle = $pageTitle ?? 'AVmar Bakery Shop';
$flashMessage = get_flash();
$isLoggedIn = !empty($_SESSION['user']);
$isAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';
$isManagement = is_admin_or_staff();
$notificationSummary = [
    'inventory_alert_count' => 0,
    'out_of_stock_count' => 0,
    'pending_account_count' => 0,
    'pending_order_count' => 0,
    'unread_count' => 0,
    'unread_product_count' => 0,
    'unread_account_count' => 0,
    'unread_order_count' => 0,
];
if ($isManagement) {
    $notificationSummary = sync_management_notification_state(
        $pdo,
        (int) $_SESSION['user']['id'],
        $isAdmin
    );
}
$inventoryAlertCount = $notificationSummary['inventory_alert_count'];
$outOfStockCount = $notificationSummary['out_of_stock_count'];
$pendingAccountCount = $notificationSummary['pending_account_count'];
$pendingOrderCount = $notificationSummary['pending_order_count'];
$notificationCount = $notificationSummary['unread_count'];
$unreadProductCount = $notificationSummary['unread_product_count'];
$unreadAccountCount = $notificationSummary['unread_account_count'];
$unreadOrderCount = $notificationSummary['unread_order_count'];

$currentQuery = $_GET['q'] ?? '';
$currentCategory = $_GET['category'] ?? '';
$cartCount = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title><?= e($pageTitle) ?> | AVmar Bakery</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a class="brand" href="<?= BASE_URL ?>/" style="text-decoration: none;">
            <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="AVmar Bakery" class="sidebar-logo">
        </a>
        <button class="close-sidebar" id="closeSidebar">&times;</button>
    </div>
    <div class="sidebar-links">
        <?php if ($isManagement): ?>
            <p class="eyebrow" style="padding-left: 16px; margin-top: 10px;">Management</p>
            <a href="<?= BASE_URL ?>/admin/index.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'admin/index') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/products_inventory.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'products_inventory.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                Products &amp; Inventory
            </a>
            <a href="<?= BASE_URL ?>/admin/notifications.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'notifications.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 004 0"></path></svg>
                Notification<?php if ($notificationCount > 0): ?><span class="nav-count"><?= $notificationCount ?></span><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'admin/orders.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                Manage Orders
            </a>
            <?php if ($isAdmin): ?>
                <a href="<?= BASE_URL ?>/admin/customers.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'customers.php') !== false ? 'active' : '' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8zm10 1v6m3-3h-6"></path></svg>
                    Customers
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/admin/reports.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'reports.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M18 17V9m-5 8V5m-5 12v-5"></path></svg>
                Reports
            </a>
            <?php if ($isAdmin): ?>
                <a href="<?= BASE_URL ?>/admin/users.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'users.php') !== false ? 'active' : '' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8zm10 1v6m3-3h-6"></path></svg>
                    Users &amp; Approvals
                </a>
            <?php endif; ?>
            
            <hr style="border: none; border-top: 1px solid rgba(0,0,0,0.05); margin: 16px 0;">
            
            <!-- Removed Home from here -->
            <a href="<?= BASE_URL ?>/pages/profile.php">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Profile Settings
            </a>
            <a href="<?= BASE_URL ?>/pages/logout.php" style="color: var(--danger); margin-top: auto;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 17l5-5-5-5m5 5H3m9-9h5a2 2 0 012 2v14a2 2 0 01-2 2h-5"></path></svg>
                Logout
            </a>
        <?php else: ?>
            <p class="eyebrow" style="padding-left: 16px; margin-top: 10px;">Shop by Category</p>
            <a href="<?= BASE_URL ?>/customer/shop.php" class="<?= empty($currentCategory) ? 'active' : '' ?>">All Items</a>
            <?php foreach (['Bread','Cakes','Pastries','Cookies','Celebration'] as $cat): ?>
                <a href="<?= BASE_URL ?>/customer/shop.php?category=<?= urlencode($cat) ?>" class="<?= $currentCategory === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
            <?php endforeach; ?>
            
            <hr style="border: none; border-top: 1px solid rgba(0,0,0,0.05); margin: 16px 0;">
            <a href="<?= BASE_URL ?>/pages/about.php">About Us</a>
            <a href="<?= BASE_URL ?>/pages/contact.php">Contact Us</a>

            <?php if ($isLoggedIn): ?>
                <hr style="border: none; border-top: 1px solid rgba(0,0,0,0.05); margin: 16px 0;">
                <a href="<?= BASE_URL ?>/customer/orders.php">My Orders</a>
                <a href="<?= BASE_URL ?>/pages/profile.php">Profile Settings</a>
                <a href="<?= BASE_URL ?>/pages/logout.php" style="color: var(--danger); margin-top: auto;">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/pages/login.php" style="margin-top: auto;">Login</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</aside>

<header class="floating-header">
    <button class="menu-toggle" id="navToggle" aria-label="Open menu">
        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
    </button>

    <!-- Search Bar -->
    <form class="header-search" method="get" action="<?= BASE_URL ?>/customer/shop.php">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
        <input type="text" name="q" placeholder="Search baked goods..." value="<?= e($currentQuery) ?>" autocomplete="off">
        <?php if ($currentCategory): ?><input type="hidden" name="category" value="<?= e($currentCategory) ?>"><?php endif; ?>
    </form>

    <?php if ($isLoggedIn): ?>
    <nav class="desktop-nav-pill">
        <?php if ($isManagement): ?>
            <!-- ADMIN TOP NAV -->
            
            <!-- Added Home button here -->
            <a href="<?= BASE_URL ?>/customer/shop.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'customer/shop.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Home
            </a>

            <a href="<?= BASE_URL ?>/admin/index.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'admin/index') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/notifications.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'admin/notifications.php') !== false ? 'active' : '' ?>" aria-label="Notification" title="Notification">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 004 0"></path></svg>
                <?php if ($notificationCount > 0): ?><span class="nav-count"><?= $notificationCount ?></span><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/pages/profile.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'profile.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Account
            </a>
        <?php else: ?>
            <!-- CUSTOMER TOP NAV -->
            <a href="<?= BASE_URL ?>/customer/shop.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'shop.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                Home
            </a>
            <a href="<?= BASE_URL ?>/customer/cart.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'cart.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                Cart
                <?php if ($cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/pages/profile.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'profile.php') !== false ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                Account
            </a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</header>

<main class="container">
    <?php if ($flashMessage): ?>
        <div class="alert <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
    <?php endif; ?>
