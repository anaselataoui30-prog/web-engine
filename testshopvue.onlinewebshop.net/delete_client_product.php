<?php
require_once 'config.php';
require_once 'auth.php';

$id = $_GET['id'] ?? null;
if ($id) {
    $stmt = $pdo->prepare("SELECT image, additional_images FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if ($product) {
        // Delete main image
        if ($product['image'] && file_exists("uploads/" . $product['image'])) {
            unlink("uploads/" . $product['image']);
        }
        // Delete additional images
        if ($product['additional_images']) {
            $images = json_decode($product['additional_images'], true);
            foreach ($images as $img) {
                if (file_exists("uploads/" . $img)) {
                    unlink("uploads/" . $img);
                }
            }
        }
    }
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
}
header('Location: admin.php');
exit;