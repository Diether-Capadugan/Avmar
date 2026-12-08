<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_or_staff();
require_once __DIR__ . '/../includes/notification_state.php';

$type = $_GET['type'] ?? 'products';
$validTypes = ['products', 'accounts', 'orders'];
if (!in_array($type, $validTypes, true) || ($type === 'accounts' && !is_admin())) {
    $type = 'products';
}

sync_management_notification_state(
    $pdo,
    (int) $_SESSION['user']['id'],
    is_admin(),
    true
);

$productNotifications = [];
$accountNotifications = [];
$orderNotifications = [];

if ($type === 'products') {
    $productNotifications = $pdo->query(
        'SELECT id, name, stock, low_stock_threshold
         FROM products
         WHERE stock <= low_stock_threshold
         ORDER BY stock ASC, name'
    )->fetchAll();
} elseif ($type === 'accounts') {
    $accountNotifications = $pdo->query(
        "SELECT id, first_name, last_name, email, created_at
         FROM users
         WHERE account_status = 'pending'
         ORDER BY created_at ASC"
    )->fetchAll();
} elseif ($type === 'orders') {
    $orderNotifications = $pdo->query(
        "SELECT o.id, o.customer_name, o.item_count, o.total, o.created_at,
                COALESCE(i.products, '') AS products
         FROM orders o
         LEFT JOIN (
             SELECT order_id,
                    GROUP_CONCAT(CONCAT(product_name, ' x ', quantity) ORDER BY id SEPARATOR ', ') AS products
             FROM order_items
             GROUP BY order_id
         ) i ON i.order_id = o.id
         WHERE o.status = 'pending'
         ORDER BY o.created_at DESC
         LIMIT 50"
    )->fetchAll();
}

$pageTitle = 'Notification';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">AVMAR BAKERY · MANAGEMENT</p><h1>Notification</h1></div>
    <a class="button secondary small" href="index.php">Dashboard</a>
</div>

<nav class="notification-tabs <?= is_admin() ? 'notification-tabs-admin' : 'notification-tabs-staff' ?>" aria-label="Notification categories">
    <a href="?type=products" class="<?= $type === 'products' ? 'active' : '' ?>" <?= $type === 'products' ? 'aria-current="page"' : '' ?> aria-label="Product updates">
        Products <span><?= $inventoryAlertCount ?></span>
    </a>
    <?php if (is_admin()): ?>
        <a href="?type=accounts" class="<?= $type === 'accounts' ? 'active' : '' ?>" <?= $type === 'accounts' ? 'aria-current="page"' : '' ?> aria-label="User account updates">
            Accounts <span><?= $pendingAccountCount ?></span>
        </a>
    <?php endif; ?>
    <a href="?type=orders" class="<?= $type === 'orders' ? 'active' : '' ?>" <?= $type === 'orders' ? 'aria-current="page"' : '' ?> aria-label="Order updates">
        Orders <span><?= $pendingOrderCount ?></span>
    </a>
</nav>

<section class="panel notifications-panel">
    <?php if ($type === 'products'): ?>
        <div class="notifications-panel-heading">
            <div>
                <p class="eyebrow">PRODUCT UPDATES</p>
                <h2>Inventory alerts</h2>
            </div>
            <?php if ($productNotifications): ?>
                <p class="muted"><?= $inventoryAlertCount ?> products need attention; <?= $outOfStockCount ?> are out of stock.</p>
            <?php endif; ?>
        </div>
        <?php if ($productNotifications): ?>
            <div class="notification-list">
                <?php foreach ($productNotifications as $product): ?>
                    <article class="notification-item">
                        <div>
                            <p><strong><?= e($product['name']) ?></strong> — <?= (int) $product['stock'] <= 0 ? 'Out of stock.' : 'Low stock.' ?></p>
                            <p class="muted"><?= (int) $product['stock'] ?> remaining; restock threshold <?= (int) $product['low_stock_threshold'] ?>.</p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="notification-actions"><a class="text-link" href="products_inventory.php?stock_status=attention">View inventory</a></div>
        <?php else: ?>
            <p class="muted" role="status">No low-stock or out-of-stock products right now.</p>
        <?php endif; ?>
    <?php elseif ($type === 'accounts'): ?>
        <div class="notifications-panel-heading">
            <div>
                <p class="eyebrow">USER ACCOUNT UPDATES</p>
                <h2>Registrations awaiting approval</h2>
            </div>
            <?php if ($accountNotifications): ?><p class="muted"><?= count($accountNotifications) ?> account<?= count($accountNotifications) === 1 ? '' : 's' ?> need review.</p><?php endif; ?>
        </div>
        <?php if ($accountNotifications): ?>
            <div class="notification-list">
                <?php foreach ($accountNotifications as $account): ?>
                    <article class="notification-item">
                        <div>
                            <p><strong><?= e(trim($account['first_name'] . ' ' . $account['last_name'])) ?></strong> created an account and is awaiting approval.</p>
                            <p class="muted"><?= e($account['email']) ?> · Registered <?= e($account['created_at']) ?></p>
                        </div>
                        <a class="text-link" href="users.php?status=pending">Review account</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted" role="status">There are no new accounts waiting for approval.</p>
        <?php endif; ?>
    <?php else: ?>
        <div class="notifications-panel-heading">
            <div>
                <p class="eyebrow">ORDER UPDATES</p>
                <h2>Customer checkouts awaiting processing</h2>
            </div>
            <?php if ($orderNotifications): ?><p class="muted"><?= $pendingOrderCount ?> pending order<?= $pendingOrderCount === 1 ? '' : 's' ?>.</p><?php endif; ?>
        </div>
        <?php if ($orderNotifications): ?>
            <div class="notification-list">
                <?php foreach ($orderNotifications as $order): ?>
                    <article class="notification-item">
                        <div>
                            <p><strong>Order <?= e($order['id']) ?></strong> from <?= e($order['customer_name']) ?> is awaiting processing.</p>
                            <p class="muted">
                                Products: <?= e($order['products'] !== '' ? $order['products'] : 'No item details') ?>
                                · <?= (int) $order['item_count'] ?> items
                                · <?= money($order['total']) ?>
                                · <?= e($order['created_at']) ?>
                            </p>
                        </div>
                        <a class="text-link" href="orders.php?status=pending">Review orders</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted" role="status">There are no new customer checkouts awaiting processing.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
