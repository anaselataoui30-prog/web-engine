<?php
define('SECURE_ACCESS', true);

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

session_start();

// =====================================================
// EDIT THESE FOUR LINES WITH YOUR REAL DATABASE DETAILS
// =====================================================
$host = 'YOUR_DB_HOST';               // e.g. fdb1030.awardspace.net
$db   = 'YOUR_DATABASE_NAME';         // your database name
$user = 'YOUR_DATABASE_USERNAME';     // your database username
$pass = 'YOUR_DATABASE_PASSWORD';     // your database password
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
    die("Database connection failed. Please edit config.php with your correct credentials.");
}

// Home page filename – change this if you rename the main store file
$homePage = 'index.php';

// Helper function to show sample products when database is empty
require_once 'sample_products.php';
function getProducts($pdo) {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
    if (empty($products)) {
        return getSampleProducts();
    }
    return $products;
}