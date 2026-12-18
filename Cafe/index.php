<?php
require __DIR__ . '/../config.php';
header("Location: " . (isset($_SESSION['user_id']) ? "dashboard.php" : "login.php"));
exit;