<?php
error_reporting(0);
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }

require_once 'client_auth.php';

// --- Client download limit check ---
if (isset($_SESSION['client_access'])) {
    $code = $_SESSION['client_access'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE access_code = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$code]);
    $user = $stmt->fetch();
    if ($user && $user['downloads_used'] >= $user['downloads_limit']) {
        die("Download limit reached. Please contact us to renew your access.");
    }
}

// --- Load user's private settings ---
$settings = $_SESSION['user_settings'] ?? [];
if (empty($settings)) {
    die("No settings found. Please customize your store first.");
}

// Extract settings with defaults
$s = $settings;
$s['primary_color']     = $s['primary_color']     ?? '#4f46e5';
$s['hero_bg_color']     = $s['hero_bg_color']     ?? '#0f0f1a';
$s['hero_text_color']   = $s['hero_text_color']   ?? '#e8e8f0';
$s['body_bg_color']     = $s['body_bg_color']     ?? '#f8fafc';
$s['body_text_color']   = $s['body_text_color']   ?? '#1e293b';
$s['header_bg_color']   = $s['header_bg_color']   ?? '#ffffff';
$s['header_text_color'] = $s['header_text_color'] ?? '#1e293b';
$s['currency_symbol']   = $s['currency_symbol']   ?? '$';
$s['pillars_bg']        = $s['pillars_bg']        ?? '#ffffff';
$s['pillars_text']      = $s['pillars_text']      ?? '#1e293b';
$s['trust_bg']          = $s['trust_bg']          ?? 'transparent';
$s['trust_text']        = $s['trust_text']        ?? '#64748b';
$s['site_name']         = $s['site_name']         ?? 'My Store';
$s['hero_badge']        = $s['hero_badge']        ?? '';
$s['hero_title']        = $s['hero_title']        ?? 'Welcome';
$s['hero_subtitle']     = $s['hero_subtitle']     ?? '';
$s['hero_btn_primary']  = $s['hero_btn_primary']  ?? 'Shop now';
$s['hero_btn_outline']  = $s['hero_btn_outline']  ?? 'Deals';
$s['whatsapp_number']   = $s['whatsapp_number']   ?? '';
$s['facebook_url']      = $s['facebook_url']      ?? '';
$s['instagram_url']     = $s['instagram_url']     ?? '';
$s['logo_image']        = $s['logo_image']        ?? '';

for ($i = 1; $i <= 4; $i++) {
    $s["pillar{$i}_icon"]     = $s["pillar{$i}_icon"]     ?? '✨';
    $s["pillar{$i}_title"]    = $s["pillar{$i}_title"]    ?? 'Feature';
    $s["pillar{$i}_subtitle"] = $s["pillar{$i}_subtitle"] ?? '';
    $s["trust{$i}_icon"]      = $s["trust{$i}_icon"]      ?? 'fa-solid fa-check';
    $s["trust{$i}_text"]      = $s["trust{$i}_text"]      ?? '';
}

// Products
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();

// Create temp folder
$storeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $s['site_name']);
$tempDir = sys_get_temp_dir() . '/' . $storeName . '_html/';

// Clean old
if (file_exists($tempDir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? @rmdir($f->getRealPath()) : @unlink($f->getRealPath()); }
    @rmdir($tempDir);
}
mkdir($tempDir, 0777, true);
mkdir($tempDir . 'uploads', 0777, true);

// Logo
if (!empty($s['logo_image']) && file_exists('uploads/' . $s['logo_image'])) {
    copy('uploads/' . $s['logo_image'], $tempDir . 'uploads/' . $s['logo_image']);
} else {
    file_put_contents($tempDir . 'uploads/placeholder.txt', 'Place your product images here.');
}

