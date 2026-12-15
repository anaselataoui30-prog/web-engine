<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

require_once 'auth.php';

if (isset($_POST['generate'])) {
    $count = max(1, min(100, (int)($_POST['count'] ?? 5)));
    $limit = max(1, (int)($_POST['download_limit'] ?? 20));
    $keys = [];
    for ($i = 0; $i < $count; $i++) {
        $key = strtoupper(substr(md5(uniqid()), 0, 14));
        $stmt = $pdo->prepare("INSERT INTO users (access_code, downloads_limit) VALUES (?, ?)");
        $stmt->execute([$key, $limit]);
        $keys[] = $key;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate Keys</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: #fff; padding: 24px; border-radius: 16px; }
        h1 { margin-bottom: 8px; }
        label { font-weight: 600; display: inline-block; margin-right: 8px; }
        input[type="number"] { width: 80px; padding: 6px; margin-left: 6px; border: 1px solid #ddd; border-radius: 8px; }
        .row { margin-bottom: 12px; }
        textarea { width: 100%; height: 200px; font-family: monospace; margin: 16px 0; }
        .btn { padding: 10px 20px; background: #10b981; color: #fff; border: none; border-radius: 50px; cursor: pointer; font-weight: 600; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔑 Generate Access Keys</h1>
    <form method="post">
        <div class="row">
            <label>Number of keys:</label>
            <input type="number" name="count" value="1" min="1" max="100">
        </div>
        <div class="row">
            <label>Downloads per key:</label>
            <input type="number" name="download_limit" value="20" min="1" max="999">
        </div>
        <button type="submit" name="generate" class="btn">Generate</button>
    </form>

    <?php if (!empty($keys)): ?>
        <p>✅ <?php echo count($keys); ?> key(s) generated (<?php echo $limit; ?> downloads each):</p>
        <textarea readonly><?php echo implode("\n", $keys); ?></textarea>
    <?php endif; ?>

    <a href="dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>