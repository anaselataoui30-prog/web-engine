<!-- header.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopVue – My Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ============ RESET & BASE ============ */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --header-bg: #ffffff; --header-top-bg: #1a1a2e; --header-top-text: #e0e0e0;
            --primary: #ff6b35; --primary-hover: #e55a2b; --primary-light: #fff4ef;
            --text-dark: #1a1a2e; --text-medium: #4a4a5a; --text-light: #7a7a8a;
            --border-color: #e8e8ef; --border-light: #f0f0f5; --bg-light: #fafafc;
            --white: #ffffff; --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.06); --shadow-lg: 0 8px 30px rgba(0,0,0,0.10);
            --shadow-xl: 0 20px 50px rgba(0,0,0,0.14);
            --radius-sm: 6px; --radius-md: 10px; --radius-lg: 16px; --radius-full: 50px;
            --transition-fast: 0.18s ease; --transition-smooth: 0.25s cubic-bezier(0.4,0,0.2,1);
            --font-family: 'Inter', sans-serif;
            --header-height: 68px; --top-bar-height: 38px; --max-width: 1320px;
        }
        body {
            font-family: var(--font-family); background: #f5f5f8; color: var(--text-dark);
            line-height: 1.5; -webkit-font-smoothing: antialiased;
            padding-top: calc(var(--top-bar-height) + var(--header-height));
        }
        /* ============ TOP BAR ============ */
        .header-top-bar {
            background: var(--header-top-bg); color: var(--header-top-text); font-size: 0.8rem;
            font-weight: 500; height: var(--top-bar-height); position: fixed; top: 0; left: 0; right: 0;
            z-index: 1001; display: flex; align-items: center;
        }
        .header-top-bar .top-bar-inner {
            max-width: var(--max-width); width: 100%; margin: 0 auto; padding: 0 28px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .top-bar-left, .top-bar-right { display: flex; align-items: center; gap: 16px; }
        .top-bar-left span { display: flex; align-items: center; gap: 6px; white-space: nowrap; }
        .top-bar-left span i { color: var(--primary); font-size: 0.7rem; }
        .top-bar-right a {
            color: var(--header-top-text); text-decoration: none; font-size: 0.78rem;
            transition: color var(--transition-fast); white-space: nowrap;
        }
        .top-bar-right a:hover { color: var(--primary); }
        .top-bar-divider { width: 1px; height: 14px; background: rgba(255,255,255,0.2); border-radius: 1px; }
        .lang-selector {
            background: transparent; border: none; color: var(--header-top-text);
            font-family: var(--font-family); font-size: 0.78rem; cursor: pointer; font-weight: 500;
        }
        .lang-selector:hover { color: var(--primary); }
        /* ============ MAIN HEADER ============ */
        .site-header {
            background: var(--header-bg); height: var(--header-height); position: fixed;
            top: var(--top-bar-height); left: 0; right: 0; z-index: 1000; display: flex;
            align-items: center; box-shadow: var(--shadow-sm); border-bottom: 1px solid var(--border-color);
            transition: box-shadow var(--transition-smooth);
        }
        .site-header.scrolled { box-shadow: var(--shadow-md); }
        .header-inner {
            max-width: var(--max-width); width: 100%; margin: 0 auto; padding: 0 28px;
            display: flex; align-items: center; gap: 24px;
        }
        .header-logo {
            flex-shrink: 0; display: flex; align-items: center; gap: 10px; text-decoration: none;
            color: var(--text-dark); font-weight: 800; font-size: 1.45rem; letter-spacing: -0.03em;
            transition: opacity var(--transition-fast);
        }
        .header-logo:hover { opacity: 0.82; }
        .logo-icon {
            width: 40px; height: 40px; background: var(--primary); border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.2rem;
        }
        .logo-text span { color: var(--primary); }
        .category-menu-trigger {
            flex-shrink: 0; display: flex; align-items: center; gap: 8px; background: var(--bg-light);
            border: 1px solid var(--border-color); padding: 10px 18px; border-radius: var(--radius-full);
            cursor: pointer; font-weight: 600; font-size: 0.9rem; color: var(--text-dark);
            transition: all var(--transition-fast); white-space: nowrap; font-family: var(--font-family);
        }
        .category-menu-trigger:hover { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }
        .category-menu-trigger i.fa-chevron-down { font-size: 0.65rem; transition: transform var(--transition-smooth); }
        .category-menu-trigger.open i.fa-chevron-down { transform: rotate(180deg); }
        .header-search { flex: 1; min-width: 200px; position: relative; }
        .header-search form {
            display: flex; align-items: center; background: var(--bg-light); border: 2px solid transparent;
            border-radius: var(--radius-full); overflow: hidden; transition: all var(--transition-smooth); box-shadow: var(--shadow-sm);
        }
        .header-search form:focus-within {
            border-color: var(--primary); box-shadow: 0 0 0 5px rgba(255,107,53,0.08); background: var(--white);
        }
        .header-search input {
            flex: 1; border: none; background: transparent; padding: 11px 16px; font-size: 0.88rem;
            font-family: var(--font-family); color: var(--text-dark); outline: none; min-width: 140px;
        }
        .header-search input::placeholder { color: var(--text-light); }
        .header-search button {
            background: var(--primary); border: none; color: #fff; padding: 11px 20px; cursor: pointer;
            font-size: 0.9rem; transition: background var(--transition-fast); display: flex; align-items: center;
            gap: 6px; font-weight: 600; font-family: var(--font-family); white-space: nowrap;
            border-radius: 0 var(--radius-full) var(--radius-full) 0;
        }
        .header-search button:hover { background: var(--primary-hover); }
        .header-actions { flex-shrink: 0; display: flex; align-items: center; gap: 8px; }
        .action-btn {
            position: relative; display: flex; align-items: center; gap: 8px; background: transparent;
            border: none; cursor: pointer; padding: 10px 14px; border-radius: var(--radius-full);
            font-family: var(--font-family); font-size: 0.85rem; font-weight: 500; color: var(--text-dark);
            transition: all var(--transition-fast); white-space: nowrap; text-decoration: none;
        }
        .action-btn:hover { background: var(--bg-light); color: var(--primary); }
        .action-btn i { font-size: 1.2rem; }
        .action-btn .badge {
            position: absolute; top: 2px; right: 4px; background: var(--primary); color: #fff;
            font-size: 0.7rem; font-weight: 700; min-width: 19px; height: 19px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; padding: 0 5px;
            box-shadow: 0 2px 6px rgba(255,107,53,0.4);
        }
        .cart-btn .badge { animation: badgePop 0.35s ease; }
        @keyframes badgePop {
            0% { transform: scale(0.5); opacity: 0; } 70% { transform: scale(1.2); } 100% { transform: scale(1); opacity: 1; }
        }
        .hamburger-btn {
            display: none; background: transparent; border: none; cursor: pointer; padding: 8px;
            font-size: 1.5rem; color: var(--text-dark); transition: color var(--transition-fast);
        }
        .hamburger-btn:hover { color: var(--primary); }
        /* ============ MEGA MENU DROPDOWN ============ */
        .mega-menu-overlay {
            position: fixed; top: calc(var(--top-bar-height) + var(--header-height)); left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5); z-index: 999; opacity: 0; visibility: hidden;
            transition: all var(--transition-smooth); backdrop-filter: blur(2px);
        }
        .mega-menu-overlay.active { opacity: 1; visibility: visible; }
        .mega-menu {
            position: fixed; top: calc(var(--top-bar-height) + var(--header-height)); left: 0; right: 0;
            z-index: 1000; background: var(--white); box-shadow: var(--shadow-xl); border-top: 1px solid var(--border-color);
            transform: translateY(-12px); opacity: 0; visibility: hidden; transition: all var(--transition-smooth);
            max-height: 70vh; overflow-y: auto;
        }
        .mega-menu.active { transform: translateY(0); opacity: 1; visibility: visible; }
        .mega-menu-inner {
            max-width: var(--max-width); margin: 0 auto; padding: 32px 28px 36px;
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 32px;
        }
        .mega-col h4 {
            font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-light);
            margin-bottom: 14px; font-weight: 700;
        }
        .mega-col ul { list-style: none; display: flex; flex-direction: column; gap: 9px; }
        .mega-col ul li a {
            text-decoration: none; color: var(--text-medium); font-size: 0.9rem; font-weight: 500;
            transition: color var(--transition-fast); display: flex; align-items: center; gap: 6px;
        }
        .mega-col ul li a:hover { color: var(--primary); }
        .mega-col ul li a .hot-tag {
            background: #ff3b3b; color: #fff; font-size: 0.65rem; font-weight: 700; padding: 2px 7px;
            border-radius: 50px; letter-spacing: 0.03em;
        }
        .mega-col ul li a .new-tag {
            background: #10b981; color: #fff; font-size: 0.65rem; font-weight: 700; padding: 2px 7px;
            border-radius: 50px; letter-spacing: 0.03em;
        }
        /* ============ MOBILE MENU ============ */
        .mobile-menu {
            position: fixed; top: 0; left: -320px; width: 300px; height: 100vh; background: var(--white);
            z-index: 1100; box-shadow: var(--shadow-xl); transition: left var(--transition-smooth);
            overflow-y: auto; padding: 20px;
        }
        .mobile-menu.active { left: 0; }
        .mobile-menu-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 1099; opacity: 0;
            visibility: hidden; transition: all var(--transition-smooth);
        }
        .mobile-menu-backdrop.active { opacity: 1; visibility: visible; }
        .mobile-menu-close { background: transparent; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-dark); margin-bottom: 20px; }
        .mobile-menu .mobile-search input {
            width: 100%; padding: 12px 16px; border-radius: var(--radius-full); border: 2px solid var(--border-color);
            font-family: var(--font-family); font-size: 0.9rem; outline: none; margin-bottom: 20px;
        }
        .mobile-menu .mobile-search input:focus { border-color: var(--primary); }
        .mobile-menu ul { list-style: none; display: flex; flex-direction: column; gap: 4px; }
        .mobile-menu ul li a {
            display: block; padding: 13px 16px; text-decoration: none; color: var(--text-dark);
            font-weight: 500; border-radius: var(--radius-sm); transition: background var(--transition-fast);
        }
        .mobile-menu ul li a:hover { background: var(--primary-light); color: var(--primary); }
        .mobile-menu .mobile-actions { margin-top: 16px; display: flex; flex-direction: column; gap: 8px; }
        .mobile-menu .mobile-actions a {
            display: flex; align-items: center; gap: 10px; padding: 13px 16px; text-decoration: none;
            color: var(--text-dark); font-weight: 500; border-radius: var(--radius-sm); transition: background var(--transition-fast);
        }
        .mobile-menu .mobile-actions a:hover { background: var(--bg-light); }
        /* ============ RESPONSIVE ============ */
        @media (max-width: 1024px) {
            .category-menu-trigger { padding: 10px 14px; font-size: 0.82rem; }
            .header-search button span { display: none; }
            .header-search button { padding: 11px 16px; }
            .action-btn span { display: none; }
            .action-btn { padding: 10px 12px; }
            .mega-menu-inner { grid-template-columns: repeat(3, 1fr); gap: 24px; }
        }
        @media (max-width: 768px) {
            .category-menu-trigger, .header-search { display: none; }
            .action-btn.account-btn, .action-btn.wishlist-btn { display: none; }
            .hamburger-btn { display: block; }
            .header-inner { gap: 12px; padding: 0 16px; }
            .top-bar-left span:nth-child(2) { display: none; }
            .top-bar-inner { padding: 0 16px; }
            .mega-menu, .mega-menu-overlay { display: none; }
        }
        @media (max-width: 480px) {
            .top-bar-left span:first-child, .top-bar-right .top-bar-divider { display: none; }
            .header-logo .logo-text { display: none; }
            .header-inner { gap: 8px; }
        }
    </style>
