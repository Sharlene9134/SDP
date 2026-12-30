<?php
require __DIR__ . '/../config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM study_users WHERE email = ? AND is_active = 1");
    $stmt->execute([strtolower(trim($_POST['email'] ?? ''))]);
    $user = $stmt->fetch();

    $passwordValid = false;
    $password = $_POST['password'] ?? '';

    if ($user) {
        $stored = (string)$user['password_hash'];
        $info = password_get_info($stored);
        if ($info['algo'] !== null && $info['algo'] !== 0) {
            $passwordValid = password_verify($password, $stored);
        } elseif (hash_equals($stored, $password)) {
            $passwordValid = true;
            $pdo->prepare("UPDATE study_users SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
    }

    if ($passwordValid) {
        $_SESSION['study_user_id'] = $user['id'];
        $_SESSION['study_name']    = $user['name'];
        $_SESSION['study_role']    = $user['role'];
        header("Location: " . ($user['role'] === 'staff' ? 'sessions.php' : 'dashboard.php'));
        exit;
    }
    $error = 'Wrong email or password';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - StudyHub</title>
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<form method="post" class="login-box">
    <h2>StudyHub Login</h2>
    <?php if ($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
    <input name="email" type="email" placeholder="Email" required>
    <input name="password" type="password" placeholder="Password" required>
    <button type="submit">Login</button>
</form>
</body>
</html>