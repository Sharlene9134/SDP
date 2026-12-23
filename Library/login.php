<?php
require __DIR__ . '/../config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $user = $stmt->fetch();

    $passwordValid = false;
    $password = $_POST['password'] ?? '';

    if ($user) {
        // Make sure this user is allowed in the Library
        $allowed = ($user['business'] === 'library' || $user['role'] === 'owner');
        if ($allowed) {
            $storedPassword = (string)$user['password_hash'];
            $hashInfo = password_get_info($storedPassword);

            if ($hashInfo['algo'] !== null && $hashInfo['algo'] !== 0) {
                $passwordValid = password_verify($password, $storedPassword);
            } elseif (hash_equals($storedPassword, $password)) {
                $passwordValid = true;
                $upgrade = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
        }
    }

    if ($passwordValid) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['name']     = $user['name'];
        $_SESSION['role']     = $user['role'];
        $_SESSION['business'] = $user['business'];
        header("Location: " . ($user['role'] === 'staff' ? 'borrow.php' : 'dashboard.php'));
        exit;
    }
    $error = 'Wrong email or password';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Library</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<form method="post" class="login-box">
    <h2>Library Login</h2>
    <?php if ($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
    <input name="email" type="email" placeholder="Email" required>
    <input name="password" type="password" placeholder="Password" required>
    <button type="submit">Login</button>
</form>
</body>
</html>