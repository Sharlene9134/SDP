<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$message = '';
$members = $pdo->query("SELECT id, member_code, name FROM members WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
$spaces = $pdo->query("SELECT * FROM spaces WHERE is_active = 1 ORDER BY type, name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $space_id = (int)($_POST['space_id'] ?? 0);
    $member_id = (int)($_POST['member_id'] ?? 0);
    $date = $_POST['reserve_date'] ?? '';
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';

    if ($space_id > 0 && $member_id > 0 && $date && $start && $end) {
        if ($end <= $start) {
            $message = "End time must be after start time.";
        } else {
            // Check overlap
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM reservations
                WHERE space_id = ? AND reserve_date = ? AND status = 'reserved'
                  AND start_time < ? AND end_time > ?
            ");
            $stmt->execute([$space_id, $date, $end, $start]);
            $conflict = (int)$stmt->fetchColumn();

            if ($conflict > 0) {
                $message = "That space is already reserved for the selected time.";
            } else {
                $pdo->prepare("
                    INSERT INTO reservations (space_id, member_id, staff_id, reserve_date, start_time, end_time)
                    VALUES (?, ?, ?, ?, ?, ?)
                ")->execute([$space_id, $member_id, $_SESSION['user_id'], $date, $start, $end]);
                $message = "Reservation confirmed!";
            }
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

if (isset($_GET['cancel'])) {
    $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([(int)$_GET['cancel']]);
    header("Location: reservations.php"); exit;
}

$reservations = $pdo->query("
    SELECT r.*, s.name AS space_name, s.type AS space_type, m.name AS member
    FROM reservations r
    JOIN spaces s ON s.id = r.space_id
    JOIN members m ON m.id = r.member_id
    ORDER BY r.reserve_date DESC, r.start_time ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservations - Library</title>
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
            <a href="borrowings.php">Borrowings</a>
            <?php if (can_manage()): ?><a href="spaces.php">Spaces</a><?php endif; ?>
            <a href="reservations.php" class="active">Reservations</a>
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
        <h1>Table & Study Area Reservations</h1>
        <?php if ($message): ?>
            <p class="<?= str_contains($message, 'confirmed') ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <section class="panel">
            <h2>Reserve a Space</h2>
            <form method="post" class="form-grid">
                <div class="form-group">
                    <label>Member</label>
                    <select name="member_id" required>
                        <option value="">-- Member --</option>
                        <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['member_code'] . ' - ' . $m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Space</label>
                    <select name="space_id" required>
                        <option value="">-- Space --</option>
                        <?php foreach ($spaces as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= htmlspecialchars($s['name']) ?> (<?= ucfirst($s['type']) ?>, cap <?= $s['capacity'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Reservation Date</label>
                    <input type="date" name="reserve_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Start Time</label>
                    <input type="time" name="start_time" required>
                </div>
                <div class="form-group">
                    <label>End Time</label>
                    <input type="time" name="end_time" required>
                </div>
                <div class="form-group">
                    <button type="submit">Reserve</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <h2>Reservation List</h2>
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Space</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['member']) ?></td>
                            <td><?= htmlspecialchars($r['space_name']) ?> (<?= ucfirst($r['space_type']) ?>)</td>
                            <td><?= date('M d, Y', strtotime($r['reserve_date'])) ?></td>
                            <td><?= date('h:i A', strtotime($r['start_time'])) ?> - <?= date('h:i A', strtotime($r['end_time'])) ?></td>
                            <td><?= ucfirst($r['status']) ?></td>
                            <td>
                                <?php if ($r['status'] === 'reserved'): ?>
                                    <a href="?cancel=<?= $r['id'] ?>" class="link-danger" onclick="return confirm('Cancel reservation?')">Cancel</a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$reservations): ?><tr><td colspan="6" class="empty">No reservations yet</td></tr><?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>