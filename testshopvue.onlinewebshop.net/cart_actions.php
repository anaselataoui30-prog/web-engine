<?php
require_once 'config.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action     = $_GET['action'] ?? '';
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$quantity   = isset($_GET['qty']) ? max(1, (int)$_GET['qty']) : 1;
$redirect   = $_GET['redirect'] ?? 'index.php';
$isAjax     = ($_GET['ajax'] ?? '') === '1';

// Perform the action
if ($action === 'add' && $product_id > 0) {
    // Check product exists
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    if ($stmt->fetch()) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = $quantity;
        }
    }
}

if ($action === 'remove' && $product_id > 0) {
    unset($_SESSION['cart'][$product_id]);
}

if ($action === 'update' && $product_id > 0) {
    if ($quantity > 0) {
        $_SESSION['cart'][$product_id] = $quantity;
    } else {
        unset($_SESSION['cart'][$product_id]);
    }
}

// AJAX response
if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode([
        'status'   => 'ok',
        'cart'     => array_sum($_SESSION['cart']),
        'wishlist' => count($_SESSION['wishlist'] ?? [])
    ]);
    exit;
}

// Normal redirect
header('Location: ' . $redirect);
exit;