</head>
<body>
<!-- ==================== HEADER HTML ==================== -->
<div class="header-top-bar">
    <div class="top-bar-inner">
        <div class="top-bar-left">
            <span><i class="fa-solid fa-truck-fast"></i> Free shipping over $50</span>
            <span><i class="fa-solid fa-phone"></i> +1 (800) 123-4567</span>
        </div>
        <div class="top-bar-right">
            <a href="#">Help Center</a>
            <span class="top-bar-divider"></span>
            <a href="#">Track Order</a>
            <span class="top-bar-divider"></span>
            <select class="lang-selector"><option>🇺🇸 EN</option><option>🇫🇷 FR</option></select>
        </div>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="header-inner">
        <button class="hamburger-btn" id="hamburgerBtn" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <a href="index.php" class="header-logo">
            <div class="logo-icon"><i class="fa-solid fa-bolt"></i></div>
            <span class="logo-text">Shop<span>Vue</span></span>
        </a>
        <button class="category-menu-trigger" id="categoryMenuTrigger">
            <i class="fa-solid fa-grid-2"></i> Categories <i class="fa-solid fa-chevron-down"></i>
        </button>
        <div class="header-search">
            <form action="index.php" method="get">
                <input type="text" name="search" placeholder="Search products..." aria-label="Search">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> <span>Search</span></button>
            </form>
        </div>
        <div class="header-actions">
            <a href="#" class="action-btn"><i class="fa-regular fa-user"></i> <span>Account</span></a>
            <a href="#" class="action-btn"><i class="fa-regular fa-heart"></i> <span>Wishlist</span><span class="badge">3</span></a>
            <a href="#" class="action-btn cart-btn"><i class="fa-solid fa-bag-shopping"></i> <span>Cart</span><span class="badge">5</span></a>
        </div>
    </div>
