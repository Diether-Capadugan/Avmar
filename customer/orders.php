<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$stmt = $pdo->prepare(
    'SELECT o.*, COUNT(oi.id) AS lines_count,
        GROUP_CONCAT(CONCAT(oi.quantity, "x ", oi.product_name) SEPARATOR ", ") AS items_summary
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.user_id = ? OR (o.user_id IS NULL AND o.customer_email = ?)
     GROUP BY o.id ORDER BY o.created_at DESC'
);
$stmt->execute([(int) $_SESSION['user']['id'], $_SESSION['user']['email']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">YOUR PURCHASES</p><h1>Order history</h1></div>
    <a class="button small secondary" href="shop.php">Shop products</a>
</div>

<?php if (!$orders): ?>
    <div class="empty-state">
        <div style="font-size: 4rem; margin-bottom: 16px;">🧾</div>
        <h2>No orders yet</h2>
        <p class="muted" style="margin-bottom: 24px;">You have not placed an order yet.</p>
        <a class="button" style="width: auto; display: inline-flex; padding: 14px 32px;" href="shop.php">Browse products</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td data-label="Order">
                            <b><?= e($order['id']) ?></b>
                            <div class="muted" style="font-size: 0.75rem; margin-top:4px;"><?= e(ucfirst($order['fulfillment_type'])) ?></div>
                        </td>
                        <td data-label="Date"><?= e($order['date']) ?></td>
                        <td data-label="Total"><b><?= money($order['total']) ?></b></td>
                        <td data-label="Payment"><span class="status <?= e($order['payment_status']) ?>"><?= e(str_replace('_', ' ', $order['payment_status'])) ?></span></td>
                        <td data-label="Status"><span class="status <?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span></td>
                        <td><a class="button small secondary" href="receipt.php?id=<?= urlencode($order['id']) ?>">Receipt</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>