<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$message = '';
$editItem = null;

function uploadBookImage($file, &$error) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'Upload failed.'; return null; }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$file['type']])) { $error = 'Only JPG/PNG/WEBP allowed.'; return null; }
    if ($file['size'] > 2 * 1024 * 1024) { $error = 'Max 2MB.'; return null; }

    $dir = __DIR__ . '/uploads/books/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $filename = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$file['type']];
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        $error = 'Could not save image.'; return null;
    }
    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $copies = max(1, (int)($_POST['total_copies'] ?? 1));
    $err = '';
    $img = uploadBookImage($_FILES['image'] ?? null, $err);

    if ($err !== '') $message = $err;
    elseif ($title !== '' && $author !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO books (title, author, isbn, total_copies, available_copies, image)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $author, $isbn ?: null, $copies, $copies, $img]);
        $message = 'Book added.';
    } else $message = 'Title and author are required.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = (int)$_POST['book_id'];
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $copies = max(1, (int)($_POST['total_copies'] ?? 1));
    $err = '';
    $img = uploadBookImage($_FILES['image'] ?? null, $err);

    if ($err !== '') $message = $err;
    elseif ($title !== '' && $author !== '') {
        if ($img) {
            $pdo->prepare("UPDATE books SET title=?, author=?, isbn=?, total_copies=?, available_copies=GREATEST(0, ? - (total_copies - available_copies)), image=? WHERE id=?")
                ->execute([$title, $author, $isbn ?: null, $copies, $copies, $img, $id]);
        } else {
            $pdo->prepare("UPDATE books SET title=?, author=?, isbn=?, total_copies=?, available_copies=GREATEST(0, ? - (total_copies - available_copies)) WHERE id=?")
                ->execute([$title, $author, $isbn ?: null, $copies, $copies, $id]);
        }
        header("Location: books.php"); exit;
    } else $message = 'Title and author are required.';
}

if (isset($_GET['delete'])) {
    $pdo->prepare("UPDATE books SET deleted_at = NOW() WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: books.php"); exit;
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

$books = $pdo->query("SELECT * FROM books WHERE deleted_at IS NULL ORDER BY title ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Books - Library</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>Library</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="books.php" class="active">Books</a>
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
        <h1>Books Catalog</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Add Book</h2>
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <div class="form-group">
                    <label>Title</label>
                    <input name="title" placeholder="Title" required>
                </div>

                <div class="form-group">
                    <label>Author</label>
                    <input name="author" placeholder="Author" required>      
                </div>
                <div class="form-group">
                    <label>Book Code</label>
                    <input name="isbn" placeholder="ISBN (optional)">
                </div>
                <div class="form-group">
                    <label>Total Copies</label>
                    <input name="total_copies" placeholder="Total Copies" type="number" min="1" value="1" required style="width:90px;">
                </div>
                <div class="form-group">
                    <label>Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>
                <div class="form-group">
                    <button name="add" type="submit" style="height: 36px;">Add Book</button>
                </div>
            </form>
        </section>

        <?php if ($editItem): ?>
        <section class="panel">
            <h2>Edit Book: <?= htmlspecialchars($editItem['title']) ?></h2>
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <input type="hidden" name="book_id" value="<?= $editItem['id'] ?>">

                <div class="form-group">
                    <label>Title</label>
                    <input name="title" value="<?= htmlspecialchars($editItem['title']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input name="author" value="<?= htmlspecialchars($editItem['author']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Book Code</label>
                    <input name="isbn" value="<?= htmlspecialchars($editItem['isbn'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Total Copies</label>
                    <input name="total_copies" type="number" min="1" value="<?= $editItem['total_copies'] ?>" required style="width:90px;">
                </div>
                <div class="form-group">
                    <label>Change Cover (optional)</label>
                    <input type="file" name="image" accept="image/*">
                </div>
                <div class="form-group" style="flex-direction: row; gap: 8px; align-items: center;">
                    <button name="edit" type="submit">Save</button>
                    <a href="books.php" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <section class="panel">
            <h2>Books (<?= count($books) ?>)</h2>
            <div class="menu-grid">
                <?php foreach ($books as $b): ?>
                    <div class="menu-card">
                        <div class="menu-card-img">
                            <?php if (!empty($b['image'])): ?>
                                <img src="uploads/books/<?= htmlspecialchars($b['image']) ?>" alt="">
                            <?php else: ?>
                                <span class="no-image">No Cover</span>
                            <?php endif; ?>
                        </div>
                        <div class="menu-card-body">
                            <div class="menu-card-top">
                                <strong><?= htmlspecialchars($b['title']) ?></strong>
                            </div>
                            <p class="menu-meta">By <?= htmlspecialchars($b['author']) ?></p>
                            <p class="menu-meta">
                                Available: <strong><?= $b['available_copies'] ?></strong> / <?= $b['total_copies'] ?>
                            </p>
                            <div class="menu-actions">
                                <a href="?edit=<?= $b['id'] ?>" class="action-link action-edit">Edit</a>
                                <a href="?delete=<?= $b['id'] ?>" class="link-danger" onclick="return confirm('Move to archive?')">Delete</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!$books): ?><p class="empty">No books yet</p><?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>