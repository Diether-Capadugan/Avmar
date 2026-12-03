<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_customer(); 

if (empty($_SESSION['user'])) {
    $_SESSION['redirect_after_login'] = BASE_URL . '/customer/checkout.php';
    set_flash('error', 'Please log in to complete your order.');
    redirect(BASE_URL . '/pages/login.php');
}

$errors = [];
$lines = [];
$subtotal = 0;

foreach ($_SESSION['cart'] ?? [] as $id => $quantity) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if ($product) {
        $quantity = (int)$quantity;
        if ($quantity < 1 || $quantity > (int)$product['stock']) {
            $errors[] = 'Stock changed for ' . $product['name'] . '. Please update your cart.';
        } else {
            $product['quantity']   = $quantity;
            $product['line_total'] = $quantity * (float)$product['price'];
            $lines[]               = $product;
            $subtotal             += $product['line_total'];
        }
    }
}
if (!$lines) $errors[] = 'Your cart is empty.';

// Load saved profile address to pre-fill form
$savedProfile = $pdo->prepare('SELECT phone, address_line, barangay, city, province, zip FROM users WHERE id = ?');
$savedProfile->execute([$_SESSION['user']['id']]);
$profileData = $savedProfile->fetch() ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    verify_csrf();
    
    $fulfillment = $_POST['fulfillment_type'] ?? 'pickup';
    $phone       = trim($_POST['contact_phone'] ?? '');
    $addr_line   = trim($_POST['address_line'] ?? '');
    $barangay    = trim($_POST['barangay'] ?? '');
    $city        = trim($_POST['city'] ?? '');
    $province    = trim($_POST['province'] ?? '');
    $zip         = trim($_POST['zip'] ?? '');
    $notes       = trim($_POST['delivery_notes'] ?? '');
    $payment     = $_POST['payment_method'] ?? '';

    // Build combined address string for display/receipt
    $address_parts = array_filter([$addr_line, $barangay, $city, $province, $zip]);
    $full_address  = implode(', ', $address_parts);

    $delivery_fee = ($fulfillment === 'delivery') ? 50.00 : 0.00;
    $total = $subtotal + $delivery_fee;
    
    $isPickupCounter = ($fulfillment === 'pickup' && $payment === 'counter');
    
    if ($fulfillment === 'delivery') {
        if (empty($addr_line))  $errors[] = 'House / street address is required.';
        if (empty($barangay))   $errors[] = 'Barangay is required.';
        if (empty($city))       $errors[] = 'City / municipality is required.';
        if (empty($province))   $errors[] = 'Province is required.';
    }
    if (!$isPickupCounter && empty($phone)) $errors[] = 'Contact phone is required.';
    if (!in_array($payment, ['counter','gcash','bank'])) $errors[] = 'Choose a valid payment method.';
    
    $gcash_ref = null;
    $proof_url = null;
    // Counter payment is considered paid immediately (customer pays in person).
    // GCash/bank stays 'for_verification' until the admin confirms the proof.
    $payment_status = ($payment === 'counter') ? 'paid' : 'unpaid';
    
    if (in_array($payment, ['gcash', 'bank'])) {
        // Read the correct reference number field depending on payment method
        $gcash_ref = $payment === 'gcash'
            ? trim($_POST['payment_ref_number'] ?? '')
            : trim($_POST['payment_ref_number_bank'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9]{8,20}$/', $gcash_ref)) $errors[] = 'Invalid Reference number (8-20 characters).';

        // Read the correct proof upload field depending on payment method
        $proofFile = $payment === 'gcash'
            ? ($_FILES['payment_proof'] ?? [])
            : ($_FILES['payment_proof_bank'] ?? []);

        try {
            $proof_url = upload_payment_proof($proofFile);
            if (!$proof_url) $errors[] = 'Payment proof screenshot is required.';
        } catch (Throwable $ex) {
            $errors[] = $ex->getMessage();
        }
        $payment_status = 'for_verification';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $orderId = make_order_id();
            $user    = $_SESSION['user'];

            $pdo->prepare("INSERT INTO orders (id,user_id,customer_name,customer_email,date,status,item_count,subtotal,discount,total,payment_method,fulfillment_type,contact_phone,delivery_address,delivery_barangay,delivery_city,delivery_province,delivery_zip,delivery_notes,delivery_fee,payment_status,gcash_ref_number,payment_proof_url) VALUES (?,?,?,?,?,'pending',?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$orderId, $user['id'], $user['name'], $user['email'], date('Y-m-d'), array_sum(array_column($lines,'quantity')), $subtotal, 0, $total, $payment, $fulfillment, $phone, $addr_line, $barangay, $city, $province, $zip, $notes, $delivery_fee, $payment_status, $gcash_ref, $proof_url]);

            $itemStmt  = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,quantity,price,line_total) VALUES (?,?,?,?,?,?)');
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

            foreach ($lines as $line) {
                $itemStmt->execute([$orderId, $line['id'], $line['name'], $line['quantity'], $line['price'], $line['line_total']]);
                $stockStmt->execute([$line['quantity'], $line['id'], $line['quantity']]);
                if ($stockStmt->rowCount() !== 1) throw new RuntimeException('Stock changed while placing your order.');
            }

            // Save address + phone back to user profile permanently
            $pdo->prepare('UPDATE users SET phone=?, address_line=?, barangay=?, city=?, province=?, zip=? WHERE id=?')
                ->execute([$phone, $addr_line, $barangay, $city, $province, $zip, $user['id']]);

            $pdo->commit();
            unset($_SESSION['cart']);

            try {
                $pdo->prepare('UPDATE users SET cart_data = ? WHERE id = ?')
                    ->execute([json_encode([]), $user['id']]);
            } catch (Throwable $cartEx) {
                error_log(date('[Y-m-d H:i:s] ') . 'Cart clear on order failed: ' . $cartEx->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
            }

            log_activity('Order ' . $orderId . ' created by ' . $user['email'] . ' via ' . $payment);
            redirect(BASE_URL . '/customer/receipt.php?id=' . urlencode($orderId));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log');
            $errors[] = 'We could not place your order. Please try again.';
        }
    }
}

