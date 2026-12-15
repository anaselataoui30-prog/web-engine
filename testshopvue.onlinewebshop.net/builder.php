<?php
require_once 'config.php';

// --- FIX: ensure cart & wishlist are clean arrays & counts are correct ---
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
} else {
    $_SESSION['cart'] = array_filter($_SESSION['cart'], function ($qty) {
        return is_numeric($qty) && $qty > 0;
    });
}
if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
} else {
    $_SESSION['wishlist'] = array_filter($_SESSION['wishlist'], function ($id) {
        return is_numeric($id) && $id > 0;
    });
}

// Validate product IDs exist in database
if (!empty($_SESSION['cart'])) {
    $cartIds = array_keys($_SESSION['cart']);
    if (!empty($cartIds)) {
        $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id IN ($placeholders)");
        $stmt->execute($cartIds);
        $existingIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $_SESSION['cart'] = array_intersect_key($_SESSION['cart'], array_flip($existingIds));
    }
}
if (!empty($_SESSION['wishlist'])) {
    $wishIds = $_SESSION['wishlist'];
    if (!empty($wishIds)) {
        $placeholders = implode(',', array_fill(0, count($wishIds), '?'));
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id IN ($placeholders)");
        $stmt->execute($wishIds);
        $existingIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $_SESSION['wishlist'] = array_values(array_intersect($_SESSION['wishlist'], $existingIds));
    }
}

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

$heroBadge      = $settings['hero_badge']       ?? 'New Collection';
$heroTitle      = $settings['hero_title']       ?? 'Build products<br>that <em>stand out</em>';
$heroSubtitle   = $settings['hero_subtitle']    ?? 'Quality products for your daily life.';
$heroBtnPrimary = $settings['hero_btn_primary'] ?? 'Shop now';
$heroBtnOutline = $settings['hero_btn_outline'] ?? 'Learn more';

$showDeals   = ($settings['show_deals'] ?? '1') == '1';
$featuredIds = array_filter(explode(',', $settings['featured_product_ids'] ?? ''));

$pillarsBg   = $settings['pillars_bg']   ?? '#ffffff';
$pillarsText = $settings['pillars_text'] ?? '#1e293b';
$trustBg     = $settings['trust_bg']     ?? 'transparent';
$trustText   = $settings['trust_text']   ?? '#64748b';

// --- HANDLE FILTERS ---
$category = $_GET['category'] ?? '';
$search   = $_GET['search'] ?? '';

$where  = [];
$params = [];

if (!empty($search)) {
    $where[]  = "name LIKE ?";
    $params[] = "%$search%";
}
if (!empty($category)) {
    $where[]  = "category = ?";
    $params[] = $category;
}

$sql = "SELECT * FROM products";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dbProducts = $stmt->fetchAll();

// --- USE SAMPLE PRODUCTS IF DATABASE IS EMPTY ---
$products = getProducts($pdo);

// --- CATEGORIES ---
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// --- FEATURED PRODUCTS ---
$featured = [];
$showFeaturedSection = $showDeals && empty($search) && empty($category);
if ($showFeaturedSection) {
    if (!empty($featuredIds)) {
        $ids = implode(',', array_map('intval', $featuredIds));
        $featStmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids) ORDER BY created_at DESC");
        $featured = $featStmt->fetchAll();
    } else {
        // For deals, also use sample products if DB is empty
        if (empty($dbProducts)) {
            $sampleProds = getSampleProducts();
            $featured = array_slice($sampleProds, 0, 4);
        } else {
            $featStmt = $pdo->query("SELECT * FROM products WHERE discount > 0 ORDER BY created_at DESC LIMIT 4");
            $featured = $featStmt->fetchAll();
        }
    }
}

// --- CART & WISHLIST COUNTS ---
$cartCount     = array_sum($_SESSION['cart'] ?? []);
$wishlistCount = count($_SESSION['wishlist'] ?? []);

