<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';
$error = '';

// Add staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if ($name && $email && $password && in_array($role, ['manager', 'cashier'])) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $role]);
            $message = 'Staff added.';
        } catch (PDOException $e) {
            $error = 'Email already exists.';
        }
    } else {
        $error = 'Please fill all fields.';
    }
}

// Delete staff (cannot delete owner)
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'owner'")->execute([(int)$_GET['delete']]);
    header("Location: staff.php");
    exit;
}

$staff = $pdo->query("SELECT id, name, email, role, is_active FROM users ORDER BY role, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff - Cafe</title>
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
            <a href="inventory.php">Inventory</a>
            <a href="staff.php" class="active">Staff</a>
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
        <h1>Staff</h1>
        <?php if ($message): ?><p class="success"><?= $message ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Add Staff</h2>
            <form method="post" class="inline-form">
                <input name="name" placeholder="Full name" required>
                <input name="email" type="email" placeholder="Email" required>
                <input name="password" type="password" placeholder="Password" required>
                <select name="role">
                    <option value="cashier">Cashier</option>
                    <option value="manager">Manager</option>
                </select>
                <button name="add_staff" type="submit">Add</button>
            </form>
        </section>

        <section class="panel">
            <h2>Staff List</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['name']) ?></td>
                            <td><?= htmlspecialchars($s['email']) ?></td>
                            <td><?= ucfirst($s['role']) ?></td>
                            <td>
                                <?php if ($s['role'] !== 'owner'): ?>
                                    <a href="?delete=<?= $s['id'] ?>" class="link-danger" onclick="return confirm('Delete this staff?')">Delete</a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>