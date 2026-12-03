<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_customer(); 

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id     = (string)($_POST['product_id'] ?? '');

    if (isset($_POST['remove_id'])) {
        unset($_SESSION['cart'][(string)$_POST['remove_id']]);
        redirect('cart.php');
    }

    if ($action === 'add') {
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if ($product && (int)$product['stock'] > 0) {
            $_SESSION['cart'][$id] = min((int)$product['stock'], ($_SESSION['cart'][$id] ?? 0) + 1);
        }
    } elseif ($action === 'update') {
        foreach (($_POST['quantities'] ?? []) as $productId => $quantity) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity <= 0) { unset($_SESSION['cart'][$productId]); continue; }
            $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if ($product) $_SESSION['cart'][$productId] = min((int)$product['stock'], $quantity);
        }
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
    }

    redirect('cart.php');
}

$lines = [];
$total = 0;

foreach ($_SESSION['cart'] as $id => $quantity) {
    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if ($product) {
        $quantity = min((int)$quantity, (int)$product['stock']);
        if ($quantity > 0) {
            $product['quantity']   = $quantity;
            $product['line_total'] = $quantity * (float)$product['price'];
            $lines[]               = $product;
            $total                += $product['line_total'];
        } else { unset($_SESSION['cart'][$id]); }
    } else { unset($_SESSION['cart'][$id]); }
}

$pageTitle = 'Your Cart';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">YOUR ORDER</p><h1>Shopping cart</h1></div>
    <a class="text-link" href="shop.php" style="font-weight: 600;">← Continue shopping</a>
</div>

<?php if (!$lines): ?>
    <div class="empty-state">
        <div style="font-size: 4rem; margin-bottom: 16px;">🛍️</div>
        <h2>Your cart is empty</h2>
        <p class="muted" style="margin-bottom: 24px;">Looks like you haven't added anything yet.</p>
        <a class="button" href="shop.php">Browse products</a>
    </div>
<?php else: ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        
        <div class="table-wrap">
            <table class="cart-table">
                <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td data-label="Product">
                                <div style="font-weight: 600; font-size: 1.05rem; margin-bottom: 4px;"><?= e($line['name']) ?></div>
                                <div class="muted" style="font-size: 0.8rem;"><?= $line['stock'] ?> in stock</div>
                            </td>
                            <td data-label="Price"><span style="font-weight: 500;"><?= money($line['price']) ?></span></td>
                            <td data-label="Quantity"><input class="qty-input" type="number" min="0" max="<?= $line['stock'] ?>" name="quantities[<?= e($line['id']) ?>]" value="<?= $line['quantity'] ?>"></td>
                            <td data-label="Total"><span style="font-weight: 700; font-size: 1.05rem;"><?= money($line['line_total']) ?></span></td>
                            <td><button class="remove-btn" type="submit" name="remove_id" value="<?= e($line['id']) ?>" onclick="return confirm('Remove this item?')">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="cart-footer">
            <div class="cart-actions">
                <button class="button secondary" style="width: auto; padding: 12px 24px;">Update Cart</button>
                <div class="cart-totals">
                    <div class="subtotal-group">
                        <span>Subtotal</span>
                        <strong><?= money($total) ?></strong>
                    </div>
                    <a class="button checkout-btn" href="<?= BASE_URL ?>/customer/checkout.php">Checkout</a>
                </div>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>