// --- HERO POLAROID IMAGES ---
$heroProducts = [];
foreach ($products as $p) {
    if (!empty($p['image'])) {
        $heroProducts[] = $p;
        if (count($heroProducts) >= 3) break;
    }
}
while (count($heroProducts) < 3) {
    $remaining = array_slice($products, count($heroProducts));
    if (empty($remaining)) break;
    $heroProducts[] = $remaining[0];
}
while (count($heroProducts) < 3) {
    $heroProducts[] = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?></title>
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
            --pillar-bg: <?php echo $pillarsBg; ?>;
            --pillar-text: <?php echo $pillarsText; ?>;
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

        /* ========== HEADER ========== */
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

        .cat-dropdown { position: relative; flex-shrink: 0; }
        .cat-dropdown-btn {
            display: flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: 50px;
            background: var(--fog); color: var(--header-text);
            font-size: 0.85rem; font-weight: 600;
            cursor: pointer; border: none;
            font-family: var(--font); transition: all 0.2s;
            white-space: nowrap;
        }
        .cat-dropdown-btn:hover { background: var(--accent); color: #fff; }
        .cat-dropdown-btn i { font-size: 0.65rem; transition: transform 0.2s; }
        .cat-dropdown.open .cat-dropdown-btn i { transform: rotate(180deg); }
        .cat-dropdown-menu {
            position: absolute; top: 100%; left: 0; margin-top: 6px;
            background: var(--white); border-radius: 14px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            min-width: 200px; padding: 8px 0;
            opacity: 0; visibility: hidden;
            transform: translateY(-8px);
            transition: all 0.2s ease; z-index: 300;
            max-height: 60vh; overflow-y: auto;
        }
        .cat-dropdown.open .cat-dropdown-menu {
            opacity: 1; visibility: visible; transform: translateY(0);
        }
        .cat-dropdown-menu a {
            display: block; padding: 10px 16px;
            text-decoration: none; color: var(--body-text);
            font-size: 0.9rem; font-weight: 500;
            transition: background 0.15s;
        }
        .cat-dropdown-menu a:hover { background: var(--fog); color: var(--accent); }
        .cat-dropdown-menu a.active { background: #fff0eb; color: var(--accent); font-weight: 600; }

        .search-desktop {
            flex: 1; display: flex; align-items: center; background: var(--fog);
            border-radius: 50px; padding: 8px 16px; gap: 8px;
            border: 2px solid transparent; transition: border-color 0.2s;
        }
        .search-desktop:focus-within { border-color: var(--accent); background: #fff; }
        .search-desktop input {
            border: none; background: transparent; outline: none; width: 100%;
            font-family: var(--font); font-size: 0.9rem;
        }
        .search-desktop button {
            background: var(--accent); border: none; color: #fff;
            width: 32px; height: 32px; border-radius: 50%; cursor: pointer;
        }
        .nav-actions { display: flex; gap: 8px; align-items: center; }
        .nav-btn {
            display: flex; align-items: center; gap: 6px; text-decoration: none;
            padding: 8px 14px; border-radius: 50px; font-weight: 600; font-size: 0.85rem;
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

        .search-mobile {
            display: none; background: var(--white); padding: 8px 16px 12px;
            border-bottom: 1px solid rgba(0,0,0,0.06);
        }
        .search-mobile form {
            display: flex; align-items: center; background: var(--fog);
            border-radius: 50px; overflow: hidden;
        }
        .search-mobile input {
            flex: 1; border: none; background: transparent; padding: 10px 14px;
            font-family: var(--font); outline: none;
        }
        .search-mobile button {
            background: var(--accent); border: none; color: #fff;
            padding: 10px 16px; cursor: pointer;
        }

        /* ========== PAGE ========== */
        .page { max-width: 1200px; margin: 0 auto; padding: 24px 20px 50px; }

        /* ========== POLAROID HERO ========== */
        .hero {
            display: flex; align-items: center; justify-content: space-between;
            gap: 40px; min-height: 70vh;
            background: var(--hero-bg);
            border-radius: 24px;
            padding: 48px 40px; margin-bottom: 48px;
            position: relative;
        }
        @media (max-width: 900px) {
            .hero { flex-direction: column; text-align: center; min-height: auto; gap: 40px; padding: 32px 20px; }
        }
        .hero-content { flex: 1 1 50%; z-index: 2; }
        .hero-content .hero-badge {
            display: inline-block; padding: 6px 18px; border-radius: 50px;
            font-size: 0.8rem; font-weight: 600; letter-spacing: 0.08em;
            text-transform: uppercase;
            background: rgba(108, 92, 231, 0.15); color: #b8b0f0;
            margin-bottom: 20px; border: 1px solid rgba(108, 92, 231, 0.25);
        }
        .hero-content h1 {
            font-size: clamp(2.2rem, 5vw, 3.4rem);
            color: var(--hero-text); font-weight: 750;
            line-height: 1.15; letter-spacing: -0.03em; margin-bottom: 18px;
        }
        .hero-content h1 em {
            font-style: normal;
            background: linear-gradient(135deg, var(--accent), #00cec9);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero-content p {
            color: var(--hero-text); opacity: 0.8;
            font-size: 1.1rem; line-height: 1.7;
            max-width: 480px; margin-bottom: 30px;
        }
        .hero-buttons { display: flex; gap: 14px; flex-wrap: wrap; }
        .btn-primary {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 28px; border-radius: 50px;
            font-weight: 650; font-size: 0.95rem;
            text-decoration: none;
            background: var(--accent); color: #fff;
            border: none; cursor: pointer;
            transition: all 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
            box-shadow: 0 8px 32px rgba(108, 92, 231, 0.5);
        }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 14px 40px rgba(108, 92, 231, 0.65); }
        .btn-outline {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 28px; border-radius: 50px;
            font-weight: 650; font-size: 0.95rem;
            text-decoration: none;
            background: transparent; color: var(--hero-text);
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
        }
        .btn-outline:hover { border-color: rgba(255, 255, 255, 0.45); background: rgba(255, 255, 255, 0.04); transform: translateY(-3px); }

        .hero-visual { flex: 1 1 50%; display: flex; align-items: center; justify-content: flex-end; position: relative; min-height: 420px; }
        @media (max-width: 900px) { .hero-visual { justify-content: center; min-height: 340px; width: 100%; } }
        .polaroid-stack { position: relative; width: 100%; max-width: 450px; height: 400px; }
        @media (max-width: 900px) { .polaroid-stack { max-width: 320px; height: 320px; } }
        .polaroid {
            position: absolute; background: #1e1e32; border-radius: 12px;
            padding: 10px; box-shadow: 0 25px 40px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.08);
            transition: transform 0.4s ease, box-shadow 0.4s ease, z-index 0.1s;
            cursor: pointer;
        }
        .polaroid:hover { transform: translateY(-10px) scale(1.03) rotate(0deg) !important; box-shadow: 0 30px 50px rgba(0,0,0,0.7); z-index: 15 !important; }
        .polaroid img { width: 100%; height: auto; display: block; border-radius: 8px; object-fit: cover; }
        .polaroid-1 { width: 60%; top: 0; left: 0; z-index: 4; transform: rotate(-6deg); }
        .polaroid-2 { width: 65%; top: 28%; right: 0; z-index: 3; transform: rotate(5deg); }
        .polaroid-3 { width: 55%; bottom: 0; left: 12%; z-index: 5; transform: rotate(-3deg); }
        .stack-glow {
            position: absolute; width: 250px; height: 250px; border-radius: 50%;
            background: var(--accent); filter: blur(100px);
            bottom: -20px; right: 10px; opacity: 0.3; z-index: 0;
            animation: pulseGlow 5s ease-in-out infinite;
        }
        @keyframes pulseGlow { 0%, 100% { opacity: 0.25; transform: scale(1); } 50% { opacity: 0.45; transform: scale(1.25); } }

        /* ========== SPECIAL OFFERS (DEALS) ========== */
        .deals-section { margin-bottom: 36px; }
        .deals-section .section-head { margin-bottom: 16px; }
        .deals-section .section-head h2 { font-size: 1.6rem; font-weight: 700; }

        /* ========== FEATURE CARDS ========== */
        .cards-grid {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 24px; margin-bottom: 36px;
        }
        @media (max-width: 1024px) { .cards-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 560px) { .cards-grid { grid-template-columns: 1fr; max-width: 380px; margin: 0 auto 36px; } }

        .feature-card {
            position: relative;
            background: var(--pillar-bg);
            color: var(--pillar-text);
            border: 1px solid rgba(0,0,0,0.06);
            border-radius: 20px; padding: 36px 28px 32px;
            cursor: pointer;
            transition: transform 0.4s cubic-bezier(0.25,0.46,0.45,0.94),
                        box-shadow 0.4s cubic-bezier(0.25,0.46,0.45,0.94),
                        border-color 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
            overflow: hidden; box-shadow: var(--shadow);
        }
        .feature-card::before {
            content: ''; position: absolute;
            top: 0; left: 20%; width: 60%; height: 3px;
            border-radius: 0 0 50% 50%;
            background: var(--accent);
            transition: all 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
            opacity: 0;
        }
        .feature-card .glow-orb {
            position: absolute; width: 90px; height: 90px; border-radius: 50%;
            top: -20px; right: -20px;
            background: var(--accent); filter: blur(40px);
            opacity: 0; transition: opacity 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
            pointer-events: none; z-index: 0;
        }
        .feature-card .icon-wrap {
            position: relative; z-index: 1;
            width: 56px; height: 56px; border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.6rem; margin-bottom: 22px;
            transition: transform 0.4s cubic-bezier(0.25,0.46,0.45,0.94),
                        box-shadow 0.4s cubic-bezier(0.25,0.46,0.45,0.94),
                        background 0.4s cubic-bezier(0.25,0.46,0.45,0.94);
            background: rgba(0,0,0,0.04); color: var(--accent);
        }
        .feature-card h3 { position: relative; z-index: 1; font-size: 1.2rem; font-weight: 650; color: var(--pillar-text); margin-bottom: 10px; }
        .feature-card p { position: relative; z-index: 1; color: var(--pillar-text); opacity: 0.8; font-size: 0.9rem; line-height: 1.55; }

        .feature-card:hover { transform: translateY(-10px); border-color: rgba(0,0,0,0.14); box-shadow: 0 24px 50px rgba(0,0,0,0.08); }
        .feature-card:hover::before { opacity: 1; left: 10%; width: 80%; }
        .feature-card:hover .glow-orb { opacity: 0.4; }
        .feature-card:hover .icon-wrap { transform: scale(1.08) rotate(-5deg); background: rgba(79,70,229,0.1); box-shadow: 0 0 30px rgba(79,70,229,0.3); }

        /* ========== PRODUCTS ========== */
        .section-head {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px;
        }
        .section-head h2 { font-size: 1.6rem; font-weight: 700; }
        .clear-filter { background: var(--fog); color: var(--ink); padding: 6px 14px; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 0.8rem; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .product-card {
            background: var(--white); border-radius: var(--radius); overflow: hidden;
            box-shadow: var(--shadow); transition: transform 0.2s, box-shadow 0.2s;
        }
        .product-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
        .product-img { width: 100%; aspect-ratio: 1; overflow: hidden; position: relative; }
        .product-img a { display: block; }
        .product-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s; }
        .product-card:hover .product-img img { transform: scale(1.03); }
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
        .card-actions { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-icon {
            width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center;
            justify-content: center; border: 1px solid #ddd; background: #fff;
            color: var(--ink); cursor: pointer; transition: all 0.2s;
        }
        .btn-icon:hover { background: var(--accent); color: #fff; border-color: var(--accent); }
        .btn-icon.wishlisted { background: #ffebee; color: #d32f2f; border-color: #d32f2f; }
        .btn-add {
            flex: 1; padding: 9px 12px; background: var(--ink); color: #fff;
            border: none; border-radius: 50px; font-weight: 600; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 5px;
            font-size: 0.8rem; transition: background 0.2s;
        }
        .btn-add:hover { background: var(--accent); }
        .btn-buy { background: var(--accent); }
        .btn-buy:hover { filter: brightness(0.9); }

        /* ========== TRUST BAR ========== */
        .trust {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 16px 24px;
            padding: 24px 0; border-top: 1px solid rgba(0,0,0,0.06);
            background: <?php echo $trustBg; ?>; color: <?php echo $trustText; ?>;
            font-size: 0.85rem;
        }
        .trust-item { display: flex; align-items: center; gap: 8px; text-decoration: none; color: inherit; }

        /* ========== EMPTY ========== */
        .empty { text-align: center; padding: 60px; color: #999; }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 768px) {
            .search-desktop { display: none; }
            .search-mobile { display: block; }
            .product-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .card-name { font-size: 0.85rem; }
            .btn-add span { display: none; }
            .cat-dropdown-btn span { display: none; }
            .cat-dropdown-btn { padding: 8px 10px; }
        }
        @media (max-width: 400px) {
            .nav-btn span { display: none; }
            .product-grid { gap: 8px; }
        }
    </style>
</head>
<body>

<?php include 'translate.php'; ?>

<!-- HEADER -->
<nav class="nav">
    <div class="nav-inner">
        <a href="<?php echo $homePage ?? 'builder.php'; ?>" class="logo">
            <?php if (!empty($settings['logo_image'])): ?>
                <img src="uploads/<?php echo htmlspecialchars($settings['logo_image']); ?>" alt="<?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($settings['site_name'] ?? 'Store'); ?>
            <?php endif; ?>
        </a>

        <div class="cat-dropdown" id="catDropdown">
            <button class="cat-dropdown-btn" id="catDropdownBtn">
                <i class="fa-solid fa-grid-2"></i> <span>Categories</span> <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="cat-dropdown-menu" id="catDropdownMenu">
                <a href="<?php echo $homePage ?? 'builder.php'; ?>" class="<?php echo empty($category) && empty($search) ? 'active' : ''; ?>">All Products</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?php echo urlencode($cat); ?>" class="<?php echo $category === $cat ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat); ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="search-desktop">
            <form action="<?php echo $homePage ?? 'builder.php'; ?>" method="get">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                <?php if (!empty($category)): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>"><?php endif; ?>
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
        <div class="nav-actions">
            <a href="wishlist.php" class="nav-btn wishlist">
                <i class="fa-regular fa-heart"></i> <span>Wishlist</span>
                <span class="badge wishlist-badge"><?php echo $wishlistCount; ?></span>
            </a>
            <a href="cart.php" class="nav-btn cart">
                <i class="fa-solid fa-bag-shopping"></i> <span>Cart</span>
                <span class="badge cart-badge"><?php echo $cartCount; ?></span>
            </a>
        </div>
    </div>
</nav>

<!-- MOBILE SEARCH -->
<div class="search-mobile">
    <form action="<?php echo $homePage ?? 'builder.php'; ?>" method="get">
        <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
        <?php if (!empty($category)): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>"><?php endif; ?>
        <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>
</div>

<div class="page">

<!-- ========== POLAROID HERO ========== -->
<section class="hero">
    <div class="hero-content">
        <?php if (!empty($heroBadge)): ?>
            <span class="hero-badge"><?php echo htmlspecialchars($heroBadge); ?></span>
        <?php endif; ?>
        <h1><?php echo $heroTitle; ?></h1>
        <p><?php echo htmlspecialchars($heroSubtitle); ?></p>
        <div class="hero-buttons">
            <a href="#products" class="btn-primary">
                <?php echo htmlspecialchars($heroBtnPrimary); ?> <span>→</span>
            </a>
            <?php if ($showFeaturedSection && !empty($featured)): ?>
                <a href="#deals" class="btn-outline">
                    <i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($heroBtnOutline); ?>
                </a>
            <?php endif; ?>
            <?php if (!empty($settings['whatsapp_number'])): ?>
                <a href="https://wa.me/<?php echo urlencode($settings['whatsapp_number']); ?>" target="_blank" rel="noopener" class="btn-outline">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-visual">
        <div class="polaroid-stack">
            <div class="stack-glow"></div>
            <?php $i = 1; foreach ($heroProducts as $hp): 
                $imgSrc = ($hp && !empty($hp['image'])) ? 'uploads/' . $hp['image'] : 'https://via.placeholder.com/400x300/1e1e32/aaa?text=Product';
                $alt = $hp ? htmlspecialchars($hp['name']) : 'Product';
            ?>
            <div class="polaroid polaroid-<?php echo $i; ?>">
                <img src="<?php echo $imgSrc; ?>" alt="<?php echo $alt; ?>" loading="lazy">
            </div>
            <?php $i++; endforeach; ?>
        </div>
    </div>
</section>

<!-- ========== SPECIAL OFFERS (DEALS) ========== -->
<?php if ($showFeaturedSection && !empty($featured)): ?>
<section class="deals-section" id="deals">
    <div class="section-head">
        <h2>🏷️ Special Offers</h2>
        <a href="deals.php" style="font-size:0.85rem; color:var(--accent); text-decoration:none; font-weight:600;">View all →</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featured as $p):
            $disc = ($p['discount'] ?? 0) > 0 ? $p['price'] * (1 - $p['discount'] / 100) : $p['price'];
            $img  = !empty($p['image']) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/400/f1f5f9/94a3b8?text=Product';
            $isWishlisted = in_array(($p['id'] ?? 0), $_SESSION['wishlist'] ?? []);
        ?>
        <div class="product-card">
            <div class="product-img">
                <a href="product.php?id=<?php echo $p['id'] ?? 0; ?>">
                    <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" loading="lazy">
                </a>
                <span class="discount">-<?php echo (int)($p['discount'] ?? 0); ?>%</span>
            </div>
            <div class="card-body">
                <div class="card-category"><?php echo htmlspecialchars($p['category'] ?? 'General'); ?></div>
                <div class="card-name"><?php echo htmlspecialchars($p['name']); ?></div>
                <div class="card-price">
                    <span class="old"><?php echo $currencySymbol . number_format($p['price'], 2); ?></span>
                    <?php echo $currencySymbol . number_format($disc, 2); ?>
                </div>
                <div class="card-actions">
                    <button class="btn-icon wishlist-toggle <?php echo $isWishlisted ? 'wishlisted' : ''; ?>" data-product-id="<?php echo $p['id'] ?? 0; ?>" type="button">
                        <i class="fa-<?php echo $isWishlisted ? 'solid' : 'regular'; ?> fa-heart"></i>
                    </button>
                    <a href="product.php?id=<?php echo $p['id'] ?? 0; ?>" class="btn-icon"><i class="fa-regular fa-eye"></i></a>
                    <button class="btn-add" type="button"><i class="fa-solid fa-cart-shopping"></i> <span>Add</span></button>
                    <button class="btn-add btn-buy" type="button"><i class="fa-solid fa-bolt"></i> <span>Buy</span></button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
        
<!-- ========== FEATURE CARDS (PILLARS) ========== -->
<div class="cards-grid">
    <?php for ($i = 1; $i <= 4; $i++):
        $icon     = $settings["pillar{$i}_icon"] ?? '';
        $title    = $settings["pillar{$i}_title"] ?? '';
        $subtitle = $settings["pillar{$i}_subtitle"] ?? '';
        $isFA = preg_match('/^fa[a-z-]+ /', $icon);
    ?>
    <div class="feature-card">
        <div class="glow-orb"></div>
        <div class="icon-wrap">
            <?php echo $isFA ? "<i class='" . htmlspecialchars($icon) . "'></i>" : htmlspecialchars($icon); ?>
        </div>
        <h3><?php echo htmlspecialchars($title); ?></h3>
        <p><?php echo htmlspecialchars($subtitle); ?></p>
    </div>
    <?php endfor; ?>
</div>

<!-- ========== ALL PRODUCTS ========== -->
<section id="products">
    <div class="section-head">
        <h2><?php echo !empty($search) ? 'Search results' : (!empty($category) ? htmlspecialchars($category) : 'All products'); ?></h2>
        <?php if (!empty($search) || !empty($category)): ?>
            <a href="<?php echo $homePage ?? 'builder.php'; ?>" class="clear-filter">Clear filter</a>
        <?php endif; ?>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty"><p>No products found.</p></div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p):
                $disc = ($p['discount'] ?? 0) > 0 ? $p['price'] * (1 - $p['discount']/100) : $p['price'];
                $img  = !empty($p['image']) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/400/f1f5f9/94a3b8?text=Product';
                $isWishlisted = in_array(($p['id'] ?? 0), $_SESSION['wishlist'] ?? []);
            ?>
            <div class="product-card">
                <div class="product-img">
                    <a href="product.php?id=<?php echo $p['id'] ?? 0; ?>">
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" loading="lazy">
                    </a>
                    <?php if (($p['discount'] ?? 0) > 0): ?><span class="discount">-<?php echo (int)$p['discount']; ?>%</span><?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="card-category"><?php echo htmlspecialchars($p['category'] ?? 'General'); ?></div>
                    <div class="card-name"><?php echo htmlspecialchars($p['name']); ?></div>
                    <div class="card-price">
                        <?php if (($p['discount'] ?? 0) > 0): ?><span class="old"><?php echo $currencySymbol . number_format($p['price'], 2); ?></span><?php endif; ?>
                        <?php echo $currencySymbol . number_format($disc, 2); ?>
                    </div>
                    <div class="card-actions">
                        <button class="btn-icon wishlist-toggle <?php echo $isWishlisted ? 'wishlisted' : ''; ?>" data-product-id="<?php echo $p['id'] ?? 0; ?>" type="button">
                            <i class="fa-<?php echo $isWishlisted ? 'solid' : 'regular'; ?> fa-heart"></i>
                        </button>
                        <a href="product.php?id=<?php echo $p['id'] ?? 0; ?>" class="btn-icon"><i class="fa-regular fa-eye"></i></a>
                        <button class="btn-add" type="button"><i class="fa-solid fa-cart-shopping"></i> <span>Add</span></button>
                        <button class="btn-add btn-buy" type="button"><i class="fa-solid fa-bolt"></i> <span>Buy</span></button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- ========== TRUST BAR ========== -->
<div class="trust">
    <?php if (!empty($settings['whatsapp_number'])): ?>
        <a href="https://wa.me/<?php echo urlencode($settings['whatsapp_number']); ?>" target="_blank" rel="noopener" class="trust-item"><i class="fa-brands fa-whatsapp" style="color:#25D366;"></i> WhatsApp</a>
    <?php endif; ?>
    <?php if (!empty($settings['facebook_url'])): ?>
        <a href="<?php echo htmlspecialchars($settings['facebook_url']); ?>" target="_blank" rel="noopener" class="trust-item"><i class="fa-brands fa-facebook-f" style="color:#1877F2;"></i> Facebook</a>
    <?php endif; ?>
    <?php if (!empty($settings['instagram_url'])): ?>
        <a href="<?php echo htmlspecialchars($settings['instagram_url']); ?>" target="_blank" rel="noopener" class="trust-item"><i class="fa-brands fa-instagram" style="color:#E4405F;"></i> Instagram</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= 4; $i++): ?>
        <div class="trust-item"><i class="<?php echo htmlspecialchars($settings["trust{$i}_icon"] ?? ''); ?>"></i> <?php echo htmlspecialchars($settings["trust{$i}_text"] ?? ''); ?></div>
    <?php endfor; ?>
</div>

</div><!-- /page -->

<script>
// Categories dropdown
document.getElementById('catDropdownBtn').addEventListener('click', function(e) {
    e.stopPropagation();
    document.getElementById('catDropdown').classList.toggle('open');
});
document.addEventListener('click', function() {
    document.getElementById('catDropdown').classList.remove('open');
});

// Wishlist toggle
document.querySelectorAll('.wishlist-toggle').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var productId = this.getAttribute('data-product-id');
        if (!productId || productId == '0') return; // ignore sample products
        var isWishlisted = this.classList.contains('wishlisted');
        var action = isWishlisted ? 'remove' : 'add';
        fetch('wishlist_actions.php?action=' + action + '&id=' + productId + '&ajax=1')
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.status === 'ok') {
                    if (action === 'add') {
                        btn.classList.add('wishlisted');
                        btn.querySelector('i').className = 'fa-solid fa-heart';
                    } else {
                        btn.classList.remove('wishlisted');
                        btn.querySelector('i').className = 'fa-regular fa-heart';
                    }
                    document.querySelectorAll('.wishlist-badge').forEach(function(b) { b.textContent = data.wishlist; });
                    document.querySelectorAll('.cart-badge').forEach(function(b) { b.textContent = data.cart; });
                }
            });
    });
});

// Add to cart buttons
document.querySelectorAll('.btn-add').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var productCard = this.closest('.product-card');
        if (!productCard) return;
        var wishlistBtn = productCard.querySelector('.wishlist-toggle');
        if (!wishlistBtn) return;
        var productId = wishlistBtn.getAttribute('data-product-id');
        if (!productId || productId == '0') return; // ignore sample products
        var isBuyNow = this.classList.contains('btn-buy');
        
        fetch('cart_actions.php?action=add&id=' + productId + '&ajax=1')
            .then(function(res) { return res.json(); })
            .then(function(data) {
                document.querySelectorAll('.cart-badge').forEach(function(b) { b.textContent = data.cart; });
                document.querySelectorAll('.wishlist-badge').forEach(function(b) { b.textContent = data.wishlist; });
                if (isBuyNow) {
                    window.location.href = 'checkout.php';
                }
            });
    });
});
</script>

</body>
</html>