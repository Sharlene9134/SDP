<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$type = $_GET['type'] ?? 'books';

// Restore action
if (isset($_GET['restore'])) {
    $id = (int)$_GET['restore'];
    if ($type === 'books') {
        $pdo->prepare("UPDATE books SET deleted_at = NULL WHERE id = ?")->execute([$id]);
    } elseif ($type === 'members') {
        $pdo->prepare("UPDATE members SET deleted_at = NULL WHERE id = ?")->execute([$id]);
    }
    header("Location: archive.php?type=$type");
    exit;
}

$items = [];
if ($type === 'books') {
    $items = $pdo->query("
        SELECT id, title AS title, CONCAT('By ', author, ' · ', available_copies, '/', total_copies, ' copies') AS detail, deleted_at
        FROM books
        WHERE deleted_at IS NOT NULL
        ORDER BY deleted_at DESC
    ")->fetchAll();
} elseif ($type === 'members') {
    $items = $pdo->query("
        SELECT id, name AS title, CONCAT(member_code, ' · ', COALESCE(email, 'No email')) AS detail, deleted_at
        FROM members
        WHERE deleted_at IS NOT NULL
        ORDER BY deleted_at DESC
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archive - Library</title>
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
            <a href="spaces.php">Spaces</a>
            <a href="reservations.php">Reservations</a>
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
            <a href="?type=books" class="<?= $type === 'books' ? 'active' : '' ?>">Deleted Books</a>
            <a href="?type=members" class="<?= $type === 'members' ? 'active' : '' ?>">Deleted Members</a>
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