<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_or_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/products_inventory.php';
    exit;
}

$query = [];
foreach (['edit', 'q', 'category_id', 'stock_status'] as $key) {
    if (isset($_GET[$key]) && is_string($_GET[$key])) {
        $query[$key] = $_GET[$key];
    }
}

$target = BASE_URL . '/admin/products_inventory.php';
if ($query) {
    $target .= '?' . http_build_query($query);
}
redirect($target);
