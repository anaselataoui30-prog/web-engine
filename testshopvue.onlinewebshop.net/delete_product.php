<?php
require_once 'config.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: admin.php');
    exit;
}

// Get image name to delete file
$stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
$stmt->execute([$id]);
$image = $stmt->fetchColumn();

if ($image && file_exists("uploads/" . $image)) {
    unlink("uploads/" . $image);
}

$stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
$stmt->execute([$id]);

header('Location: admin.php');
exit;