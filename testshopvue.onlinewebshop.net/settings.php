<?php
require_once 'config.php';
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }
require_once 'client_auth.php';

// Fetch current settings
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['save_preset']) && !isset($_POST['load_preset']) && !isset($_POST['delete_preset']) && !isset($_POST['import_preset'])) {
    $featuredArray = $_POST['featured_product_ids'] ?? [];
    $featuredString = implode(',', array_map('intval', $featuredArray));

    $logoImage = $settings['logo_image'] ?? '';
    if (!empty($_FILES['logo_file']['name'])) {
        $targetDir = 'uploads/';
        $ext = pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION);
        $newName = 'logo_' . time() . '.' . $ext;
        $targetFile = $targetDir . $newName;
        $check = getimagesize($_FILES['logo_file']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $targetFile)) {
                if (!empty($logoImage) && file_exists($targetDir . $logoImage)) {
                    unlink($targetDir . $logoImage);
                }
                $logoImage = $newName;
            }
        }
    }

    $updates = [
        'primary_color'      => $_POST['primary_color'] ?? '#ff5c2b',
        'hero_title'         => $_POST['hero_title'] ?? '',
        'hero_subtitle'      => $_POST['hero_subtitle'] ?? '',
        'hero_badge'         => $_POST['hero_badge'] ?? '',
        'hero_btn_primary'   => $_POST['hero_btn_primary'] ?? 'Shop Now',
        'hero_btn_outline'   => $_POST['hero_btn_outline'] ?? 'Deals',
        'show_deals'         => isset($_POST['show_deals']) ? '1' : '0',
        'featured_product_ids' => $featuredString,
        'hero_bg_color'      => $_POST['hero_bg_color'] ?? '#0d0d14',
        'hero_text_color'    => $_POST['hero_text_color'] ?? '#ffffff',
        'body_bg_color'      => $_POST['body_bg_color'] ?? '#f2f2f6',
        'body_text_color'    => $_POST['body_text_color'] ?? '#0d0d14',
        'header_bg_color'    => $_POST['header_bg_color'] ?? '#ffffff',
        'header_text_color'  => $_POST['header_text_color'] ?? '#3d3d52',
        'pillars_bg'         => $_POST['pillars_bg'] ?? '#ffffff',
        'pillars_text'       => $_POST['pillars_text'] ?? '#0d0d14',
        'pillar1_icon'       => $_POST['pillar1_icon'] ?? '🚚',
        'pillar1_title'      => $_POST['pillar1_title'] ?? 'Free delivery',
        'pillar1_subtitle'   => $_POST['pillar1_subtitle'] ?? 'On orders over $50',
        'pillar2_icon'       => $_POST['pillar2_icon'] ?? '🔒',
        'pillar2_title'      => $_POST['pillar2_title'] ?? 'Secure checkout',
        'pillar2_subtitle'   => $_POST['pillar2_subtitle'] ?? '100% protected',
        'pillar3_icon'       => $_POST['pillar3_icon'] ?? '↩️',
        'pillar3_title'      => $_POST['pillar3_title'] ?? 'Easy returns',
        'pillar3_subtitle'   => $_POST['pillar3_subtitle'] ?? '30-day policy',
        'pillar4_icon'       => $_POST['pillar4_icon'] ?? '💬',
        'pillar4_title'      => $_POST['pillar4_title'] ?? '24/7 support',
        'pillar4_subtitle'   => $_POST['pillar4_subtitle'] ?? "We're always here",
        'trust_bg'           => $_POST['trust_bg'] ?? 'transparent',
        'trust_text'         => $_POST['trust_text'] ?? '#8888a0',
        'trust1_icon'        => $_POST['trust1_icon'] ?? 'fa-solid fa-truck',
        'trust1_text'        => $_POST['trust1_text'] ?? 'Free shipping over $50',
        'trust2_icon'        => $_POST['trust2_icon'] ?? 'fa-solid fa-lock',
        'trust2_text'        => $_POST['trust2_text'] ?? 'Secure checkout',
        'trust3_icon'        => $_POST['trust3_icon'] ?? 'fa-solid fa-circle-check',
        'trust3_text'        => $_POST['trust3_text'] ?? 'Authentic products',
        'trust4_icon'        => $_POST['trust4_icon'] ?? 'fa-solid fa-rotate-left',
        'trust4_text'        => $_POST['trust4_text'] ?? '30-day returns',
        'site_name'          => $_POST['site_name'] ?? 'Mar•ket',
        'logo_image'         => $logoImage,
        'order_endpoint'     => $_POST['order_endpoint'] ?? '',
        'whatsapp_number'    => $_POST['whatsapp_number'] ?? '',
        'facebook_url'       => $_POST['facebook_url'] ?? '',
        'instagram_url'      => $_POST['instagram_url'] ?? '',
        'currency_symbol'    => $_POST['currency_symbol'] ?? '$',
        'owner_whatsapp'     => $_POST['owner_whatsapp'] ?? '',
        'callmebot_apikey'   => $_POST['callmebot_apikey'] ?? '',
    ];

    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($updates as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    header('Location: settings.php?saved=1');
    exit;
}

