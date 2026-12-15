<?php
require_once 'config.php';

// --- LOAD SETTINGS ---
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$primaryColor    = $settings['primary_color']    ?? '#4f46e5';
$heroBgColor     = $settings['hero_bg_color']     ?? '#0f0f1a';
$heroTextColor   = $settings['hero_text_color']   ?? '#e8e8f0';
$bodyBgColor     = $settings['body_bg_color']     ?? '#f8fafc';
$bodyTextColor   = $settings['body_text_color']   ?? '#1e293b';
$headerBgColor   = $settings['header_bg_color']   ?? '#ffffff';
$headerTextColor = $settings['header_text_color'] ?? '#1e293b';
$currencySymbol  = $settings['currency_symbol']   ?? '$';

// --- FETCH PRODUCT ---
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
$useSample = false;

if ($productId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
}

// If no product found, use a sample product
if (!$product) {
    $sampleProducts = getSampleProducts();
    if (!empty($sampleProducts)) {
        $product = $sampleProducts[0];
        $product['id'] = 0;
        $useSample = true;
    }
}

// If still no product (should never happen), redirect
if (!$product) {
    header('Location: ' . ($homePage ?? 'builder.php'));
    exit;
}

$additionalImages = [];
if (!empty($product['additional_images']) && is_string($product['additional_images'])) {
    $additionalImages = json_decode($product['additional_images'], true) ?: [];
}

$discountedPrice = ($product['discount'] ?? 0) > 0
    ? $product['price'] * (1 - $product['discount'] / 100)
    : $product['price'];

$shipping = !empty($product['shipping_price'])
    ? $currencySymbol . number_format($product['shipping_price'], 2)
    : 'Free shipping';

