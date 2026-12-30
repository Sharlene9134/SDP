<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$message = '';

if (isset($_GET['return'])) {
    $id = (int)$_GET['return'];
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM borrowings WHERE id = ? AND status = 'borrowed'");
        $stmt->execute([$id]);
        $loan = $stmt->fetch();

        if (!$loan) throw new Exception("Borrow record not found or already returned.");

        $pdo->prepare("UPDATE borrowings SET returned_at = NOW(), status = 'returned' WHERE id = ?")
            ->execute([$id]);

        $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?")
            ->execute([$loan['book_id']]);

        $pdo->commit();
        header("Location: borrowings.php"); exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
    }
}

$borrowings = $pdo->query("
    SELECT br.*, m.name AS member, m.member_code, bk.title, u.name AS staff
    FROM borrowings br
    JOIN members m ON m.id = br.member_id
    JOIN books bk ON bk.id = br.book_id
    JOIN users u ON u.id = br.staff_id
    ORDER BY br.borrowed_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Borrowings - Library</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Library</h2>
        <nav>
            <?php if (can_manage()): ?><a href="dashboard.php">Dashboard</a><?php endif; ?>
            <?php if (can_manage()): ?><a href="books.php">Books</a><?php endif; ?>
            <?php if (can_manage()): ?><a href="members.php">Members</a><?php endif; ?>
            <a href="borrow.php">Borrow</a>
            <a href="borrowings.php" class="active">Borrowings</a>
            <?php if (can_manage()): ?><a href="spaces.php">Spaces</a><a href="reservations.php">Reservations</a><?php endif; ?>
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
        <h1>Borrowings</h1>
        <?php if ($message): ?><p class="error"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Book</th>
                        <th>Borrowed</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($borrowings as $b): ?>
                    <?php
                    $isOverdue = ($b['status'] === 'borrowed' && strtotime($b['due_date']) < strtotime(date('Y-m-d')));
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($b['member_code'] . ' - ' . $b['member']) ?></td>
                            <td><?= htmlspecialchars($b['title']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($b['borrowed_at'])) ?></td>
                            <td><?= date('M d, Y', strtotime($b['due_date'])) ?></td>
                           <td>
                                <?= ucfirst($b['status']) ?>
                                <?php if ($isOverdue): ?>
                                    <span style="color:#dc2626; font-size:12px; font-weight:bold;">(Overdue)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($b['status'] === 'borrowed'): ?>
                                    <a href="?return=<?= $b['id'] ?>" class="link-restore" onclick="return confirm('Mark as returned?')">Return</a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$borrowings): ?><tr><td colspan="6" class="empty">No borrowings yet</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>