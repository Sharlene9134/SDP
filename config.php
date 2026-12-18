<?php
session_start();

$pdo = new PDO(
    "mysql:host=localhost;dbname=business_system;charset=utf8mb4",
    "root",       // DB username
    ""            // DB password (empty on XAMPP by default)
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);