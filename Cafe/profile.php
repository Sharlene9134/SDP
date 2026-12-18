<?php
require __DIR__ . '/../config.php';
require 'auth.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!password_verify($current, $user['password_hash'])) {
        $error = 'Current password is wrong.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
        $message = 'Password updated.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - Cafe</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Cafe</h2>
        <nav>
            <?php if (can_manage()): ?><a href="dashboard.php">Dashboard</a><a href="menu.php">Menu</a><?php endif; ?>
            <a href="pos.php">Point of Sale</a>
            <a href="orders.php">Orders</a>
            <?php if (can_manage()): ?><a href="inventory.php">Inventory</a><a href="staff.php">Staff</a><?php endif; ?>
            <a href="profile.php" class="active">Profile</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>
    <main class="content">
        <h1>Profile</h1>
        <section class="panel">
            <p><strong>Name:</strong> <?= htmlspecialchars($_SESSION['name']) ?></p>
            <p><strong>Role:</strong> <?= ucfirst($_SESSION['role']) ?></p>

            <h2 style="margin-top:20px;">Change Password</h2>
            <?php if ($message): ?><p class="success"><?= $message ?></p><?php endif; ?>
            <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <form method="post" class="stack-form">
                <input name="current_password" type="password" placeholder="Current password" required>
                <input name="new_password" type="password" placeholder="New password" required>
                <input name="confirm_password" type="password" placeholder="Confirm new password" required>
                <button type="submit">Update Password</button>
            </form>
        </section>
    </main>
</div>
</body>
</html>