// Pre-fill values: POST on error, then saved profile, then empty
function prefill(string $postKey, string $profileKey, array $post, array $profile): string {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') return e($post[$postKey] ?? '');
    return e($profile[$profileKey] ?? '');
}

$f_phone    = prefill('contact_phone',  'phone',        $_POST ?? [], $profileData);
$f_addr     = prefill('address_line',   'address_line', $_POST ?? [], $profileData);
$f_barangay = prefill('barangay',       'barangay',     $_POST ?? [], $profileData);
$f_city     = prefill('city',           'city',         $_POST ?? [], $profileData);
$f_province = prefill('province',       'province',     $_POST ?? [], $profileData);
$f_zip      = prefill('zip',            'zip',          $_POST ?? [], $profileData);
$f_notes    = e($_POST['delivery_notes'] ?? '');

$initialPickupCounter = (
    ($_POST['fulfillment_type'] ?? 'pickup') === 'pickup'
    && ($_POST['payment_method'] ?? 'counter') === 'counter'
);

$pageTitle = 'Checkout';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">ALMOST THERE</p><h1>Checkout</h1></div>
</div>

<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>

<?php if ($lines): ?>
    <form method="post" enctype="multipart/form-data" class="checkout-layout">
        <?= csrf_field() ?>
        <section class="panel">
            <h2 style="margin-bottom: 24px; font-size: 1.2rem;">Delivery Details</h2>
            <div class="form-stack">
                <div style="display:flex; gap:12px;">
                    <label class="radio-card" style="flex:1;">
                        <input type="radio" name="fulfillment_type" value="pickup" <?= ($_POST['fulfillment_type'] ?? 'pickup') === 'pickup' ? 'checked' : '' ?>>
                        <div><b>Store Pickup</b><div class="muted" style="font-size: 0.85rem;">Free</div></div>
                    </label>
                    <label class="radio-card" style="flex:1;">
                        <input type="radio" name="fulfillment_type" value="delivery" <?= ($_POST['fulfillment_type'] ?? '') === 'delivery' ? 'checked' : '' ?>>
                        <div><b>Delivery</b><div class="muted" style="font-size: 0.85rem;">₱50.00 fee</div></div>
                    </label>
                </div>
                
                <label id="contact-phone-field"<?= $initialPickupCounter ? ' style="display:none;"' : '' ?>>Contact Phone
                    <input type="text" name="contact_phone" id="contact_phone" <?= $initialPickupCounter ? '' : 'required' ?> value="<?= $f_phone ?>">
                </label>
                
                <div id="delivery-fields" class="delivery-fields">
                    <p class="eyebrow" style="margin-bottom: 12px;">Delivery Address</p>

                    <div class="form-stack">
                        <label>House No. / Street / Building
                            <input type="text" name="address_line" placeholder="e.g. 123 Rizal St., Purok 2" value="<?= $f_addr ?>">
                        </label>
                        <div class="form-grid" style="gap: 12px;">
                            <label>Barangay
                                <input type="text" name="barangay" placeholder="e.g. Barangay San Jose" value="<?= $f_barangay ?>">
                            </label>
                            <label>City / Municipality
                                <input type="text" name="city" placeholder="e.g. Davao City" value="<?= $f_city ?>">
                            </label>
                            <label>Province
                                <input type="text" name="province" placeholder="e.g. Davao del Sur" value="<?= $f_province ?>">
                            </label>
                            <label>ZIP Code
                                <input type="text" name="zip" placeholder="e.g. 8000" maxlength="10" value="<?= $f_zip ?>">
                            </label>
                        </div>
                        <label>Delivery Notes <span class="muted" style="font-weight:400;">(optional)</span>
                            <input type="text" name="delivery_notes" placeholder="e.g. Gate code, landmarks, leave at door..." value="<?= $f_notes ?>">
                        </label>
                    </div>

                    <?php if (!empty($profileData['address_line'])): ?>
                        <p class="muted" style="font-size:0.82rem; margin-top: 8px;">
                            ✓ Pre-filled from your saved profile address.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <h2 style="margin: 32px 0 24px; font-size: 1.2rem;">Payment Method</h2>
            <div class="form-stack">
                <label class="radio-card">
                    <input type="radio" name="payment_method" value="counter" <?= ($_POST['payment_method'] ?? 'counter') === 'counter' ? 'checked' : '' ?>>
                    <div><b>Pay at the counter</b></div>
                </label>
                <label class="radio-card">
                    <input type="radio" name="payment_method" value="gcash" <?= ($_POST['payment_method'] ?? '') === 'gcash' ? 'checked' : '' ?>>
                    <div><b>GCash Transfer</b></div>
                </label>
                <label class="radio-card">
                    <input type="radio" name="payment_method" value="bank" <?= ($_POST['payment_method'] ?? '') === 'bank' ? 'checked' : '' ?>>
                    <div><b>Bank Transfer</b></div>
                </label>

                <div id="gcash-fields" class="qr-fields" style="background: rgba(255,255,255,0.6); padding: 24px; border-radius: var(--radius-md); border: 1px solid rgba(0,0,0,0.05);">
                    <div class="qr-container">
                        <p style="font-weight: 600; margin-bottom: 8px; color: var(--text-main);">Scan to Pay via GCash</p>
                        <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px; text-align: center;">Open your GCash app, tap "Scan QR", and pay the exact amount.</p>
                        <div style="background: #fff; padding: 12px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 16px;">
                            <img id="gcash-qr-image" src="" alt="GCash QR Code" class="qr-image">
                        </div>
                        <div style="text-align: center; margin-bottom: 20px;">
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Merchant: <b>AVmar Bakery</b> (0917 123 4567)</p>
                            <p style="font-size: 1.2rem; font-weight: 700; color: var(--accent);">Amount: <span id="gcash-qr-amount">₱<?= number_format($subtotal, 2) ?></span></p>
                        </div>
                    </div>
                    <hr style="border: none; border-top: 1px dashed rgba(0,0,0,0.1); margin: 20px 0;">
                    <label>GCash Reference Number
                        <input type="text" name="payment_ref_number" id="gcash_ref_number" pattern="[a-zA-Z0-9]{8,20}" placeholder="e.g. 1002345678901">
                    </label>
                    <label style="margin-top: 12px;">Upload Payment Screenshot
                        <input type="file" name="payment_proof" id="gcash_payment_proof" accept="image/jpeg,image/png,image/webp">
                    </label>
                </div>

                <div id="bank-fields" class="qr-fields" style="background: rgba(255,255,255,0.6); padding: 24px; border-radius: var(--radius-md); border: 1px solid rgba(0,0,0,0.05);">
                    <div class="qr-container">
                        <p style="font-weight: 600; margin-bottom: 8px; color: var(--text-main);">Scan to Pay via Bank Transfer</p>
                        <p class="muted" style="font-size: 0.85rem; margin-bottom: 16px; text-align: center;">Scan using your banking app (BPI, BDO, etc.)</p>
                        <div style="background: #fff; padding: 12px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 16px;">
                            <img id="bank-qr-image" src="" alt="Bank QR Code" class="qr-image">
                        </div>
                        <div style="text-align: center; margin-bottom: 20px;">
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Bank: <b>BPI</b> | Account Name: <b>AVmar Bakery</b></p>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Account No: <b>1234-5678-90</b></p>
                            <p style="font-size: 1.2rem; font-weight: 700; color: var(--accent);">Amount: <span id="bank-qr-amount">₱<?= number_format($subtotal, 2) ?></span></p>
                        </div>
                    </div>
                    <hr style="border: none; border-top: 1px dashed rgba(0,0,0,0.1); margin: 20px 0;">
                    <label>Bank Reference Number
                        <input type="text" name="payment_ref_number_bank" id="bank_ref_number" pattern="[a-zA-Z0-9]{8,20}" placeholder="e.g. 1002345678901">
                    </label>
                    <label style="margin-top: 12px;">Upload Payment Screenshot
                        <input type="file" name="payment_proof_bank" id="bank_payment_proof" accept="image/jpeg,image/png,image/webp">
                    </label>
                </div>

                <button class="button full" style="margin-top: 12px;">Place Order</button>
            </div>
        </section>
        
        <aside class="panel">
            <h2 style="margin-bottom: 24px; font-size: 1.2rem;">Order Summary</h2>
            <?php foreach ($lines as $line): ?>
                <div class="summary-line">
                    <span class="muted"><?= $line['quantity'] ?> × <?= e($line['name']) ?></span>
                    <b><?= money($line['line_total']) ?></b>
                </div>
            <?php endforeach; ?>
            <div class="summary-line">
                <span>Subtotal</span><span><?= money($subtotal) ?></span>
            </div>
            <div class="summary-line" id="delivery-row" style="display:none;">
                <span>Delivery Fee</span><span><?= money(50) ?></span>
            </div>
            <div class="summary-line total">
                <span>Total</span><span id="final-total"><?= money($subtotal) ?></span>
            </div>
            <input type="hidden" id="subtotal-val" value="<?= $subtotal ?>">
        </aside>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
