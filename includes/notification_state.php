<?php
function sync_management_notification_state(PDO $pdo, int $userId, bool $isAdmin, bool $markRead = false): array
{
    $current = [];
    $outOfStockCount = 0;

    $products = $pdo->query(
        'SELECT id, name, stock, low_stock_threshold
         FROM products
         WHERE stock <= low_stock_threshold'
    )->fetchAll();
    foreach ($products as $product) {
        $key = 'product:' . $product['id'];
        $current[$key] = hash('sha256', serialize([
            $product['name'],
            (int) $product['stock'],
            (int) $product['low_stock_threshold'],
        ]));
        if ((int) $product['stock'] <= 0) {
            $outOfStockCount++;
        }
    }

    $orders = $pdo->query(
        "SELECT id, created_at, total, item_count
         FROM orders
         WHERE status = 'pending'"
    )->fetchAll();
    foreach ($orders as $order) {
        $current['order:' . $order['id']] = hash('sha256', serialize([
            $order['created_at'],
            (string) $order['total'],
            (int) $order['item_count'],
        ]));
    }

    $accounts = [];
    if ($isAdmin) {
        $accounts = $pdo->query(
            "SELECT id, email, created_at
             FROM users
             WHERE account_status = 'pending'"
        )->fetchAll();
        foreach ($accounts as $account) {
            $current['account:' . $account['id']] = hash('sha256', serialize([
                $account['email'],
                $account['created_at'],
            ]));
        }
    }

    $pdo->beginTransaction();
    try {
        $upsert = $pdo->prepare(
            'INSERT INTO `notification` (user_id, notification_key, signature, is_read)
             VALUES (?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE
                 is_read = IF(signature <> VALUES(signature), 0, is_read),
                 signature = VALUES(signature)'
        );
        foreach ($current as $key => $signature) {
            $upsert->execute([$userId, $key, $signature]);
        }

        $keys = array_keys($current);
        if ($keys) {
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            $deleteStale = $pdo->prepare(
                'DELETE FROM `notification`
                 WHERE user_id = ? AND notification_key NOT IN (' . $placeholders . ')'
            );
            $deleteStale->execute(array_merge([$userId], $keys));
        } else {
            $pdo->prepare('DELETE FROM `notification` WHERE user_id = ?')
                ->execute([$userId]);
        }

        if ($markRead) {
            $pdo->prepare('UPDATE `notification` SET is_read = 1 WHERE user_id = ?')
                ->execute([$userId]);
        }

        $unreadStmt = $pdo->prepare(
            "SELECT COUNT(*) AS unread_count,
                    COALESCE(SUM(notification_key LIKE 'product:%'), 0) AS unread_product_count,
                    COALESCE(SUM(notification_key LIKE 'account:%'), 0) AS unread_account_count,
                    COALESCE(SUM(notification_key LIKE 'order:%'), 0) AS unread_order_count
             FROM `notification`
             WHERE user_id = ? AND is_read = 0"
        );
        $unreadStmt->execute([$userId]);
        $unreadCounts = $unreadStmt->fetch();
        $unreadCount = (int) $unreadCounts['unread_count'];
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    return [
        'inventory_alert_count' => count($products),
        'out_of_stock_count' => $outOfStockCount,
        'pending_account_count' => count($accounts),
        'pending_order_count' => count($orders),
        'unread_count' => $unreadCount,
        'unread_product_count' => (int) $unreadCounts['unread_product_count'],
        'unread_account_count' => (int) $unreadCounts['unread_account_count'],
        'unread_order_count' => (int) $unreadCounts['unread_order_count'],
    ];
}