// HTML template function
function makePage($title, $body, $s) {
    $logoHtml = !empty($s['logo_image']) 
        ? '<img src="uploads/' . htmlspecialchars($s['logo_image']) . '" alt="" style="height:30px;">' 
        : htmlspecialchars($s['site_name']);
    
    $w = !empty($s['whatsapp_number']) ? '<a href="https://wa.me/' . urlencode($s['whatsapp_number']) . '" target="_blank" rel="noopener" class="trust-item"><i class="fa-brands fa-whatsapp" style="color:#25D366;"></i> WhatsApp</a>' : '';
    $f = !empty($s['facebook_url']) ? '<a href="' . htmlspecialchars($s['facebook_url']) . '" target="_blank" rel="noopener" class="trust-item"><i class="fa-brands fa-facebook-f" style="color:#1877F2;"></i> Facebook</a>' : '';
    $ig = !empty($s['instagram_url']) ? '<a href="' . htmlspecialchars($s['instagram_url']) . '" target="_blank" rel="noopener" class="trust-item"><i class="fa-brands fa-instagram" style="color:#E4405F;"></i> Instagram</a>' : '';
    
    $trustItems = '';
    for ($i = 1; $i <= 4; $i++) {
        $trustItems .= '<div class="trust-item"><i class="' . htmlspecialchars($s["trust{$i}_icon"]) . '"></i> ' . htmlspecialchars($s["trust{$i}_text"]) . '</div>';
    }
    
    return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($title) . '</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: ' . $s['primary_color'] . ';
            --hero-bg: ' . $s['hero_bg_color'] . ';
            --hero-text: ' . $s['hero_text_color'] . ';
            --body-bg: ' . $s['body_bg_color'] . ';
            --body-text: ' . $s['body_text_color'] . ';
            --header-bg: ' . $s['header_bg_color'] . ';
            --header-text: ' . $s['header_text_color'] . ';
            --pillar-bg: ' . $s['pillars_bg'] . ';
            --pillar-text: ' . $s['pillars_text'] . ';
            --accent: var(--primary);
            --fog: #f1f5f9;
            --white: #ffffff;
            --ink: #1e293b;
            --radius: 16px;
            --font: "Inter", sans-serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: var(--font); background: var(--body-bg); color: var(--body-text); padding-top: 64px; }
        .nav { background: var(--header-bg); color: var(--header-text); position: fixed; top: 0; left: 0; right: 0; z-index: 200; height: 64px; display: flex; align-items: center; border-bottom: 1px solid rgba(0,0,0,0.06); padding: 0 20px; }
        .nav .logo { font-weight: 700; font-size: 1.3rem; }
        .page { max-width: 1200px; margin: 0 auto; padding: 24px 20px 50px; }
        .hero { background: var(--hero-bg); color: var(--hero-text); border-radius: var(--radius); padding: 48px 32px; margin-bottom: 32px; text-align: center; }
        .hero h1 { font-size: 2.5rem; font-weight: 800; margin-bottom: 12px; }
        .hero h1 em { color: var(--accent); font-style: normal; }
        .hero p { opacity: 0.8; font-size: 1.1rem; margin-bottom: 24px; }
        .btn { display: inline-block; padding: 12px 24px; border-radius: 50px; background: var(--accent); color: #fff; text-decoration: none; font-weight: 600; }
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 36px; }
        .card { background: var(--pillar-bg); color: var(--pillar-text); padding: 20px; border-radius: var(--radius); text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .card .icon { font-size: 2rem; margin-bottom: 10px; }
        .card h3 { font-weight: 700; margin-bottom: 5px; }
        .card p { font-size: 0.85rem; opacity: 0.8; }
        .products { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .product { background: var(--white); border-radius: var(--radius); overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .product img { width: 100%; aspect-ratio: 1; object-fit: cover; }
        .product .info { padding: 14px; }
        .product .name { font-weight: 700; margin-bottom: 6px; }
        .product .price { font-weight: 700; font-size: 1.1rem; color: var(--accent); }
        .trust { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px 24px; padding: 24px 0; border-top: 1px solid rgba(0,0,0,0.06); font-size: 0.85rem; color: ' . $s['trust_text'] . '; }
        .trust-item { display: flex; align-items: center; gap: 8px; text-decoration: none; color: inherit; }
        @media (max-width: 768px) { .cards { grid-template-columns: repeat(2, 1fr); } .hero h1 { font-size: 1.8rem; } }
    </style>
</head>
<body>
    <nav class="nav"><div class="logo">' . $logoHtml . '</div></nav>
    <div class="page">' . $body . '
        <div class="trust">' . $w . $f . $ig . $trustItems . '</div>
    </div>
</body>
</html>';
}

// ---- BUILD PAGES ----

// Index
$indexBody = '';
if (!empty($s['hero_badge'])) {
    $indexBody .= '<div class="hero"><div style="display:inline-block;background:var(--accent);color:#fff;padding:5px 14px;border-radius:50px;font-size:0.75rem;margin-bottom:15px;">' . htmlspecialchars($s['hero_badge']) . '</div>';
} else {
    $indexBody .= '<div class="hero">';
}
$indexBody .= '<h1>' . $s['hero_title'] . '</h1><p>' . htmlspecialchars($s['hero_subtitle']) . '</p><a href="#" class="btn">' . htmlspecialchars($s['hero_btn_primary']) . '</a></div>';
$indexBody .= '<div class="cards">';
for ($i = 1; $i <= 4; $i++) {
    $indexBody .= '<div class="card"><div class="icon">' . htmlspecialchars($s["pillar{$i}_icon"]) . '</div><h3>' . htmlspecialchars($s["pillar{$i}_title"]) . '</h3><p>' . htmlspecialchars($s["pillar{$i}_subtitle"]) . '</p></div>';
}
$indexBody .= '</div>';
if (!empty($products)) {
    $indexBody .= '<h2 style="margin-bottom:16px;">Our Products</h2><div class="products">';
    foreach ($products as $p) {
        $disc = $p['discount'] > 0 ? $p['price'] * (1 - $p['discount']/100) : $p['price'];
        $img = !empty($p['image']) ? 'uploads/' . $p['image'] : 'https://via.placeholder.com/400/f1f5f9/aaa';
        $indexBody .= '<div class="product"><img src="' . $img . '" alt=""><div class="info"><div class="name">' . htmlspecialchars($p['name']) . '</div><div class="price">' . $s['currency_symbol'] . number_format($disc, 2) . '</div></div></div>';
    }
    $indexBody .= '</div>';
}
file_put_contents($tempDir . 'index.html', makePage($s['site_name'] . ' - Home', $indexBody, $s));

// Cart
file_put_contents($tempDir . 'cart.html', makePage($s['site_name'] . ' - Cart', '<h1>🛒 Your Cart</h1><div style="text-align:center;padding:60px;background:#fff;border-radius:16px;"><i class="fa-solid fa-bag-shopping" style="font-size:3rem;color:#ccc;"></i><p style="color:#999;margin-top:16px;">Your cart is empty.</p></div>', $s));

// Wishlist
file_put_contents($tempDir . 'wishlist.html', makePage($s['site_name'] . ' - Wishlist', '<h1>❤️ My Wishlist</h1><div style="text-align:center;padding:60px;background:#fff;border-radius:16px;"><i class="fa-regular fa-heart" style="font-size:3rem;color:#ccc;"></i><p style="color:#999;margin-top:16px;">Your wishlist is empty.</p></div>', $s));

// Checkout
file_put_contents($tempDir . 'checkout.html', makePage($s['site_name'] . ' - Checkout', '<h1>🛍️ Checkout</h1><div style="background:#fff;border-radius:16px;padding:30px;"><p style="color:#999;">Your cart is empty.</p><form style="margin-top:20px;"><input type="text" placeholder="Name *" style="width:100%;padding:10px;margin-bottom:12px;border:1px solid #ddd;border-radius:8px;" disabled><input type="tel" placeholder="Phone *" style="width:100%;padding:10px;margin-bottom:12px;border:1px solid #ddd;border-radius:8px;" disabled><button style="background:var(--accent);color:#fff;border:none;padding:12px 24px;border-radius:50px;font-weight:600;" disabled>Send Order</button></form></div>', $s));

// Product
file_put_contents($tempDir . 'product.html', makePage($s['site_name'] . ' - Product', '<h1>Sample Product</h1><div style="display:flex;gap:20px;flex-wrap:wrap;background:#fff;border-radius:16px;padding:30px;"><div style="width:200px;height:200px;background:#eee;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:4rem;">📦</div><div><h2>Product Name</h2><p style="font-size:1.5rem;color:var(--accent);margin:10px 0;">' . $s['currency_symbol'] . '49.99</p><p>Sample product description.</p><a href="#" class="btn" style="display:inline-block;margin-top:16px;">Add to Cart</a></div></div>', $s));

// Orders
file_put_contents($tempDir . 'orders.html', makePage($s['site_name'] . ' - Orders', '<h1>📦 Orders</h1><div style="text-align:center;padding:60px;background:#fff;border-radius:16px;"><i class="fa-solid fa-inbox" style="font-size:3rem;color:#ccc;"></i><p style="color:#999;margin-top:16px;">No orders yet.</p></div>', $s));

// Admin
file_put_contents($tempDir . 'admin.html', makePage($s['site_name'] . ' - Admin', '<h1>🛠️ Admin Panel</h1><div style="background:#fff;border-radius:16px;padding:30px;"><p style="text-align:center;color:#999;">Static preview. The real admin panel works on the PHP version.</p></div>', $s));

// README
file_put_contents($tempDir . 'README.txt', strtoupper($s['site_name']) . " - STATIC HTML VERSION\n\nOpen index.html in any browser.\nAll colors and text are customized.\n\nFor a working store, use the PHP version.");

// --- Create ZIP ---
$zipName = $storeName . '_html.zip';
if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $zip->addFile($file->getRealPath(), str_replace($tempDir, '', $file->getRealPath()));
        }
        $zip->close();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipName));
        readfile($zipName);
        @unlink($zipName);
    }
}

// Cleanup
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $f) { $f->isDir() ? @rmdir($f->getRealPath()) : @unlink($f->getRealPath()); }
@rmdir($tempDir);