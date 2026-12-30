<?php
require __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'] ?? '';
$business = $_SESSION['business'] ?? '';

if ($role === 'owner' || $business === 'all') {
    header("Location: Cafe/dashboard.php");
} elseif ($business === 'cafe') {
    header("Location: Cafe/" . ($role === 'cashier' ? 'pos.php' : 'dashboard.php'));
} elseif ($business === 'library') {
    header("Location: Library/" . ($role === 'staff' ? 'borrow.php' : 'dashboard.php'));
} elseif ($business === 'studyhub') {
    header("Location: StudyHub/" . ($role === 'staff' ? 'sessions.php' : 'dashboard.php'));
} else {
    header("Location: login.php");
}
exit;