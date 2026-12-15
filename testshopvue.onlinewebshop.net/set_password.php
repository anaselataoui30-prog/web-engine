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
        // Hash the password securely
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('admin_password', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$hashed]);
        $message = '✅ Password saved successfully. You can now log in.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Admin Password</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #1a1a2e;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        .box {
            background: #fff;
            border-radius: 16px;
            padding: 40px 32px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 400px;
            width: 100%;
            text-align: center;
        }
        .box h1 { font-size: 1.5rem; margin-bottom: 8px; color: #1a1a2e; }
        .box p { color: #777; margin-bottom: 24px; font-size: 0.9rem; }
        .box input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            outline: none;
            margin-bottom: 12px;
            transition: border-color 0.2s;
        }
        .box input:focus { border-color: #ff6b35; }
        .box button {
            width: 100%;
            margin-top: 8px;
            padding: 12px;
            background: #ff6b35;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            font-family: inherit;
        }
        .box button:hover { background: #e55a2b; }
        .message { margin-bottom: 16px; font-size: 0.9rem; color: #1a1a2e; }
    </style>
</head>
<body>
<div class="box">
    <h1>🔑 Set Admin Password</h1>
    <p>Choose a strong password to protect your admin panel.</p>
    <?php if ($message): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="password" name="new_password" placeholder="New password" required>
        <input type="password" name="confirm_password" placeholder="Confirm password" required>
        <button type="submit">Save Password</button>
    </form>
</div>
</body>
</html>