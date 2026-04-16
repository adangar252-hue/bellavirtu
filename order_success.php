<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
if ($orderId <= 0) {
    redirect('index.php');
}

$isAdmin = admin_is_logged_in();

if (!$isAdmin) {
    require_user_login();
    $stmt = $conn->prepare('SELECT id, fullname, email, total, status, created_at FROM orders WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $orderId, $_SESSION['user_id']);
} else {
    $stmt = $conn->prepare('SELECT id, fullname, email, total, status, created_at FROM orders WHERE id = ?');
    $stmt->bind_param('i', $orderId);
}
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    http_response_code(404);
    echo 'Order not found.';
    exit;
}

$itemStmt = $conn->prepare('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ?');
$itemStmt->bind_param('i', $orderId);
$itemStmt->execute();
$items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'Order Placed';
require_once __DIR__ . '/includes/header.php';
?>
    <section class="page-header">
        <div class="container">
            <h1>Order Placed</h1>
            <p>Thank you for your purchase</p>
        </div>
    </section>

    <section class="checkout-section">
        <div class="checkout-container">
            <div class="checkout-form">
                <h2>Order Details</h2>
                <div class="summary-row">
                    <span>Order ID</span>
                    <span>#<?= (int) $order['id'] ?><?= $isAdmin ? ' (Admin View)' : '' ?></span>
                </div>
                <div class="summary-row">
                    <span>Name</span>
                    <span><?= e($order['fullname']) ?></span>
                </div>
                <div class="summary-row">
                    <span>Email</span>
                    <span><?= e($order['email']) ?></span>
                </div>
                <div class="summary-row">
                    <span>Status</span>
                    <span><?= e($order['status']) ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span><?= e(money((float) $order['total'])) ?></span>
                </div>

                <a href="shop.php" class="btn btn-pink" style="width: 100%; margin-top: 20px; text-align: center;">Continue Shopping</a>
            </div>

            <div class="order-summary">
                <h2>Items</h2>
                <?php foreach ($items as $item): ?>
                <div class="order-item">
                    <div class="order-item-info">
                        <div class="order-item-name"><?= e($item['product_name']) ?></div>
                        <div class="order-item-price"><?= e(money((float) $item['unit_price'])) ?> x <?= (int) $item['quantity'] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
