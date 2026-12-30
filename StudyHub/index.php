<?php
require 'auth.php';
header("Location: " . ($_SESSION['role'] === 'staff' ? 'sessions.php' : 'dashboard.php'));
exit;