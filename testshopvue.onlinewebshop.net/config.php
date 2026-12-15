<?php
define('SECURE_ACCESS', true);

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

session_start();

$host = 'fdb1029.awardspace.net';          // e.g. fdb1030.awardspace.net
$db   = '4770871_testshopvue';           // your database name
$user = '4770871_testshopvue';      // your database username
$pass = 'anas0000';      // your database password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Home page filename – change this if you rename the store
$homePage = 'builder.php';

require_once 'sample_products.php';

// Use this function everywhere instead of direct DB queries
function getProducts($pdo) {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
    if (empty($products)) {
        return getSampleProducts();
    }
    return $products;
}
