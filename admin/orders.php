<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_or_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = trim($_POST['id'] ?? '');
    $status = $_POST['status'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';
    
    if (in_array($status, ['pending','processing','completed','cancelled'], true) && in_array($payment_status, ['unpaid','for_verification','paid','rejected'], true)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
            $stmt->execute([$id]);
            $currentStatus = $stmt->fetchColumn();
            
            $pdo->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?')->execute([$status, $payment_status, $id]);
            
            if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
                $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
                $items->execute([$id]);
                $restockStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($items->fetchAll() as $item) {
                    $restockStmt->execute([$item['quantity'], $item['product_id']]);
                }
            }
            
            $pdo->commit();
            set_flash('success', 'Order updated.');
            log_activity('Order ' . $id . ' updated to status: ' . $status . ', payment: ' . $payment_status);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
            set_flash('error', 'Unable to update order.');
        }
    }
    redirect('orders.php');
}

$q    = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$paymentFilter = $_GET['payment_status'] ?? '';
$fulfillmentFilter = $_GET['fulfillment'] ?? '';
$validStatuses = ['pending', 'processing', 'completed', 'cancelled'];
$validPaymentStatuses = ['unpaid', 'for_verification', 'paid', 'rejected'];
if (!in_array($statusFilter, $validStatuses, true)) $statusFilter = '';
if (!in_array($paymentFilter, $validPaymentStatuses, true)) $paymentFilter = '';
if (!in_array($fulfillmentFilter, ['pickup', 'delivery'], true)) $fulfillmentFilter = '';

$conditions = ['(o.id LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ?)'];
$params = ["%$q%", "%$q%", "%$q%"];
if ($statusFilter !== '') {
    $conditions[] = 'o.status = ?';
    $params[] = $statusFilter;
}
if ($paymentFilter !== '') {
    $conditions[] = 'o.payment_status = ?';
    $params[] = $paymentFilter;
}
if ($fulfillmentFilter !== '') {
    $conditions[] = 'o.fulfillment_type = ?';
    $params[] = $fulfillmentFilter;
}
$stmt = $pdo->prepare(
    'SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE '
    . implode(' AND ', $conditions) . ' ORDER BY o.created_at DESC'
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'Manage Orders';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">ADMIN · SALES</p><h1>Customer orders</h1></div>
    <a class="button secondary small" href="index.php">← Dashboard</a>
</div>

<form class="filter-bar" method="get" style="display:flex; gap:12px; background:var(--glass-surface); padding:12px; border-radius:12px; margin-bottom:24px; flex-wrap:wrap;">
    <input name="q" value="<?= e($q) ?>" placeholder="Search order, customer, or email" style="margin:0; flex:1; min-width:180px;">
    <select name="status" aria-label="Filter by order status" style="margin:0; width:auto; min-width:145px;">
        <option value="">All statuses</option>
        <?php foreach ($validStatuses as $value): ?>
            <option value="<?= e($value) ?>" <?= $statusFilter === $value ? 'selected' : '' ?>><?= ucfirst($value) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="payment_status" aria-label="Filter by payment status" style="margin:0; width:auto; min-width:160px;">
        <option value="">All payment states</option>
        <?php foreach ($validPaymentStatuses as $value): ?>
            <option value="<?= e($value) ?>" <?= $paymentFilter === $value ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $value))) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="fulfillment" aria-label="Filter by fulfillment type" style="margin:0; width:auto; min-width:140px;">
        <option value="">All fulfillment</option>
        <option value="pickup" <?= $fulfillmentFilter === 'pickup' ? 'selected' : '' ?>>Pickup</option>
        <option value="delivery" <?= $fulfillmentFilter === 'delivery' ? 'selected' : '' ?>>Delivery</option>
    </select>
    <button class="button secondary small">Filter</button>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>Order / Customer</th><th>Fulfillment</th><th>Payment</th><th>Status</th><th>Update</th></tr></thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td data-label="Order">
                        <b><?= e($order['id']) ?></b>
                        <small class="block muted" style="margin-top:4px;"><?= e($order['customer_name']) ?> · <?= e($order['contact_phone']) ?></small>
                        <?php if ($order['delivery_address']): ?>
                            <small class="block muted" style="margin-top:2px; line-height:1.5;">
                                📍 <?= e($order['delivery_address']) ?>
                                <?php $addrParts = array_filter([$order['delivery_barangay'] ?? '', $order['delivery_city'] ?? '', $order['delivery_province'] ?? '', $order['delivery_zip'] ?? '']); ?>
                                <?php if ($addrParts): ?><br><?= e(implode(', ', $addrParts)) ?><?php endif; ?>
                            </small>
                        <?php endif; ?>
                        <?php if ($order['delivery_notes']): ?>
                            <small class="block muted" style="margin-top:2px;">📝 <?= e($order['delivery_notes']) ?></small>
                        <?php endif; ?>
                        <?php if ($order['gcash_ref_number']): ?>
                            <small class="block muted" style="margin-top:2px;">💳 Ref: <?= e($order['gcash_ref_number']) ?></small>
                        <?php endif; ?>
                        <?php if ($order['payment_proof_url']): ?>
                            <a href="<?= BASE_URL ?>/<?= e($order['payment_proof_url']) ?>" target="_blank" style="font-size:0.8rem; margin-top:4px; display:inline-block;">View Proof</a>
                        <?php endif; ?>
                    </td>
                    <td data-label="Fulfillment">
                        <span style="text-transform:capitalize;"><?= e($order['fulfillment_type']) ?></span>
                        <?php if($order['delivery_fee'] > 0): ?><br><small class="muted">+<?= money($order['delivery_fee']) ?></small><?php endif; ?>
                    </td>
                    <td data-label="Payment Status">
                        <span class="status <?= e($order['payment_status']) ?>"><?= e(str_replace('_', ' ', $order['payment_status'])) ?></span>
                        <div class="muted" style="font-size:0.75rem; margin-top:4px; text-transform:capitalize;"><?= e($order['payment_method']) ?></div>
                    </td>
                    <td data-label="Status"><span class="status <?= e($order['status']) ?>"><?= e($order['status']) ?></span></td>
                    <td>
                        <form method="post" class="inline-form" style="display:flex; flex-direction:column; gap:8px; align-items:stretch;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($order['id']) ?>">
                            
                            <select name="status" style="padding: 6px; margin:0; width: 100%; font-size:0.85rem;">
                                <?php foreach (['pending','processing','completed','cancelled'] as $status): ?>
                                    <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select name="payment_status" style="padding: 6px; margin:0; width: 100%; font-size:0.85rem;">
                                <?php foreach (['unpaid','for_verification','paid','rejected'] as $pstat): ?>
                                    <option value="<?= $pstat ?>" <?= $order['payment_status'] === $pstat ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $pstat)) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <button class="button small full">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (!$orders): ?><div class="empty-state"><div>📋</div><h2>No orders found</h2></div><?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>