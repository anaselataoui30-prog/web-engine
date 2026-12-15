<?php
// Allow cross-origin requests if needed (optional)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Validate required fields
$name    = trim($input['customer']['name'] ?? '');
$phone   = trim($input['customer']['phone'] ?? '');
$email   = trim($input['customer']['email'] ?? '');
$message = trim($input['customer']['message'] ?? '');
$cart    = $input['cart'] ?? [];
$total   = floatval($input['total'] ?? 0);

if ($name === '' || $phone === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Name and phone are required']);
    exit;
}

if (empty($cart)) {
    http_response_code(400);
    echo json_encode(['error' => 'Cart is empty']);
    exit;
}

// Database connection (use the same credentials as config.php)
$host = 'localhost';         // or your InfinityFree host (e.g., sql123.epizy.com)
$db   = 'your_database';     // same as in config.php
$user = 'your_db_user';      // same as in config.php
$pass = 'your_db_password';  // same as in config.php
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Insert order
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_phone, customer_email, customer_message, total) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $phone, $email, $message, $total]);
    $orderId = $pdo->lastInsertId();

    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($cart as $item) {
        $productId = intval($item['id'] ?? 0);
        $productName = $item['name'] ?? 'Unknown';
        $price = floatval($item['price'] ?? 0);
        $qty = intval($item['quantity'] ?? 1);
        $subtotal = floatval($item['subtotal'] ?? $price * $qty);
        $stmtItem->execute([$orderId, $productId, $productName, $price, $qty, $subtotal]);
    }

    $pdo->commit();

    // Optional: Send WhatsApp notification using a service (e.g., Twilio, Callmebot)
    // sendWhatsAppNotification($orderId, $name, $phone, $total);

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'message' => 'Order received successfully'
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save order: ' . $e->getMessage()]);
}
?>