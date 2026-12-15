<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

require_once 'client_auth.php';

// --- WHICH PAGE TO PREVIEW ---
$page = $_GET['page'] ?? 'index';
$validPages = ['index', 'cart', 'wishlist', 'checkout', 'product', 'orders'];
$page = in_array($page, $validPages) ? $page : 'index';

// --- OVERRIDE SETTINGS WITH PREVIEW DATA ---
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
if (!empty($_SESSION['preview_settings'])) {
    $settings = array_merge($settings, $_SESSION['preview_settings']);
}

// Re-extract all variables (same as builder.php)
$primaryColor    = $settings['primary_color']    ?? '#4f46e5';
$heroBgColor     = $settings['hero_bg_color']     ?? '#0f0f1a';
$heroTextColor   = $settings['hero_text_color']   ?? '#e8e8f0';
$bodyBgColor     = $settings['body_bg_color']     ?? '#f8fafc';
$bodyTextColor   = $settings['body_text_color']   ?? '#1e293b';
$headerBgColor   = $settings['header_bg_color']   ?? '#ffffff';
$headerTextColor = $settings['header_text_color'] ?? '#1e293b';
$currencySymbol  = $settings['currency_symbol']   ?? '$';
$pillarsBg       = $settings['pillars_bg']        ?? '#ffffff';
$pillarsText     = $settings['pillars_text']      ?? '#1e293b';
$trustBg         = $settings['trust_bg']          ?? 'transparent';
$trustText       = $settings['trust_text']        ?? '#64748b';
$heroBadge       = $settings['hero_badge']        ?? '';
$heroTitle       = $settings['hero_title']        ?? 'Preview Mode';
$heroSubtitle    = $settings['hero_subtitle']     ?? '';
$heroBtnPrimary  = $settings['hero_btn_primary']  ?? 'Shop now';
$heroBtnOutline  = $settings['hero_btn_outline']  ?? 'Deals';
$showDeals       = ($settings['show_deals'] ?? '1') == '1';
$siteName        = $settings['site_name']         ?? 'Preview Store';

// Categories
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// Products – uses sample products if database is empty
$products = getProducts($pdo);

// Featured
$featuredIds = array_filter(explode(',', $settings['featured_product_ids'] ?? ''));
$featured = [];
if ($showDeals) {
    if (!empty($featuredIds)) {
        $ids = implode(',', array_map('intval', $featuredIds));
        $featStmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids) ORDER BY created_at DESC");
        $featured = $featStmt->fetchAll();
    } else {
        $featStmt = $pdo->query("SELECT * FROM products WHERE discount > 0 ORDER BY created_at DESC LIMIT 4");
        $featured = $featStmt->fetchAll();
    }
}

// Cart & wishlist counts
$cartCount     = array_sum($_SESSION['cart'] ?? []);
$wishlistCount = count($_SESSION['wishlist'] ?? []);

// Hero polaroid images
$heroProducts = [];
foreach ($products as $p) {
    if (!empty($p['image'])) { $heroProducts[] = $p; if (count($heroProducts) >= 3) break; }
}
while (count($heroProducts) < 3) {
    $remaining = array_slice($products, count($heroProducts));
    if (empty($remaining)) break;
    $heroProducts[] = $remaining[0];
}
while (count($heroProducts) < 3) { $heroProducts[] = null; }

// Filter
$category = $_GET['category'] ?? '';
$search   = $_GET['search'] ?? '';
$showFeaturedSection = $showDeals && empty($search) && empty($category);

// Cart data (for cart/checkout pages)
$cart_items = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $cartProducts = $stmt->fetchAll();
    foreach ($cartProducts as $prod) {
        $qty = $_SESSION['cart'][$prod['id']];
        $discounted = $prod['discount'] > 0 ? $prod['price'] * (1 - $prod['discount']/100) : $prod['price'];
        $subtotal = $discounted * $qty;
        $cart_items[] = ['product' => $prod, 'quantity' => $qty, 'discounted_price' => $discounted, 'subtotal' => $subtotal];
        $total += $subtotal;
    }
}

// Wishlist data
$wishlistItems = [];
if (!empty($_SESSION['wishlist'])) {
    $wishIds = $_SESSION['wishlist'];
    $placeholders = implode(',', array_fill(0, count($wishIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($wishIds);
    $wishlistItems = $stmt->fetchAll();
}

// Orders data
$orderRows = $pdo->query("SELECT o.id AS order_id, o.customer_name, o.customer_phone, o.customer_email, o.customer_message, o.total, o.status, o.created_at, oi.product_name, oi.quantity, oi.price, oi.subtotal FROM orders o LEFT JOIN order_items oi ON o.id = oi.order_id ORDER BY o.created_at DESC, oi.id ASC")->fetchAll();
$orders = [];
foreach ($orderRows as $row) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = ['id' => $oid, 'customer_name' => $row['customer_name'], 'customer_phone' => $row['customer_phone'], 'customer_email' => $row['customer_email'], 'customer_message' => $row['customer_message'], 'total' => $row['total'], 'status' => $row['status'], 'created_at' => $row['created_at'], 'items' => []];
    }
    if ($row['product_name'] !== null) {
        $orders[$oid]['items'][] = ['product_name' => $row['product_name'], 'quantity' => $row['quantity'], 'price' => $row['price'], 'subtotal' => $row['subtotal']];
    }
}

// Pick first product for product detail – uses sample if needed
$firstProduct = !empty($products) ? $products[0] : getSampleProducts()[0];
$product = $firstProduct;
$productId = $firstProduct['id'] ?? 0;
$additionalImages = (!empty($firstProduct['additional_images']) && is_string($firstProduct['additional_images'])) ? json_decode($firstProduct['additional_images'], true) : [];
$discountedPrice = ($firstProduct['discount'] ?? 0) > 0 ? $firstProduct['price'] * (1 - $firstProduct['discount']/100) : $firstProduct['price'];
$shipping = !empty($firstProduct['shipping_price']) ? $currencySymbol . number_format($firstProduct['shipping_price'], 2) : 'Free shipping';
$isWishlisted = in_array($productId, $_SESSION['wishlist'] ?? []);

// Now include the actual page file
ob_start();
if ($page === 'index') {
    include 'builder.php';
} elseif ($page === 'cart') {
    include 'cart.php';
} elseif ($page === 'wishlist') {
    include 'wishlist.php';
} elseif ($page === 'checkout') {
    include 'checkout.php';
} elseif ($page === 'product') {
    include 'product.php';
} elseif ($page === 'orders') {
    include 'orders.php';
}
echo ob_get_clean();