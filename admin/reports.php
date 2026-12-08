<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_or_staff();

// Active tab: 'orders' or 'sales_history'
$tab = $_GET['tab'] ?? 'orders';

// ── Date range ───────────────────────────────────────────────────────────────
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)
    || $from > $to) {
    $from = date('Y-m-01');
    $to   = date('Y-m-d');
}

// ── Orders tab data ──────────────────────────────────────────────────────────
$stmt = $pdo->prepare(
    'SELECT o.id, o.date, o.customer_name, o.customer_email,
            o.item_count, o.total, o.status, o.payment_method,
            o.fulfillment_type, o.payment_status
     FROM orders o
     WHERE o.date BETWEEN ? AND ?
     ORDER BY o.date DESC'
);
$stmt->execute([$from, $to]);
$orders = $stmt->fetchAll();

$completedOrders = array_filter($orders, fn($r) => $r['status'] === 'completed');
$totalSales      = array_sum(array_map(fn($r) => (float) $r['total'], $completedOrders));

// ── Sales history tab data ───────────────────────────────────────────────────
// Sync sales_history from orders so it reflects the current state.
// INSERT ... ON DUPLICATE KEY UPDATE means: insert a new row for a date if it
// doesn't exist yet, otherwise update the existing row's totals.
$pdo->prepare(
    "INSERT INTO sales_history (sale_date, total_revenue, total_orders, total_items)
     SELECT date,
            SUM(total)      AS total_revenue,
            COUNT(*)        AS total_orders,
            SUM(item_count) AS total_items
     FROM orders
     WHERE status = 'completed'
     GROUP BY date
     ON DUPLICATE KEY UPDATE
         total_revenue = VALUES(total_revenue),
         total_orders  = VALUES(total_orders),
         total_items   = VALUES(total_items)"
)->execute();

$histStmt = $pdo->prepare(
    'SELECT * FROM sales_history
     WHERE sale_date BETWEEN ? AND ?
     ORDER BY sale_date DESC'
);
$histStmt->execute([$from, $to]);
$salesHistory = $histStmt->fetchAll();

// ── CSV Export ───────────────────────────────────────────────────────────────
if (isset($_GET['export'])) {
    $exportType = $_GET['export']; // 'orders' or 'history'

    header('Content-Type: text/csv; charset=utf-8');

    if ($exportType === 'history') {
        header('Content-Disposition: attachment; filename="sales-history-' . $from . '-to-' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Revenue', 'Orders', 'Items Sold', 'Last Updated']);
        foreach ($salesHistory as $row) {
            $saleDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row['sale_date']);
            $lastUpdated = DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                (string) $row['last_updated']
            );
            fputcsv($out, [
                $saleDate ? '="' . $saleDate->format('d-m-Y') . '"' : $row['sale_date'],
                $row['total_revenue'],
                $row['total_orders'],
                $row['total_items'],
                $lastUpdated
                    ? '="' . $lastUpdated->format('d-m-Y H:i:s') . '"'
                    : $row['last_updated'],
            ]);
        }
    } else {
        header('Content-Disposition: attachment; filename="orders-report-' . $from . '-to-' . $to . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Order ID', 'Date', 'Customer', 'Email', 'Items', 'Total',
                       'Status', 'Payment Method', 'Fulfillment', 'Payment Status']);
        foreach ($orders as $row) {
            $orderDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row['date']);
            $dateValue = $orderDate
                ? '="' . $orderDate->format('d-m-Y') . '"'
                : $row['date'];
            fputcsv($out, [
                $row['id'], $dateValue,
                $row['customer_name'], $row['customer_email'],
                $row['item_count'], $row['total'], $row['status'], $row['payment_method'],
                $row['fulfillment_type'], $row['payment_status'],
            ]);
        }
    }

    fclose($out);
    exit;
}

$pageTitle = 'Sales Report';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">MANAGEMENT · REPORTS</p><h1>Sales Report</h1></div>
    <a class="button secondary small" href="index.php">← Dashboard</a>
</div>

