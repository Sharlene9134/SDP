<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$totalBooks = (int)$pdo->query("
    SELECT COALESCE(SUM(available_copies),0) FROM books WHERE deleted_at IS NULL"
)->fetchColumn();

$totalTitles = (int)$pdo->query("
SELECT COUNT(*) FROM books WHERE deleted_at IS NULL"
)->fetchColumn();

$activeLoans = (int)$pdo->query("
    SELECT COUNT(*) FROM borrowings WHERE status='borrowed'
")->fetchColumn();

$totalMembers = (int)$pdo->query("
    SELECT COUNT(*) FROM members WHERE deleted_at IS NULL
")->fetchColumn();

$activeReservations = (int)$pdo->query("
    SELECT COUNT(*) FROM reservations WHERE status='reserved'
")->fetchColumn();

$overdueLoans = (int)$pdo->query("
    SELECT COUNT(*) FROM borrowings
    WHERE status = 'borrowed' AND due_date < CURDATE()
")->fetchColumn();

$recentLoans = $pdo->query("
    SELECT b.id, m.name AS member, bk.title, b.borrowed_at, b.due_date
    FROM borrowings b
    JOIN members m ON m.id = b.member_id
    JOIN books bk ON bk.id = b.book_id
    ORDER BY b.borrowed_at DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Library</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Library</h2>
        <nav>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="books.php">Books</a>
            <a href="members.php">Members</a>
            <a href="borrow.php">Borrow</a>
            <a href="borrowings.php">Borrowings</a>
            <a href="spaces.php">Spaces</a>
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
        <h1>Dashboard</h1>
        <section class="cards">
            <div class="card"><p class="card-label">Books (Copies)</p><p class="card-value"><?= $totalBooks ?></p></div>
            <div class="card"><p class="card-label">Titles</p><p class="card-value"><?= $totalTitles ?></p></div>
            <div class="card"><p class="card-label">Active Loans</p><p class="card-value"><?= $activeLoans ?></p></div>
            <div class="card"><p class="card-label">Members</p><p class="card-value"><?= $totalMembers ?></p></div>
            <div class="card"><p class="card-label">Reservations</p><p class="card-value"><?= $activeReservations ?></p></div>
            <div class="card">
                <p class="card-label">Overdue</p>
                <p class="card-value"><?= $overdueLoans ?></p>
            </div>
        </section>

        <section class="panel">
            <h2>Recent Borrowings</h2>
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Book</th>
                        <th>Borrowed</th>
                        <th>Due</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLoans as $l): ?>
                        <tr>
                            <td><?= htmlspecialchars($l['member']) ?></td>
                            <td><?= htmlspecialchars($l['title']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($l['borrowed_at'])) ?></td>
                            <td><?= date('M d, Y', strtotime($l['due_date'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentLoans): ?>
                        <tr><td colspan="4" class="empty">No borrowings yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>