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

// Validate that product IDs still exist in the database (cart)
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
$trustBg         = $settings['trust_bg']          ?? 'transparent';
$trustText       = $settings['trust_text']        ?? '#8888a0';

// --- FETCH CATEGORIES FOR NAV ---
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// --- WISHLIST DATA ---
$wishlist_items = [];
if (!empty($_SESSION['wishlist'])) {
    $placeholders = implode(',', array_fill(0, count($_SESSION['wishlist']), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($_SESSION['wishlist']);
    $wishlist_items = $stmt->fetchAll();
}

$cartCount     = array_sum($_SESSION['cart']);
$wishlistCount = count($_SESSION['wishlist']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist – <?php echo htmlspecialchars($settings['site_name'] ?? 'Mar•ket'); ?></title>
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

        /* ========== HEADER ========== */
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
        .nav-btn.wishlist:hover, .nav-btn.wishlist.active { border-color: var(--accent); color: var(--accent); }
        .nav-btn.cart { background: var(--ink); color: #fff; }
        .nav-btn.cart:hover { background: var(--accent); }
        .badge {
            background: var(--accent); color: #fff; min-width: 18px; height: 18px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 0.65rem; font-weight: 700;
        }

        /* ========== PAGE ========== */
        .page { max-width: 1300px; margin: 0 auto; padding: 24px 16px 50px; }
        .wishlist-title { font-size: 2rem; font-weight: 800; margin-bottom: 24px; }

        .wishlist-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 20px; margin-bottom: 40px;
        }
        .wishlist-card {
            background: var(--white); border-radius: var(--radius); overflow: hidden;
            box-shadow: var(--shadow); transition: transform 0.3s, box-shadow 0.3s;
        }
        .wishlist-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
        .wishlist-img { width: 100%; aspect-ratio: 1; overflow: hidden; }
        .wishlist-img img { width: 100%; height: 100%; object-fit: cover; }
        .wishlist-body { padding: 16px; }
        .wishlist-product-name { font-weight: 700; font-size: 1rem; margin-bottom: 4px; }
        .wishlist-product-price { font-weight: 700; font-size: 1.2rem; margin-bottom: 12px; }
        .wishlist-product-price .old { text-decoration: line-through; color: #aaa; margin-right: 6px; font-size: 0.85rem; }
        .wishlist-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-sm {
            padding: 8px 16px; border-radius: 20px; font-size: 0.8rem;
            text-decoration: none; font-weight: 600; transition: all 0.2s;
            display: inline-flex; align-items: center; gap: 5px;
        }
        .btn-remove { background: #ffe0e0; color: #b91c1c; }
        .btn-remove:hover { background: #ffbaba; }
        .btn-add-cart { background: var(--accent); color: #fff; }
        .btn-add-cart:hover { filter: brightness(0.9); }

        .empty-wishlist {
            text-align: center; padding: 60px 20px;
            background: var(--white); border-radius: var(--radius);
        }
        .empty-wishlist i { font-size: 3rem; color: #ddd; margin-bottom: 16px; }
        .empty-wishlist h2 { margin-bottom: 8px; }
        .empty-wishlist p { color: var(--ink-3); margin-bottom: 20px; }

        /* ========== TRUST BAR ========== */
        .trust {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 12px 20px;
            padding: 20px 0; border-top: 1px solid #eee; margin-top: 30px;
            background: <?php echo $trustBg; ?>; color: <?php echo $trustText; ?>;
            font-size: 0.8rem;
        }
        .trust-item { display: flex; align-items: center; gap: 6px; text-decoration: none; color: inherit; }

        /* ========== MOBILE ========== */
        @media (max-width: 768px) {
            .nav-inner { padding: 0 12px; }
            .wishlist-title { font-size: 1.6rem; }
            .wishlist-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .nav-link { display: none; }
        }
    </style>
</head>
<body>

<!-- HEADER -->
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
            <a href="wishlist.php" class="nav-btn wishlist active">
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
    <h1 class="wishlist-title">❤️ My Wishlist</h1>

    <?php if (empty($wishlist_items)): ?>
        <div class="empty-wishlist">
            <i class="fa-regular fa-heart"></i>
            <h2>Your wishlist is empty</h2>
            <p>Save your favorite products here.</p>
            <a href="<?php echo $homePage; ?>" class="btn-add-cart btn-sm" style="display: inline-flex;">Browse Products</a>
        </div>
    <?php else: ?>
        <div class="wishlist-grid">
            <?php foreach ($wishlist_items as $p): 
                $disc = $p['discount'] > 0 ? $p['price'] * (1 - $p['discount']/100) : $p['price'];
                $img = !empty($p['image']) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/400/f4f4f8/aaa?text=Product';
            ?>
            <div class="wishlist-card">
                <div class="wishlist-img">
                    <a href="product.php?id=<?php echo $p['id']; ?>">
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                    </a>
                </div>
                <div class="wishlist-body">
                    <div class="wishlist-product-name"><?php echo htmlspecialchars($p['name']); ?></div>
                    <div class="wishlist-product-price">
                        <?php if ($p['discount'] > 0): ?>
                            <span class="old"><?php echo $currencySymbol . number_format($p['price'], 2); ?></span>
                        <?php endif; ?>
                        <?php echo $currencySymbol . number_format($disc, 2); ?>
                    </div>
                    <div class="wishlist-actions">
                        <a href="wishlist_actions.php?action=remove&id=<?php echo $p['id']; ?>&redirect=wishlist.php" class="btn-sm btn-remove">Remove</a>
                        <a href="cart_actions.php?action=add&id=<?php echo $p['id']; ?>&redirect=wishlist.php" class="btn-sm btn-add-cart"><i class="fa-solid fa-cart-shopping"></i> Add to Cart</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Trust Bar -->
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