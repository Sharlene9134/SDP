<?php
require __DIR__ . '/../config.php';
require 'auth.php';

$orders = $pdo->query("
    SELECT o.id, u.name AS cashier, o.total, o.payment_method, o.created_at
    FROM orders o
    JOIN users u ON u.id = o.cashier_id
    ORDER BY o.created_at DESC
    LIMIT 50
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Orders - Cafe</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Cafe</h2>
        <nav>
            <?php if (can_manage()): ?><a href="dashboard.php">Dashboard</a><a href="menu.php">Menu</a><?php endif; ?>
            <a href="pos.php">Point of Sale</a>
            <a href="orders.php" class="active">Orders</a>
            <?php if (can_manage()): ?><a href="inventory.php">Inventory</a><a href="staff.php">Staff</a><?php endif; ?>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>
    <main class="content">
        <h1>Orders</h1>
        <section class="panel">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cashier</th>
                        <th>Total</th>
                        <th>Method</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>#<?= $o['id'] ?></td>
                            <td><?= htmlspecialchars($o['cashier']) ?></td>
                            <td>₱<?= number_format($o['total'], 2) ?></td>
                            <td><?= ucfirst($o['payment_method']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($o['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$orders): ?>
                        <tr><td colspan="5" class="empty">No orders yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>