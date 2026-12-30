<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$type = $_GET['type'] ?? 'products';

// Restore action
if (isset($_GET['restore']) && isset($_GET['type'])) {
    $id = (int)$_GET['restore'];
    if ($type === 'products') {
        $pdo->prepare("UPDATE products SET deleted_at = NULL WHERE id = ?")->execute([$id]);
    } elseif ($type === 'ingredients') {
        $pdo->prepare("UPDATE ingredients SET deleted_at = NULL WHERE id = ?")->execute([$id]);
    } elseif ($type === 'staff') {
        $pdo->prepare("UPDATE users SET deleted_at = NULL WHERE id = ?")->execute([$id]);
    }
    header("Location: archive.php?type=$type");
    exit;
}

$items = [];
if ($type === 'products') {
    $items = $pdo->query("
        SELECT id, name AS title, CONCAT('₱', price) AS detail, deleted_at
        FROM products
        WHERE deleted_at IS NOT NULL
        ORDER BY deleted_at DESC
    ")->fetchAll();
} elseif ($type === 'ingredients') {
    $items = $pdo->query("
        SELECT id, name AS title, CONCAT(stock, ' ', unit) AS detail, deleted_at
        FROM ingredients
        WHERE deleted_at IS NOT NULL
        ORDER BY deleted_at DESC
    ")->fetchAll();
} elseif ($type === 'staff') {
    $items = $pdo->query("
        SELECT id, name AS title, email AS detail, deleted_at
        FROM users
        WHERE deleted_at IS NOT NULL
        ORDER BY deleted_at DESC
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archive - Cafe</title>
    <link href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Cafe</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="menu.php">Menu</a>
            <a href="pos.php">POS</a>
            <a href="orders.php">Orders</a>
            <a href="inventory.php">Inventory</a>
            <a href="staff.php">Staff</a>
            <a href="archive.php" class="active">Archive</a>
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
        <h1>Archive</h1>

        <div class="filter-tabs">
            <a href="?type=products" class="<?= $type === 'products' ? 'active' : '' ?>">Deleted Products</a>
            <a href="?type=ingredients" class="<?= $type === 'ingredients' ? 'active' : '' ?>">Deleted Ingredients</a>
            <a href="?type=staff" class="<?= $type === 'staff' ? 'active' : '' ?>">Deleted Staff</a>
        </div>

        <section class="panel">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Details</th>
                        <th>Deleted At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= htmlspecialchars($item['detail']) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($item['deleted_at'])) ?></td>
                            <td>
                                <a href="?type=<?= $type ?>&restore=<?= $item['id'] ?>" class="link-restore">Restore</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$items): ?>
                        <tr><td colspan="4" class="empty">No deleted items in this archive</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>