</header>

<!-- MEGA MENU -->
<div class="mega-menu-overlay" id="megaMenuOverlay"></div>
<div class="mega-menu" id="megaMenu">
    <div class="mega-menu-inner">
        <div class="mega-col">
            <h4>Electronics</h4>
            <ul><li><a href="#">Smartphones <span class="hot-tag">Hot</span></a></li><li><a href="#">Laptops</a></li><li><a href="#">Tablets</a></li><li><a href="#">Audio</a></li></ul>
        </div>
        <div class="mega-col">
            <h4>Fashion</h4>
            <ul><li><a href="#">Men</a></li><li><a href="#">Women <span class="hot-tag">Hot</span></a></li><li><a href="#">Shoes</a></li><li><a href="#">Accessories</a></li></ul>
        </div>
        <div class="mega-col">
            <h4>Home & Living</h4>
            <ul><li><a href="#">Furniture</a></li><li><a href="#">Kitchen</a></li><li><a href="#">Decor</a></li></ul>
        </div>
        <div class="mega-col">
            <h4>Sports</h4>
            <ul><li><a href="#">Fitness</a></li><li><a href="#">Outdoor</a></li><li><a href="#">Cycling</a></li></ul>
        </div>
    </div>
</div>

<!-- MOBILE MENU -->
<div class="mobile-menu-backdrop" id="mobileMenuBackdrop"></div>
<div class="mobile-menu" id="mobileMenu">
    <button class="mobile-menu-close" id="mobileMenuClose"><i class="fa-solid fa-xmark"></i></button>
    <div class="mobile-search"><input type="text" placeholder="Search products..."></div>
    <ul>
        <li><a href="index.php">🏠 Home</a></li>
        <li><a href="#">🛍️ Shop All</a></li>
        <li><a href="#">📱 Electronics</a></li>
        <li><a href="#">👗 Fashion</a></li>
        <li><a href="#">🔥 Deals</a></li>
    </ul>
    <div class="mobile-actions">
        <a href="#"><i class="fa-regular fa-user"></i> My Account</a>
        <a href="#"><i class="fa-regular fa-heart"></i> Wishlist</a>
        <a href="#"><i class="fa-solid fa-bag-shopping"></i> Cart</a>
    </div>
