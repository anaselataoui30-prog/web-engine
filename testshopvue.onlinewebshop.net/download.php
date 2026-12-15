<?php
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

// --- Load current settings ---
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// --- Create temp folder ---
$storeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $settings['site_name'] ?? 'my_store');
$tempDir = 'temp/' . $storeName . '/';

if (!file_exists($tempDir)) {
    mkdir($tempDir, 0777, true);
    mkdir($tempDir . 'uploads', 0777, true);
}

// --- List of files to bake (CLIENT SAFE ONLY) ---
$filesToBake = [
    'builder.php',
    'deals.php',
    'cart.php',
    'wishlist.php',
    'checkout.php',
    'product.php',
    'translate.php',
    'cart_actions.php',
    'wishlist_actions.php',
];

// Files to copy as-is
$filesToCopy = [
    'set_password.php',
    'ajax_counts.php',
    'auth_client_store.php',
    'admin_client_store.php',
    'orders_client_store.php',
    'add_client_product.php',
    'edit_client_product.php',
    'update_client_product.php',
    'delete_client_product.php',
    'sample_products.php',
];

// --- Bake settings into files ---
foreach ($filesToBake as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        foreach ($settings as $key => $value) {
            $escaped = addslashes($value ?? '');
            $content = preg_replace(
                "/\\\$settings\s*\[\s*'{$key}'\s*\]/",
                "'" . $escaped . "'",
                $content
            );
        }
        file_put_contents($tempDir . $file, $content);
    }
}

// --- Copy files that don't need baking ---
foreach ($filesToCopy as $file) {
    if (file_exists($file)) {
        copy($file, $tempDir . $file);
    }
}

// Rename client auth file to auth.php
if (file_exists($tempDir . 'auth_client_store.php')) {
    rename($tempDir . 'auth_client_store.php', $tempDir . 'auth.php');
}

// Rename client admin file to admin.php
if (file_exists($tempDir . 'admin_client_store.php')) {
    rename($tempDir . 'admin_client_store.php', $tempDir . 'admin.php');
}

// Rename client orders file to orders.php
if (file_exists($tempDir . 'orders_client_store.php')) {
    rename($tempDir . 'orders_client_store.php', $tempDir . 'orders.php');
}

// Rename client CRUD files
if (file_exists($tempDir . 'add_client_product.php')) {
    rename($tempDir . 'add_client_product.php', $tempDir . 'add_product.php');
}
if (file_exists($tempDir . 'edit_client_product.php')) {
    rename($tempDir . 'edit_client_product.php', $tempDir . 'edit_product.php');
}
if (file_exists($tempDir . 'update_client_product.php')) {
    rename($tempDir . 'update_client_product.php', $tempDir . 'update_product.php');
}
if (file_exists($tempDir . 'delete_client_product.php')) {
    rename($tempDir . 'delete_client_product.php', $tempDir . 'delete_product.php');
}

// Rename the store page from builder.php to index.php
if (file_exists($tempDir . 'builder.php')) {
    rename($tempDir . 'builder.php', $tempDir . 'index.php');
}

// --- ALWAYS copy the config template as config.php ---
if (file_exists('config_template.php')) {
    copy('config_template.php', $tempDir . 'config.php');
} else {
    // Fallback: create a minimal config if template is missing
    file_put_contents($tempDir . 'config.php', "<?php\n// Please edit with your database credentials.\n// See README.txt for instructions.\n");
}

// --- Copy logo and always add a placeholder ---
if (!empty($settings['logo_image']) && file_exists('uploads/' . $settings['logo_image'])) {
    copy('uploads/' . $settings['logo_image'], $tempDir . 'uploads/' . $settings['logo_image']);
}
file_put_contents($tempDir . 'uploads/placeholder.txt', 'Place your product images here.');

// --- Generate database.sql ---
$sql = "-- Database for " . ($settings['site_name'] ?? 'My Store') . "\n\n";

$sql .= "CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    discount INT DEFAULT 0,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    shipping_price DECIMAL(10,2) DEFAULT NULL,
    additional_images TEXT DEFAULT NULL,
    category VARCHAR(100) DEFAULT NULL,
    featured TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";

$sql .= "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(50) NOT NULL,
    customer_email VARCHAR(255) DEFAULT NULL,
    customer_message TEXT,
    total DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";

$sql .= "CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";

$sql .= "CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";

$sql .= "CREATE TABLE IF NOT EXISTS settings_presets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    preset_name VARCHAR(100) NOT NULL,
    settings_json LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n";

// Insert current settings
foreach ($settings as $key => $value) {
    $escaped = addslashes($value ?? '');
    $sql .= "INSERT INTO settings (setting_key, setting_value) VALUES ('{$key}', '{$escaped}') ON DUPLICATE KEY UPDATE setting_value = '{$escaped}';\n";
}

// Insert sample products
if (file_exists('sample_products.php')) {
    require_once 'sample_products.php';
    $sampleProducts = getSampleProducts();
    foreach ($sampleProducts as $p) {
        $escapedName = addslashes($p['name']);
        $escapedDesc = addslashes($p['description']);
        $sql .= "INSERT INTO products (name, price, discount, description, shipping_price, category) VALUES ('{$escapedName}', {$p['price']}, {$p['discount']}, '{$escapedDesc}', {$p['shipping_price']}, '{$p['category']}');\n";
    }
}

file_put_contents($tempDir . 'database.sql', $sql);

// --- Create README ---
$readme = strtoupper($settings['site_name'] ?? 'My Store') . "\n\n";
$readme .= "INSTALLATION:\n";
$readme .= "1. Upload all files to your hosting\n";
$readme .= "2. Create a MySQL database\n";
$readme .= "3. Import database.sql into your database\n";
$readme .= "4. Edit config.php with your database credentials (lines 10-13)\n";
$readme .= "5. Visit your site - it's live!\n";
$readme .= "6. Go to /set_password.php to set your admin password\n";
$readme .= "7. DELETE set_password.php after setting the password\n";
$readme .= "8. Go to /admin.php to manage products\n";
file_put_contents($tempDir . 'README.txt', $readme);

// --- Create ZIP ---
$zipName = $storeName . '.zip';

if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tempDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            $filePath = $file->getRealPath();
            $relativePath = str_replace($tempDir, '', $filePath);
            $zip->addFile($filePath, $relativePath);
        }
        $zip->close();

        // Increment client download counter
        if (isset($_SESSION['client_access'])) {
            $stmt = $pdo->prepare("UPDATE users SET downloads_used = downloads_used + 1 WHERE access_code = ?");
            $stmt->execute([$_SESSION['client_access']]);
            $_SESSION['client_downloads'] = ($_SESSION['client_downloads'] ?? 0) + 1;
        }

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipName));
        readfile($zipName);
        unlink($zipName);

        // Cleanup temp folder
        array_map('unlink', glob("$tempDir*.*"));
        if (file_exists($tempDir . 'uploads')) {
            array_map('unlink', glob($tempDir . 'uploads/*.*'));
            rmdir($tempDir . 'uploads');
        }
        rmdir($tempDir);
        exit;
    }
}

echo "Could not create ZIP file.";