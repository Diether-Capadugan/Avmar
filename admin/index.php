<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$stats = [
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders'   => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending'  => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'sales'    => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'completed'")->fetchColumn()
];

$recent = $pdo->query('SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 8')->fetchAll();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">AVMAR BAKERY · ADMIN</p><h1>Dashboard</h1><p class="muted">A quick overview of your bakery operations.</p></div>
</div>

<div class="stat-grid">
    <article><small>Total products</small><strong><?= $stats['products'] ?></strong></article>
    <article><small>Total orders</small><strong><?= $stats['orders'] ?></strong></article>
    <article><small>Pending orders</small><strong><?= $stats['pending'] ?></strong></article>
    <article><small>Completed sales</small><strong><?= money($stats['sales']) ?></strong></article>
</div>

<div class="admin-nav">
    <a href="products.php">Manage products</a>
    <a href="orders.php">Manage orders</a>
    <a href="customers.php">Manage customers</a>
    <a href="reports.php">Sales report / CSV</a>
</div>

<div class="page-heading compact"><h2>Recent orders</h2></div>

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

<?php require __DIR__ . '/../includes/footer.php'; ?>