</div>


<script>
(function() {
    const categoryTrigger = document.getElementById('categoryMenuTrigger');
    const megaMenu = document.getElementById('megaMenu');
    const megaMenuOverlay = document.getElementById('megaMenuOverlay');
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuBackdrop = document.getElementById('mobileMenuBackdrop');
    const mobileMenuClose = document.getElementById('mobileMenuClose');
    const siteHeader = document.getElementById('siteHeader');

    let megaOpen = false, mobileOpen = false;

    function toggleMega() {
        megaOpen = !megaOpen;
        megaMenu.classList.toggle('active', megaOpen);
        megaMenuOverlay.classList.toggle('active', megaOpen);
        categoryTrigger.classList.toggle('open', megaOpen);
    }
    categoryTrigger.addEventListener('click', (e) => { e.stopPropagation(); toggleMega(); });
    megaMenuOverlay.addEventListener('click', () => toggleMega());

    function openMobile() {
        mobileOpen = true;
        mobileMenu.classList.add('active');
        mobileMenuBackdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closeMobile() {
        mobileOpen = false;
        mobileMenu.classList.remove('active');
        mobileMenuBackdrop.classList.remove('active');
        document.body.style.overflow = '';
    }
    hamburgerBtn.addEventListener('click', () => { if(mobileOpen) closeMobile(); else openMobile(); });
    mobileMenuBackdrop.addEventListener('click', closeMobile);
    mobileMenuClose.addEventListener('click', closeMobile);

    document.addEventListener('keydown', (e) => { if(e.key === 'Escape') { if(megaOpen) toggleMega(); if(mobileOpen) closeMobile(); } });
    document.addEventListener('click', (e) => {
        if(megaOpen && !megaMenu.contains(e.target) && !categoryTrigger.contains(e.target)) toggleMega();
    });

    window.addEventListener('scroll', () => {
        siteHeader.classList.toggle('scrolled', window.scrollY > 10);
    });
})();
</script>
<main style="max-width: 1320px; margin: 0 auto; padding: 0 28px;">
```

---

🛒 4. Public product listing (index.php)

Displays all products from the database. If a search query is present (?search=), it filters by name.

```php
<?php
require_once 'config.php';

// Search functionality
$search = $_GET['search'] ?? '';
$where = '';
$params = [];
if ($search) {
    $where = " WHERE name LIKE ?";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare("SELECT * FROM products $where ORDER BY created_at DESC");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<?php include 'header.php'; ?>

    <!-- Hero -->
    <section style="background: linear-gradient(135deg, #1a1a2e 0%, #2d2d44 100%); border-radius: 20px; padding: 60px 40px; margin: 30px 0 40px; text-align: center; color: #fff;">
        <h1 style="font-size: clamp(2rem, 5vw, 3.2rem); font-weight: 800;">Discover Amazing Products</h1>
        <p style="opacity: 0.9; max-width: 600px; margin: 0 auto 32px;">Hand‑picked items just for you.</p>
        <a href="#products" style="background:#ff6b35; color:#fff; padding:14px 34px; border-radius:50px; text-decoration:none; font-weight:600;">Shop Now</a>
    </section>

    <!-- Products -->
    <section id="products" style="margin-bottom: 60px;">
        <h2 style="font-size: 1.8rem; margin-bottom: 24px;">✨ Our Collection</h2>
        <?php if (empty($products)): ?>
            <p>No products found. <a href="admin.php">Add some!</a></p>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 28px;">
                <?php foreach ($products as $p): 
                    $discounted = $p['discount'] > 0 ? $p['price'] * (1 - $p['discount']/100) : $p['price'];
                ?>
                <div style="background:#fff; border-radius:18px; overflow:hidden; box-shadow:0 6px 20px rgba(0,0,0,0.06); display:flex; flex-direction:column;">
                    <div style="background:#f9f5f0; height:240px; display:flex; align-items:center; justify-content:center;">
                        <img src="uploads/<?php echo htmlspecialchars($p['image'] ?? 'placeholder.png'); ?>" 
                             alt="<?php echo htmlspecialchars($p['name']); ?>" 
                             style="max-height:100%; max-width:100%; object-fit:contain;">
                    </div>
                    <div style="padding:20px 18px 24px; flex:1; display:flex; flex-direction:column;">
                        <span style="font-size:0.7rem; text-transform:uppercase; letter-spacing:0.08em; color:#ff6b35; font-weight:700;"><?php echo htmlspecialchars($p['category'] ?? 'General'); ?></span>
                        <h3 style="font-size:1.2rem; font-weight:700; margin:6px 0 4px;"><?php echo htmlspecialchars($p['name']); ?></h3>
                        <p style="font-size:0.85rem; color:#7a7a8a; margin-bottom:16px;"><?php echo nl2br(htmlspecialchars($p['description'])); ?></p>
                        <div style="margin-top:auto; display:flex; align-items:center; justify-content:space-between;">
                            <div>
                                <?php if ($p['discount'] > 0): ?>
                                    <span style="text-decoration:line-through; color:#aaa;">$<?php echo number_format($p['price'], 2); ?></span>
                                    <span style="font-weight:700; font-size:1.3rem; color:#1a1a2e; margin-left:8px;">$<?php echo number_format($discounted, 2); ?></span>
                                    <span style="background:#ff3b3b; color:#fff; font-size:0.7rem; padding:2px 8px; border-radius:50px; margin-left:6px;">-<?php echo $p['discount']; ?>%</span>
                                <?php else: ?>
                                    <span style="font-weight:700; font-size:1.3rem;">$<?php echo number_format($p['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <button style="background:#ff6b35; border:none; color:#fff; padding:10px 18px; border-radius:50px; font-weight:600; cursor:pointer;">Add to Cart</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>
</body>
</html>