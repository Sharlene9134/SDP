<?php
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

function require_role($roles) {
    if (!in_array($_SESSION['role'], $roles)) {
        header("Location: dashboard.php");
        exit;
    }
}

// Helper to hide sidebar links based on role
function can_manage() {
    return in_array($_SESSION['role'], ['owner', 'manager']);
}