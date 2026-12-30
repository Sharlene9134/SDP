<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';
require_role(['owner', 'manager']);

$dateFrom = $_GET['from'] ?? date('Y-m-01');
$dateTo = $_GET['to'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) AS total_revenue, COUNT(*) AS payment_count
    FROM study_payments
    WHERE DATE(paid_at) BETWEEN ? AND ?
");
$stmt->execute([$dateFrom, $dateTo]);
$summary = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT sp.name, sp.type, COUNT(ss.id) AS sessions_count,
           COALESCE(SUM(ss.total_amount), 0) AS revenue
    FROM study_sessions ss
    JOIN study_spaces sp ON sp.id = ss.space_id
    WHERE ss.status = 'completed' AND DATE(ss.check_out) BETWEEN ? AND ?
    GROUP BY sp.id
    ORDER BY revenue DESC
");
$stmt->execute([$dateFrom, $dateTo]);
$spaceReport = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT DATE(paid_at) AS day, SUM(amount) AS revenue, COUNT(*) AS payments
    FROM study_payments
    WHERE DATE(paid_at) BETWEEN ? AND ?
    GROUP BY DATE(paid_at)
    ORDER BY day DESC
");
$stmt->execute([$dateFrom, $dateTo]);
$dailyReport = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - StudyHub</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>StudyHub</h2>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="spaces.php">Spaces</a>
            <a href="members.php">Members</a>
            <a href="checkin.php">Check In</a>
            <a href="sessions.php">Sessions & Payments</a>
            <a href="reports.php" class="active">Reports</a>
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
        <h1>Reports</h1>

        <section class="panel">
            <form method="get" class="form-grid">
                <div class="form-group">
                    <label>From</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($dateFrom) ?>" required>
                </div>
                <div class="form-group">
                    <label>To</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($dateTo) ?>" required>
                </div>
                <div class="form-group">
                    <button type="submit">Filter</button>
                </div>
            </form>
        </section>

        <section class="cards">
            <div class="card">
                <p class="card-label">Total Revenue</p>
                <p class="card-value">₱<?= number_format($summary['total_revenue'], 2) ?></p>
            </div>
            <div class="card">
                <p class="card-label">Payments</p>
                <p class="card-value"><?= $summary['payment_count'] ?></p>
            </div>
        </section>

        <section class="panel">
            <h2>Revenue by Space</h2>
            <table>
                <thead>
                    <tr><th>Space</th><th>Type</th><th>Sessions</th><th>Revenue</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($spaceReport as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= ucfirst($row['type']) ?></td>
                            <td><?= $row['sessions_count'] ?></td>
                            <td>₱<?= number_format($row['revenue'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$spaceReport): ?>
                        <tr><td colspan="4" class="empty">No completed sessions in this range</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="panel">
            <h2>Daily Breakdown</h2>
            <table>
                <thead>
                    <tr><th>Date</th><th>Payments</th><th>Revenue</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyReport as $d): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($d['day'])) ?></td>
                            <td><?= $d['payments'] ?></td>
                            <td>₱<?= number_format($d['revenue'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$dailyReport): ?>
                        <tr><td colspan="3" class="empty">No payments in this range</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>