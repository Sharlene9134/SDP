<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';
$editItem = null;

// 1. Add new ingredient
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_ingredient'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'ingredient';
    $unit = trim($_POST['unit'] ?? '');
    $weight = (float)($_POST['weight'] ?? 1);
    $stock = (float)($_POST['stock'] ?? 0);
    $low_alert = (float)($_POST['low_stock_alert'] ?? 5);

    if ($name !== '' && $unit !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO ingredients (name, type, weight, unit, stock, low_stock_alert)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $type, $weight, $unit, $stock, $low_alert]);
        $message = "Ingredient added!";
    } else {
        $message = "Name and unit are required.";
    }
}

// 2. Adjust stock (+ / -)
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

// 3. Edit ingredient details (name, unit, weight, low stock alert)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_ingredient'])) {
    $id = (int)$_POST['ingredient_id'];
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'ingredient';
    $unit = trim($_POST['unit'] ?? '');
    $weight = (float)($_POST['weight'] ?? 1);
    $low_alert = (float)($_POST['low_stock_alert'] ?? 5);

    if ($name !== '' && $unit !== '') {
        $stmt = $pdo->prepare("
            UPDATE ingredients 
            SET name = ?, type = ?, unit = ?, weight = ?, low_stock_alert = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $type, $unit, $weight, $low_alert, $id]);
        header("Location: inventory.php?type=" . urlencode($type));
        exit;
    } else {
        $message = "Name and unit are required.";
    }
}

// 4. Soft delete ingredient
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE ingredients SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: inventory.php");
    exit;
}

// If editing, load that ingredient
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM ingredients WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

$filter = $_GET['type'] ?? 'all';
$where = "deleted_at IS NULL";
$params = [];

if ($filter === 'ingredient' || $filter === 'supply') {
    $where .= " AND type = ?";
    $params[] = $filter;
}

$stmt = $pdo->prepare("
    SELECT * FROM ingredients 
    WHERE $where
    ORDER BY stock ASC, name ASC
");
$stmt->execute($params);
$ingredients = $stmt->fetchAll();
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
    <link href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>" rel="stylesheet">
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
        <h1>Inventory (Ingredients and Supplies)</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <!-- ADD NEW INGREDIENT -->
        <section class="panel">
            <h2>Add New Ingredient or Supply</h2>
            <form method="post" class="inline-form">
                <input type="text" name="name" placeholder="Ingredient name (e.g. Fresh Milk)" required>
                <select name="type" required>
                    <option value="ingredient">Ingredient</option>
                    <option value="supply">Supply</option>
                </select>
                <input type="number" step="0.01" name="weight" placeholder="Weight per unit (g/ml/pc)" value="1" required style="width:170px;">
                <input type="text" name="unit" placeholder="Unit (box, kg, liters)" required style="width:130px;">
                <input type="number" step="0.01" name="stock" placeholder="Starting stock" value="0" required style="width:110px;">
                <input type="number" step="0.01" name="low_stock_alert" placeholder="Low alert" value="5" required style="width:100px;">
                <button name="add_ingredient" type="submit">Add Ingredient</button>
            </form>
        </section>

        <!-- EDIT INGREDIENT -->
        <?php if ($editItem): ?>
        <section class="panel">
            <h2>Edit Ingredient: <?= htmlspecialchars($editItem['name']) ?></h2>
            <form method="post" class="inline-form">
                <input type="hidden" name="ingredient_id" value="<?= $editItem['id'] ?>">
                <input type="text" name="name" value="<?= htmlspecialchars($editItem['name']) ?>" required>
                <select name="type" required>
                    <option value="ingredient" <?= $editItem['type'] === 'ingredient' ? 'selected' : '' ?>>Ingredient</option>
                    <option value="supply" <?= $editItem['type'] === 'supply' ? 'selected' : '' ?>>Supply</option>
                </select>
                <input type="number" step="0.01" name="weight" value="<?= $editItem['weight'] ?>" required style="width:170px;">
                <input type="text" name="unit" value="<?= htmlspecialchars($editItem['unit']) ?>" required style="width:130px;">
                <input type="number" step="0.01" name="low_stock_alert" value="<?= $editItem['low_stock_alert'] ?>" required style="width:100px;">
                <button name="edit_ingredient" type="submit">Save Changes</button>
                <a href="inventory.php" class="btn-cancel">Cancel</a>
            </form>
        </section>
        <?php endif; ?>

        <!-- CURRENT STOCK LIST -->
        <section class="panel">
            <h2>Ingredients and Supplies</h2>
            <div class="filter-tabs" style="margin-bottom: 16px;">
                <a href="?type=all" class="<?= $filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="?type=ingredient" class="<?= $filter === 'ingredient' ? 'active' : '' ?>">Ingredients</a>
                <a href="?type=supply" class="<?= $filter === 'supply' ? 'active' : '' ?>">Supplies</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Total Weight</th>
                        <th>Quantity</th>
                        <th>Adjust Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ingredients as $i): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($i['name']) ?>
                                <span style="font-size:11px; padding:2px 6px; border-radius:4px; margin-left:4px;
                                    background:<?= $i['type'] === 'supply' ? '#fef3c7' : '#e0f2fe' ?>;
                                    color:<?= $i['type'] === 'supply' ? '#92400e' : '#075985' ?>;">
                                    <?= ucfirst($i['type']) ?>
                                </span>
                                <?php if ($i['stock'] <= $i['low_stock_alert']): ?>
                                    <span style="color:#dc2626; font-size:12px; font-weight:bold;">(Low Stock)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= number_format((float)$i['stock'] * (float)$i['weight'], 2) ?></strong>
                                (<?= htmlspecialchars($i['unit']) ?> × <?= $i['weight'] ?>)
                            </td>
                            <td><strong><?= $i['stock'] ?></strong> <?= htmlspecialchars($i['unit']) ?></td>
                            <td>
                                <form method="post" class="inline-form">
                                    <input type="hidden" name="ingredient_id" value="<?= $i['id'] ?>">
                                    <select name="type">
                                        <option value="add">+ Add</option>
                                        <option value="remove">- Remove</option>
                                    </select>
                                    <input type="number" step="0.01" name="qty" min="0.01" placeholder="Qty" required style="width:80px;">
                                    <input type="text" name="reason" placeholder="Reason" required>
                                    <button name="adjust" type="submit">Save</button>
                                </form>
                            </td>
                            <td>
                                <a href="?edit=<?= $i['id'] ?>" class="action-link action-edit">Edit</a>
                                <a href="?delete=<?= $i['id'] ?>" class="link-danger" onclick="return confirm('Move to archive?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$ingredients): ?>
                        <tr><td colspan="5" class="empty">No ingredients yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <!-- RECENT STOCK CHANGES -->
        <section class="panel">
            <h2>Recent Stock Changes</h2>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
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