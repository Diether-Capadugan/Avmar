<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$errors = [];
$edit   = null;

// Load all categories for the form dropdown and lookups.
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
// Build a quick name→id map (e.g. 'Bread' → 1004).
$categoryMap = array_column($categories, 'id', 'name');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id     = trim($_POST['id'] ?? '');

    // Delete product
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            set_flash('success', 'Product deleted.');
        } catch (Throwable $ex) {
            error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
            set_flash('error', 'Product could not be deleted.');
        }
        redirect('products.php');
    }

    if (in_array($action, ['create', 'update'], true)) {
        $data = [
            'name'                => trim($_POST['name'] ?? ''),
            'category_id'         => (int) ($_POST['category_id'] ?? 0),
            'price'               => $_POST['price'] ?? '',
            'stock'               => $_POST['stock'] ?? '',
            'low_stock_threshold' => $_POST['low_stock_threshold'] ?? '',
        ];

        $errors = validate_product($data);

        try {
            $image = upload_product_image($_FILES['image'] ?? []);
        } catch (Throwable $ex) {
            $errors[] = $ex->getMessage();
            $image = null;
        }

        if (!$errors) {
            try {
                if ($action === 'create') {
                    // Generate ID in CategoryID-Sequence format (e.g. 1004-1007).
                    // Find the highest existing sequence for this category, then add 1.
                    $seq = $pdo->prepare(
                        "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(id, '-', -1) AS UNSIGNED)), 1000) + 1
                         FROM products WHERE category_id = ?"
                    );
                    $seq->execute([$data['category_id']]);
                    $nextSeq = (int) $seq->fetchColumn();
                    $id = $data['category_id'] . '-' . $nextSeq;

                    $pdo->prepare(
                        'INSERT INTO products (id, category_id, name, price, stock, low_stock_threshold, image_url)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$id, $data['category_id'], $data['name'], $data['price'],
                                $data['stock'], $data['low_stock_threshold'], $image]);

                    set_flash('success', 'Product added successfully.');
                } else {
                    // Update — only replace image if a new one was uploaded.
                    $sql    = 'UPDATE products SET category_id=?, name=?, price=?, stock=?, low_stock_threshold=?';
                    $params = [$data['category_id'], $data['name'], $data['price'],
                               $data['stock'], $data['low_stock_threshold']];
                    if ($image) { $sql .= ', image_url=?'; $params[] = $image; }
                    $sql     .= ' WHERE id=?';
                    $params[] = $id;
                    $pdo->prepare($sql)->execute($params);
                    set_flash('success', 'Product updated.');
                }
                log_activity($_SESSION['user']['email'] . ' ' . $action . 'd product ' . $id);
                redirect('products.php');
            } catch (Throwable $ex) {
                error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
                $errors[] = 'Product could not be saved.';
            }
        }
    }
}

// Load product being edited (join categories to get name).
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ?'
    );
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}

// Search products — join categories so we can filter/display by name.
$q    = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.name LIKE ? OR c.name LIKE ?
     ORDER BY c.name, p.name'
);
$stmt->execute(["%$q%", "%$q%"]);
$products = $stmt->fetchAll();

$pageTitle = 'Manage Products';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">ADMIN · CATALOGUE</p><h1>Product management</h1></div>
    <a class="button secondary small" href="index.php">← Dashboard</a>
</div>

<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>

<section class="panel">
    <h2 style="margin-bottom: 20px;"><?= $edit ? 'Edit product' : 'Add a product' ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

        <label>Product name
            <input name="name" required maxlength="255" value="<?= e($edit['name'] ?? '') ?>">
        </label>
        <label>Category
            <select name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"
                        <?= ($edit['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Price (₱)
            <input type="number" min="0.01" step="0.01" name="price" required value="<?= e($edit['price'] ?? '') ?>">
        </label>
        <label>Stock
            <input type="number" min="0" name="stock" required value="<?= e($edit['stock'] ?? '0') ?>">
        </label>
        <label>Low stock threshold
            <input type="number" min="0" name="low_stock_threshold" required value="<?= e($edit['low_stock_threshold'] ?? '5') ?>">
        </label>
        <label>Product image (JPG, PNG, WEBP)
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        </label>

        <div class="span-two" style="display:flex; gap:16px; align-items:center; margin-top:10px;">
            <button class="button"><?= $edit ? 'Save changes' : 'Add product' ?></button>
            <?php if ($edit): ?><a class="text-link" href="products.php">Cancel</a><?php endif; ?>
        </div>
    </form>
</section>

<form class="filter-bar" method="get" style="display:flex; gap:12px; background:var(--glass-surface); padding:12px; border-radius:12px; margin-bottom:24px;">
    <input name="q" value="<?= e($q) ?>" placeholder="Search product name or category" style="margin:0; flex:1;">
    <button class="button secondary small">Search</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td data-label="ID"><small class="muted"><?= e($product['id']) ?></small></td>
                    <td data-label="Product"><b><?= e($product['name']) ?></b></td>
                    <td data-label="Category"><?= e($product['category_name']) ?></td>
                    <td data-label="Price"><?= money($product['price']) ?></td>
                    <td data-label="Stock">
                        <span class="status <?= ((int)$product['stock'] <= (int)$product['low_stock_threshold']) ? 'cancelled' : 'completed' ?>">
                            <?= $product['stock'] ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:12px; align-items:center;">
                            <a href="?edit=<?= urlencode($product['id']) ?>" class="text-link">Edit</a>
                            <form class="inline-form" method="post" onsubmit="return confirm('Delete this product?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                                <button class="link-danger" style="background:none;border:none;color:var(--danger);cursor:pointer;font-weight:600;padding:0;">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
