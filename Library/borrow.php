<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$message = '';
$members = $pdo->query("SELECT id, member_code, name FROM members WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
$books = $pdo->query("SELECT id, title, author, available_copies FROM books WHERE deleted_at IS NULL AND available_copies > 0 ORDER BY title")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = (int)($_POST['member_id'] ?? 0);
    $book_id = (int)($_POST['book_id'] ?? 0);
    $days = min(7, max(1, (int)($_POST['days'] ?? 7))); // max 7 days

    if ($member_id > 0 && $book_id > 0) {
        $pdo->beginTransaction();
        try {
            // Re-check availability
            $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = ? AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$book_id]);
            $book = $stmt->fetch();

            if (!$book || (int)$book['available_copies'] <= 0) {
                throw new Exception("Book is not available.");
            }

            $dueDate = date('Y-m-d', strtotime("+{$days} days"));
            $pdo->prepare("
                INSERT INTO borrowings (member_id, book_id, staff_id, due_date)
                VALUES (?, ?, ?, ?)
            ")->execute([$member_id, $book_id, $_SESSION['user_id'], $dueDate]);

            $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?")
                ->execute([$book_id]);

            $pdo->commit();
            $message = "Book borrowed! Due date: " . date('M d, Y', strtotime($dueDate));
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Please select a member and a book.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Borrow Book - Library</title>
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
            <a href="borrow.php" class="active">Borrow</a>
            <a href="borrowings.php">Borrowings</a>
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
        <h1>Borrow a Book</h1>
        <p class="menu-meta">Maximum borrowing period: <strong>7 days</strong>.</p>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <form method="post" class="stack-form">
                <label>Member</label>
                <select name="member_id" required>
                    <option value="">-- Select Member --</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['member_code'] . ' - ' . $m['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Book</label>
                <select name="book_id" required>
                    <option value="">-- Select Book --</option>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= $b['id'] ?>">
                            <?= htmlspecialchars($b['title']) ?> (<?= $b['available_copies'] ?> available)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Borrow Days (1–7)</label>
                <input type="number" name="days" min="1" max="7" value="7" required>

                <button type="submit">Confirm Borrow</button>
            </form>
        </section>
    </main>
</div>
</body>
</html>