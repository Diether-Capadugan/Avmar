</main>

<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-col">
            <a href="<?= BASE_URL ?>/" class="brand" style="font-size: 1.5rem; font-weight: 800; display: block; margin-bottom: 12px; color: var(--text-main);">AVmar<span style="color: var(--accent);">.</span></a>
            <p>Freshly baked goods made with love. Your neighborhood bakery, online.</p>
        </div>
        <div class="footer-col">
            <h4>Quick Links</h4>
            <?php if ($isManagement): ?>
                <a href="<?= BASE_URL ?>/admin/index.php">Admin Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/orders.php">Manage Orders</a>
                <a href="<?= BASE_URL ?>/admin/products_inventory.php">Products &amp; Inventory</a>
                <?php if ($isAdmin): ?><a href="<?= BASE_URL ?>/admin/users.php">Users &amp; Approvals</a><?php endif; ?>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/customer/shop.php">Shop</a>
                <a href="<?= BASE_URL ?>/pages/about.php">About Us</a>
                <a href="<?= BASE_URL ?>/pages/contact.php">Contact Us</a>
                <?php if ($isLoggedIn): ?>
                    <a href="<?= BASE_URL ?>/customer/orders.php">My Orders</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="footer-col">
            <h4>Store Hours & Location</h4>
            <p>Mon - Sat: 7:00 AM - 8:00 PM</p>
            <p>Sunday: 8:00 AM - 5:00 PM</p>
            <p style="margin-top: 8px;">123 Baker Street,<br>Breadtown City</p>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> AVmar Bakery Shop. All rights reserved.
    </div>
</footer>

<?php if ($isLoggedIn): ?>
<nav class="bottom-nav">
    <?php if ($isManagement): ?>
        <a href="<?= BASE_URL ?>/customer/shop.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'customer/shop.php') !== false ? 'active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            Home
        </a>
        <a href="<?= BASE_URL ?>/admin/index.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'admin/index') !== false ? 'active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
            Dashboard
        </a>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'admin/orders.php') !== false ? 'active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            Orders
        </a>
    <?php else: ?>
        <a href="<?= BASE_URL ?>/customer/shop.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'shop.php') !== false ? 'active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            Home
        </a>
        <a href="<?= BASE_URL ?>/customer/cart.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'cart.php') !== false ? 'active' : '' ?>" style="position:relative;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Cart
            <?php if ($cartCount > 0): ?><span class="cart-badge" style="top:0; right:10px;"><?= $cartCount ?></span><?php endif; ?>
        </a>
        <a href="<?= BASE_URL ?>/pages/profile.php" class="<?= strpos($_SERVER['REQUEST_URI'], 'profile.php') !== false ? 'active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            Account
        </a>
    <?php endif; ?>
</nav>
<?php endif; ?>

<!-- QUICK VIEW MODAL HTML -->
<div class="modal-overlay" id="quickViewModal">
    <div class="modal-content">
        <button class="modal-close" id="modalCloseBtn">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
        <div class="modal-image-wrapper">
            <img id="modalImg" src="" alt="Product">
        </div>
        <div class="modal-info">
            <p class="eyebrow">QUICK VIEW</p>
            <h2 id="modalTitle">Product Name</h2>
            <p id="modalPrice" class="modal-price">₱0.00</p>
            <p id="modalDesc" class="modal-desc">Product description goes here.</p>
            
            <?php if (!$isManagement): ?>
            <form method="post" action="<?= BASE_URL ?>/customer/cart.php" style="margin-top: auto; width: 100%;">
                <input type="hidden" name="csrf_token" id="modalCsrf" value="">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" id="modalProductId" value="">
                <button class="button full">Add to Cart</button>
            </form>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/admin/products_inventory.php" class="button full">Manage in Admin</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- TOAST CONTAINER -->
<div id="toastContainer" class="toast-container"></div>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>