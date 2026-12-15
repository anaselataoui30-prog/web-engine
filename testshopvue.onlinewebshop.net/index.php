<?php
require_once 'config.php';

// Rate limiter for client login (same logic as client_auth.php)
function clientLoginRateLimit($identifier, $maxAttempts = 5, $lockoutSeconds = 900) {
    $dir = sys_get_temp_dir() . '/client_rate_limit/';
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $file = $dir . md5($identifier) . '.json';
    $now = time();
    $data = ['attempts' => 0, 'first_attempt' => $now];
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        if ($now - $data['first_attempt'] > $lockoutSeconds) {
            $data = ['attempts' => 0, 'first_attempt' => $now];
        }
    }
    $data['attempts']++;
    file_put_contents($file, json_encode($data));
    return $data['attempts'] <= $maxAttempts;
}

// Fetch WhatsApp number from settings, fallback to owner's number
$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'whatsapp_number'");
$whatsappNumber = $stmt->fetchColumn();
if (empty($whatsappNumber)) {
    $whatsappNumber = '212612873811'; // Owner's fallback
}

$clientError = '';

// Handle client login
if (isset($_POST['client_login'])) {
    $code = trim($_POST['access_code'] ?? '');
    $clientIP = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if (!clientLoginRateLimit('client_' . $clientIP)) {
        $clientError = 'Too many attempts. Please wait 15 minutes.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE access_code = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $user = $stmt->fetch();
        if ($user) {
            $_SESSION['client_access'] = $code;
            $_SESSION['client_downloads'] = $user['downloads_used'];
            $_SESSION['client_limit'] = $user['downloads_limit'];
            header('Location: settings.php');
            exit;
        } else {
            $clientError = 'Invalid or expired code. Contact us on WhatsApp.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ThemeForge — Build Your Store, Your Way</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a0a0a;
            --surface: #111111;
            --surface2: #1a1a1a;
            --text: #ffffff;
            --text2: #a0a0a0;
            --accent: #7c3aed;
            --accent2: #a78bfa;
            --green: #10b981;
            --red: #ef4444;
            --radius: 16px;
            --font: 'Inter', sans-serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--font);
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 24px; }

        /* NAV */
        .nav {
            padding: 20px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .logo { font-weight: 800; font-size: 1.5rem; letter-spacing: -0.02em; }
        .logo span { color: var(--accent); }
        .nav-cta {
            background: var(--accent);
            color: #fff;
            padding: 10px 20px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
        }
        .nav-cta:hover { background: #6d28d9; }

        /* HERO */
        .hero {
            text-align: center;
            padding: 80px 0 60px;
        }
        .hero-badge {
            display: inline-block;
            background: rgba(124,58,237,0.15);
            color: var(--accent2);
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            margin-bottom: 24px;
            border: 1px solid rgba(124,58,237,0.25);
        }
        .hero h1 {
            font-size: clamp(2.2rem, 5vw, 3.8rem);
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 20px;
            letter-spacing: -0.03em;
        }
        .hero h1 em {
            background: linear-gradient(135deg, var(--accent), #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-style: normal;
        }
        .hero p {
            font-size: 1.15rem;
            color: var(--text2);
            max-width: 600px;
            margin: 0 auto 36px;
        }
        .hero-buttons { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 28px; border-radius: 50px;
            font-weight: 600; font-size: 0.95rem;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: #6d28d9; transform: translateY(-2px); }
        .btn-outline { border: 2px solid rgba(255,255,255,0.2); color: #fff; }
        .btn-outline:hover { border-color: #fff; }

        /* FEATURES */
        .features {
            padding: 80px 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
        }
        .feature-card {
            background: var(--surface);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: var(--radius);
            padding: 32px 24px;
            transition: all 0.3s;
        }
        .feature-card:hover {
            border-color: var(--accent);
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }
        .feature-icon {
            width: 48px; height: 48px;
            background: rgba(124,58,237,0.15);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; margin-bottom: 20px;
            color: var(--accent2);
        }
        .feature-card h3 { font-size: 1.15rem; font-weight: 700; margin-bottom: 10px; }
        .feature-card p { color: var(--text2); font-size: 0.9rem; line-height: 1.6; }

        /* COMPARISON */
        .comparison {
            padding: 80px 0;
        }
        .comparison h2 {
            text-align: center;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 40px;
            letter-spacing: -0.02em;
        }
        .comparison h2 em { color: var(--accent); font-style: normal; }
        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--surface);
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.06);
        }
        .comparison-table th, .comparison-table td {
            padding: 16px 20px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .comparison-table th {
            background: var(--surface2);
            font-weight: 600;
            font-size: 0.9rem;
        }
        .comparison-table .yes { color: var(--green); font-weight: 700; }
        .comparison-table .no { color: var(--red); }
        .comparison-table .highlight { background: rgba(124,58,237,0.08); }
        .comparison-table .highlight td:first-child { color: var(--accent2); font-weight: 700; }

        /* PRICING */
        .pricing {
            padding: 80px 0;
            text-align: center;
        }
        .pricing h2 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 16px;
            letter-spacing: -0.02em;
        }
        .pricing-sub { color: var(--text2); margin-bottom: 40px; }
        .price-card {
            background: var(--surface);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: var(--radius);
            padding: 40px 32px;
            max-width: 400px;
            margin: 0 auto;
            text-align: center;
        }
        .price-amount {
            font-size: 3.5rem;
            font-weight: 900;
            margin: 16px 0 4px;
        }
        .price-amount span { font-size: 1.2rem; color: var(--text2); }
        .price-detail { color: var(--text2); margin-bottom: 24px; font-size: 0.95rem; }
        .price-features { list-style: none; text-align: left; margin-bottom: 28px; }
        .price-features li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.04);
            display: flex; align-items: center; gap: 10px;
            font-size: 0.9rem;
        }
        .price-features li i { color: var(--green); }

        /* ACCESS PORTAL */
        .access {
            padding: 60px 0 80px;
        }
        .access-card {
            background: var(--surface);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: var(--radius);
            padding: 40px 32px;
            max-width: 460px;
            margin: 0 auto;
            text-align: center;
        }
        .access-card h3 { font-size: 1.3rem; font-weight: 700; margin-bottom: 8px; }
        .access-card p { color: var(--text2); margin-bottom: 24px; font-size: 0.9rem; }
        .access-card input {
            width: 100%;
            padding: 14px;
            background: var(--surface2);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            color: #fff;
            font-family: var(--font);
            font-size: 1rem;
            margin-bottom: 12px;
            outline: none;
            text-align: center;
            letter-spacing: 0.1em;
        }
        .access-card input:focus { border-color: var(--accent); }
        .access-card button {
            width: 100%;
            padding: 14px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
            font-family: var(--font);
        }
        .access-card button:hover { background: #6d28d9; }
        .access-error {
            color: var(--red);
            font-size: 0.85rem;
            margin-top: 8px;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            padding: 40px 0;
            border-top: 1px solid rgba(255,255,255,0.06);
            color: var(--text2);
            font-size: 0.85rem;
        }
        .footer a { color: var(--accent2); text-decoration: none; }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .hero { padding: 50px 0 40px; }
            .features { grid-template-columns: 1fr; }
            .comparison-table { font-size: 0.8rem; }
            .comparison-table th, .comparison-table td { padding: 10px 12px; }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- NAV -->
    <nav class="nav">
        <div class="logo">Theme<span>Forge</span></div>
        <a href="#access" class="nav-cta">Client Access</a>
    </nav>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-badge">🚀 MOROCCAN E‑COMMERCE PLATFORM</div>
        <h1>Your Store,<br><em>Your Rules.</em></h1>
        <p>Build a complete, customized e‑commerce website in minutes. No coding. No templates. Just your brand, your colors, your products — ready to sell.</p>
        <div class="hero-buttons">
            <a href="#comparison" class="btn btn-primary">See the Difference <i class="fa-solid fa-arrow-down"></i></a>
            <a href="#access" class="btn btn-outline">I Have a Key</a>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="features" id="features">
        <div class="feature-card">
            <div class="feature-icon">🎨</div>
            <h3>Full Customization</h3>
            <p>Change every color, text, icon, and image. Your store looks exactly how you want — not like a template.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📥</div>
            <h3>Download & Own</h3>
            <p>Export your complete store as PHP files + database. Host it anywhere. It's yours forever.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🎯</div>
            <h3>25+ Preset Themes</h3>
            <p>Start from a beautiful preset or build from scratch. Dark, light, sport, luxury — switch in one click.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📱</div>
            <h3>100% Mobile Ready</h3>
            <p>Every page works perfectly on phones. Your customers shop from anywhere.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🛒</div>
            <h3>Full E‑Commerce</h3>
            <p>Cart, wishlist, checkout, orders, admin panel — everything a real store needs.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🇲🇦</div>
            <h3>Made for Morocco</h3>
            <p>Dirham currency, Arabic support, WhatsApp integration, local delivery — built for your market.</p>
        </div>
    </section>

    <!-- COMPARISON -->
    <section class="comparison" id="comparison">
        <h2>Why <em>not</em> free templates?</h2>
        <table class="comparison-table">
            <thead>
                <tr>
                    <th>Feature</th>
                    <th>Free Templates</th>
                    <th>ThemeForge</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Custom colors & branding</td>
                    <td class="no">❌ Limited</td>
                    <td class="yes">✅ Unlimited</td>
                </tr>
                <tr>
                    <td>Download as your own files</td>
                    <td class="no">❌ No</td>
                    <td class="yes">✅ Yes</td>
                </tr>
                <tr>
                    <td>Works without monthly fees</td>
                    <td class="no">❌ Usually paid</td>
                    <td class="yes">✅ One payment</td>
                </tr>
                <tr>
                    <td>Moroccan market ready</td>
                    <td class="no">❌ No</td>
                    <td class="yes">✅ DH, Arabic, WhatsApp</td>
                </tr>
                <tr>
                    <td>Live preview while editing</td>
                    <td class="no">❌ No</td>
                    <td class="yes">✅ Yes</td>
                </tr>
                <tr>
                    <td>Multiple design presets</td>
                    <td class="no">❌ Usually 1</td>
                    <td class="yes">✅ 25+ presets</td>
                </tr>
                <tr class="highlight">
                    <td>You own the code</td>
                    <td class="no">❌ No</td>
                    <td class="yes">✅ 100% yours</td>
                </tr>
            </tbody>
        </table>
    </section>

    <!-- PRICING -->
    <section class="pricing" id="pricing">
        <h2>One Payment. Your Store.</h2>
        <p class="pricing-sub">No subscriptions. No hidden fees.</p>
        <div class="price-card">
            <div style="font-size:0.85rem; color:var(--accent2); font-weight:600;">FULL ACCESS</div>
            <div class="price-amount">200<span>dh</span></div>
            <p class="price-detail">or $20 — one time</p>
            <ul class="price-features">
                <li><i class="fa-solid fa-check"></i> Full access to the builder</li>
                <li><i class="fa-solid fa-check"></i> 25+ theme presets</li>
                <li><i class="fa-solid fa-check"></i> 20 store downloads</li>
                <li><i class="fa-solid fa-check"></i> Your own files (PHP + SQL)</li>
                <li><i class="fa-solid fa-check"></i> Mobile‑ready pages</li>
                <li><i class="fa-solid fa-check"></i> WhatsApp support</li>
            </ul>
            <a href="https://wa.me/<?php echo htmlspecialchars($whatsappNumber); ?>" target="_blank" rel="noopener" class="btn btn-primary" style="width:100%; justify-content:center;">
                <i class="fa-brands fa-whatsapp"></i> Get Access Now
            </a>
        </div>
    </section>

    <!-- ACCESS PORTAL -->
    <section class="access" id="access">
        <div class="access-card">
            <h3>🔑 Already have a key?</h3>
            <p>Enter your access code to open the builder.</p>
            <form method="post">
                <input type="text" name="access_code" placeholder="XXXX-XXXX-XXXX" maxlength="14" required>
                <button type="submit" name="client_login">Enter Builder</button>
            </form>
            <?php if ($clientError): ?>
                <p class="access-error"><?php echo htmlspecialchars($clientError); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <p>© 2026 ThemeForge. Built in Morocco 🇲🇦 — <a href="https://wa.me/<?php echo htmlspecialchars($whatsappNumber); ?>">Contact on WhatsApp</a></p>
    </footer>
</div>

</body>
</html>