// --- PRESET ACTIONS ---
$presetMessage = '';

if (isset($_POST['save_preset'])) {
    $presetName = trim($_POST['preset_name'] ?? '');
    if ($presetName !== '') {
        $settingsJson = json_encode($settings);
        $stmt = $pdo->prepare("INSERT INTO settings_presets (preset_name, settings_json) VALUES (?, ?)");
        $stmt->execute([$presetName, $settingsJson]);
        $presetMessage = '✅ Preset saved!';
    }
}

if (isset($_POST['load_preset'])) {
    $presetId = (int)($_POST['preset_id'] ?? 0);
    if ($presetId > 0) {
        $stmt = $pdo->prepare("SELECT settings_json FROM settings_presets WHERE id = ?");
        $stmt->execute([$presetId]);
        $presetData = $stmt->fetch();
        if ($presetData) {
            $loadedSettings = json_decode($presetData['settings_json'], true);
            if ($loadedSettings) {
                $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                foreach ($loadedSettings as $key => $value) {
                    $stmt->execute([$key, $value]);
                }
                header('Location: settings.php?loaded=1');
                exit;
            }
        }
    }
}

if (isset($_POST['delete_preset'])) {
    $presetId = (int)($_POST['preset_id'] ?? 0);
    if ($presetId > 0) {
        $stmt = $pdo->prepare("DELETE FROM settings_presets WHERE id = ?");
        $stmt->execute([$presetId]);
        $presetMessage = '🗑️ Preset deleted.';
    }
}

if (isset($_GET['export'])) {
    $exportId = (int)$_GET['export'];
    $stmt = $pdo->prepare("SELECT * FROM settings_presets WHERE id = ?");
    $stmt->execute([$exportId]);
    $exportData = $stmt->fetch();
    if ($exportData) {
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $exportData['preset_name']) . '.json';
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $exportData['settings_json'];
        exit;
    }
}

if (isset($_POST['import_preset']) && !empty($_FILES['import_file']['tmp_name'])) {
    $json = file_get_contents($_FILES['import_file']['tmp_name']);
    $importedSettings = json_decode($json, true);
    if ($importedSettings) {
        $importName = pathinfo($_FILES['import_file']['name'], PATHINFO_FILENAME);
        $stmt = $pdo->prepare("INSERT INTO settings_presets (preset_name, settings_json) VALUES (?, ?)");
        $stmt->execute([$importName, $json]);
        $presetMessage = '✅ Preset imported!';
    } else {
        $presetMessage = '❌ Invalid file.';
    }
}

