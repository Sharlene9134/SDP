<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Determine current business from the folder name
$currentFolder = basename(dirname($_SERVER['SCRIPT_FILENAME'])); // Cafe, Library, StudyHub
$currentBusiness = strtolower($currentFolder); // cafe, library, studyhub

// Owners can access everything
if (($_SESSION['role'] ?? '') !== 'owner' && ($_SESSION['business'] ?? '') !== $currentBusiness) {
    header("Location: ../login.php");
    exit;
}

function require_role($roles) {
    if (!in_array($_SESSION['role'], $roles)) {
        // Redirect to that business's dashboard
        $folder = basename(dirname($_SERVER['SCRIPT_FILENAME']));
        header("Location: " . ($folder === 'StudyHub' && $_SESSION['role'] === 'staff' ? 'sessions.php' : 'dashboard.php'));
        exit;
    }
}

function can_manage() {
    return in_array($_SESSION['role'], ['owner', 'manager']);
}