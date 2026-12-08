<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contact') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $errors = [];

    if ($name === '' || $email === '' || $message === '') {
        $errors[] = 'Please complete every contact form field.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($name) > 150 || strlen($email) > 255 || strlen($message) > 10000) {
        $errors[] = 'Your message is too long. Please shorten it and try again.';
    }

    if ($errors) {
        set_flash('error', implode(' ', $errors));
    } else {
        $stored = false;
        try {
            $subject = 'Landing page message';
            $pdo->prepare(
                'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)'
            )->execute([$name, $email, $subject, $message]);
            $stored = true;

            send_contact_email($name, $email, $subject, $message);
            set_flash('success', 'Thank you! Your message has been sent.');
        } catch (Throwable $ex) {
            error_log(date('[Y-m-d H:i:s] ') . 'Contact form failed: ' . $ex->getMessage() . PHP_EOL,
                3, __DIR__ . '/logs/error.log');
            set_flash(
                'error',
                $stored
                    ? 'Your message was saved, but the email could not be delivered. Please try again later.'
                    : 'Your message could not be saved. Please try again later.'
            );
        }
    }

    redirect(BASE_URL . '/#contact');
}

if (!empty($_SESSION['user'])) {
    redirect(
        is_admin_or_staff()
            ? BASE_URL . '/admin/index.php'
            : BASE_URL . '/customer/shop.php'
    );
}

// Fetch a few featured products for the public showcase
try {
    $featured = $pdo->query(
        'SELECT p.id, p.name, p.price, p.image_url, p.stock, p.low_stock_threshold, c.name AS category
         FROM products p
         JOIN categories c ON c.id = p.category_id
         ORDER BY RAND()
         LIMIT 4'
    )->fetchAll();
} catch (Throwable $ex) {
    $featured = [];
}

$pageTitle = 'Welcome';
require __DIR__ . '/includes/header.php';
?>

<!-- Styles moved to assets/css/style.css -->

<!-- =========================================================
     LANDING PAGE CONTENT
     ========================================================= -->
<div class="landing-page" id="top">

    <!-- LEFT NAVBAR (Sidebar Toggle) -->
    <div class="lp-nav-left">
        <button class="lp-menu-btn" id="lpMenuToggle" aria-label="Open menu">
            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>

    <!-- RIGHT NAVBAR (Links with Standard Icons) -->
    <div class="lp-nav-right">
        <a href="#about" class="lp-nav-link hide-sm">
            <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            About Us
        </a>
        <a href="#contact" class="lp-nav-link hide-sm">
            <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Contact Us
        </a>
        <a href="<?= BASE_URL ?>/pages/login.php" class="lp-nav-link">
            <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
            Log In
        </a>
        <a href="<?= BASE_URL ?>/pages/register.php" class="lp-nav-cta">Register</a>
    </div>

    <!-- FULL PAGE HERO -->
    <section class="lp-hero">
        <div class="lp-hero-bg"></div>

        <div class="lp-hero-content">
            <p class="lp-eyebrow">FRESHLY BAKED · MADE WITH CARE</p>
            <h1 class="lp-hero-title">
                Your neighborhood bakery,<br>
                <span>online.</span>
            </h1>
            <p class="lp-hero-desc">
                Browse breads, cakes, pastries, cookies, and celebration treats
                from AVmar Bakery — baked fresh every morning.
            </p>
            <div class="lp-hero-actions">
                <a href="<?= BASE_URL ?>/pages/login.php" class="lp-btn-primary">
                    Start Ordering →
                </a>
                <a href="<?= BASE_URL ?>/pages/register.php" class="lp-btn-glass">
                    Create an Account
                </a>
            </div>
        </div>
    </section>

    <!-- CONTAINER FOR SECTIONS BELOW HERO -->
    <div class="lp-container">

        <!-- HOW IT WORKS -->
        <h2 class="lp-section-title">How it works</h2>
        <section class="lp-features">
            <article class="lp-feature-card lp-reveal">
                <div class="lp-feature-icon">
                    <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </div>
                <h3>Browse the Menu</h3>
                <p>Explore our full range of freshly baked breads, cakes, pastries, and celebration treats.</p>
            </article>
            <article class="lp-feature-card lp-reveal">
                <div class="lp-feature-icon">
                    <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <h3>Place Your Order</h3>
                <p>Add items to your cart, choose pickup or delivery, and pay via GCash, bank transfer, or at the counter.</p>
            </article>
            <article class="lp-feature-card lp-reveal">
                <div class="lp-feature-icon">
                    <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <h3>Track Your Order</h3>
                <p>View your order history, print receipts, and follow your order status in real time.</p>
            </article>
        </section>

        <!-- FEATURED PRODUCTS -->
        <?php if (!empty($featured)): ?>
            <h2 class="lp-section-title">Today's Favourites</h2>
            <section class="lp-products">
                <?php foreach ($featured as $product): ?>
                    <a href="<?= BASE_URL ?>/pages/login.php" class="lp-product-card lp-reveal">
                        <div class="lp-product-img">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?= BASE_URL ?>/<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" onerror="this.style.display='none'">
                            <?php else: ?>
                                <span style="font-size: 3rem;">🥐</span>
                            <?php endif; ?>
                        </div>
                        <div class="lp-product-info">
                            <span class="lp-product-cat"><?= e($product['category']) ?></span>
                            <span class="lp-product-name"><?= e($product['name']) ?></span>
                            <span class="lp-product-price"><?= money($product['price']) ?></span>
                            <?php if ((int) $product['stock'] < 1): ?>
                                <span class="stock-badge out">OUT OF STOCK</span>
                            <?php elseif ((int) $product['stock'] <= (int) $product['low_stock_threshold']): ?>
                                <span class="stock-badge low">LOW STOCK</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <!-- ABOUT US SECTION -->
        <section id="about" class="lp-section">
            <h2 class="lp-section-title">About Us</h2>
            <div class="lp-glass-panel lp-reveal">
                <div class="lp-about-grid">
                    <div class="lp-about-text">
                        <h3>Baking happiness since 2020</h3>
                        <p>
                            AVmar Bakery started as a small home kitchen project with a simple goal: to bring the warm, comforting taste of freshly baked bread to our neighborhood.
                        </p>
                        <p>
                            Today, we continue to use only the finest ingredients—no preservatives, no shortcuts. Every loaf, cake, and pastry is made with love and baked fresh daily. We believe that a good bakery is the heart of a happy community, and we're proud to be yours.
                        </p>
                        <div style="margin-top: 24px;">
                            <a href="<?= BASE_URL ?>/pages/register.php" class="lp-btn-primary" style="padding: 12px 24px; font-size: 0.9rem;">Join our community</a>
                        </div>
                    </div>
                    <div class="lp-about-image">
                        <img src="https://images.unsplash.com/photo-1555507036-ab1f4038808a?q=80&w=800&auto=format&fit=crop" alt="Baker preparing dough">
                    </div>
                </div>
            </div>
        </section>

        <!-- CONTACT US SECTION -->
        <section id="contact" class="lp-section">
            <h2 class="lp-section-title">Contact Us</h2>
            <div class="lp-glass-panel lp-reveal">
                <div class="lp-contact-grid">
                    
                    <!-- Contact Info Cards -->
                    <div class="lp-contact-info">
                        <div class="lp-contact-card">
                            <div class="icon">
                                <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <div>
                                <h4>Visit Our Store</h4>
                                <p>123 Baker Street,<br>Breadtown City</p>
                            </div>
                        </div>
                        <div class="lp-contact-card">
                            <div class="icon">
                                <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            </div>
                            <div>
                                <h4>Call Us</h4>
                                <p>0917 123 4567<br>Mon-Sat: 7AM - 8PM</p>
                            </div>
                        </div>
                        <div class="lp-contact-card">
                            <div class="icon">
                                <svg viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <h4>Email Us</h4>
                                <p>diether.capadugan@hcdc.edu.ph</p>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Form -->
                    <div class="lp-contact-form">
                        <h3>Send us a message</h3>
                        <form action="<?= BASE_URL ?>/" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="contact">
                            <label>Your Name
                                <input type="text" name="name" placeholder="Juan Dela Cruz" maxlength="150" required>
                            </label>
                            <label>Email Address
                                <input type="email" name="email" placeholder="juan@example.com" maxlength="255" required>
                            </label>
                            <label>Message
                                <textarea name="message" rows="4" maxlength="10000" placeholder="How can we help you?" required></textarea>
                            </label>
                            <button type="submit" class="lp-btn-primary" style="width: 100%; border-radius: 12px; padding: 14px; margin-top: 8px;">Send Message</button>
                        </form>
                    </div>

                </div>
            </div>
        </section>

        <!-- CTA BANNER -->
        <section class="lp-cta-banner lp-reveal">
            <h2>Ready to taste the difference?</h2>
            <p>
                Create your free account and start ordering from AVmar Bakery today.
                Freshly baked goods delivered to your door.
            </p>
            <a href="<?= BASE_URL ?>/pages/register.php" class="lp-btn-glass">
                Get Started →
            </a>
        </section>

    </div> <!-- End lp-container -->

