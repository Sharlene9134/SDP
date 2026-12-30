<?php
session_start();
unset($_SESSION['user_id'], $_SESSION['name'], $_SESSION['role']);
header("Location: ../login.php");
exit;