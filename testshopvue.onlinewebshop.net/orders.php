<?php
if (!defined('SECURE_ACCESS')) { die('Direct access not permitted'); }
require_once 'auth.php';
require_once 'config.php';

// --- LOAD SETTINGS FOR COLOURS & CURRENCY ---
$settings = [];
$stmt = $pdo->query("SELECT * FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$primaryColor  = $settings['primary_color']  ?? '#ff5c2b';
$bodyBgColor   = $settings['body_bg_color']  ?? '#f2f2f6';
$bodyTextColor = $settings['body_text_color'] ?? '#0d0d14';
$currencySymbol = $settings['currency_symbol'] ?? '$';

// --- HANDLE ACTIONS (delete / update status) ---
if (isset($_GET['action']) && isset($_GET['order_id'])) {
    $orderId = (int)$_GET['order_id'];
    if ($_GET['action'] === 'delete') {
        // cascade delete items automatically due to foreign key
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        header('Location: orders.php?deleted=1');
        exit;
    } elseif ($_GET['action'] === 'status' && isset($_GET['status'])) {
        $newStatus = $_GET['status'] === 'paid' ? 'paid' : 'new';
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);
        header('Location: orders.php?updated=1');
        exit;
    }
}

// --- FETCH ALL ORDERS WITH ITEMS ---
$sql = "SELECT o.id AS order_id, o.customer_name, o.customer_phone, o.customer_email,
               o.customer_message, o.total, o.status, o.created_at,
               oi.product_name, oi.quantity, oi.price, oi.subtotal
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        ORDER BY o.created_at DESC, oi.id ASC";
$rows = $pdo->query($sql)->fetchAll();

$orders = [];
foreach ($rows as $row) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'id'              => $oid,
            'customer_name'   => $row['customer_name'],
            'customer_phone'  => $row['customer_phone'],
            'customer_email'  => $row['customer_email'],
            'customer_message'=> $row['customer_message'],
            'total'           => $row['total'],
            'status'          => $row['status'],
            'created_at'      => $row['created_at'],
            'items'           => []
        ];
    }
    if ($row['product_name'] !== null) {
        $orders[$oid]['items'][] = [
            'product_name' => $row['product_name'],
            'quantity'     => $row['quantity'],
            'price'        => $row['price'],
            'subtotal'     => $row['subtotal']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: <?php echo $primaryColor; ?>;
            --body-bg: <?php echo $bodyBgColor; ?>;
            --body-text: <?php echo $bodyTextColor; ?>;
            --white: #fff;
            --border: #e8e8ef;
            --shadow: 0 1px 4px rgba(0,0,0,0.06);
        }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--body-bg);
            color: var(--body-text);
            margin: 0; padding: 28px;
            -webkit-font-smoothing: antialiased;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { font-size: 2rem; margin-bottom: 8px; }
        .back-link { display: inline-block; margin-bottom: 24px; color: var(--primary); text-decoration: none; font-weight: 600; }
        .message { padding: 10px 16px; border-radius: 10px; margin-bottom: 20px; }
        .message.success { background: #d4edda; color: #155724; }

        .order-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            overflow: hidden;
        }
        .order-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .order-id { font-weight: 700; font-size: 1.1rem; }
        .order-date { color: #777; font-size: 0.85rem; }
        .order-status .badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-new { background: #e0f2fe; color: #0369a1; }
        .badge-paid { background: #d4edda; color: #155724; }

        .customer-info {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
        }
        .customer-info div { font-size: 0.9rem; }
        .customer-info strong { display: block; font-size: 0.75rem; color: #888; margin-bottom: 2px; }
        .items-list {
            padding: 16px 20px;
        }
        .items-list table {
            width: 100%;
            border-collapse: collapse;
        }
        .items-list th, .items-list td {
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }
        .items-list th { text-align: left; color: #777; font-weight: 500; }
        .items-list td:last-child, .items-list th:last-child { text-align: right; }
        .order-total {
            text-align: right;
            font-weight: 700;
            font-size: 1rem;
            padding: 8px 20px 16px;
        }
        .order-actions {
            padding: 12px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .btn-sm {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            cursor: pointer;
            background: #e0e7ff;
            color: #1e3a8a;
        }
        .btn-sm.btn-paid { background: #d4edda; color: #155724; }
        .btn-sm.btn-unpaid { background: #fef3c7; color: #92400e; }
        .btn-sm.btn-delete { background: #ffe0e0; color: #b91c1c; }
        .btn-sm:hover { opacity: 0.85; }
        .empty { text-align: center; padding: 60px; background: var(--white); border-radius: 12px; color: #999; }

        @media (max-width: 768px) {
            body { padding: 16px; }
            .customer-info { grid-template-columns: 1fr; }
            .order-header { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>📦 Orders Manager</h1>
    <a href="admin.php" class="back-link">← Back to Admin</a>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="message success">✅ Order deleted successfully.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="message success">✅ Order status updated.</div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="empty">
            <i class="fa-solid fa-inbox" style="font-size: 2rem; color: #ccc;"></i>
            <p>No orders yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <span class="order-id">#<?php echo $order['id']; ?></span>
                    <span class="order-date"> — <?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="order-status">
                    <span class="badge <?php echo $order['status'] === 'paid' ? 'badge-paid' : 'badge-new'; ?>">
                        <?php echo $order['status'] === 'paid' ? 'Paid ✅' : 'New 🆕'; ?>
                    </span>
                </div>
            </div>

            <div class="customer-info">
                <div><strong>Customer</strong> <?php echo htmlspecialchars($order['customer_name']); ?></div>
                <div><strong>Phone</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></div>
                <?php if (!empty($order['customer_email'])): ?>
                    <div><strong>Email</strong> <?php echo htmlspecialchars($order['customer_email']); ?></div>
                <?php endif; ?>
                <?php if (!empty($order['customer_message'])): ?>
                    <div><strong>Message</strong> <?php echo nl2br(htmlspecialchars($order['customer_message'])); ?></div>
                <?php endif; ?>
            </div>

            <div class="items-list">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo $currencySymbol . number_format($item['price'], 2); ?></td>
                            <td><?php echo $currencySymbol . number_format($item['subtotal'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($order['items'])): ?>
                        <tr><td colspan="4" style="color:#999;">No items (possibly deleted products).</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="order-total">
                Total: <strong><?php echo $currencySymbol . number_format($order['total'], 2); ?></strong>
            </div>

            <div class="order-actions">
                <?php if ($order['status'] === 'new'): ?>
                    <a href="orders.php?action=status&order_id=<?php echo $order['id']; ?>&status=paid" class="btn-sm btn-paid">
                        <i class="fa-solid fa-check"></i> Mark as Paid
                    </a>
                <?php else: ?>
                    <a href="orders.php?action=status&order_id=<?php echo $order['id']; ?>&status=unpaid" class="btn-sm btn-unpaid">
                        <i class="fa-solid fa-rotate-left"></i> Mark as Unpaid
                    </a>
                <?php endif; ?>
                <a href="orders.php?action=delete&order_id=<?php echo $order['id']; ?>" class="btn-sm btn-delete"
                   onclick="return confirm('Permanently delete this order?')">
                    <i class="fa-solid fa-trash"></i> Delete Order
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>