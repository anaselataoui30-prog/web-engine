<?php
require_once 'config.php';

// Initialize wishlist if not set
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

$action     = $_GET['action'] ?? '';
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$redirect   = $_GET['redirect'] ?? 'index.php';
$isAjax     = ($_GET['ajax'] ?? '') === '1';

// Add to wishlist
if ($action === 'add' && $product_id > 0) {
    // Check product exists in database
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    if ($stmt->fetch()) {
        if (!in_array($product_id, $_SESSION['wishlist'])) {
            $_SESSION['wishlist'][] = $product_id;
        }
    }
}

// Remove from wishlist
if ($action === 'remove' && $product_id > 0) {
    $_SESSION['wishlist'] = array_filter($_SESSION['wishlist'], function($id) use ($product_id) {
        return $id != $product_id;
    });
    // Re-index array to prevent gaps
    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
}

// AJAX response – return both counts
if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode([
        'status'   => 'ok',
        'wishlist' => count($_SESSION['wishlist']),
        'cart'     => array_sum($_SESSION['cart'] ?? [])
    ]);
    exit;
}

// Normal redirect
if (!empty($redirect)) {
    header('Location: ' . $redirect);
    exit;
}