<!-- Date range filter (shared by both tabs) -->
<form class="filter-bar" method="get"
      style="display:flex; gap:12px; background:var(--glass-surface); padding:12px; border-radius:12px; margin-bottom:20px; align-items:flex-end; flex-wrap:wrap;">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <label style="margin:0; flex:1;">From
        <input type="date" name="from" value="<?= e($from) ?>">
    </label>
    <label style="margin:0; flex:1;">To
        <input type="date" name="to" value="<?= e($to) ?>">
    </label>
    <button class="button small">Apply</button>
    <?php if ($tab === 'orders'): ?>
        <a href="?tab=orders&from=<?= e($from) ?>&to=<?= e($to) ?>&export=orders"
           class="button secondary small">Export Orders CSV</a>
    <?php else: ?>
        <a href="?tab=history&from=<?= e($from) ?>&to=<?= e($to) ?>&export=history"
           class="button secondary small">Export History CSV</a>
    <?php endif; ?>
</form>

<!-- Tab switcher -->
<div class="profile-tabs" style="margin-bottom:20px;">
    <a href="?tab=orders&from=<?= e($from) ?>&to=<?= e($to) ?>"
       class="profile-tab <?= $tab === 'orders' ? 'active' : '' ?>" style="text-decoration:none;">
        Orders
    </a>
    <a href="?tab=history&from=<?= e($from) ?>&to=<?= e($to) ?>"
       class="profile-tab <?= $tab === 'history' ? 'active' : '' ?>" style="text-decoration:none;">
        Sales History
    </a>
</div>

<?php if ($tab === 'orders'): ?>

    <!-- Summary cards -->
    <div class="stat-grid" style="grid-template-columns:repeat(2,1fr); margin-bottom:20px;">
        <article><small>Orders in range</small><strong><?= count($orders) ?></strong></article>
        <article><small>Completed revenue</small><strong><?= money($totalSales) ?></strong></article>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th><th>Date</th><th>Customer</th>
                    <th>Items</th><th>Total</th><th>Status</th><th>Payment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $row): ?>
                    <tr>
                        <td data-label="Order"><b><?= e($row['id']) ?></b></td>
                        <td data-label="Date"><?= e($row['date']) ?></td>
                        <td data-label="Customer"><?= e($row['customer_name']) ?></td>
                        <td data-label="Items"><?= $row['item_count'] ?></td>
                        <td data-label="Total"><b><?= money($row['total']) ?></b></td>
                        <td data-label="Status">
                            <span class="status <?= e($row['status']) ?>"><?= e($row['status']) ?></span>
                        </td>
                        <td data-label="Payment">
                            <span class="status <?= e($row['payment_status']) ?>">
                                <?= e(str_replace('_', ' ', $row['payment_status'])) ?>
                            </span>
                            <div class="muted" style="font-size:0.75rem; text-transform:capitalize;">
                                <?= e($row['payment_method']) ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$orders): ?>
        <div class="empty-state"><div>📊</div><h2>No orders in this range</h2></div>
    <?php endif; ?>

<?php else: ?>

    <!-- Sales History tab -->
    <?php
    $histRevenue = array_sum(array_column($salesHistory, 'total_revenue'));
    $histOrders  = array_sum(array_column($salesHistory, 'total_orders'));
    $histItems   = array_sum(array_column($salesHistory, 'total_items'));
    ?>
    <div class="stat-grid" style="grid-template-columns:repeat(3,1fr); margin-bottom:20px;">
        <article><small>Total revenue</small><strong><?= money($histRevenue) ?></strong></article>
        <article><small>Completed orders</small><strong><?= $histOrders ?></strong></article>
        <article><small>Items sold</small><strong><?= $histItems ?></strong></article>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Date</th><th>Revenue</th><th>Orders</th><th>Items Sold</th><th>Last Updated</th></tr>
            </thead>
            <tbody>
                <?php foreach ($salesHistory as $row): ?>
                    <?php
                    $saleDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row['sale_date']);
                    $lastUpdated = DateTimeImmutable::createFromFormat(
                        '!Y-m-d H:i:s',
                        (string) $row['last_updated']
                    );
                    ?>
                    <tr>
                        <td data-label="Date"><b><?= e($saleDate ? $saleDate->format('d-m-Y') : $row['sale_date']) ?></b></td>
                        <td data-label="Revenue"><?= money($row['total_revenue']) ?></td>
                        <td data-label="Orders"><?= $row['total_orders'] ?></td>
                        <td data-label="Items"><?= $row['total_items'] ?></td>
                        <td data-label="Updated"><small class="muted"><?= e($lastUpdated ? $lastUpdated->format('d-m-Y H:i:s') : $row['last_updated']) ?></small></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$salesHistory): ?>
        <div class="empty-state"><div>📈</div><h2>No sales history in this range</h2></div>
    <?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
