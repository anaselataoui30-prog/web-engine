<?php
require_once 'config.php';

// --- FIX: ensure cart & wishlist are clean, valid, and count only existing products ---
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Remove cart entries with zero/negative quantity
$_SESSION['cart'] = array_filter($_SESSION['cart'], function ($qty) {
    return is_numeric($qty) && $qty > 0;
});

// Validate that product IDs still exist in the database
if (!empty($_SESSION['cart'])) {
    $cartIds = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id IN ($placeholders)");
    $stmt->execute($cartIds);
    $existingIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $_SESSION['cart'] = array_intersect_key($_SESSION['cart'], array_flip($existingIds));
}

// Validate wishlist IDs
if (!empty($_SESSION['wishlist'])) {
    $wishIds = $_SESSION['wishlist'];
    $placeholders = implode(',', array_fill(0, count($wishIds), '?'));
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id IN ($placeholders)");
    $stmt->execute($wishIds);
    $existingIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $_SESSION['wishlist'] = array_intersect($_SESSION['wishlist'], $existingIds);
}

// --- LOAD SETTINGS ---
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$primaryColor    = $settings['primary_color']    ?? '#ff5c2b';
$bodyBgColor     = $settings['body_bg_color']     ?? '#f2f2f6';
$bodyTextColor   = $settings['body_text_color']   ?? '#0d0d14';
$headerBgColor   = $settings['header_bg_color']   ?? '#ffffff';
$headerTextColor = $settings['header_text_color'] ?? '#3d3d52';
$currencySymbol  = $settings['currency_symbol']   ?? '$';
$trustBg         = $settings['trust_bg']          ?? 'transparent';
$trustText       = $settings['trust_text']        ?? '#8888a0';

// --- FETCH CATEGORIES FOR NAV ---
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// --- CART DATA ---
$cart_items = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    
    foreach ($products as $product) {
        $qty = $_SESSION['cart'][$product['id']];
        $discounted = $product['discount'] > 0 
            ? $product['price'] * (1 - $product['discount'] / 100) 
            : $product['price'];
        $subtotal = $discounted * $qty;
        $cart_items[] = [
            'product' => $product,
            'quantity' => $qty,
            'discounted_price' => $discounted,
            'subtotal' => $subtotal
        ];
        $total += $subtotal;
    }
}

