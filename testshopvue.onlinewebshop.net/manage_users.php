<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

require_once 'auth.php';

// Handle actions
if (isset($_POST['add_key'])) {
    $key = strtoupper(substr(md5(uniqid()), 0, 14));
    $stmt = $pdo->prepare("INSERT INTO users (access_code) VALUES (?)");
    $stmt->execute([$key]);
    $message = "✅ Key generated: $key";
}

if (isset($_POST['reset']) && isset($_POST['user_id'])) {
    $stmt = $pdo->prepare("UPDATE users SET downloads_used = 0 WHERE id = ?");
    $stmt->execute([(int)$_POST['user_id']]);
    $message = "✅ Counter reset.";
}

if (isset($_POST['toggle']) && isset($_POST['user_id'])) {
    $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([(int)$_POST['user_id']]);
    $message = "✅ Status toggled.";
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Clients</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; padding: 20px; }
        .container { max-width: 900px; margin: auto; background: #fff; padding: 24px; border-radius: 16px; }
        h1 { margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border-bottom: 1px solid #eee; text-align: left; }
        .btn { padding: 6px 14px; border-radius: 20px; border: none; cursor: pointer; font-weight: 600; }
        .btn-add { background: #10b981; color: #fff; }
        .btn-reset { background: #f59e0b; color: #fff; }
        .btn-toggle { background: #ef4444; color: #fff; }
        .message { background: #d4edda; padding: 10px; border-radius: 8px; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="container">
    <h1>👥 Manage Clients</h1>
    <a href="dashboard.php">← Back to Dashboard</a>

    <?php if (isset($message)): ?>
        <div class="message"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="post" style="margin:16px 0;">
        <button type="submit" name="add_key" class="btn btn-add">+ Generate New Key</button>
    </form>

    <table>
        <tr>
            <th>Access Code</th>
            <th>Downloads</th>
            <th>Limit</th>
            <th>Active</th>
            <th>Created</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><code><?php echo htmlspecialchars($u['access_code']); ?></code></td>
            <td><?php echo $u['downloads_used']; ?></td>
            <td><?php echo $u['downloads_limit']; ?></td>
            <td><?php echo $u['is_active'] ? '✅' : '❌'; ?></td>
            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
            <td>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <button type="submit" name="reset" class="btn btn-reset">Reset</button>
                    <button type="submit" name="toggle" class="btn btn-toggle"><?php echo $u['is_active'] ? 'Deactivate' : 'Activate'; ?></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>