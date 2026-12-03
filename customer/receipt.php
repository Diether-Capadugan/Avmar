<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id      = trim($_GET['id'] ?? '');
$isAdmin = ($_SESSION['user']['role'] === 'admin') ? 1 : 0;

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND (user_id = ? OR ? = 1)');
$stmt->execute([$id, (int) $_SESSION['user']['id'], $isAdmin]);
$order = $stmt->fetch();

if (!$order) { http_response_code(404); exit('Order not found.'); }

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$rows = $items->fetchAll();

$pageTitle = 'Order Receipt';
require __DIR__ . '/../includes/header.php';
?>

<div style="display: flex; justify-content: center; padding: 20px 0;">
    
    <div class="thermal-receipt">
        <!-- Header -->
        <div class="receipt-header">
            <div class="receipt-logo">AVmar.</div>
            <p>123 Baker Street, Breadtown City</p>
            <p>Tel: 0917 123 4567</p>
            <p class="receipt-date"><?= date('M d, Y : g:i A', strtotime($order['created_at'] ?? $order['date'])) ?></p>
        </div>

        <!-- Barcode Box -->
        <div class="receipt-barcode-box">
            <div class="barcode-label">Order ID</div>
            <div class="barcode-number"><?= e($order['id']) ?></div>
        </div>

        <!-- Meta Details -->
        <div class="receipt-data-group">
            <div class="receipt-row">
                <span>Order Type</span>
                <span><?= strtoupper(e($order['fulfillment_type'])) ?></span>
            </div>
            <div class="receipt-row">
                <span>Payment Type</span>
                <span><?= strtoupper(e($order['payment_method'])) ?></span>
            </div>
            <div class="receipt-row">
                <span>Status</span>
                <span><?= strtoupper(e($order['status'])) ?></span>
            </div>
        </div>

        <div class="receipt-divider"></div>

        <!-- Customer Details -->
        <div class="receipt-data-group">
            <div class="receipt-row">
                <span>Customer Name</span>
                <span><?= e($order['customer_name']) ?></span>
            </div>
            <div class="receipt-row">
                <span>Contact No.</span>
                <span><?= e($order['contact_phone'] ?: 'N/A') ?></span>
            </div>
            <?php if ($order['fulfillment_type'] === 'delivery'): ?>
            <div class="receipt-row" style="align-items: flex-start;">
                <span>Address</span>
                <span style="text-align: right; max-width: 60%;"><?= nl2br(e($order['delivery_address'])) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="receipt-divider"></div>

        <!-- Items List -->
        <div class="receipt-data-group">
            <?php foreach ($rows as $item): ?>
                <div class="receipt-item-row">
                    <div style="flex: 1;">
                        <div class="receipt-item-name"><?= e($item['product_name']) ?></div>
                        <div class="receipt-item-qty"><?= $item['quantity'] ?> x <?= money($item['price']) ?></div>
                    </div>
                    <div class="receipt-item-total"><?= money($item['line_total']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="receipt-divider"></div>

        <!-- Totals -->
        <div class="receipt-data-group">
            <div class="receipt-row">
                <span>Subtotal</span>
                <span><?= money($order['subtotal']) ?></span>
            </div>
            <?php if ($order['delivery_fee'] > 0): ?>
            <div class="receipt-row">
                <span>Delivery Fee</span>
                <span><?= money($order['delivery_fee']) ?></span>
            </div>
            <?php endif; ?>
            <div class="receipt-row receipt-grand-total">
                <span>Total</span>
                <span><?= money($order['total']) ?></span>
            </div>
        </div>

        <div class="receipt-divider"></div>

        <!-- Payment Info -->
        <div class="receipt-data-group">
            <div class="receipt-row">
                <span>Payment Status</span>
                <span><?= strtoupper(str_replace('_', ' ', e($order['payment_status']))) ?></span>
            </div>
            <?php if ($order['gcash_ref_number']): ?>
            <div class="receipt-row">
                <span>Ref No.</span>
                <span><?= e($order['gcash_ref_number']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Footer Brand -->
        <div class="receipt-footer">
            <h2 class="receipt-brand">AVMAR</h2>
            <p class="receipt-thankyou">Thank you for your order!</p>
        </div>

        <!-- Torn Paper Edge -->
        <div class="torn-edge"></div>
    </div>
</div>

<!-- Actions (Hidden on Print) -->
<div class="no-print" style="display: flex; justify-content: center; gap: 12px; margin-top: 24px; max-width: 350px; margin-left: auto; margin-right: auto;">
    <button class="button secondary" onclick="window.print()" style="flex: 1;">Print</button>
    <a class="button" href="shop.php" style="flex: 1;">Shop Again</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>