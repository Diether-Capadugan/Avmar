<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$validRoles = ['customer', 'staff', 'admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $userId = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $newRole = $_POST['role'] ?? '';
    $currentUserId = (int) $_SESSION['user']['id'];

    if (in_array($action, ['approve', 'decline'], true)) {
        try {
            $newStatus = $action === 'approve' ? 'approved' : 'declined';
            $approvalStmt = $pdo->prepare(
                "UPDATE users SET account_status = ? WHERE id = ? AND account_status = 'pending'"
            );
            $approvalStmt->execute([$newStatus, $userId]);

            if ($approvalStmt->rowCount() === 1) {
                log_activity($_SESSION['user']['email'] . ' ' . $action . 'd account ' . $userId);
                set_flash('success', $action === 'approve' ? 'Account approved.' : 'Account declined.');
            } else {
                set_flash('error', 'Only pending accounts can be reviewed.');
            }
        } catch (Throwable $ex) {
            error_log(date('[Y-m-d H:i:s] ') . 'Account review failed: ' . $ex->getMessage() . PHP_EOL,
                3, __DIR__ . '/../logs/error.log');
            set_flash('error', 'Account review could not be saved.');
        }
    } elseif ($action === 'update_role' && $userId === $currentUserId) {
        set_flash('error', 'You cannot change your own account role.');
    } elseif ($action !== 'update_role' || !in_array($newRole, $validRoles, true)) {
        set_flash('error', 'Choose a valid account role.');
    } else {
        try {
            $pdo->beginTransaction();
            $accountStmt = $pdo->prepare('SELECT role, account_status FROM users WHERE id = ? FOR UPDATE');
            $accountStmt->execute([$userId]);
            $account = $accountStmt->fetch();

            if (!$account) {
                throw new RuntimeException('Account not found.');
            }
            if ($account['account_status'] !== 'approved') {
                throw new RuntimeException('Approve the account before changing its role.');
            }
            $currentRole = $account['role'];
            if ($currentRole === 'admin' && $newRole !== 'admin') {
                $adminCount = count($pdo->query(
                    "SELECT id FROM users WHERE role = 'admin' ORDER BY id FOR UPDATE"
                )->fetchAll());
                if ($adminCount <= 1) {
                    throw new RuntimeException('The last administrator account cannot be demoted.');
                }
            }

            $pdo->prepare(
                "UPDATE users SET role = ? WHERE id = ? AND account_status = 'approved'"
            )->execute([$newRole, $userId]);
            $pdo->commit();
            log_activity($_SESSION['user']['email'] . ' changed account ' . $userId . ' role to ' . $newRole);
            set_flash('success', 'Account role updated.');
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', $ex->getMessage());
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log(date('[Y-m-d H:i:s] ') . 'Account role update failed: ' . $ex->getMessage() . PHP_EOL,
                3, __DIR__ . '/../logs/error.log');
            set_flash('error', 'Account role could not be updated.');
        }
    }

    redirect('users.php');
}

$q = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';
if (!in_array($roleFilter, $validRoles, true)) {
    $roleFilter = '';
}
$statusFilter = $_GET['status'] ?? '';
$validAccountStatuses = ['pending', 'approved', 'declined'];
if (!in_array($statusFilter, $validAccountStatuses, true)) {
    $statusFilter = '';
}

$conditions = ['(name LIKE ? OR email LIKE ? OR username LIKE ?)'];
$params = ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'];
if ($roleFilter !== '') {
    $conditions[] = 'role = ?';
    $params[] = $roleFilter;
}
if ($statusFilter !== '') {
    $conditions[] = 'account_status = ?';
    $params[] = $statusFilter;
}
$stmt = $pdo->prepare(
    "SELECT id, first_name, last_name, username, email, role, account_status, created_at
     FROM users WHERE " . implode(' AND ', $conditions) . "
     ORDER BY CASE account_status WHEN 'pending' THEN 0 WHEN 'declined' THEN 1 ELSE 2 END,
              created_at DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Account Roles';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">ADMIN · ACCOUNTS</p><h1>Users &amp; approvals</h1></div>
    <a class="button secondary small" href="index.php">← Dashboard</a>
</div>
<form class="filter-bar" method="get" style="display:flex; gap:12px; background:var(--glass-surface); padding:12px; border-radius:12px; margin-bottom:24px; flex-wrap:wrap;">
    <input name="q" value="<?= e($q) ?>" placeholder="Search name, username, or email" style="margin:0; flex:1; min-width:180px;">
    <select name="role" aria-label="Filter by account role" style="margin:0; width:auto; min-width:150px;">
        <option value="">All roles</option>
        <?php foreach ($validRoles as $role): ?>
            <option value="<?= e($role) ?>" <?= $roleFilter === $role ? 'selected' : '' ?>><?= $role === 'customer' ? 'User' : ucfirst($role) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" aria-label="Filter by approval status" style="margin:0; width:auto; min-width:160px;">
        <option value="">All account statuses</option>
        <?php foreach ($validAccountStatuses as $accountStatus): ?>
            <option value="<?= e($accountStatus) ?>" <?= $statusFilter === $accountStatus ? 'selected' : '' ?>><?= ucfirst($accountStatus) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="button secondary small">Filter</button>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>Account</th><th>Email</th><th>Approval</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td data-label="Account"><b><?= e($user['first_name'] . ' ' . $user['last_name']) ?></b><small class="block muted"><?= e($user['username']) ?></small></td>
                    <td data-label="Email"><?= e($user['email']) ?></td>
                    <td data-label="Approval">
                        <span class="status <?= $user['account_status'] === 'pending' ? 'pending' : ($user['account_status'] === 'approved' ? 'completed' : 'cancelled') ?>">
                            <?= e(ucfirst($user['account_status'])) ?>
                        </span>
                    </td>
                    <td data-label="Role"><?= $user['role'] === 'customer' ? 'User' : e(ucfirst($user['role'])) ?></td>
                    <td data-label="Created"><?= e($user['created_at']) ?></td>
                    <td data-label="Actions">
                        <?php if ($user['account_status'] === 'pending'): ?>
                            <div class="role-form">
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <button class="button small" name="action" value="approve">Approve</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Decline this account? It will not be able to sign in.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <button class="button small secondary" name="action" value="decline">Decline</button>
                                </form>
                            </div>
                        <?php elseif ($user['account_status'] === 'declined'): ?>
                            <span class="muted">Declined</span>
                        <?php elseif ((int) $user['id'] === (int) $_SESSION['user']['id']): ?>
                            <span class="muted">Your account</span>
                        <?php else: ?>
                            <form method="post" class="role-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <input type="hidden" name="action" value="update_role">
                                <select name="role" aria-label="Role for <?= e($user['username']) ?>">
                                    <?php foreach ($validRoles as $role): ?>
                                        <option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= $role === 'customer' ? 'User' : ucfirst($role) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button small">Save</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if (!$users): ?><div class="empty-state"><div>👥</div><h2>No accounts match these filters</h2></div><?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
