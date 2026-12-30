<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'table';
    $rate = max(0, (float)($_POST['hourly_rate'] ?? 30));
    $capacity = max(1, (int)($_POST['capacity'] ?? 1));

    if ($name !== '') {
        $pdo->prepare("INSERT INTO study_spaces (name, type, hourly_rate, capacity) VALUES (?, ?, ?, ?)")
            ->execute([$name, $type, $rate, $capacity]);
        $message = 'Space added.';
    } else $message = 'Space name required.';
}

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    // Don't toggle maintenance if currently occupied? Or allow it.
    $pdo->prepare("
        UPDATE study_spaces 
        SET status = IF(status = 'maintenance', 'available', 'maintenance')
        WHERE id = ? AND status != 'occupied'
    ")->execute([$id]);
    header("Location: spaces.php"); exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("UPDATE study_spaces SET deleted_at = NOW() WHERE id = ? AND status != 'occupied'")
        ->execute([(int)$_GET['delete']]);
    header("Location: spaces.php"); exit;
}

$spaces = $pdo->query("SELECT * FROM study_spaces WHERE deleted_at IS NULL ORDER BY type, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Spaces - StudyHub</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>StudyHub</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="spaces.php" class="active">Spaces</a>
            <a href="members.php">Members</a>
            <a href="checkin.php">Check In</a>
            <a href="sessions.php">Sessions & Payments</a>
            <a href="reports.php">Reports</a>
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
        <h1>Study Spaces</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Add Space</h2>
            <form method="post" class="form-grid">
                <div class="form-group">
                    <label>Name</label>
                    <input name="name" placeholder="e.g. Table 1, Study Room A" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="table">Table</option>
                        <option value="room">Closed Room</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Hourly Rate (₱)</label>
                    <input name="hourly_rate" type="number" step="0.01" min="0" value="30" required style="width:110px;">
                </div>
                <div class="form-group">
                    <label>Capacity</label>
                    <input name="capacity" type="number" min="1" value="1" required style="width:90px;">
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
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Rate / Hour</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($spaces as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['name']) ?></td>
                            <td><?= ucfirst($s['type']) ?></td>
                            <td>₱<?= number_format($s['hourly_rate'], 2) ?></td>
                            <td><?= $s['capacity'] ?></td>
                            <td><?= ucfirst($s['status']) ?></td>
                            <td>
                                <?php if ($s['status'] !== 'occupied'): ?>
                                    <a href="?toggle=<?= $s['id'] ?>" class="action-link action-edit">
                                        <?= $s['status'] === 'maintenance' ? 'Set Available' : 'Maintenance' ?>
                                    </a>
                                    <a href="?delete=<?= $s['id'] ?>" class="link-danger" onclick="return confirm('Archive this space?')">Delete</a>
                                <?php else: ?>
                                    <span style="color:#64748b; font-size:12px;">In use</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$spaces): ?><tr><td colspan="6" class="empty">No spaces yet</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>