$cartCount     = array_sum($_SESSION['cart']);
$wishlistCount = count($_SESSION['wishlist']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart – <?php echo htmlspecialchars($settings['site_name'] ?? 'Mar•ket'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: <?php echo $primaryColor; ?>;
            --body-bg: <?php echo $bodyBgColor; ?>;
            --body-text: <?php echo $bodyTextColor; ?>;
            --header-bg: <?php echo $headerBgColor; ?>;
            --header-text: <?php echo $headerTextColor; ?>;
            --ink: #0d0d14;
            --ink-2: #3d3d52;
            --ink-3: #8888a0;
            --fog: #f4f4f8;
            --white: #ffffff;
            --accent: var(--primary);
            --radius: 18px;
            --radius-sm: 12px;
            --shadow: 0 2px 8px rgba(0,0,0,0.04);
            --shadow-lg: 0 12px 30px rgba(0,0,0,0.08);
            --font: 'Plus Jakarta Sans', sans-serif;
            --nav-height: 60px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--font);
            background: var(--body-bg);
            color: var(--body-text);
            -webkit-font-smoothing: antialiased;
            padding-top: var(--nav-height);
        }

        .nav {
            background: var(--header-bg);
            position: fixed; top: 0; left: 0; right: 0; z-index: 200;
            height: var(--nav-height); display: flex; align-items: center;
            box-shadow: 0 1px 0 rgba(0,0,0,0.05);
        }
        .nav-inner {
            max-width: 1300px; width: 100%; margin: 0 auto; padding: 0 16px;
            display: flex; align-items: center; gap: 12px;
        }
        .logo {
            font-weight: 700; font-size: 1.2rem; color: var(--header-text);
            text-decoration: none; flex-shrink: 0;
        }
        .logo img { height: 30px; }
        .nav-links { display: flex; gap: 16px; margin-left: auto; }
        .nav-link {
            color: var(--header-text); text-decoration: none; font-size: 0.85rem;
            font-weight: 500; opacity: 0.7; transition: opacity 0.2s;
        }
        .nav-link:hover, .nav-link.active { opacity: 1; color: var(--accent); }
        .nav-actions { display: flex; gap: 8px; align-items: center; }
        .nav-btn {
            display: flex; align-items: center; gap: 5px; text-decoration: none;
            padding: 7px 12px; border-radius: 50px; font-weight: 600; font-size: 0.8rem;
            transition: all 0.2s;
        }
        .nav-btn.wishlist { color: var(--header-text); border: 1.5px solid #ddd; }
        .nav-btn.wishlist:hover { border-color: var(--accent); color: var(--accent); }
        .nav-btn.cart { background: var(--ink); color: #fff; }
        .nav-btn.cart:hover { background: var(--accent); }
        .badge {
            background: var(--accent); color: #fff; min-width: 18px; height: 18px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 0.65rem; font-weight: 700;
        }

        .page { max-width: 1000px; margin: 0 auto; padding: 24px 16px 50px; }
        .cart-title { font-size: 2rem; font-weight: 800; margin-bottom: 24px; }

        .cart-table {
            width: 100%; border-collapse: collapse;
            background: var(--white); border-radius: var(--radius);
            overflow: hidden; box-shadow: var(--shadow);
        }
        th, td {
            padding: 16px 20px; text-align: left;
            border-bottom: 1px solid #eee; vertical-align: middle;
        }
        th { background: #f9f9fc; font-weight: 600; font-size: 0.85rem; color: var(--ink-2); }
        .cart-product-img { width: 70px; height: 70px; object-fit: cover; border-radius: 10px; }
        .cart-product-name { font-weight: 600; }
        .cart-price { font-weight: 500; }
        .cart-qty-form { display: inline-flex; align-items: center; gap: 6px; }
        .cart-qty-input {
            width: 55px; padding: 6px; border: 1px solid #ddd;
            border-radius: 8px; text-align: center; font-family: var(--font);
        }
        .btn-sm {
            padding: 6px 14px; border-radius: 20px; font-size: 0.75rem;
            text-decoration: none; border: none; cursor: pointer; font-weight: 600;
        }
        .btn-update { background: #e0e7ff; color: #1e3a8a; }
        .btn-update:hover { background: #c7d2fe; }
        .btn-remove { background: #ffe0e0; color: #b91c1c; }
        .btn-remove:hover { background: #ffbaba; }

        .cart-summary {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 24px; flex-wrap: wrap; gap: 16px;
        }
        .cart-total { font-size: 1.5rem; font-weight: 800; }
        .btn-checkout {
            background: var(--accent); color: #fff; padding: 12px 28px;
            border-radius: 50px; text-decoration: none; font-weight: 600;
            font-size: 0.95rem; display: inline-flex; align-items: center; gap: 8px;
            transition: all 0.2s;
        }
        .btn-checkout:hover { filter: brightness(0.9); transform: translateY(-1px); }
        .btn-continue { color: var(--accent); font-weight: 600; text-decoration: none; }
        .empty-cart {
            text-align: center; padding: 60px 20px;
            background: var(--white); border-radius: var(--radius);
        }
        .empty-cart i { font-size: 3rem; color: #ddd; margin-bottom: 16px; }
        .empty-cart h2 { margin-bottom: 8px; }
        .empty-cart p { color: var(--ink-3); margin-bottom: 20px; }

        .trust {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 12px 20px;
            padding: 20px 0; border-top: 1px solid #eee; margin-top: 30px;
            background: <?php echo $trustBg; ?>; color: <?php echo $trustText; ?>;
            font-size: 0.8rem;
        }
        .trust-item { display: flex; align-items: center; gap: 6px; text-decoration: none; color: inherit; }

        @media (max-width: 768px) {
            .nav-inner { padding: 0 12px; }
            .cart-title { font-size: 1.6rem; }
            .cart-table, thead, tbody, th, td, tr { display: block; }
            .cart-table thead { display: none; }
            .cart-table tr {
                margin-bottom: 16px; background: var(--white);
                border-radius: var(--radius-sm); box-shadow: var(--shadow);
                padding: 16px;
            }
            .cart-table td {
                display: flex; justify-content: space-between; align-items: center;
                padding: 8px 0; border-bottom: 1px solid #f0f0f0;
            }
            .cart-table td:last-child { border-bottom: none; }
            .cart-table td::before {
                content: attr(data-label); font-weight: 600;
                color: var(--ink-2); font-size: 0.8rem; margin-right: 12px;
            }
            .cart-table td[data-label="Product"] {
                flex-direction: column; align-items: flex-start;
            }
            .cart-table td[data-label="Product"]::before { display: none; }
            .cart-product-img { width: 60px; height: 60px; }
            .nav-link { display: none; }
        }
    </style>
</head>
<body>

<nav class="nav">
    <div class="nav-inner">
        <a href="<?php echo $homePage; ?>" class="logo">
            <?php if (!empty($settings['logo_image'])): ?>
                <img src="uploads/<?php echo htmlspecialchars($settings['logo_image']); ?>" alt="<?php echo htmlspecialchars($settings['site_name'] ?? 'Mar•ket'); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($settings['site_name'] ?? 'Mar•ket'); ?>
            <?php endif; ?>
        </a>
        <div class="nav-links">
            <a href="<?php echo $homePage; ?>" class="nav-link">Home</a>
            <a href="index.php#products" class="nav-link">Shop</a>
        </div>
        <div class="nav-actions">
            <a href="wishlist.php" class="nav-btn wishlist">
                <i class="fa-regular fa-heart"></i> <span>Wishlist</span>
                <span class="badge"><?php echo $wishlistCount; ?></span>
            </a>
            <a href="cart.php" class="nav-btn cart active">
                <i class="fa-solid fa-bag-shopping"></i> <span>Cart</span>
                <span class="badge"><?php echo $cartCount; ?></span>
            </a>
        </div>
    </div>
</nav>

<div class="page">
    <h1 class="cart-title">🛒 Your Cart</h1>

    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <i class="fa-solid fa-bag-shopping"></i>
            <h2>Your cart is empty</h2>
            <p>Looks like you haven't added anything yet.</p>
            <a href="<?php echo $homePage; ?>" class="btn-checkout">Continue Shopping</a>
        </div>
    <?php else: ?>
        <table class="cart-table">
            <thead>
                <tr>
                    <th></th>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_items as $item): 
                    $p = $item['product'];
                    $img = !empty($p['image']) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/100/f4f4f8/aaa?text=Product';
                ?>
                <tr>
                    <td data-label="Image">
                        <img src="<?php echo htmlspecialchars($img); ?>" class="cart-product-img" alt="<?php echo htmlspecialchars($p['name']); ?>">
                    </td>
                    <td data-label="Product">
                        <span class="cart-product-name"><?php echo htmlspecialchars($p['name']); ?></span>
                        <?php if ($p['discount'] > 0): ?>
                            <br><small style="color:#888;"><s><?php echo $currencySymbol . number_format($p['price'], 2); ?></s> (-<?php echo $p['discount']; ?>%)</small>
                        <?php endif; ?>
                    </td>
                    <td data-label="Price" class="cart-price"><?php echo $currencySymbol . number_format($item['discounted_price'], 2); ?></td>
                    <td data-label="Quantity">
                        <form class="cart-qty-form" action="cart_actions.php" method="get">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="redirect" value="cart.php">
                            <input type="number" name="qty" value="<?php echo $item['quantity']; ?>" min="1" class="cart-qty-input">
                            <button type="submit" class="btn-sm btn-update">Update</button>
                        </form>
                    </td>
                    <td data-label="Subtotal" class="cart-price"><?php echo $currencySymbol . number_format($item['subtotal'], 2); ?></td>
                    <td data-label="Remove">
                        <a href="cart_actions.php?action=remove&id=<?php echo $p['id']; ?>&redirect=cart.php" 
                           class="btn-sm btn-remove" 
                           onclick="return confirm('Remove this item?')">Remove</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="cart-summary">
            <a href="<?php echo $homePage; ?>" class="btn-continue">← Continue Shopping</a>
            <div class="cart-total">Total: <?php echo $currencySymbol . number_format($total, 2); ?></div>
            <a href="checkout.php" class="btn-checkout"><i class="fa-solid fa-lock"></i> Proceed to Checkout</a>
        </div>
    <?php endif; ?>

    <div class="trust">
        <?php if (!empty($settings['whatsapp_number'])): ?>
            <a href="https://wa.me/<?php echo urlencode($settings['whatsapp_number']); ?>" target="_blank" class="trust-item"><i class="fa-brands fa-whatsapp" style="color:#25D366;"></i> WhatsApp</a>
        <?php endif; ?>
        <?php if (!empty($settings['facebook_url'])): ?>
            <a href="<?php echo htmlspecialchars($settings['facebook_url']); ?>" target="_blank" class="trust-item"><i class="fa-brands fa-facebook-f" style="color:#1877F2;"></i> Facebook</a>
        <?php endif; ?>
        <?php if (!empty($settings['instagram_url'])): ?>
            <a href="<?php echo htmlspecialchars($settings['instagram_url']); ?>" target="_blank" class="trust-item"><i class="fa-brands fa-instagram" style="color:#E4405F;"></i> Instagram</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= 4; $i++): ?>
            <div class="trust-item"><i class="<?php echo htmlspecialchars($settings["trust{$i}_icon"] ?? ''); ?>"></i> <?php echo htmlspecialchars($settings["trust{$i}_text"] ?? ''); ?></div>
        <?php endfor; ?>
    </div>
</div>

</body>
</html>