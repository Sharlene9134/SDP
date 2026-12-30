<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../auth.php';

$message = '';
$error = '';
$showEditForm = isset($_GET['edit']) || ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info']));

// Load current user details
$stmt = $pdo->prepare("SELECT * FROM study_users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// 1. Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $fileType = $_FILES['profile_image']['type'];

        if (!isset($allowed[$fileType])) {
            $error = 'Only JPG, PNG, or WEBP images are allowed.';
        } elseif ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {
            $error = 'Image must be under 2MB.';
        } else {
            $ext = $allowed[$fileType];
            $filename = 'user_' . $user['id'] . '_' . time() . '.' . $ext;
            $dir = __DIR__ . '/uploads/profiles/';
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $uploadPath = $dir . $filename;

            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadPath)) {
                if (!empty($user['profile_image']) && file_exists($dir . $user['profile_image'])) {
                    unlink($dir . $user['profile_image']);
                }

                $upd = $pdo->prepare("UPDATE study_users SET profile_image = ? WHERE id = ?");
                $upd->execute([$filename, $user['id']]);

                $message = 'Profile picture updated!';
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
            } else {
                $error = 'Could not save uploaded image.';
            }
        }
    } else {
        $error = 'Please choose an image to upload.';
    }
}

// Update name & email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    $newName = trim($_POST['name'] ?? '');
    $newEmail = strtolower(trim($_POST['email'] ?? ''));

    if ($newName === '' || $newEmail === '') {
        $error = 'Name and email are required.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email is already used by another user
        $check = $pdo->prepare("SELECT id FROM study_users WHERE email = ? AND id != ?");
        $check->execute([$newEmail, $_SESSION['user_id']]);

        if ($check->fetch()) {
            $error = 'That email is already taken by another account.';
        } else {
            $pdo->prepare("UPDATE study_users SET name = ?, email = ? WHERE id = ?")
                ->execute([$newName, $newEmail, $_SESSION['user_id']]);

            $_SESSION['name'] = $newName;
            $message = 'Profile information updated!';

            // Reload user details
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
        }
    }
}

// 2. Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (!password_verify($current, $user['password_hash'])) {
        $error = 'Current password is wrong.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
            ->execute([$hash, $_SESSION['user_id']]);
        $message = 'Password updated.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - StudyHub</title>
    <link href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <h2>StudyHub</h2>
        <nav>
            <?php if (can_manage()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="Spaces.php">Spaces</a>
                <a href="members.php">Members</a>
            <?php endif; ?>
            <a href="checkin.php">Check In</a>
            <a href="sessions.php">Sessions & Payments</a>
            <?php if (can_manage()): ?>
                <a href="reports.php">Reports</a>
            <?php endif; ?>
            <a href="profile.php" class="active">Profile</a>
            <a href="../logout.php">Logout</a>
            <?php if ($_SESSION['role'] === 'owner'): ?>
                <a href="../Cafe/dashboard.php" style="border-top:1px solid #374151; margin-top:8px;">Cafe</a>
                <a href="../Library/dashboard.php">Library</a>
                <a href="../StudyHub/dashboard.php">StudyHub</a>
            <?php endif; ?>
        </nav>
    </aside>

    <main class="content">
        <h1>Profile</h1>
        <?php if ($message): ?><p class="success"><?= htmlspecialchars($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

        <section class="panel">
            <h2>My Information</h2>
            <div class="profile-layout">
                <div class="profile-photo">
                    <?php if (!empty($user['profile_image']) && file_exists(__DIR__ . '/uploads/profiles/' . $user['profile_image'])): ?>
                        <img src="uploads/profiles/<?= htmlspecialchars($user['profile_image']) ?>" alt="Profile Picture">
                    <?php else: ?>
                        <div class="profile-photo-placeholder">
                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data" class="photo-form">
                        <input type="file" name="profile_image" accept="image/png, image/jpeg, image/webp" required>
                        <button name="upload_photo" type="submit">Upload Photo</button>
                    </form>
                </div>

                <div class="profile-details">
                    <?php if (!$showEditForm): ?>
                        <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                        <p><strong>Role:</strong> <?= ucfirst(htmlspecialchars($user['role'])) ?></p>
                        <p><strong>Business:</strong> <?= ucfirst(htmlspecialchars($user['business'] ?? 'library')) ?></p>
                        <p><strong>Account Created:</strong> <?= date('M d, Y', strtotime($user['created_at'])) ?></p>

                        <a href="?edit=1" class="action-link action-edit" style="margin-top:8px; display:inline-block; text-align:center;">
                            Edit Information
                        </a>
                    <?php else: ?>
                        <form method="post" class="stack-form">
                            <label>Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

                            <label>Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

                            <div style="display:flex; gap:8px; margin-top:6px;">
                                <button name="update_info" type="submit">Save Info</button>
                                <a href="profile.php" class="btn-cancel">Cancel</a>
                            </div>
                        </form>

                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:14px 0;">
                        <p><strong>Role:</strong> <?= ucfirst(htmlspecialchars($user['role'])) ?></p>
                        <p><strong>Business:</strong> <?= ucfirst(htmlspecialchars($user['business'] ?? 'library')) ?></p>
                        <p><strong>Account Created:</strong> <?= date('M d, Y', strtotime($user['created_at'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2>Change Password</h2>
            <form method="post" class="stack-form">
                <input name="current_password" type="password" placeholder="Current password" required>
                <input name="new_password" type="password" placeholder="New password" required>
                <input name="confirm_password" type="password" placeholder="Confirm new password" required>
                <button name="change_password" type="submit">Update Password</button>
            </form>
        </section>
    </main>
</div>
</body>
</html>