<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

// Simple rate limiter for client codes
function clientRateLimit($identifier, $maxAttempts = 5, $lockoutSeconds = 900) {
    $dir = sys_get_temp_dir() . '/client_rate_limit/';
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $file = $dir . md5($identifier) . '.json';
    $now = time();
    $data = ['attempts' => 0, 'first_attempt' => $now];
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if ($now - $data['first_attempt'] > $lockoutSeconds) {
            $data = ['attempts' => 0, 'first_attempt' => $now];
        }
    }
    $data['attempts']++;
    file_put_contents($file, json_encode($data));
    return $data['attempts'] <= $maxAttempts;
}

// Check for valid client session
if (!isset($_SESSION['client_access'])) {
    header('Location: index.php');
    exit;
}

$code = $_SESSION['client_access'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE access_code = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$code]);
$user = $stmt->fetch();

if (!$user) {
    unset($_SESSION['client_access']);
    header('Location: index.php?error=invalid');
    exit;
}

// Update session with latest counts
$_SESSION['client_downloads'] = $user['downloads_used'];
$_SESSION['client_limit'] = $user['downloads_limit'];