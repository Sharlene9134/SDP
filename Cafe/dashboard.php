<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

// --- Today's Sales ---
$stmt = $pdo->query("
    SELECT COALESCE(SUM(total), 0) AS sales
    FROM orders
    WHERE DATE(created_at) = CURDATE() AND status = 'paid'
");
$todaySales = $stmt->fetch()['sales'];

// --- Orders Today ---
$stmt = $pdo->query("
    SELECT COUNT(*) AS count
    FROM orders
    WHERE DATE(created_at) = CURDATE() AND status = 'paid'
");
$ordersToday = $stmt->fetch()['count'];

// --- Top Product Today ---
$stmt = $pdo->query("
    SELECT p.name, SUM(oi.qty) AS sold
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    JOIN orders o ON o.id = oi.order_id
    WHERE DATE(o.created_at) = CURDATE() AND o.status = 'paid'
    GROUP BY p.id
    ORDER BY sold DESC
    LIMIT 1
");
$topProduct = $stmt->fetch();

// --- Low Stock Ingredients Count ---
$stmt = $pdo->query("
    SELECT COUNT(*) AS c
    FROM ingredients
    WHERE stock <= low_stock_alert
");
$lowStockCount = $stmt->fetch()['c'];

// --- Recent Orders ---
$recentOrders = $pdo->query("
    SELECT o.id, u.name AS cashier, o.total, o.created_at
    FROM orders o
    JOIN users u ON u.id = o.cashier_id
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetchAll();

// --- Low Stock Ingredients List ---
$lowStock = $pdo->query("
    SELECT name, stock, unit
    FROM ingredients
    WHERE stock <= low_stock_alert
    ORDER BY stock ASC
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Cafe</title>
    <link href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>" rel="stylesheet">
</head>
<body>
    <div class="layout">

        <aside class="sidebar">
            <h2>Cafe</h2>
            <nav>
                <a href="dashboard.php" class="active">Dashboard</a>
                <?php if (can_manage()): ?>
                    <a href="menu.php">Menu</a>
                <?php endif; ?>
                <a href="pos.php">Point of Sale</a>
                <a href="orders.php">Orders</a>
                <?php if (can_manage()): ?>
                    <a href="inventory.php">Inventory</a>
                    <a href="staff.php">Staff</a>
                <?php endif; ?>
                <a href="archive.php">Archive</a>
                <a href="profile.php">Profile</a>
                <a href="../logout.php">Logout</a>

                <?php if ($_SESSION['role'] === 'owner'): ?>
                    <a href="../Cafe/dashboard.php" style="border-top:1px solid #374151; margin-top:8px;">Cafe</a>
                    <a href="../Library/dashboard.php">Library</a>
                    <a href="../StudyHub/dashboard.php">StudyHub</a>
                <?php endif; ?>
            </nav>
        </aside>

        <main class="content">
            <h1>Dashboard</h1>

            <section class="cards">
                <div class="card">
                    <p class="card-label">Today's Sales</p>
                    <p class="card-value">₱<?= number_format($todaySales, 2) ?></p>
                </div>
                <div class="card">
                    <p class="card-label">Orders Today</p>
                    <p class="card-value"><?= $ordersToday ?></p>
                </div>
                <div class="card">
                    <p class="card-label">Top Product</p>
                    <p class="card-value">
                        <?= $topProduct ? htmlspecialchars($topProduct['name']) : '—' ?>
                    </p>
                    <?php if ($topProduct): ?>
                        <p class="card-sub"><?= $topProduct['sold'] ?> sold</p>
                    <?php endif; ?>
                </div>
                <div class="card">
                    <p class="card-label">Low Stock</p>
                    <p class="card-value"><?= $lowStockCount ?></p>
                </div>
            </section>

            <section class="panel">
                <h2>Recent Orders</h2>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Cashier</th>
                            <th>Total</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                            <tr>
                                <td>#<?= $o['id'] ?></td>
                                <td><?= htmlspecialchars($o['cashier']) ?></td>
                                <td>₱<?= number_format($o['total'], 2) ?></td>
                                <td><?= date('h:i A', strtotime($o['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$recentOrders): ?>
                            <tr><td colspan="4" class="empty">No orders yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

            <section class="panel">
                <h2>Low Stock Ingredients</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStock as $i): ?>
                            <tr>
                                <td><?= htmlspecialchars($i['name']) ?></td>
                                <td><?= $i['stock'] ?> <?= htmlspecialchars($i['unit']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$lowStock): ?>
                            <tr><td colspan="2" class="empty">All ingredients are well stocked</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>

    </div>
</body>
</html>