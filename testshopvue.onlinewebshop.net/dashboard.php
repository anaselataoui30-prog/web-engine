<?php
require_once 'config.php';                         // defines SECURE_ACCESS
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

require_once 'auth.php';                           // admin-only access

// Quick stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$totalDownloads = $pdo->query("SELECT SUM(downloads_used) FROM users")->fetchColumn() ?: 0;
$keysNearLimit = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND (downloads_limit - downloads_used) <= 5")->fetchColumn();

// Recent users
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ThemeForge – Owner Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; color: #1e293b; padding: 30px; }
        .container { max-width: 1000px; margin: auto; }
        h1 { font-size: 1.8rem; margin-bottom: 8px; }
        .subtitle { color: #64748b; margin-bottom: 30px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 30px; }
        .stat-card {
            background: #fff; border-radius: 16px; padding: 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .stat-card .number { font-size: 2rem; font-weight: 800; }
        .stat-card .label { color: #64748b; font-size: 0.9rem; }
        .actions { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 30px; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 20px; border-radius: 50px; text-decoration: none;
            font-weight: 600; font-size: 0.9rem; transition: all 0.2s;
        }
        .btn-primary { background: #7c3aed; color: #fff; }
        .btn-primary:hover { background: #6d28d9; }
        .btn-secondary { background: #1e293b; color: #fff; }
        .btn-secondary:hover { background: #0f172a; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f9f9fc; font-weight: 600; }
        .badge { padding: 3px 8px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #ffe0e0; color: #b91c1c; }
        .badge-warning { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
<div class="container">
    <h1>👑 Owner Dashboard</h1>
    <p class="subtitle">Manage your ThemeForge business</p>

    <div class="stats">
        <div class="stat-card">
            <div class="number"><?php echo $totalUsers; ?></div>
            <div class="label">Total clients</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $activeUsers; ?></div>
            <div class="label">Active keys</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $totalDownloads; ?></div>
            <div class="label">Total downloads</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $keysNearLimit; ?></div>
            <div class="label">Near limit (≤5 left)</div>
        </div>
    </div>

    <div class="actions">
        <a href="generate_keys.php" class="btn btn-primary"><i class="fa-solid fa-key"></i> Generate Keys</a>
        <a href="manage_users.php" class="btn btn-secondary"><i class="fa-solid fa-users"></i> Manage Clients</a>
        <a href="settings.php" class="btn btn-secondary"><i class="fa-solid fa-paint-brush"></i> Builder Demo</a>
    </div>

    <h2 style="margin-bottom:16px;">🕒 Recent Clients</h2>
    <table>
        <tr>
            <th>Access Code</th>
            <th>Downloads</th>
            <th>Limit</th>
            <th>Status</th>
            <th>Created</th>
        </tr>
        <?php foreach ($recentUsers as $u): ?>
        <tr>
            <td><code><?php echo htmlspecialchars($u['access_code']); ?></code></td>
            <td><?php echo $u['downloads_used']; ?></td>
            <td><?php echo $u['downloads_limit']; ?></td>
            <td>
                <?php if (!$u['is_active']): ?>
                    <span class="badge badge-inactive">Inactive</span>
                <?php elseif (($u['downloads_limit'] - $u['downloads_used']) <= 5): ?>
                    <span class="badge badge-warning">Near limit</span>
                <?php else: ?>
                    <span class="badge badge-active">Active</span>
                <?php endif; ?>
            </td>
            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>