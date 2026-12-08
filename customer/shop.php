<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$q        = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? ''; // category name from URL (e.g. "Bread")

// Join categories so we can display category name and filter by it.
$sql    = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql     .= ' AND (p.name LIKE ? OR c.name LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
// Filter by category name if provided in the URL.
if (in_array($category, ['Bread', 'Cakes', 'Pastries', 'Cookies', 'Celebration'], true)) {
    $sql     .= ' AND c.name = ?';
    $params[] = $category;
}

$sql .= ' ORDER BY p.name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$canManageProducts = is_admin_or_staff();

$pageTitle = 'Shop';
require __DIR__ . '/../includes/header.php';
?>

<!-- SLIDESHOW -->
<div class="hero-slideshow" id="heroSlideshow">
    <div class="slide active" style="background-image: url('https://images.unsplash.com/photo-1509440159596-0249088772ff?q=80&w=1200&auto=format&fit=crop');"></div>
    <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1578985545062-69928b1d9587?q=80&w=1200&auto=format&fit=crop');"></div>
    <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1550617931-e17a7b70dce2?q=80&w=1200&auto=format&fit=crop');"></div>
    
    <div class="slideshow-overlay">
        <h1>Freshly Baked Daily</h1>
        <p>Taste the difference of premium ingredients.</p>
    </div>

    <!-- Navigation Arrows -->
    <button class="slide-arrow prev" id="slidePrev" aria-label="Previous slide">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
    </button>
    <button class="slide-arrow next" id="slideNext" aria-label="Next slide">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
    </button>

    <div class="slideshow-dots">
        <span class="dot active"></span>
        <span class="dot"></span>
        <span class="dot"></span>
    </div>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; margin-top: 24px;">
    <h2 class="section-title" style="margin-bottom: 0;">
        <?= $category ? e($category) : 'All Items' ?>
        <?= $q ? ' matching "' . e($q) . '"' : '' ?>
    </h2>
    <?php if ($q || $category): ?>
        <a href="shop.php" class="text-link" style="font-size: 0.85rem;">Clear filters</a>
    <?php endif; ?>
</div>

<div class="product-grid">
    <?php foreach ($products as $product): ?>
        <article class="product-card">
            <div class="product-image">
                <?php if ($product['image_url']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" onerror="this.style.display='none'">
                <?php else: ?>
                    <span>🥐</span>
                <?php endif; ?>
            </div>
            
            <div class="product-info">
                <div class="product-meta">
                    <span class="product-category"><?= e($product['category_name']) ?></span>
                    <?php if ((int) $product['stock'] < 1): ?>
                        <span class="stock-badge out">OUT OF STOCK</span>
                    <?php elseif ((int) $product['stock'] <= (int) $product['low_stock_threshold']): ?>
                        <span class="stock-badge low">LOW STOCK · <?= (int) $product['stock'] ?> LEFT</span>
                    <?php else: ?>
                        <span class="stock-badge">AVAILABLE</span>
                    <?php endif; ?>
                </div>
                
                <h3 class="product-title"><?= e($product['name']) ?></h3>
                <div class="product-price"><?= money($product['price']) ?></div>
                
                <?php if ($canManageProducts): ?>
                    <a href="<?= BASE_URL ?>/admin/products_inventory.php?edit=<?= urlencode($product['id']) ?>" class="add-btn" style="background: var(--accent); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none;">Edit Product</a>
                <?php else: ?>
                    <form method="post" action="cart.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                        <button class="add-btn" <?= ((int)$product['stock'] < 1 ? 'disabled' : '') ?>>
                            <?= ((int)$product['stock'] < 1 ? 'Sold Out' : 'Add to Cart') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php if (!$products): ?>
    <div class="empty-state">
        <div>🥖</div>
        <h2>No products found</h2>
        <p class="muted">Try adjusting your search or category in the menu.</p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
