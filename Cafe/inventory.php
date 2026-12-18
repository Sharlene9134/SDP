<?php
require __DIR__ . '/../config.php';
require 'auth.php';
require_role(['owner', 'manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust'])) {
    $ingredient_id = (int)$_POST['ingredient_id'];
    $qty = (float)$_POST['qty'];
    $type = $_POST['type']; // add or remove
    $reason = trim($_POST['reason']);

    if ($qty > 0 && $reason !== '') {
        $change = ($type === 'add') ? $qty : -$qty;

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE ingredients SET stock = GREATEST(0, stock + ?) WHERE id = ?")
                ->execute([$change, $ingredient_id]);

            $pdo->prepare("INSERT INTO stock_logs (ingredient_id, user_id, change_qty, reason) VALUES (?, ?, ?, ?)")
                ->execute([$ingredient_id, $_SESSION['user_id'], $change, $reason]);

            $pdo->commit();
            $message = "Ingredient stock updated!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Please enter a valid quantity and reason.";
    }
}

$ingredients = $pdo->query("SELECT * FROM ingredients ORDER BY stock ASC, name ASC")->fetchAll();

$logs = $pdo->query("
    SELECT l.*, i.name AS ingredient_name, i.unit, u.name AS user_name
    FROM stock_logs l
    JOIN ingredients i ON i.id = l.ingredient_id
    JOIN users u ON u.id = l.user_id
    ORDER BY l.created_at DESC
    LIMIT 20
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory - Cafe</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Cafe</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="menu.php">Menu</a>
            <a href="pos.php">Point of Sale</a>
            <a href="orders.php">Orders</a>
            <a href="inventory.php" class="active">Inventory</a>
            <a href="staff.php">Staff</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>

    <main class="content">
        <h1>Inventory (Ingredients)</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Ingredients Stock</h2>
            <table>
                <thead>
                    <tr>
                        <th>Ingredient</th>
                        <th>Stock</th>
                        <th>Adjust Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ingredients as $i): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($i['name']) ?>
                                <?php if ($i['stock'] <= $i['low_stock_alert']): ?>
                                    <span style="color:#dc2626; font-size:12px; font-weight:bold;">(Low Stock)</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= $i['stock'] ?></strong> <?= htmlspecialchars($i['unit']) ?></td>
                            <td>
                                <form method="post" class="inline-form">
                                    <input type="hidden" name="ingredient_id" value="<?= $i['id'] ?>">
                                    <select name="type">
                                        <option value="add">+ Add (Restock)</option>
                                        <option value="remove">- Remove (Used/Damage)</option>
                                    </select>
                                    <input type="number" step="0.01" name="qty" min="0.01" placeholder="Qty" required style="width:80px;">
                                    <input type="text" name="reason" placeholder="Reason (e.g. Delivery)" required>
                                    <button name="adjust" type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$ingredients): ?>
                        <tr><td colspan="3" class="empty">No ingredients yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="panel">
            <h2>Recent Stock Changes</h2>
            <table>
                <thead>
                    <tr>
                        <th>Ingredient</th>
                        <th>Change</th>
                        <th>Reason</th>
                        <th>By</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td><?= htmlspecialchars($l['ingredient_name']) ?></td>
                            <td style="color: <?= $l['change_qty'] > 0 ? '#16a34a' : '#dc2626' ?>;">
                                <?= $l['change_qty'] > 0 ? '+' : '' ?><?= $l['change_qty'] ?> <?= htmlspecialchars($l['unit']) ?>
                            </td>
                            <td><?= htmlspecialchars($l['reason']) ?></td>
                            <td><?= htmlspecialchars($l['user_name']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($l['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$logs): ?>
                        <tr><td colspan="5" class="empty">No stock changes yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>