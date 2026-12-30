<?php
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Allow StudyHub users or Owner
if (($_SESSION['business'] ?? '') !== 'studyhub' && ($_SESSION['role'] ?? '') !== 'owner') {
    header("Location: ../login.php");
    exit;
}

function require_role($roles) {
    if (!in_array($_SESSION['role'], $roles)) {
        header("Location: dashboard.php");
        exit;
    }
}

function can_manage() {
    return in_array($_SESSION['role'], ['owner', 'manager']);
}