// Categories for nav
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$cartCount     = array_sum($_SESSION['cart'] ?? []);
$wishlistCount = count($_SESSION['wishlist'] ?? []);
$isWishlisted  = in_array($product['id'], $_SESSION['wishlist'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> – <?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: <?php echo $primaryColor; ?>;
            --hero-bg: <?php echo $heroBgColor; ?>;
            --hero-text: <?php echo $heroTextColor; ?>;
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
            --font: 'Inter', sans-serif;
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
        /* ---------- HEADER ---------- */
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

        /* ---------- PRODUCT DETAIL ---------- */
        .page { max-width: 1200px; margin: 0 auto; padding: 24px 16px 50px; }
        .product-detail {
            display: grid; grid-template-columns: 1fr 1fr; gap: 40px;
            background: var(--white); border-radius: var(--radius);
            padding: 32px; box-shadow: var(--shadow);
        }
        .gallery { display: flex; flex-direction: column; gap: 16px; }
        .main-image {
            width: 100%; aspect-ratio: 1; border-radius: var(--radius-sm);
            overflow: hidden; background: var(--fog);
        }
        .main-image img { width: 100%; height: 100%; object-fit: cover; }
        .thumbnails { display: flex; gap: 10px; flex-wrap: wrap; }
        .thumbnails img {
            width: 70px; height: 70px; object-fit: cover;
            border-radius: 10px; cursor: pointer; border: 2px solid transparent;
            transition: border 0.2s;
        }
        .thumbnails img:hover, .thumbnails img.active { border-color: var(--accent); }

        .info { display: flex; flex-direction: column; gap: 16px; }
        .product-category {
            font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em;
            color: var(--accent); font-weight: 700;
        }
        .product-name { font-size: 2rem; font-weight: 800; line-height: 1.1; }
        .price-block { display: flex; align-items: baseline; gap: 10px; }
        .old-price { font-size: 1.2rem; color: #999; text-decoration: line-through; }
        .current-price { font-size: 2rem; font-weight: 800; color: var(--accent); }
        .discount-badge {
            background: #ff3b3b; color: #fff; padding: 4px 10px;
            border-radius: 50px; font-size: 0.8rem; font-weight: 600;
        }
        .shipping-info { font-size: 0.9rem; color: var(--ink-3); }
        .description { line-height: 1.6; color: var(--ink-2); }
        .actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 20px; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 24px; border-radius: 50px; text-decoration: none;
            font-weight: 600; font-size: 0.9rem; transition: all 0.2s;
            border: none; cursor: pointer; font-family: var(--font);
        }
        .btn-cart { background: var(--ink); color: #fff; }
        .btn-cart:hover { background: var(--accent); }
        .btn-buy { background: var(--accent); color: #fff; }
        .btn-buy:hover { filter: brightness(0.9); }
        .btn-wishlist { background: transparent; border: 2px solid var(--ink-2); color: var(--ink-2); }
        .btn-wishlist:hover { background: var(--fog); }
        .btn-wishlist.wishlisted { background: #ffe0e0; border-color: #e60000; color: #e60000; }
        .btn-wishlist.wishlisted i { font-weight: 900; }

        /* ---------- RESPONSIVE ---------- */
        @media (max-width: 768px) {
            .nav-inner { padding: 0 12px; }
            .product-detail { grid-template-columns: 1fr; padding: 20px; }
            .product-name { font-size: 1.5rem; }
            .current-price { font-size: 1.5rem; }
            .nav-link { display: none; }
        }
    </style>
</head>
<body>

<nav class="nav">
    <div class="nav-inner">
        <a href="<?php echo $homePage ?? 'builder.php'; ?>" class="logo">
            <?php if (!empty($settings['logo_image'])): ?>
                <img src="uploads/<?php echo htmlspecialchars($settings['logo_image']); ?>" alt="<?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?>
            <?php endif; ?>
        </a>
        <div class="nav-links">
            <a href="<?php echo $homePage ?? 'builder.php'; ?>" class="nav-link">Home</a>
            <a href="<?php echo $homePage ?? 'builder.php'; ?>#products" class="nav-link">Shop</a>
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
    <div class="product-detail">
        <!-- Gallery -->
        <div class="gallery">
            <div class="main-image" id="mainImage">
                <img src="<?php echo !empty($product['image']) ? 'uploads/' . htmlspecialchars($product['image']) : 'https://via.placeholder.com/600/f4f4f8/aaa?text=Product'; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            </div>
            <?php if (!empty($additionalImages)): ?>
                <div class="thumbnails">
                    <?php foreach ($additionalImages as $img): ?>
                        <img src="uploads/<?php echo htmlspecialchars($img); ?>" onclick="changeImage(this)" class="<?php echo $img === reset($additionalImages) ? 'active' : ''; ?>">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="info">
            <span class="product-category"><?php echo htmlspecialchars($product['category'] ?? 'General'); ?></span>
            <h1 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h1>
            <div class="price-block">
                <?php if (($product['discount'] ?? 0) > 0): ?>
                    <span class="old-price"><?php echo $currencySymbol . number_format($product['price'], 2); ?></span>
                    <span class="current-price"><?php echo $currencySymbol . number_format($discountedPrice, 2); ?></span>
                    <span class="discount-badge">-<?php echo $product['discount']; ?>%</span>
                <?php else: ?>
                    <span class="current-price"><?php echo $currencySymbol . number_format($product['price'], 2); ?></span>
                <?php endif; ?>
            </div>
            <div class="shipping-info">🚚 Shipping: <strong><?php echo $shipping; ?></strong></div>
            <p class="description"><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>

            <?php if (!$useSample): ?>
            <div class="actions">
                <a href="cart_actions.php?action=add&id=<?php echo $product['id']; ?>&redirect=product.php?id=<?php echo $product['id']; ?>" class="btn btn-cart">
                    <i class="fa-solid fa-cart-shopping"></i> Add to Cart
                </a>
                <a href="cart_actions.php?action=add&id=<?php echo $product['id']; ?>&redirect=checkout.php" class="btn btn-buy">
                    <i class="fa-solid fa-bolt"></i> Buy Now
                </a>
                <button class="btn btn-wishlist <?php echo $isWishlisted ? 'wishlisted' : ''; ?>" id="wishlistBtn" onclick="toggleWishlist(<?php echo $product['id']; ?>)">
                    <i class="fa-<?php echo $isWishlisted ? 'solid' : 'regular'; ?> fa-heart"></i>
                    <?php echo $isWishlisted ? 'Saved' : 'Wishlist'; ?>
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function changeImage(img) {
    document.querySelector('#mainImage img').src = img.src;
    document.querySelectorAll('.thumbnails img').forEach(t => t.classList.remove('active'));
    img.classList.add('active');
}
function toggleWishlist(productId) {
    const btn = document.getElementById('wishlistBtn');
    const isWishlisted = btn.classList.contains('wishlisted');
    const action = isWishlisted ? 'remove' : 'add';
    fetch(`wishlist_actions.php?action=${action}&id=${productId}&ajax=1`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'ok') {
                btn.classList.toggle('wishlisted');
                btn.querySelector('i').className = action === 'add' ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
                btn.innerHTML = action === 'add' ? '<i class="fa-solid fa-heart"></i> Saved' : '<i class="fa-regular fa-heart"></i> Wishlist';
                document.querySelectorAll('.wishlist-badge, .cart-badge').forEach(b => {
                    b.textContent = data.wishlist || data.cart;
                });
            }
        });
}
</script>

</body>
</html>