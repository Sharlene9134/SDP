<?php
require 'auth.php';

if ($_SESSION['role'] === 'staff') {
    header("Location: borrow.php");
} else {
    header("Location: dashboard.php");
}
exit;