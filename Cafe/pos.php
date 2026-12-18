<?php
require __DIR__ . '/../config.php';
require 'auth.php';

$products = $pdo->query("SELECT * FROM products WHERE is_available = 1 ORDER BY name")->fetchAll();

// Handle order submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['items'])) {
    $items = json_decode($_POST['items'], true);
    $method = $_POST['payment_method'] ?? 'cash';
    $total = 0;

    foreach ($items as $item) {
        $total += $item['price'] * $item['qty'];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO orders (cashier_id, total, payment_method) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $total, $method]);
        $order_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
        $stmt2 = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");

        foreach ($items as $item) {
            $stmt->execute([$order_id, $item['id'], $item['qty'], $item['price']]);
            $stmt2->execute([$item['qty'], $item['id']]);
        }

        $pdo->commit();
        header("Location: pos.php?success=1");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Order failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>POS - Cafe</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Cafe</h2>
        <nav>
            <?php if (can_manage()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="menu.php">Menu</a>
            <?php endif; ?>
            <a href="pos.php" class="active">Point of Sale</a>
            <a href="orders.php">Orders</a>
            <?php if (can_manage()): ?>
                <a href="inventory.php">Inventory</a>
                <a href="staff.php">Staff</a>
            <?php endif; ?>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>

    <main class="content">
        <h1>Point of Sale</h1>
        <?php if (isset($_GET['success'])): ?><p class="success">Order paid and saved!</p><?php endif; ?>
        <?php if (!empty($error)): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <div class="pos-layout">
            <div class="pos-products">
                <?php foreach ($products as $p): ?>
                    <button class="pos-item"
                        onclick="addToCart(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>', <?= $p['price'] ?>)">
                        <strong><?= htmlspecialchars($p['name']) ?></strong>
                        <span>₱<?= number_format($p['price'], 2) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="pos-cart">
                <h2>Cart</h2>
                <div id="cart-list"><p class="empty">Click items to add</p></div>
                <div class="cart-total">Total: ₱<span id="cart-total">0.00</span></div>
                <form method="post" id="order-form">
                    <input type="hidden" name="items" id="items-input">
                    <select name="payment_method">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="ewallet">E-wallet</option>
                    </select>
                    <button type="submit" class="btn-pay">Pay</button>
                </form>
            </div>
        </div>
    </main>
</div>
<script src="javascript/pos.js"></script>
</body>
</html>