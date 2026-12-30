<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$message = '';

$members = $pdo->query("
    SELECT id, member_code, name 
    FROM study_members 
    WHERE deleted_at IS NULL 
    ORDER BY name
")->fetchAll();

$spaces = $pdo->query("
    SELECT id, name, type, hourly_rate, capacity 
    FROM study_spaces 
    WHERE deleted_at IS NULL AND status = 'available' 
    ORDER BY type, name
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = (int)($_POST['member_id'] ?? 0);
    $space_id = (int)($_POST['space_id'] ?? 0);

    if ($member_id > 0 && $space_id > 0) {
        $pdo->beginTransaction();
        try {
            // Re-check space is still available
            $stmt = $pdo->prepare("SELECT status FROM study_spaces WHERE id = ? AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$space_id]);
            $space = $stmt->fetch();

            if (!$space || $space['status'] !== 'available') {
                throw new Exception("Selected space is no longer available.");
            }

            $pdo->prepare("
                INSERT INTO study_sessions (space_id, member_id, staff_id, status)
                VALUES (?, ?, ?, 'active')
            ")->execute([$space_id, $member_id, $_SESSION['user_id']]);

            $pdo->prepare("UPDATE study_spaces SET status = 'occupied' WHERE id = ?")
                ->execute([$space_id]);

            $pdo->commit();
            header("Location: sessions.php"); exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "Please select a member and a space.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Check In - StudyHub</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>StudyHub</h2>
        <nav>
            <?php if (can_manage()): ?><a href="dashboard.php">Dashboard</a><?php endif; ?>
            <?php if (can_manage()): ?><a href="spaces.php">Spaces</a><?php endif; ?>
            <?php if (can_manage()): ?><a href="members.php">Members</a><?php endif; ?>
            <a href="checkin.php" class="active">Check In</a>
            <a href="sessions.php">Sessions & Payments</a>
            <?php if (can_manage()): ?><a href="reports.php">Reports</a><?php endif; ?>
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
        <h1>Check In</h1>
        <?php if ($message): ?><p class="error"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Start Study Session</h2>
            <form method="post" class="form-grid">
                <div class="form-group">
                    <label>Member</label>
                    <select name="member_id" required>
                        <option value="">-- Select Member --</option>
                        <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>">
                                <?= htmlspecialchars($m['member_code'] . ' - ' . $m['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Available Space</label>
                    <select name="space_id" required>
                        <option value="">-- Select Space --</option>
                        <?php foreach ($spaces as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= htmlspecialchars($s['name']) ?> (<?= ucfirst($s['type']) ?>, ₱<?= number_format($s['hourly_rate'], 2) ?>/hr)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit">Check In</button>
                </div>
            </form>
            <?php if (!$members): ?><p class="empty">No registered members yet. Add a member first.</p><?php endif; ?>
            <?php if (!$spaces): ?><p class="empty">No available tables/rooms right now.</p><?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>