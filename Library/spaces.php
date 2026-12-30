<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'table';
    $capacity = max(1, (int)($_POST['capacity'] ?? 1));

    if ($name !== '') {
        $pdo->prepare("INSERT INTO spaces (name, type, capacity) VALUES (?, ?, ?)")
            ->execute([$name, $type, $capacity]);
        $message = 'Space added.';
    } else $message = 'Space name required.';
}

if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE spaces SET is_active = NOT is_active WHERE id = ?")->execute([(int)$_GET['toggle']]);
    header("Location: spaces.php"); exit;
}

$spaces = $pdo->query("SELECT * FROM spaces ORDER BY type, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Spaces - Library</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Library</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="books.php">Books</a>
            <a href="members.php">Members</a>
            <a href="borrow.php">Borrow</a>
            <a href="borrowings.php">Borrowings</a>
            <a href="spaces.php" class="active">Spaces</a>
            <a href="reservations.php">Reservations</a>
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
        <h1>Study Spaces (Tables & Rooms)</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Add Space</h2>
            <form method="post" class="form-grid">
                <div class="form-group">
                    <label>Space Name</label>
                    <input name="name" placeholder="e.g. Table 1, Study Room A" required>
                </div>
                <div class="form-group">
                    <label>Space Type</label>
                    <select name="type">
                        <option value="table">Table</option>
                        <option value="room">Closed Room</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Capacity</label>
                    <input name="capacity" type="number" min="1" value="4" required style="width:90px;">
                </div>
                <div class="form-group">
                    <button name="add" type="submit">Add Space</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <h2>Spaces List</h2>
            <table>
                <thead>
                    <tr><th>Name</th><th>Type</th><th>Capacity</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($spaces as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['name']) ?></td>
                            <td><?= ucfirst($s['type']) ?></td>
                            <td><?= $s['capacity'] ?></td>
                            <td><?= $s['is_active'] ? 'Active' : 'Inactive' ?></td>
                            <td>
                                <a href="?toggle=<?= $s['id'] ?>" class="action-link action-edit">
                                    <?= $s['is_active'] ? 'Deactivate' : 'Activate' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$spaces): ?><tr><td colspan="5" class="empty">No spaces yet</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>