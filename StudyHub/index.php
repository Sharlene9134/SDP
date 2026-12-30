<?php
require 'auth.php';
header("Location: " . ($_SESSION['study_role'] === 'staff' ? 'sessions.php' : 'dashboard.php'));
exit;