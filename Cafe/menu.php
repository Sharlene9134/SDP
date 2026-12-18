<?php
require __DIR__ . '/../config.php';
require 'auth.php';
require_role(['owner', 'manager']);

$message = '';

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $category_id = $_POST['category_id'] ?: null;

    if ($name !== '' && $price > 0) {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, name, price, stock) VALUES (?, ?, ?, ?)");
        $stmt->execute([$category_id, $name, $price, $stock]);
        $message = 'Product added.';
    }
}

// Delete product
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: menu.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$products = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    ORDER BY p.name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Menu - Cafe</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Cafe</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="menu.php" class="active">Menu</a>
            <a href="pos.php">Point of Sale</a>
            <a href="orders.php">Orders</a>
            <a href="inventory.php">Inventory</a>
            <a href="staff.php">Staff</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>
    <main class="content">
        <h1>Menu</h1>
        <?php if ($message): ?><p class="success"><?= $message ?></p><?php endif; ?>

        <section class="panel">
            <h2>Add Product</h2>
            <form method="post" class="inline-form">
                <input name="name" placeholder="Product name" required>
                <select name="category_id">
                    <option value="">No category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="price" type="number" step="0.01" placeholder="Price" required>
                <input name="stock" type="number" placeholder="Stock" value="0" required>
                <button name="add" type="submit">Add</button>
            </form>
        </section>

        <section class="panel">
            <h2>Products</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= htmlspecialchars($p['category_name'] ?? '—') ?></td>
                            <td>₱<?= number_format($p['price'], 2) ?></td>
                            <td><?= $p['stock'] ?></td>
                            <td><a href="?delete=<?= $p['id'] ?>" class="link-danger" onclick="return confirm('Delete this product?')">Delete</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$products): ?>
                        <tr><td colspan="5" class="empty">No products yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>