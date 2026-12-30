<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

// Load categories for the filter buttons.
$categories = $pdo->query("
    SELECT id, name
    FROM categories
    ORDER BY name
")->fetchAll();

// Load available, non-deleted products.
$products = $pdo->query("
    SELECT *
    FROM products
    WHERE is_available = 1
      AND deleted_at IS NULL
    ORDER BY name
")->fetchAll();

$error = '';

// Handle order submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['items'])) {
    $items = json_decode($_POST['items'], true);

    if (!is_array($items) || empty($items)) {
        $error = 'Please add at least one item to the cart.';
    } else {
        $method = $_POST['payment_method'] ?? 'cash';
        $total = 0;

        foreach ($items as $item) {
            if (
                !isset($item['id'], $item['price'], $item['qty'])
                || (int)$item['qty'] <= 0
            ) {
                $error = 'Invalid cart item.';
                break;
            }

            $total += (float)$item['price'] * (int)$item['qty'];
        }

        if ($error === '') {
            $pdo->beginTransaction();

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO orders (cashier_id, total, payment_method)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $total, $method]);
                $order_id = (int)$pdo->lastInsertId();

                $orderItemStmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, qty, price)
                    VALUES (?, ?, ?, ?)
                ");

                $stockStmt = $pdo->prepare("
                    UPDATE products
                    SET stock = GREATEST(0, stock - ?)
                    WHERE id = ?
                      AND deleted_at IS NULL
                ");

                foreach ($items as $item) {
                    $productId = (int)$item['id'];
                    $qty = (int)$item['qty'];
                    $price = (float)$item['price'];

                    $orderItemStmt->execute([
                        $order_id,
                        $productId,
                        $qty,
                        $price
                    ]);

                    $stockStmt->execute([$qty, $productId]);
                }

                $pdo->commit();
                header("Location: pos.php?success=1");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Order failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - Cafe</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>"
          rel="stylesheet">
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
        <h1>Point of Sale</h1>

        <?php if (isset($_GET['success'])): ?>
            <p class="success">Order paid and saved!</p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <div class="category-filters">
            <button type="button"
                    class="category-filter active"
                    data-category-id="all">
                All
            </button>

            <?php foreach ($categories as $category): ?>
                <button type="button"
                        class="category-filter"
                        data-category-id="<?= (int)$category['id'] ?>">
                    <?= htmlspecialchars($category['name']) ?>
                </button>
            <?php endforeach; ?>

            <button type="button"
                    class="category-filter"
                    data-category-id="uncategorized">
                Uncategorized
            </button>
        </div>

        <div class="pos-layout">
            <div class="pos-products">
                <?php foreach ($products as $p): ?>
                    <?php
                    $categoryValue =
                        $p['category_id'] === null
                            ? 'uncategorized'
                            : (string)(int)$p['category_id'];

                    $safeName = htmlspecialchars((string)$p['name'], ENT_QUOTES);
                    ?>

                    <button type="button"
                            class="pos-item <?= (int)$p['stock'] <= 0 ? 'out-of-stock' : '' ?>"
                            data-category-id="<?= htmlspecialchars($categoryValue) ?>"
                            data-stock="<?= (int)$p['stock'] ?>"
                            onclick="addToCart(
                                <?= (int)$p['id'] ?>,
                                '<?= $safeName ?>',
                                <?= (float)$p['price'] ?>,
                                <?= (int)$p['stock'] ?>
                            )"
                            <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?>>
                        <strong><?= htmlspecialchars($p['name']) ?></strong>
                        <span>₱<?= number_format((float)$p['price'], 2) ?></span>
                        <span class="pos-stock">
                            <?= (int)$p['stock'] > 0 ? $p['stock'] . ' left' : 'Out of stock' ?>
                        </span>
                    </button>
                <?php endforeach; ?>

                <?php if (!$products): ?>
                    <p class="empty pos-empty">No available products.</p>
                <?php endif; ?>
            </div>

            <div class="pos-cart">
                <h2>Cart</h2>
                <div id="cart-list">
                    <p class="empty">Click items to add</p>
                </div>

                <div class="cart-total">
                    Total: ₱<span id="cart-total">0.00</span>
                </div>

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

<script src="javascript/pos.js?v=<?= filemtime(__DIR__ . '/javascript/pos.js') ?>"></script>
</body>
</html>