<?php
require_once 'config.php';
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $discount = $_POST['discount'] ?? 0;
    $description = $_POST['description'];
    $category = $_POST['category'] ?? '';
    $shipping_price = $_POST['shipping_price'] !== '' ? $_POST['shipping_price'] : null;
    $featured = isset($_POST['featured']) ? 1 : 0;

    // Fetch current data
    $stmt = $pdo->prepare("SELECT image, additional_images FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    $oldImage = $current['image'];
    $oldAdditional = $current['additional_images'] ? json_decode($current['additional_images'], true) : [];

    // Main image
    $imageName = $oldImage;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "uploads/";
        $newName = time() . '_' . basename($_FILES['image']['name']);
        $targetFile = $targetDir . $newName;
        $check = getimagesize($_FILES['image']['tmp_name']);
        if ($check !== false) {
            move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
            if ($oldImage && file_exists($targetDir . $oldImage)) {
                unlink($targetDir . $oldImage);
            }
            $imageName = $newName;
        }
    }

    // Additional images
    $additionalImages = $oldAdditional;
    if (!empty($_FILES['additional_images']['name'][0])) {
        $total = count($_FILES['additional_images']['name']);
        for ($i = 0; $i < $total; $i++) {
            if (count($additionalImages) >= 7) break;
            if ($_FILES['additional_images']['error'][$i] === 0) {
                $check = getimagesize($_FILES['additional_images']['tmp_name'][$i]);
                if ($check !== false) {
                    $newName = time() . '_' . $i . '_' . basename($_FILES['additional_images']['name'][$i]);
                    $targetFile = "uploads/" . $newName;
                    move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], $targetFile);
                    $additionalImages[] = $newName;
                }
            }
        }
    }

    $additionalImagesJson = !empty($additionalImages) ? json_encode($additionalImages) : null;

    $stmt = $pdo->prepare("UPDATE products SET name=?, price=?, discount=?, description=?, image=?, category=?, shipping_price=?, additional_images=?, featured=? WHERE id=?");
    $stmt->execute([$name, $price, $discount, $description, $imageName, $category, $shipping_price, $additionalImagesJson, $featured, $id]);

    header('Location: admin.php');
    exit;
}

// Handle deletion of a single additional image
if (isset($_GET['action']) && $_GET['action'] === 'delete_image') {
    $id = $_GET['id'];
    $imageToDelete = $_GET['image'];

    $stmt = $pdo->prepare("SELECT additional_images FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    $images = $current['additional_images'] ? json_decode($current['additional_images'], true) : [];

    if (($key = array_search($imageToDelete, $images)) !== false) {
        unset($images[$key]);
        $targetFile = "uploads/" . $imageToDelete;
        if (file_exists($targetFile)) unlink($targetFile);
    }

    $imagesJson = !empty($images) ? json_encode(array_values($images)) : null;
    $stmt = $pdo->prepare("UPDATE products SET additional_images=? WHERE id=?");
    $stmt->execute([$imagesJson, $id]);

    header("Location: edit_product.php?id=$id");
    exit;
}