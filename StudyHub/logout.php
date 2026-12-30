<?php
session_start();
unset($_SESSION['study_user_id'], $_SESSION['study_name'], $_SESSION['study_role']);
header("Location: login.php");
exit;