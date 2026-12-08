<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_or_staff();

$stats = [
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders'   => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending'  => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'sales'    => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'completed'")->fetchColumn()
];

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$validStatuses = ['pending', 'processing', 'completed', 'cancelled'];
if (!in_array($status, $validStatuses, true)) {
    $status = '';
}

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(o.id LIKE ? OR o.customer_name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($status !== '') {
    $conditions[] = 'o.status = ?';
    $params[] = $status;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$recentStmt = $pdo->prepare(
    "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id = o.user_id {$where}
     ORDER BY o.created_at DESC LIMIT 8"
);
$recentStmt->execute($params);
$recent = $recentStmt->fetchAll();

$dashboardRole = is_admin() ? 'ADMIN' : 'STAFF';
$pageTitle = 'Operations Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">AVMAR BAKERY · <?= e($dashboardRole) ?></p><h1>Operations Dashboard</h1></div>
</div>

<div class="stat-grid">
    <article><small>Total products</small><strong><?= $stats['products'] ?></strong></article>
    <article><small>Total orders</small><strong><?= $stats['orders'] ?></strong></article>
    <article><small>Pending orders</small><strong><?= $stats['pending'] ?></strong></article>
    <article><small>Completed sales</small><strong><?= money($stats['sales']) ?></strong></article>
</div>

<div class="page-heading compact"><h2>Recent orders</h2></div>

<form class="filter-bar" method="get" style="display:flex; gap:12px; background:var(--glass-surface); padding:12px; border-radius:12px; margin-bottom:24px; flex-wrap:wrap;">
    <input name="q" value="<?= e($q) ?>" placeholder="Search order or customer" style="margin:0; flex:1; min-width:180px;">
    <select name="status" aria-label="Filter by order status" style="margin:0; width:auto; min-width:160px;">
        <option value="">All statuses</option>
        <?php foreach ($validStatuses as $orderStatus): ?>
            <option value="<?= e($orderStatus) ?>" <?= $status === $orderStatus ? 'selected' : '' ?>><?= ucfirst($orderStatus) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="button secondary small">Filter</button>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($recent as $order): ?>
                <tr>
                    <td data-label="Order"><b><?= e($order['id']) ?></b></td>
                    <td data-label="Customer"><?= e($order['customer_name']) ?></td>
                    <td data-label="Date"><?= e($order['date']) ?></td>
                    <td data-label="Total"><b><?= money($order['total']) ?></b></td>
                    <td data-label="Status"><span class="status <?= e($order['status']) ?>"><?= e($order['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if (!$recent): ?><div class="empty-state"><div>📋</div><h2>No orders match these filters</h2></div><?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