</div>

<!-- =========================================================
     LANDING PAGE SCRIPT
     ========================================================= -->
<script>
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        
        // Remove the default header's search bar and desktop nav ONLY on this page
        var headerSearch = document.querySelector('.header-search');
        var menuToggle = document.querySelector('.menu-toggle');
        var desktopNav = document.querySelector('.desktop-nav-pill');
        
        if (headerSearch) headerSearch.remove();
        if (menuToggle) menuToggle.remove();
        if (desktopNav) desktopNav.remove();

        // Wire the landing page hamburger to the existing sidebar
        var lpMenuBtn = document.getElementById('lpMenuToggle');
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (lpMenuBtn && sidebar) {
            lpMenuBtn.addEventListener('click', function () {
                sidebar.classList.add('open');
                if (overlay) overlay.classList.add('active');
            });
        }

        var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // ---------- SCROLL REVEAL ----------
        var revealElements = document.querySelectorAll('.landing-page .lp-reveal');

        if (revealElements.length && !prefersReducedMotion && 'IntersectionObserver' in window) {
            var observer = new IntersectionObserver(
                function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('lp-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                },
                { root: null, rootMargin: '0px 0px -60px 0px', threshold: 0.1 }
            );
            revealElements.forEach(function (el) { observer.observe(el); });
        } else {
            revealElements.forEach(function (el) { el.classList.add('lp-visible'); });
        }

        // ---------- HERO PARALLAX ----------
        var heroBg = document.querySelector('.landing-page .lp-hero-bg');
        var hero = document.querySelector('.landing-page .lp-hero');

        if (heroBg && hero && !prefersReducedMotion) {
            var ticking = false;
            window.addEventListener('scroll', function () {
                if (ticking) return;
                ticking = true;
                window.requestAnimationFrame(function () {
                    var rect = hero.getBoundingClientRect();
                    if (rect.bottom > 0 && rect.top < window.innerHeight) {
                        var scrolled = Math.max(0, -rect.top);
                        var offset = scrolled * 0.15;
                        heroBg.style.transform = 'scale(1.04) translateY(' + offset + 'px)';
                    }
                    ticking = false;
                });
            }, { passive: true });
        }
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
