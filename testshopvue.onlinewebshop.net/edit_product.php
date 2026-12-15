<?php
require_once 'auth.php';
require_once 'config.php';

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: admin.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) die("Product not found.");

$additionalImages = $product['additional_images'] ? json_decode($product['additional_images'], true) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?php echo htmlspecialchars($product['name']); ?></title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        h1 { color: #1a1a2e; }
        label { font-weight: 600; display: block; margin: 16px 0 6px; }
        input, textarea, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; }
        .help-text { font-size: 0.8rem; color: #777; margin-top: 4px; }
        button { background: #ff6b35; color: #fff; border: none; padding: 12px 24px; border-radius: 50px; font-weight: 600; cursor: pointer; margin-top: 20px; }
        a.back { display: inline-block; margin-top: 12px; color: #666; }
        .current-img { width: 80px; border-radius: 8px; margin: 5px; display: inline-block; }
        .delete-link { color: red; font-size: 0.8rem; cursor: pointer; }
        @media (max-width: 600px) {
            body { padding: 10px; }
            .container { padding: 16px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>✏️ Edit Product</h1>
    <form action="update_product.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">

        <label>Name *</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>

        <label>Price *</label>
        <input type="number" step="0.01" name="price" value="<?php echo $product['price']; ?>" required>

        <label>Discount (%)</label>
        <input type="number" min="0" max="99" name="discount" value="<?php echo $product['discount']; ?>">

        <label>Category</label>
        <input type="text" name="category" value="<?php echo htmlspecialchars($product['category'] ?? ''); ?>">

        <label>Description</label>
        <textarea name="description" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>

        <label>Shipping Price (leave empty for free shipping)</label>
        <input type="number" step="0.01" name="shipping_price" value="<?php echo htmlspecialchars($product['shipping_price'] ?? ''); ?>" placeholder="0.00">

        <label>Current Main Image</label><br>
        <?php if ($product['image']): ?>
            <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" class="current-img"><br>
        <?php endif; ?>
        <label>Replace Main Image (optional)</label>
        <input type="file" name="image" accept="image/*">

        <label>Current Additional Images</label><br>
        <?php if (!empty($additionalImages)): ?>
            <?php foreach ($additionalImages as $img): ?>
                <div style="display:inline-block; position:relative; margin:5px;">
                    <img src="uploads/<?php echo htmlspecialchars($img); ?>" class="current-img">
                    <a href="update_product.php?action=delete_image&id=<?php echo $product['id']; ?>&image=<?php echo urlencode($img); ?>" class="delete-link" onclick="return confirm('Delete this image?')">✕</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <span style="color:#999;">None</span>
        <?php endif; ?>
        <label>Add More Images (max 7 total)</label>
        <input type="file" name="additional_images[]" accept="image/*" multiple>

        <button type="submit">Update Product</button>
    </form>
    <a href="admin.php" class="back">← Back to Admin</a>
</div>
</body>
</html>