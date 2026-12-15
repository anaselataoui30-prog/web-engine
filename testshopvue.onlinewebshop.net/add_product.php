<?php
require_once 'auth.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $discount = $_POST['discount'] ?? 0;
    $description = $_POST['description'];
    $category = $_POST['category'] ?? '';
    $shipping_price = $_POST['shipping_price'] !== '' ? $_POST['shipping_price'] : null;

    // Main image
    $imageName = null;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "uploads/";
        $imageName = time() . '_' . basename($_FILES['image']['name']);
        $targetFile = $targetDir . $imageName;
        $check = getimagesize($_FILES['image']['tmp_name']);
        if ($check !== false) {
            move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
        }
    }

    // Additional images (max 7)
    $additionalImages = [];
    if (!empty($_FILES['additional_images']['name'][0])) {
        $total = count($_FILES['additional_images']['name']);
        $count = 0;
        for ($i = 0; $i < $total; $i++) {
            if ($count >= 7) break;
            if ($_FILES['additional_images']['error'][$i] === 0) {
                $check = getimagesize($_FILES['additional_images']['tmp_name'][$i]);
                if ($check !== false) {
                    $newName = time() . '_' . $i . '_' . basename($_FILES['additional_images']['name'][$i]);
                    $targetFile = "uploads/" . $newName;
                    move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], $targetFile);
                    $additionalImages[] = $newName;
                    $count++;
                }
            }
        }
    }
    $additionalImagesJson = !empty($additionalImages) ? json_encode($additionalImages) : null;

    $stmt = $pdo->prepare("INSERT INTO products (name, price, discount, description, image, category, shipping_price, additional_images) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $price, $discount, $description, $imageName, $category, $shipping_price, $additionalImagesJson]);

    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        h1 { color: #1a1a2e; }
        label { font-weight: 600; display: block; margin: 16px 0 6px; }
        input, textarea, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; }
        .help-text { font-size: 0.8rem; color: #777; margin-top: 4px; }
        button { background: #ff6b35; color: #fff; border: none; padding: 12px 24px; border-radius: 50px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        a.back { display: inline-block; margin-top: 12px; color: #666; }
        @media (max-width: 600px) {
            body { padding: 10px; }
            .container { padding: 16px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>➕ Add New Product</h1>
    <form method="post" enctype="multipart/form-data">
        <label>Name *</label>
        <input type="text" name="name" required>

        <label>Price *</label>
        <input type="number" step="0.01" name="price" required>

        <label>Discount (%)</label>
        <input type="number" min="0" max="99" name="discount" value="0">

        <label>Category</label>
        <input type="text" name="category">

        <label>Description</label>
        <textarea name="description" rows="4"></textarea>

        <label>Shipping Price (leave empty for free shipping)</label>
        <input type="number" step="0.01" name="shipping_price" placeholder="0.00">
        <div class="help-text">If empty, "Free shipping" will be shown.</div>

        <label>Main Product Image</label>
        <input type="file" name="image" accept="image/*">

        <label>Additional Images (max 7)</label>
        <input type="file" name="additional_images[]" accept="image/*" multiple>
        <div class="help-text">You can select up to 7 images at once.</div>

        <button type="submit">Add Product</button>
    </form>
    <a href="admin.php" class="back">← Back to Admin</a>
</div>
</body>
</html>