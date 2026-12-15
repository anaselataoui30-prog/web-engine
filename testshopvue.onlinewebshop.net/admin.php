<?php
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }
require_once 'auth.php';
require_once 'config.php';

$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; margin: 0; padding: 20px; }
        .container { max-width: 1100px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        h1 { color: #1a1a2e; }
        .btn { padding: 8px 14px; border-radius: 20px; text-decoration: none; font-weight: 500; display: inline-block; margin: 2px; }
        .btn-add { background: #ff6b35; color: #fff; }
        .btn-edit { background: #e0e7ff; color: #1e3a8a; }
        .btn-delete { background: #ffe0e0; color: #b91c1c; }
        .btn-settings { background: #e2e8f0; color: #1a1a2e; }
        .btn-orders { background: #d4edda; color: #155724; }
        .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f8fc; font-weight: 600; }
        .table-wrapper { overflow-x: auto; }
        .shipping { font-size: 0.85rem; color: #666; }
        @media (max-width: 768px) {
            body { padding: 10px; }
            .container { padding: 16px; }
            th, td { padding: 8px; }
            .btn { padding: 6px 10px; font-size: 0.8rem; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🛠️ Product Admin</h1>
    <a href="add_product.php" class="btn btn-add">+ Add New Product</a>
    <a href="settings.php" class="btn btn-settings">⚙️ Settings</a>
    <a href="orders.php" class="btn btn-orders">📦 Orders</a>
    <a href="<?php echo $homePage; ?>" style="margin-left:10px; color:#ff6b35;">← Store</a>

    <?php if (empty($products)): ?>
        <p style="margin-top:20px;">No products yet.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Discount</th>
                        <th>Shipping</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                    <tr>
                        <td><img src="uploads/<?php echo htmlspecialchars($p['image'] ?? 'placeholder.png'); ?>" class="product-img"></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td>$<?php echo number_format($p['price'], 2); ?></td>
                        <td><?php echo $p['discount'] ? $p['discount'].'%' : '—'; ?></td>
                        <td class="shipping"><?php echo $p['shipping_price'] ? '$'.number_format($p['shipping_price'], 2) : 'Free'; ?></td>
                        <td>
                            <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="btn btn-edit">Edit</a>
                            <a href="delete_product.php?id=<?php echo $p['id']; ?>" class="btn btn-delete" onclick="return confirm('Delete this product?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>