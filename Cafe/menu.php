<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';
$editItem = null;

// Current page (used for pagination & redirects)
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

function uploadProductImage($file, &$error) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Image upload failed.';
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$file['type']])) {
        $error = 'Only JPG, PNG, or WEBP images are allowed.';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Image must be under 2MB.';
        return null;
    }
    $ext = $allowed[$file['type']];
    $filename = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $uploadPath = __DIR__ . '/uploads/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $error = 'Could not save uploaded image.';
        return null;
    }
    return $filename;
}

// 1. Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $uploadError = '';

    $imageName = uploadProductImage($_FILES['image'] ?? null, $uploadError);

    if ($uploadError !== '') {
        $message = $uploadError;
    } elseif ($name !== '' && $price > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO products (category_id, name, price, stock, image)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$category_id, $name, $price, $stock, $imageName]);
        $message = 'Product added.';
    } else {
        $message = 'Please enter a valid name and price.';
    }
}

// 2. Edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = (int)$_POST['product_id'];
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $returnPage = max(1, (int)($_POST['return_page'] ?? 1));
    $uploadError = '';

    $newImage = uploadProductImage($_FILES['image'] ?? null, $uploadError);

    if ($uploadError !== '') {
        $message = $uploadError;
    } elseif ($name !== '' && $price > 0) {
        if ($newImage) {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, price = ?, stock = ?, category_id = ?, image = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $price, $stock, $category_id, $newImage, $id]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE products 
                SET name = ?, price = ?, stock = ?, category_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $price, $stock, $category_id, $id]);
        }
        header("Location: menu.php?page=" . $returnPage);
        exit;
    } else {
        $message = 'Please enter a valid name and price.';
    }
}

// 3. Soft delete product
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE products SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: menu.php?page=" . $page);
    exit;
}

// Load item if editing
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// --- Pagination ---
$perPage = 12;
$offset = ($page - 1) * $perPage;

$totalProducts = (int)$pdo->query("
    SELECT COUNT(*) AS c FROM products WHERE deleted_at IS NULL
")->fetch()['c'];

$totalPages = max(1, (int)ceil($totalProducts / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.deleted_at IS NULL
    ORDER BY p.name
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Menu - Cafe</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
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
        <h1>Menu</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <!-- ADD PRODUCT -->
        <section class="panel">
            <h2>Add Product</h2>
            <form method="post" enctype="multipart/form-data" class="inline-form">
                <input type="file" name="image" accept="image/png, image/jpeg, image/webp" required>
                <input name="name" placeholder="Product name" required>
                <select name="category_id">
                    <option value="">No category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="price" type="number" step="0.01" placeholder="Price" required style="width:110px;">
                <input name="stock" type="number" placeholder="Stock" value="0" required style="width:90px;">
                <button name="add" type="submit">Add</button>
            </form>
        </section>

        <!-- EDIT PRODUCT -->
        <?php if ($editItem): ?>
        <section class="panel">
            <h2>Edit Product: <?= htmlspecialchars($editItem['name']) ?></h2>
            <form method="post" enctype="multipart/form-data" class="inline-form">
                <input type="hidden" name="product_id" value="<?= $editItem['id'] ?>">
                <input type="hidden" name="return_page" value="<?= $page ?>">
                <input type="file" name="image" accept="image/png, image/jpeg, image/webp">
                <input name="name" value="<?= htmlspecialchars($editItem['name']) ?>" required>
                <select name="category_id">
                    <option value="">No category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $editItem['category_id'] == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input name="price" type="number" step="0.01" value="<?= $editItem['price'] ?>" required style="width:110px;">
                <input name="stock" type="number" value="<?= $editItem['stock'] ?>" required style="width:90px;">
                <button name="edit" type="submit">Save Changes</button>
                <a href="menu.php?page=<?= $page ?>" class="btn-cancel">Cancel</a>
            </form>
        </section>
        <?php endif; ?>

        <!-- PRODUCT LIST -->
        <section class="panel">
            <h2>Products (<?= $totalProducts ?>)</h2>
            <div class="menu-grid">
                <?php foreach ($products as $p): ?>
                    <div class="menu-card">
                        <div class="menu-card-img">
                            <?php if (!empty($p['image'])): ?>
                                <img src="uploads/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                            <?php else: ?>
                                <span class="no-image">No Image</span>
                            <?php endif; ?>
                        </div>
                        <div class="menu-card-body">
                            <div class="menu-card-top">
                                <strong><?= htmlspecialchars($p['name']) ?></strong>
                                <span class="menu-price">₱<?= number_format($p['price'], 2) ?></span>
                            </div>
                            <p class="menu-meta">
                                <?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?> · <?= $p['stock'] ?> in stock
                            </p>
                            <div class="menu-actions">
                                <a href="?edit=<?= $p['id'] ?>&page=<?= $page ?>" class="action-link action-edit">Edit</a>
                                <a href="?delete=<?= $p['id'] ?>&page=<?= $page ?>" class="link-danger" onclick="return confirm('Move this product to archive?')">Delete</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!$products): ?>
                <p class="empty">No products yet</p>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="menu.php?page=<?= $page - 1 ?>">&laquo; Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="menu.php?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="menu.php?page=<?= $page + 1 ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>