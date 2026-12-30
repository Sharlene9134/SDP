<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $code = trim($_POST['member_code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($code !== '' && $name !== '') {
        try {
            $pdo->prepare("INSERT INTO members (member_code, name, phone, email) VALUES (?, ?, ?, ?)")
                ->execute([$code, $name, $phone ?: null, $email ?: null]);
            $message = 'Member added.';
        } catch (PDOException $e) {
            $message = 'Member code already exists.';
        }
    } else $message = 'Member code and name are required.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = (int)$_POST['member_id'];
    $code = trim($_POST['member_code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($code !== '' && $name !== '') {
        $pdo->prepare("UPDATE members SET member_code=?, name=?, phone=?, email=? WHERE id=?")
            ->execute([$code, $name, $phone ?: null, $email ?: null, $id]);
        header("Location: members.php"); exit;
    } else $message = 'Member code and name are required.';
}

if (isset($_GET['delete'])) {
    $pdo->prepare("UPDATE members SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: members.php"); exit;
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

$members = $pdo->query("SELECT * FROM members WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Members - Library</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Library</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="books.php">Books</a>
            <a href="members.php" class="active">Members</a>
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
        <h1>Members / Visitors</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Add Member</h2>
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <div class="form-group">
                    <label>Member Code</label>
                    <input name="member_code" placeholder="e.g. MEM-00-0000-01" required>
                </div>
                <div class="form-group">
                    <label>Name</label>
                    <input name="name" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input name="phone" placeholder="Phone">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input name="email" type="email" placeholder="Email">
                </div>
                <div class="form-group">
                    <button name="add" type="submit">Add Member</button>
                </div>
            </form>
        </section>

        <?php if ($editItem): ?>
        <section class="panel">
            <h2>Edit Member: <?= htmlspecialchars($editItem['name']) ?></h2>
            <form method="post" class="form-grid">
                <input type="hidden" name="member_id" value="<?= $editItem['id'] ?>">

                <div class="form-group">
                    <label>Member Code</label>
                    <input name="member_code" value="<?= htmlspecialchars($editItem['member_code']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Name</label>
                    <input name="name" value="<?= htmlspecialchars($editItem['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input name="phone" value="<?= htmlspecialchars($editItem['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input name="email" type="email" value="<?= htmlspecialchars($editItem['email'] ?? '') ?>">
                </div>
                <div class="form-group" style="flex-direction: row; gap: 8px; align-items: center;">
                    <button name="edit" type="submit">Save</button>
                    <a href="members.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <section class="panel">
            <h2>Member List</h2>
            <table>
                <thead>
                    <tr>
                        <th>Member ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= htmlspecialchars($m['member_code']) ?></td>
                            <td><?= htmlspecialchars($m['name']) ?></td>
                            <td><?= htmlspecialchars($m['phone'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($m['email'] ?? '—') ?></td>
                            <td>
                                <a href="?edit=<?= $m['id'] ?>" class="action-link action-edit">Edit</a>
                                <a href="?delete=<?= $m['id'] ?>" class="link-danger" onclick="return confirm('Archive this member?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$members): ?><tr><td colspan="5" class="empty">No members yet</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>