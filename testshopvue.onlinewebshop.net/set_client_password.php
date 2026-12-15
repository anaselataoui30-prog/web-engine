<?php
require_once 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = trim($_POST['new_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($newPassword === '') {
        $message = 'Password cannot be empty.';
    } elseif ($newPassword !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } else {
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('client_password', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$hashed]);
        $message = '✅ Client password saved! Delete this file now.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Client Password</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #1a1a2e; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: #fff; border-radius: 16px; padding: 40px 32px; max-width: 400px; width: 100%; text-align: center; }
        .box input { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; margin-bottom: 12px; }
        .box button { width: 100%; padding: 12px; background: #ff6b35; color: #fff; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; }
        .message { margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="box">
    <h1>🔑 Set Client Password</h1>
    <?php if ($message): ?><div class="message"><?php echo $message; ?></div><?php endif; ?>
    <form method="post">
        <input type="password" name="new_password" placeholder="New password" required>
        <input type="password" name="confirm_password" placeholder="Confirm password" required>
        <button type="submit">Save Password</button>
    </form>
</div>
</body>
</html>