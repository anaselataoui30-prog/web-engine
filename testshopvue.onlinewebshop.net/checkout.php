<?php
require_once 'config.php';

// --- FIX: ensure cart & wishlist are clean, valid, and count only existing products ---
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

$_SESSION['cart'] = array_filter($_SESSION['cart'], function ($qty) {
    return is_numeric($qty) && $qty > 0;
});

// Validate cart product IDs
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
    $_SESSION['wishlist'] = array_values(array_intersect($_SESSION['wishlist'], $existingIds));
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
$whatsappNumber  = $settings['whatsapp_number']   ?? '';
$facebookUrl     = $settings['facebook_url']      ?? '';
$instagramUrl    = $settings['instagram_url']     ?? '';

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

// --- HANDLE ORDER SUBMISSION ---
$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_order'])) {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';

    if (empty($errors) && !empty($cart_items)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_phone, customer_email, customer_message, total) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $message, $total]);
            $orderId = $pdo->lastInsertId();

            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($cart_items as $item) {
                $stmtItem->execute([$orderId, $item['product']['id'], $item['product']['name'], $item['discounted_price'], $item['quantity'], $item['subtotal']]);
            }

            $pdo->commit();
            $success = true;
            $_SESSION['cart'] = [];

            // WhatsApp alert (optional)
            $ownerPhone = $settings['owner_whatsapp'] ?? '';
            $apikey     = $settings['callmebot_apikey'] ?? '';
            if ($ownerPhone && $apikey) {
                $msg  = "🛍️ *New Order!*\n\n";
                $msg .= "👤 *Customer:* $name\n";
                $msg .= "📞 *Phone:* $phone\n";
                if ($email) $msg .= "📧 *Email:* $email\n";
                if ($message) $msg .= "💬 *Message:* $message\n";
                $msg .= "💰 *Total:* $currencySymbol$total\n\n";
                $msg .= "🛒 *Products:*\n";
                foreach ($cart_items as $item) {
                    $msg .= "- {$item['product']['name']} ×{$item['quantity']}  |  $currencySymbol" . number_format($item['subtotal'], 2) . "\n";
                }
                $url = "https://api.callmebot.com/whatsapp.php?phone=" . urlencode($ownerPhone) . "&text=" . urlencode($msg) . "&apikey=" . urlencode($apikey);
                @file_get_contents($url);
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Could not save order. Please try again.';
        }
    } elseif (empty($cart_items)) {
        $errors[] = 'Your cart is empty.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout – <?php echo htmlspecialchars($settings['site_name'] ?? 'Mar•ket'); ?></title>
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
        .nav-link:hover { opacity: 1; color: var(--accent); }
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

        .page { max-width: 800px; margin: 0 auto; padding: 24px 16px 50px; }
        .checkout-title { font-size: 2rem; font-weight: 800; margin-bottom: 24px; }

        .cart-summary {
            background: var(--white); border-radius: var(--radius);
            padding: 20px; margin-bottom: 30px; box-shadow: var(--shadow);
        }
        .cart-summary table { width: 100%; border-collapse: collapse; }
        .cart-summary th, .cart-summary td {
            padding: 8px; text-align: left; border-bottom: 1px solid #eee;
        }
        .cart-summary .total { font-weight: 800; font-size: 1.2rem; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 4px; }
        .form-group input, .form-group textarea {
            width: 100%; padding: 10px; border: 1px solid #ddd;
            border-radius: 10px; font-family: var(--font);
        }
        .btn-send {
            background: var(--accent); color: #fff; border: none;
            padding: 12px 28px; border-radius: 50px; font-weight: 600;
            font-size: 1rem; cursor: pointer; transition: all 0.2s;
        }
        .btn-send:hover { filter: brightness(0.9); }

        .social-buttons { display: flex; gap: 12px; margin-top: 24px; flex-wrap: wrap; }
        .social-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 10px 18px; border-radius: 50px; text-decoration: none;
            font-weight: 600; font-size: 0.85rem; color: #fff;
        }
        .social-btn.whatsapp { background: #25D366; }
        .social-btn.facebook { background: #1877F2; }
        .social-btn.instagram { background: #E4405F; }
        .error { background: #ffe0e0; color: #b91c1c; padding: 10px; border-radius: 10px; margin-bottom: 16px; }
        .success { background: #d4edda; color: #155724; padding: 20px; border-radius: var(--radius); text-align: center; }

        @media (max-width: 768px) {
            .nav-inner { padding: 0 12px; }
            .page { padding: 16px 12px 40px; }
            .checkout-title { font-size: 1.6rem; }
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
            <a href="cart.php" class="nav-btn cart">
                <i class="fa-solid fa-bag-shopping"></i> <span>Cart</span>
                <span class="badge"><?php echo $cartCount; ?></span>
            </a>
        </div>
    </div>
</nav>

<div class="page">
    <?php if ($success): ?>
        <div class="success">
            <h2>✅ Order submitted!</h2>
            <p>Thank you! We'll get in touch soon.</p>
            <a href="<?php echo $homePage; ?>" style="display:inline-block; margin-top:12px; color:var(--accent);">Continue Shopping</a>
        </div>
    <?php else: ?>
        <h1 class="checkout-title">🛍️ Checkout</h1>

        <?php if (!empty($errors)): ?>
            <div class="error"><?php echo implode('<br>', $errors); ?></div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <p>Your cart is empty. <a href="<?php echo $homePage; ?>">Go shopping</a></p>
        <?php else: ?>
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <table>
                    <tr><th>Product</th><th>Qty</th><th>Price</th></tr>
                    <?php foreach ($cart_items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['product']['name']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo $currencySymbol . number_format($item['subtotal'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr><td colspan="2" class="total">Total</td><td class="total"><?php echo $currencySymbol . number_format($total, 2); ?></td></tr>
                </table>
            </div>

            <form method="post">
                <div class="form-group"><label>Name *</label><input type="text" name="name" required></div>
                <div class="form-group"><label>Phone Number *</label><input type="tel" name="phone" required></div>
                <div class="form-group"><label>Email</label><input type="email" name="email"></div>
                <div class="form-group"><label>Message (optional)</label><textarea name="message" rows="3"></textarea></div>
                <button type="submit" name="submit_order" class="btn-send">Send Order</button>
            </form>

            <div class="social-buttons">
                <?php if (!empty($whatsappNumber)): ?>
                    <a href="https://wa.me/<?php echo urlencode($whatsappNumber); ?>" target="_blank" class="social-btn whatsapp"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                <?php endif; ?>
                <?php if (!empty($facebookUrl)): ?>
                    <a href="<?php echo htmlspecialchars($facebookUrl); ?>" target="_blank" class="social-btn facebook"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
                <?php endif; ?>
                <?php if (!empty($instagramUrl)): ?>
                    <a href="<?php echo htmlspecialchars($instagramUrl); ?>" target="_blank" class="social-btn instagram"><i class="fa-brands fa-instagram"></i> Instagram</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>