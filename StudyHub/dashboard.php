<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
// Counts
$availableTables = (int)$pdo->query("SELECT COUNT(*) FROM study_spaces WHERE type='table' AND status='available' AND deleted_at IS NULL")->fetchColumn();
$occupiedTables  = (int)$pdo->query("SELECT COUNT(*) FROM study_spaces WHERE type='table' AND status='occupied' AND deleted_at IS NULL")->fetchColumn();
$availableRooms  = (int)$pdo->query("SELECT COUNT(*) FROM study_spaces WHERE type='room' AND status='available' AND deleted_at IS NULL")->fetchColumn();
$occupiedRooms   = (int)$pdo->query("SELECT COUNT(*) FROM study_spaces WHERE type='room' AND status='occupied' AND deleted_at IS NULL")->fetchColumn();

$activeSessions = (int)$pdo->query("SELECT COUNT(*) FROM study_sessions WHERE status='active'")->fetchColumn();

// Today's revenue from payments
$todayRevenue = (float)$pdo->query("
    SELECT COALESCE(SUM(amount), 0) FROM study_payments
    WHERE DATE(paid_at) = CURDATE()
")->fetchColumn();

// Active sessions list
$sessions = $pdo->query("
    SELECT ss.id, sp.name AS space_name, sp.type, sm.name AS member, ss.check_in
    FROM study_sessions ss
    JOIN study_spaces sp ON sp.id = ss.space_id
    JOIN study_members sm ON sm.id = ss.member_id
    WHERE ss.status = 'active'
    ORDER BY ss.check_in ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - StudyHub</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>StudyHub</h2>
        <nav>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="spaces.php">Spaces</a>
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
        <h1>Dashboard</h1>

        <section class="cards">
            <div class="card">
                <p class="card-label">Tables Available</p>
                <p class="card-value"><?= $availableTables ?></p>
                <p class="card-sub"><?= $occupiedTables ?> occupied</p>
            </div>
            <div class="card">
                <p class="card-label">Rooms Available</p>
                <p class="card-value"><?= $availableRooms ?></p>
                <p class="card-sub"><?= $occupiedRooms ?> occupied</p>
            </div>
            <div class="card">
                <p class="card-label">Active Sessions</p>
                <p class="card-value"><?= $activeSessions ?></p>
            </div>
            <div class="card">
                <p class="card-label">Today's Revenue</p>
                <p class="card-value">₱<?= number_format($todayRevenue, 2) ?></p>
            </div>
        </section>

        <section class="panel">
            <h2>Current Active Sessions</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Space</th>
                        <th>Type</th>
                        <th>Member</th>
                        <th>Check-in</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <tr>
                            <td>#<?= $s['id'] ?></td>
                            <td><?= htmlspecialchars($s['space_name']) ?></td>
                            <td><?= ucfirst($s['type']) ?></td>
                            <td><?= htmlspecialchars($s['member']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($s['check_in'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$sessions): ?>
                        <tr><td colspan="5" class="empty">No active sessions</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>