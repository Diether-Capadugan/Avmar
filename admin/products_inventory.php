<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_or_staff();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$validCategoryIds = array_map('intval', array_column($categories, 'id'));
$errors = [];
$edit = null;
$formValues = [
    'name' => '',
    'category_id' => '',
    'price' => '',
    'stock' => '',
    'low_stock_threshold' => '',
];

$editId = isset($_GET['edit']) && is_string($_GET['edit']) ? trim($_GET['edit']) : '';
if ($editId !== '') {
    $stmt = $pdo->prepare(
        'SELECT id, name, category_id, price, stock, low_stock_threshold
         FROM products WHERE id = ?'
    );
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
    if ($edit) {
        $formValues = [
            'name' => $edit['name'],
            'category_id' => (string) $edit['category_id'],
            'price' => $edit['price'],
            'stock' => (string) $edit['stock'],
            'low_stock_threshold' => (string) $edit['low_stock_threshold'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $productId = isset($_POST['id']) && is_string($_POST['id']) ? trim($_POST['id']) : '';

    if ($action === 'delete') {
        if (!is_admin()) {
            http_response_code(403);
            exit('Forbidden');
        }

        if ($productId === '') {
            set_flash('error', 'A valid product is required.');
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
                $stmt->execute([$productId]);
                $deleted = $stmt->rowCount() > 0;
                set_flash(
                    $deleted ? 'success' : 'error',
                    $deleted ? 'Product deleted.' : 'Product was not found.'
                );
            } catch (Throwable $e) {
                error_log(
                    date('[Y-m-d H:i:s] ') . $e->getMessage() . PHP_EOL,
                    3,
                    __DIR__ . '/../logs/error.log'
                );
                set_flash('error', 'Product could not be deleted.');
            }
        }
        redirect(BASE_URL . '/admin/products_inventory.php');
    }

    if ($action === 'create' || $action === 'update') {
        $readPostString = static function (string $key): string {
            return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
        };
        $formValues = [
            'name' => $readPostString('name'),
            'category_id' => $readPostString('category_id'),
            'price' => $readPostString('price'),
            'stock' => $readPostString('stock'),
            'low_stock_threshold' => $readPostString('low_stock_threshold'),
        ];
        $data = $formValues;
        $errors = validate_product($data, $validCategoryIds);

        if ($action === 'update' && $productId === '') {
            $errors[] = 'A valid product is required.';
        }

        $image = null;
        if (!$errors) {
            try {
                $image = upload_product_image($_FILES['image'] ?? []);
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!$errors) {
            try {
                if ($action === 'create') {
                    $categoryId = (int) $data['category_id'];
                    $stmt = $pdo->prepare(
                        "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(id, '-', -1) AS UNSIGNED)), 1000) + 1
                         FROM products WHERE category_id = ?"
                    );
                    $stmt->execute([$categoryId]);
                    $newId = $categoryId . '-' . (int) $stmt->fetchColumn();

                    $stmt = $pdo->prepare(
                        'INSERT INTO products
                            (id, name, category_id, price, stock, low_stock_threshold, image_url)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $newId,
                        $data['name'],
                        $categoryId,
                        $data['price'],
                        $data['stock'],
                        $data['low_stock_threshold'],
                        $image,
                    ]);
                    log_activity($_SESSION['user']['email'] . ' created product ' . $newId);
                    set_flash('success', 'Product added.');
                } else {
                    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ?');
                    $stmt->execute([$productId]);
                    if (!$stmt->fetchColumn()) {
                        throw new RuntimeException('Product was not found.');
                    }

                    if ($image) {
                        $stmt = $pdo->prepare(
                            'UPDATE products
                             SET name = ?, category_id = ?, price = ?, stock = ?,
                                 low_stock_threshold = ?, image_url = ?
                             WHERE id = ?'
                        );
                        $stmt->execute([
                            $data['name'],
                            (int) $data['category_id'],
                            $data['price'],
                            $data['stock'],
                            $data['low_stock_threshold'],
                            $image,
                            $productId,
                        ]);
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE products
                             SET name = ?, category_id = ?, price = ?, stock = ?,
                                 low_stock_threshold = ?
                             WHERE id = ?'
                        );
                        $stmt->execute([
                            $data['name'],
                            (int) $data['category_id'],
                            $data['price'],
                            $data['stock'],
                            $data['low_stock_threshold'],
                            $productId,
                        ]);
                    }

                    log_activity($_SESSION['user']['email'] . ' updated product ' . $productId);
                    set_flash('success', 'Product updated.');
                }

                redirect(BASE_URL . '/admin/products_inventory.php');
            } catch (Throwable $e) {
                error_log(
                    date('[Y-m-d H:i:s] ') . $e->getMessage() . PHP_EOL,
                    3,
                    __DIR__ . '/../logs/error.log'
                );
                $errors[] = 'Product could not be saved.';
            }
        }
    } else {
        $errors[] = 'Invalid product action.';
    }
}

$summary = $pdo->query(
    'SELECT COALESCE(SUM(CASE WHEN id IS NOT NULL THEN 1 ELSE 0 END), 0) AS total_products,
            COALESCE(SUM(CASE WHEN stock > 0 AND stock <= low_stock_threshold THEN 1 ELSE 0 END), 0)
                AS low_stock_count,
            COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_count
     FROM products'
)->fetch();

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$categoryFilter = isset($_GET['category_id']) && is_string($_GET['category_id'])
    ? trim($_GET['category_id'])
    : '';
$stockStatus = isset($_GET['stock_status']) && is_string($_GET['stock_status'])
    ? $_GET['stock_status']
    : '';
if ($stockStatus === 'available') {
    $stockStatus = 'in';
}
$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.id LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if ($categoryFilter !== '' && ctype_digit($categoryFilter)
    && in_array((int) $categoryFilter, $validCategoryIds, true)) {
    $where[] = 'p.category_id = ?';
    $params[] = (int) $categoryFilter;
} else {
    $categoryFilter = '';
}

switch ($stockStatus) {
    case 'in':
        $where[] = 'p.stock > p.low_stock_threshold';
        break;
    case 'low':
        $where[] = 'p.stock > 0 AND p.stock <= p.low_stock_threshold';
        break;
    case 'out':
        $where[] = 'p.stock = 0';
        break;
    case 'attention':
        $where[] = 'p.stock <= p.low_stock_threshold';
        break;
    default:
        $stockStatus = '';
}

$sql = 'SELECT p.id, p.name, p.price, p.stock, p.low_stock_threshold, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY CASE
              WHEN p.stock = 0 THEN 0
              WHEN p.stock <= p.low_stock_threshold THEN 1
              ELSE 2
          END, p.name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products & Inventory Management';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <p class="eyebrow">MANAGEMENT</p>
        <h1>Products &amp; Inventory Management</h1>
    </div>
</section>

<section class="stat-grid product-inventory-stats">
    <article class="stat-card">
        <small>Total Products</small>
        <strong><?= (int) $summary['total_products'] ?></strong>
    </article>
    <article class="stat-card">
        <small>Low Stock</small>
        <strong><?= (int) $summary['low_stock_count'] ?></strong>
    </article>
    <article class="stat-card">
        <small>Out of Stock</small>
        <strong><?= (int) $summary['out_of_stock_count'] ?></strong>
    </article>
</section>

<?php if ($errors): ?>
    <div class="alert error" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<details class="panel product-form-panel" <?= ($edit || $errors) ? 'open' : '' ?>>
    <summary class="product-form-summary">
        <span><?= $edit ? 'Edit Product' : 'Add New Product' ?></span>
        <span class="muted"><?= $edit ? 'Update product details and stock.' : 'Open to add a product to the catalog.' ?></span>
    </summary>
    <form method="post" action="<?= BASE_URL ?>/admin/products_inventory.php<?= $edit ? '?edit=' . urlencode((string) $edit['id']) : '' ?>" enctype="multipart/form-data" class="form-grid product-form-content">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= e($edit['id']) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="product-name">Product name</label>
            <input id="product-name" type="text" name="name" value="<?= e($formValues['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="product-category">Category</label>
            <select id="product-category" name="category_id" required>
                <option value="">Select a category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (string) $formValues['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="product-price">Price</label>
            <input id="product-price" type="number" name="price" min="0.01" step="0.01" value="<?= e((string) $formValues['price']) ?>" required>
        </div>
        <div class="form-group">
            <label for="product-stock">Stock</label>
            <input id="product-stock" type="number" name="stock" min="0" step="1" value="<?= e((string) $formValues['stock']) ?>" required>
        </div>
        <div class="form-group">
            <label for="product-threshold">Low stock threshold</label>
            <input id="product-threshold" type="number" name="low_stock_threshold" min="0" step="1" value="<?= e((string) $formValues['low_stock_threshold']) ?>" required>
        </div>
        <div class="form-group">
            <label for="product-image">Image upload</label>
            <input id="product-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <?php if ($edit): ?><small class="muted">Leave empty to keep the current image.</small><?php endif; ?>
        </div>
        <div class="form-actions form-span-two">
            <button type="submit" class="button"><?= $edit ? 'Save Changes' : 'Add Product' ?></button>
            <?php if ($edit): ?>
                <a class="button secondary" href="<?= BASE_URL ?>/admin/products_inventory.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</details>

<form method="get" action="<?= BASE_URL ?>/admin/products_inventory.php" class="panel product-filters">
    <div class="form-group">
        <label for="product-search">Search</label>
        <input id="product-search" type="search" name="q" value="<?= e($q) ?>" placeholder="Product name or ID">
    </div>
    <div class="form-group">
        <label for="category-filter">Category</label>
        <select id="category-filter" name="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="stock-filter">Stock Status</label>
        <select id="stock-filter" name="stock_status">
            <option value="" <?= $stockStatus === '' ? 'selected' : '' ?>>All Stock</option>
            <option value="in" <?= $stockStatus === 'in' ? 'selected' : '' ?>>In Stock</option>
            <option value="low" <?= $stockStatus === 'low' ? 'selected' : '' ?>>Low Stock</option>
            <option value="out" <?= $stockStatus === 'out' ? 'selected' : '' ?>>Out of Stock</option>
            <option value="attention" <?= $stockStatus === 'attention' ? 'selected' : '' ?>>Needs Attention</option>
        </select>
    </div>
    <button type="submit" class="button">Filter</button>
</form>

<section class="panel product-table-panel">
    <div class="section-heading">
        <div>
            <p class="eyebrow">CATALOG</p>
            <h2>Products</h2>
        </div>
        <span class="muted"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock Status</th>
                    <th>Threshold</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$products): ?>
                    <tr><td colspan="7" class="empty-state">No products match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <?php
                    $stock = (int) $product['stock'];
                    $threshold = (int) $product['low_stock_threshold'];
                    if ($stock === 0) {
                        $stockClass = 'out';
                        $stockLabel = $stock . ' · OUT OF STOCK';
                    } elseif ($stock <= $threshold) {
                        $stockClass = 'low';
                        $stockLabel = $stock . ' · LOW STOCK';
                    } else {
                        $stockClass = '';
                        $stockLabel = $stock . ' · IN STOCK';
                    }
                    ?>
                    <tr>
                        <td data-label="ID"><?= e($product['id']) ?></td>
                        <td data-label="Product Name"><?= e($product['name']) ?></td>
                        <td data-label="Category"><?= e($product['category_name'] ?? 'Uncategorized') ?></td>
                        <td data-label="Price"><?= money($product['price']) ?></td>
                        <td data-label="Stock Status">
                            <span class="stock-badge <?= $stockClass ?>"><?= e($stockLabel) ?></span>
                        </td>
                        <td data-label="Threshold"><?= $threshold ?></td>
                        <td data-label="Actions" class="table-actions">
                            <a class="button small secondary" href="<?= BASE_URL ?>/admin/products_inventory.php?edit=<?= urlencode((string) $product['id']) ?>">Edit</a>
                            <?php if (is_admin()): ?>
                                <form method="post" action="<?= BASE_URL ?>/admin/products_inventory.php" onsubmit="return confirm('Delete this product?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                                    <button type="submit" class="button small danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