$presets = $pdo->query("SELECT * FROM settings_presets ORDER BY created_at DESC")->fetchAll();
$products = $pdo->query("SELECT id, name FROM products ORDER BY name")->fetchAll();
$featuredIds = array_filter(explode(',', $settings['featured_product_ids'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Site Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f8; margin: 0; padding: 20px; }
        .container { max-width: 700px; margin: 0 auto; background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        h1, h2 { color: #1a1a2e; }
        .saved { background: #d4edda; color: #155724; padding: 10px 16px; border-radius: 8px; margin-bottom: 20px; }
        label { font-weight: 600; display: block; margin: 16px 0 6px; font-size: 0.9rem; color: #1a1a2e; }
        input[type="text"], input[type="color"], textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; }
        input[type="color"] { height: 44px; padding: 4px; cursor: pointer; }
        input[type="file"] { padding: 8px; }
        .checkbox-row { display: flex; align-items: center; gap: 10px; margin-top: 6px; }
        .checkbox-row input { width: auto; }
        .product-checkboxes { max-height: 200px; overflow-y: auto; border: 1px solid #eee; border-radius: 8px; padding: 10px; }
        .product-checkboxes label { display: flex; align-items: center; gap: 8px; font-weight: 400; margin: 4px 0; }
        button { background: <?php echo htmlspecialchars($settings['primary_color'] ?? '#ff5c2b'); ?>; color: #fff; border: none; padding: 12px 28px; border-radius: 50px; font-weight: 600; cursor: pointer; margin-top: 24px; font-size: 1rem; }
        a.back { display: inline-block; margin-top: 12px; color: #666; }
        .color-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .logo-preview { max-width: 150px; margin: 8px 0; border: 1px solid #eee; border-radius: 8px; }
        .presets-panel { background: #f9f9fc; border-radius: 12px; padding: 20px; margin: 24px 0; }
        .preset-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee; }
        .preset-row:last-child { border-bottom: none; }
        .preset-name { font-weight: 600; }
        .preset-date { font-size: 0.8rem; color: #888; }
        .btn-sm { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; border: none; cursor: pointer; font-weight: 600; margin-left: 6px; }
        .btn-load { background: #d4edda; color: #155724; }
        .btn-delete { background: #ffe0e0; color: #b91c1c; }
        .btn-save-preset { background: #1a1a2e; color: #fff; }
        .preset-input-row { display: flex; gap: 10px; align-items: center; }
        .preset-input-row input { flex: 1; }
    </style>
</head>
<body>
<div class="container">
    <h1>⚙️ Site Settings</h1>
    <p style="color:#666;">Control everything about your store.</p>
    <?php if (isset($_GET['saved'])): ?>
        <div class="saved">✅ Settings saved successfully.</div>
    <?php endif; ?>
    <?php if ($presetMessage): ?>
        <div class="saved" style="background:#fff3cd; color:#856404;"><?php echo $presetMessage; ?></div>
    <?php endif; ?>

    <!-- ========== PRESETS PANEL ========== -->
    <div class="presets-panel">
        <h2>💾 Settings Presets</h2>
        <?php if (!empty($presets)): ?>
            <div style="max-height:200px; overflow-y:auto; margin-bottom:16px;">
                <?php foreach ($presets as $preset): ?>
                    <div class="preset-row">
                        <div>
                            <div class="preset-name"><?php echo htmlspecialchars($preset['preset_name']); ?></div>
                            <div class="preset-date"><?php echo date('M j, Y H:i', strtotime($preset['created_at'])); ?></div>
                        </div>
                        <div style="display:flex; gap:4px;">
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="preset_id" value="<?php echo $preset['id']; ?>">
                                <button type="submit" name="load_preset" class="btn-sm btn-load">Load</button>
                                <button type="submit" name="delete_preset" class="btn-sm btn-delete" onclick="return confirm('Delete this preset?')">Delete</button>
                                <a href="settings.php?export=<?php echo $preset['id']; ?>" class="btn-sm" style="background:#e0e7ff; color:#1e3a8a; text-decoration:none;">Export</a>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:#999; font-size:0.85rem;">No presets saved yet.</p>
        <?php endif; ?>
        <form method="post">
            <div class="preset-input-row">
                <input type="text" name="preset_name" placeholder="Preset name" required>
                <button type="submit" name="save_preset" class="btn-sm btn-save-preset">💾 Save Current</button>
            </div>
        </form>
        <form method="post" enctype="multipart/form-data" style="margin-top:12px;">
            <div class="preset-input-row">
                <input type="file" name="import_file" accept=".json" required>
                <button type="submit" name="import_preset" class="btn-sm btn-save-preset">📥 Import</button>
            </div>
        </form>
    </div>

    <!-- ========== MAIN SETTINGS FORM ========== -->
    <form method="post" enctype="multipart/form-data" id="settingsForm">
        <!-- Site identity -->
        <h2>🏪 Site Identity</h2>
        <label>Site Name</label>
        <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'Mar•ket'); ?>">
        <label>Logo Image</label>
        <?php if (!empty($settings['logo_image'])): ?>
            <img src="uploads/<?php echo htmlspecialchars($settings['logo_image']); ?>" class="logo-preview" alt="Current logo"><br>
        <?php endif; ?>
        <input type="file" name="logo_file" accept="image/*">

        <label>💱 Currency Symbol</label>
        <input type="text" name="currency_symbol" value="<?php echo htmlspecialchars($settings['currency_symbol'] ?? '$'); ?>">

        <label>🎨 Primary Color</label>
        <input type="color" name="primary_color" value="<?php echo htmlspecialchars($settings['primary_color'] ?? '#ff5c2b'); ?>">

        <div class="color-grid">
            <div><label>🖤 Hero Background</label><input type="color" name="hero_bg_color" value="<?php echo htmlspecialchars($settings['hero_bg_color'] ?? '#0d0d14'); ?>"></div>
            <div><label>✨ Hero Text</label><input type="color" name="hero_text_color" value="<?php echo htmlspecialchars($settings['hero_text_color'] ?? '#ffffff'); ?>"></div>
            <div><label>🌫️ Page Background</label><input type="color" name="body_bg_color" value="<?php echo htmlspecialchars($settings['body_bg_color'] ?? '#f2f2f6'); ?>"></div>
            <div><label>📝 Page Text</label><input type="color" name="body_text_color" value="<?php echo htmlspecialchars($settings['body_text_color'] ?? '#0d0d14'); ?>"></div>
            <div><label>⬜ Header Background</label><input type="color" name="header_bg_color" value="<?php echo htmlspecialchars($settings['header_bg_color'] ?? '#ffffff'); ?>"></div>
            <div><label>🔤 Header Text</label><input type="color" name="header_text_color" value="<?php echo htmlspecialchars($settings['header_text_color'] ?? '#3d3d52'); ?>"></div>
        </div>

        <label>🏷️ Hero Badge</label><input type="text" name="hero_badge" value="<?php echo htmlspecialchars($settings['hero_badge'] ?? ''); ?>">
        <label>📝 Hero Title</label><input type="text" name="hero_title" value="<?php echo htmlspecialchars($settings['hero_title'] ?? ''); ?>">
        <label>📄 Hero Subtitle</label><textarea name="hero_subtitle" rows="3"><?php echo htmlspecialchars($settings['hero_subtitle'] ?? ''); ?></textarea>
        <label>🔘 Primary Button Text</label><input type="text" name="hero_btn_primary" value="<?php echo htmlspecialchars($settings['hero_btn_primary'] ?? 'Shop Now'); ?>">
        <label>🔘 Outline Button Text</label><input type="text" name="hero_btn_outline" value="<?php echo htmlspecialchars($settings['hero_btn_outline'] ?? 'Deals'); ?>">

        <div class="checkbox-row">
            <input type="checkbox" name="show_deals" id="show_deals" value="1" <?php echo ($settings['show_deals'] ?? '1') == '1' ? 'checked' : ''; ?>>
            <label for="show_deals" style="margin-top:0;">Show "Special Offers"</label>
        </div>

        <label>⭐ Featured Products</label>
        <div class="product-checkboxes">
            <?php foreach ($products as $product): ?>
                <label><input type="checkbox" name="featured_product_ids[]" value="<?php echo $product['id']; ?>" <?php echo in_array($product['id'], $featuredIds) ? 'checked' : ''; ?>> <?php echo htmlspecialchars($product['name']); ?></label>
            <?php endforeach; ?>
        </div>

        <!-- PILLARS -->
        <h2 style="margin-top:30px; border-top:1px solid #eee; padding-top:20px;">🧱 Feature Cards</h2>
        <div class="color-grid">
            <div><label>Background</label><input type="color" name="pillars_bg" value="<?php echo htmlspecialchars($settings['pillars_bg'] ?? '#ffffff'); ?>"></div>
            <div><label>Text Color</label><input type="color" name="pillars_text" value="<?php echo htmlspecialchars($settings['pillars_text'] ?? '#0d0d14'); ?>"></div>
        </div>
        <?php for ($i = 1; $i <= 4; $i++): ?>
            <label>Pillar <?php echo $i; ?> Icon</label><input type="text" name="pillar<?php echo $i; ?>_icon" value="<?php echo htmlspecialchars($settings["pillar{$i}_icon"] ?? ''); ?>">
            <label>Pillar <?php echo $i; ?> Title</label><input type="text" name="pillar<?php echo $i; ?>_title" value="<?php echo htmlspecialchars($settings["pillar{$i}_title"] ?? ''); ?>">
            <label>Pillar <?php echo $i; ?> Subtitle</label><input type="text" name="pillar<?php echo $i; ?>_subtitle" value="<?php echo htmlspecialchars($settings["pillar{$i}_subtitle"] ?? ''); ?>">
        <?php endfor; ?>

        <!-- TRUST BAR -->
        <h2 style="margin-top:30px; border-top:1px solid #eee; padding-top:20px;">📯 Trust Bar</h2>
        <div class="color-grid">
            <div><label>Background</label><input type="color" name="trust_bg" value="<?php echo htmlspecialchars($settings['trust_bg'] ?? 'transparent'); ?>"></div>
            <div><label>Text Color</label><input type="color" name="trust_text" value="<?php echo htmlspecialchars($settings['trust_text'] ?? '#8888a0'); ?>"></div>
        </div>
        <?php for ($i = 1; $i <= 4; $i++): ?>
            <label>Trust Item <?php echo $i; ?> Icon</label><input type="text" name="trust<?php echo $i; ?>_icon" value="<?php echo htmlspecialchars($settings["trust{$i}_icon"] ?? ''); ?>">
            <label>Trust Item <?php echo $i; ?> Text</label><input type="text" name="trust<?php echo $i; ?>_text" value="<?php echo htmlspecialchars($settings["trust{$i}_text"] ?? ''); ?>">
        <?php endfor; ?>

        <!-- CONTACT & SOCIAL -->
        <h2 style="margin-top:30px; border-top:1px solid #eee; padding-top:20px;">📱 Contact & Social</h2>
        <label>WhatsApp Number</label><input type="text" name="whatsapp_number" value="<?php echo htmlspecialchars($settings['whatsapp_number'] ?? ''); ?>">
        <label>Facebook Page URL</label><input type="text" name="facebook_url" value="<?php echo htmlspecialchars($settings['facebook_url'] ?? ''); ?>">
        <label>Instagram Profile URL</label><input type="text" name="instagram_url" value="<?php echo htmlspecialchars($settings['instagram_url'] ?? ''); ?>">
        <label>Owner WhatsApp (for alerts)</label><input type="text" name="owner_whatsapp" value="<?php echo htmlspecialchars($settings['owner_whatsapp'] ?? ''); ?>">
        <label>CallMeBot API Key</label><input type="text" name="callmebot_apikey" value="<?php echo htmlspecialchars($settings['callmebot_apikey'] ?? ''); ?>">

        <!-- ========== LIVE PREVIEW PANEL ========== -->
        <div style="margin-top:30px; border-top:1px solid #eee; padding-top:20px;">
            <h2>👁️ Live Preview</h2>
            <div style="display:flex; gap:10px; margin-bottom:10px;">
                <select id="previewPage" style="padding:8px; border-radius:8px; border:1px solid #ddd;">
                    <option value="index">Homepage</option>
                    <option value="cart">Cart</option>
                    <option value="wishlist">Wishlist</option>
                    <option value="checkout">Checkout</option>
                    <option value="product">Product</option>
                    <option value="orders">Orders</option>
                </select>
                <button type="button" onclick="updatePreview()" style="background:<?php echo htmlspecialchars($settings['primary_color'] ?? '#ff5c2b'); ?>; color:#fff; border:none; padding:8px 16px; border-radius:50px; cursor:pointer; font-weight:600;">Refresh Preview</button>
            </div>
            <iframe id="previewFrame" src="preview.php?page=index" style="width:100%; height:500px; border:1px solid #ddd; border-radius:10px;"></iframe>
        </div>

        <button type="submit">💾 Save Settings</button>
        <!-- ========== DOWNLOAD BUTTON ========== -->
<div style="margin-top:20px; border-top:1px solid #eee; padding-top:20px;">
    <h2>📥 Download Site Package</h2>
    <p style="color:#666; font-size:0.9rem; margin-bottom:12px;">
        Download a complete ZIP with all files, database, and your current settings baked in. Ready to deploy.
    </p>
    <a href="download.php" target="_blank" style="display:inline-block; background:<?php echo htmlspecialchars($settings['primary_color'] ?? '#ff5c2b'); ?>; color:#fff; padding:12px 24px; border-radius:50px; text-decoration:none; font-weight:600;">
        📥 Download Site Package
    </a>
    <a href="download_html.php" style="display:inline-block; background:#10B981; color:#fff; padding:12px 24px; border-radius:50px; text-decoration:none; font-weight:600; margin-left:10px;">
    🌐 Download HTML Version
    </a>
</div>
    </form>
    <a href="admin.php" class="back">← Back to Admin</a>
</div>

<script>
function updatePreview() {
    var form = document.getElementById('settingsForm');
    var formData = new FormData(form);
    var settings = {};
    for (var pair of formData.entries()) {
        if (pair[0] === 'logo_file' || pair[0] === 'featured_product_ids[]') continue;
        settings[pair[0]] = pair[1];
    }
    var showDeals = document.getElementById('show_deals');
    if (showDeals) settings['show_deals'] = showDeals.checked ? '1' : '0';
    fetch('preview_save.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(settings)
    }).then(function() {
        var page = document.getElementById('previewPage').value;
        document.getElementById('previewFrame').src = 'preview.php?page=' + page + '&t=' + Date.now();
    });
}
document.getElementById('previewPage').addEventListener('change', updatePreview);
</script>
</body>
</html>