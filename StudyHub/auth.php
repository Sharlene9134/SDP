<?php
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['study_user_id'])) {
    header("Location: login.php");
    exit;
}

function require_role($roles) {
    if (!in_array($_SESSION['study_role'], $roles)) {
        header("Location: dashboard.php");
        exit;
    }
}

function can_manage() {
    return in_array($_SESSION['study_role'], ['owner', 'manager']);
}