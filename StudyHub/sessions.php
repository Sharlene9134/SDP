<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$message = '';

// Handle Check Out + Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $session_id = (int)$_POST['session_id'];
    $method = $_POST['payment_method'] ?? 'cash';

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            SELECT ss.*, sp.hourly_rate, sp.name AS space_name
            FROM study_sessions ss
            JOIN study_spaces sp ON sp.id = ss.space_id
            WHERE ss.id = ? AND ss.status = 'active'
            FOR UPDATE
        ");
        $stmt->execute([$session_id]);
        $session = $stmt->fetch();

        if (!$session) throw new Exception("Active session not found.");

        $checkInTs = strtotime($session['check_in']);
        $nowTs = time();
        $minutes = max(1, (int)round(($nowTs - $checkInTs) / 60));

        // Round up to nearest hour (1 min = 1 hr, 61 min = 2 hrs)
        $hours = (int)ceil($minutes / 60);
        $total = $hours * (float)$session['hourly_rate'];

        $pdo->prepare("
            UPDATE study_sessions 
            SET check_out = NOW(), hours_billed = ?, total_amount = ?, status = 'completed'
            WHERE id = ?
        ")->execute([$hours, $total, $session_id]);

        $pdo->prepare("
            INSERT INTO study_payments (session_id, cashier_id, amount, payment_method)
            VALUES (?, ?, ?, ?)
        ")->execute([$session_id, $_SESSION['user_id'], $total, $method]);

        $pdo->prepare("UPDATE study_spaces SET status = 'available' WHERE id = ?")
            ->execute([$session['space_id']]);

        $pdo->commit();
        $message = "Checked out! Billed ₱" . number_format($total, 2) . " ({$hours} hr" . ($hours > 1 ? 's' : '') . ").";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
    }
}

$activeSessions = $pdo->query("
    SELECT ss.*, sp.name AS space_name, sp.type, sp.hourly_rate, sm.name AS member, sm.member_code
    FROM study_sessions ss
    JOIN study_spaces sp ON sp.id = ss.space_id
    JOIN study_members sm ON sm.id = ss.member_id
    WHERE ss.status = 'active'
    ORDER BY ss.check_in ASC
")->fetchAll();

$completedSessions = $pdo->query("
    SELECT ss.*, sp.name AS space_name, sp.type, sm.name AS member, sm.member_code,
           pay.payment_method, pay.paid_at
    FROM study_sessions ss
    JOIN study_spaces sp ON sp.id = ss.space_id
    JOIN study_members sm ON sm.id = ss.member_id
    LEFT JOIN study_payments pay ON pay.session_id = ss.id
    WHERE ss.status = 'completed'
    ORDER BY ss.check_out DESC
    LIMIT 20
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sessions & Payments - StudyHub</title>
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
            <a href="checkin.php">Check In</a>
            <a href="sessions.php" class="active">Sessions & Payments</a>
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
        <h1>Sessions & Payments</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="panel">
            <h2>Active Sessions</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Space</th>
                        <th>Member</th>
                        <th>Check-in</th>
                        <th>Rate</th>
                        <th>Check Out & Pay</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeSessions as $s): ?>
                        <tr>
                            <td>#<?= $s['id'] ?></td>
                            <td><?= htmlspecialchars($s['space_name']) ?> (<?= ucfirst($s['type']) ?>)</td>
                            <td><?= htmlspecialchars($s['member_code'] . ' - ' . $s['member']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($s['check_in'])) ?></td>
                            <td>₱<?= number_format($s['hourly_rate'], 2) ?>/hr</td>
                            <td>
                                <form method="post" class="inline-form" onsubmit="return confirm('Check out and record payment?');">
                                    <input type="hidden" name="session_id" value="<?= $s['id'] ?>">
                                    <select name="payment_method">
                                        <option value="cash">Cash</option>
                                        <option value="ewallet">E-wallet</option>
                                        <option value="card">Card</option>
                                    </select>
                                    <button name="checkout" type="submit">Check Out</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$activeSessions): ?>
                        <tr><td colspan="6" class="empty">No active sessions</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="panel">
            <h2>Recent Completed Sessions</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Space</th>
                        <th>Member</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Hours</th>
                        <th>Total</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($completedSessions as $c): ?>
                        <tr>
                            <td>#<?= $c['id'] ?></td>
                            <td><?= htmlspecialchars($c['space_name']) ?> (<?= ucfirst($c['type']) ?>)</td>
                            <td><?= htmlspecialchars($c['member_code'] . ' - ' . $c['member']) ?></td>
                            <td><?= date('M d, h:i A', strtotime($c['check_in'])) ?></td>
                            <td><?= date('M d, h:i A', strtotime($c['check_out'])) ?></td>
                            <td><?= $c['hours_billed'] ?></td>
                            <td>₱<?= number_format($c['total_amount'], 2) ?></td>
                            <td><?= ucfirst($c['payment_method'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$completedSessions): ?>
                        <tr><td colspan="8" class="empty">No completed sessions yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>