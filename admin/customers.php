<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'delete' && $id !== (int)$_SESSION['user']['id']) {
        try { $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'customer' AND account_status = 'approved'")->execute([$id]); set_flash('success', 'Customer account deleted.'); }
        catch (Throwable $ex) { error_log(date('[Y-m-d H:i:s] ') . $ex->getMessage() . PHP_EOL, 3, __DIR__ . '/../logs/error.log'); set_flash('error', 'Customer could not be deleted.'); }
    } elseif ($action === 'update') {
        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        if ($first !== '' && $last !== '') {
            $pdo->prepare("UPDATE users SET first_name=?,last_name=?,name=? WHERE id=? AND role='customer' AND account_status='approved'")->execute([$first, $last, $first.' '.$last, $id]);
            set_flash('success', 'Customer updated.');
        } else { set_flash('error', 'First and last names are required.'); }
    }
    redirect('customers.php');
}

$q    = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("SELECT id,first_name,last_name,username,email,phone,address_line,barangay,city,province,zip,profile_photo,created_at FROM users WHERE role='customer' AND account_status='approved' AND (name LIKE ? OR email LIKE ? OR username LIKE ?) ORDER BY created_at DESC");
$stmt->execute(["%$q%", "%$q%", "%$q%"]);
$customers = $stmt->fetchAll();

$pageTitle = 'Customers';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">ADMIN · ACCOUNTS</p><h1>Customer accounts</h1></div>
    <a class="button secondary small" href="index.php">← Dashboard</a>
</div>

<form class="filter-bar" method="get" style="display:flex; gap:12px; background:var(--glass-surface); padding:12px; border-radius:12px; margin-bottom:24px;">
    <input name="q" value="<?= e($q) ?>" placeholder="Search customers" style="margin:0; flex:1;">
    <button class="button secondary small">Search</button>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Saved Address</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td data-label="Name">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php if (!empty($customer['profile_photo'])): ?>
                                <img src="<?= BASE_URL ?>/<?= e($customer['profile_photo']) ?>" alt=""
                                     style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.1);">
                            <?php else: ?>
                                <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#bcaaa4,var(--accent));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.95rem;flex-shrink:0;">
                                    <?= strtoupper(substr($customer['first_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <b><?= e($customer['first_name'].' '.$customer['last_name']) ?></b>
                        </div>
                    </td>
                    <td data-label="Username"><?= e($customer['username']) ?></td>
                    <td data-label="Email"><?= e($customer['email']) ?></td>
                    <td data-label="Phone"><?= !empty($customer['phone']) ? e($customer['phone']) : '<span class="muted">—</span>' ?></td>
                    <td data-label="Address" style="font-size: 0.85rem; line-height: 1.5;">
                        <?php if (!empty($customer['address_line'])): ?>
                            <?= e($customer['address_line']) ?><br>
                            <?php $parts = array_filter([$customer['barangay'], $customer['city'], $customer['province'], $customer['zip']]); ?>
                            <?php if ($parts): ?><span class="muted"><?= e(implode(', ', $parts)) ?></span><?php endif; ?>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $customer['id'] ?>">
                            <input name="first_name" value="<?= e($customer['first_name']) ?>" class="mini-input" placeholder="First">
                            <input name="last_name" value="<?= e($customer['last_name']) ?>" class="mini-input" placeholder="Last">
                            <button class="button small" name="action" value="update">Save</button>
                            <button class="link-danger" name="action" value="delete" onclick="return confirm('Delete this customer account?')" style="background:none; border:none; color:var(--danger); cursor:pointer; font-weight:600;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
