<?php
require_once 'config.php';

// If already logged in, allow access
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    return;
}

// Fetch stored admin password
$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_password'");
$storedPassword = $stmt->fetchColumn();

// No password set → allow access (first-time setup)
if (empty($storedPassword)) {
    return;
}

$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
    if (password_verify($_POST['admin_password'], $storedPassword)) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    } else {
        $loginError = 'Incorrect password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #1a1a2e;
            display: flex; align-items: center; justify-content: center;
            min-height: 100vh; margin: 0;
        }
        .login-box {
            background: #fff; border-radius: 16px; padding: 40px 32px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); max-width: 380px; width: 100%; text-align: center;
        }
        .login-box h1 { font-size: 1.5rem; margin-bottom: 8px; color: #1a1a2e; }
        .login-box p { color: #777; margin-bottom: 24px; font-size: 0.9rem; }
        .login-box input {
            width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px;
            font-size: 1rem; font-family: inherit; outline: none; margin-bottom: 12px;
        }
        .login-box input:focus { border-color: #ff6b35; }
        .login-box button {
            width: 100%; padding: 12px; background: #ff6b35; color: #fff;
            border: none; border-radius: 10px; font-size: 1rem; font-weight: 600; cursor: pointer;
        }
        .login-box button:hover { background: #e55a2b; }
        .error { color: #d32f2f; margin-bottom: 12px; font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="login-box">
    <h1>🔐 Admin Login</h1>
    <p>Enter your password to continue.</p>
    <?php if ($loginError): ?>
        <div class="error"><?php echo htmlspecialchars($loginError); ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="password" name="admin_password" placeholder="Password" required autofocus>
        <button type="submit">Unlock</button>
    </form>
</div>
</body>
</html>
<?php
exit;