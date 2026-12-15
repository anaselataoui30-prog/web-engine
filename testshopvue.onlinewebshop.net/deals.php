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

// --- FETCH PRODUCTS WITH DISCOUNT ---
$dbProducts = $pdo->query("SELECT * FROM products WHERE discount > 0 ORDER BY created_at DESC")->fetchAll();
if (empty($dbProducts)) {
    // Fallback to sample products (filter discounted)
    $allSamples = getSampleProducts();
    $deals = array_filter($allSamples, function($p) { return ($p['discount'] ?? 0) > 0; });
} else {
    $deals = $dbProducts;
}

// Categories for nav
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$cartCount     = array_sum($_SESSION['cart'] ?? []);
$wishlistCount = count($_SESSION['wishlist'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Special Offers – <?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?></title>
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
            --ink: #1e293b;
            --ink-2: #475569;
            --ink-3: #94a3b8;
            --fog: #f1f5f9;
            --white: #ffffff;
            --accent: var(--primary);
            --radius: 16px;
            --shadow: 0 1px 2px rgba(0,0,0,0.05);
            --shadow-lg: 0 4px 12px rgba(0,0,0,0.08);
            --font: 'Inter', sans-serif;
            --nav-height: 64px;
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
            border-bottom: 1px solid rgba(0,0,0,0.06);
        }
        .nav-inner {
            max-width: 1200px; width: 100%; margin: 0 auto; padding: 0 20px;
            display: flex; align-items: center; gap: 12px;
        }
        .logo {
            font-weight: 700; font-size: 1.3rem; color: var(--header-text);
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
            background: var(--accent); color: #fff; min-width: 20px; height: 20px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 0.7rem; font-weight: 700;
        }
        .page { max-width: 1200px; margin: 0 auto; padding: 24px 20px 50px; }
        h1 { font-size: 2rem; margin-bottom: 24px; }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        .product-card {
            background: var(--white); border-radius: var(--radius); overflow: hidden;
            box-shadow: var(--shadow); transition: transform 0.2s, box-shadow 0.2s;
        }
        .product-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
        .product-img { width: 100%; aspect-ratio: 1; overflow: hidden; position: relative; }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        .discount {
            position: absolute; top: 10px; left: 10px;
            background: var(--accent); color: #fff; font-size: 0.7rem; font-weight: 700;
            padding: 4px 10px; border-radius: 50px;
        }
        .card-body { padding: 14px; }
        .card-category { font-size: 0.7rem; text-transform: uppercase; color: var(--accent); font-weight: 600; margin-bottom: 4px; }
        .card-name { font-weight: 700; margin-bottom: 6px; }
        .card-price { font-weight: 700; font-size: 1.1rem; margin-bottom: 12px; }
        .card-price .old { text-decoration: line-through; color: #aaa; margin-right: 8px; font-size: 0.85rem; }
        .empty { text-align: center; padding: 60px; color: #999; }
        @media (max-width: 768px) {
            .product-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .nav-link { display: none; }
        }
    </style>
</head>
<body>
<nav class="nav">
    <div class="nav-inner">
        <a href="<?php echo $homePage ?? 'index.php'; ?>" class="logo">
            <?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?>
        </a>
        <div class="nav-links">
            <a href="<?php echo $homePage ?? 'index.php'; ?>" class="nav-link">Home</a>
            <a href="deals.php" class="nav-link active">Deals</a>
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
    <h1>🏷️ Special Offers</h1>
    <?php if (empty($deals)): ?>
        <div class="empty"><p>No deals available right now.</p></div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($deals as $p):
                $disc = $p['price'] * (1 - $p['discount'] / 100);
                $img  = !empty($p['image']) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/400/f1f5f9/94a3b8?text=Product';
            ?>
            <div class="product-card">
                <div class="product-img">
                    <a href="product.php?id=<?php echo $p['id'] ?? 0; ?>">
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                    </a>
                    <span class="discount">-<?php echo (int)$p['discount']; ?>%</span>
                </div>
                <div class="card-body">
                    <div class="card-category"><?php echo htmlspecialchars($p['category'] ?? 'General'); ?></div>
                    <div class="card-name"><?php echo htmlspecialchars($p['name']); ?></div>
                    <div class="card-price">
                        <span class="old"><?php echo $currencySymbol . number_format($p['price'], 2); ?></span>
                        <?php echo $currencySymbol . number_format($disc, 2); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>