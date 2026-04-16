<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// ── Add to cart ───────────────────────────────────────────────
$addId = isset($_GET['add']) ? (int) $_GET['add'] : 0;
if ($addId > 0) {
    if (!user_is_logged_in()) {
        $_SESSION['redirect_after_login'] = 'cart.php?add=' . $addId;
        $_SESSION['login_message'] = 'Please login to add items to cart';
        redirect('login.php');
        exit;
    }
    $qty = isset($_GET['qty']) ? (int) $_GET['qty'] : 1;
    if ($qty < 1) $qty = 1;
    cart_add($addId, $qty);
    redirect('cart.php');
}

// ── Remove from cart ──────────────────────────────────────────
$removeId = isset($_GET['remove']) ? (int) $_GET['remove'] : 0;
if ($removeId > 0) {
    cart_remove($removeId);
    redirect('cart.php');
}

// ── Update quantities (POST) ──────────────────────────────────
if (is_post() && isset($_POST['qty']) && is_array($_POST['qty'])) {
    foreach ($_POST['qty'] as $pid => $q) {
        cart_set_qty((int) $pid, (int) $q);
    }
    redirect('cart.php');
}

// ── Load cart items ───────────────────────────────────────────
$cart = cart_get();
$productMap = [];
$items = [];
$subtotal = 0.0;

if (!empty($cart)) {
    $ids = array_values(array_filter(array_map('intval', array_keys($cart)), fn($v) => $v > 0));
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmt = $conn->prepare("SELECT id, name, price, image_path FROM products WHERE id IN ($placeholders) AND is_active = 1");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $productMap[(int) $row['id']] = $row;
        }
    }

    foreach ($cart as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($pid <= 0 || $qty <= 0 || !isset($productMap[$pid])) continue;
        $p = $productMap[$pid];
        $lineTotal = ((float) $p['price']) * $qty;
        $subtotal += $lineTotal;
        $items[] = [
            'id'         => $pid,
            'name'       => $p['name'],
            'price'      => (float) $p['price'],
            'image_path' => $p['image_path'],
            'qty'        => $qty,
            'line_total' => $lineTotal,
        ];
    }
}

$shipping = $subtotal > 0 ? 25.0 : 0.0;
$total = $subtotal + $shipping;
$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
?>
    <section class="hero">
        <div class="container">
            <h1>Shopping Cart</h1>
            <p>Review your items</p>
        </div>
    </section>

    <section class="cart-section">
        <div class="container">
            <form method="POST" action="cart.php">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding: 20px;">Your cart is empty.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td data-label="Product">
                            <div class="cart-item-mobile">
                                <a href="product.php?id=<?= (int) $item['id'] ?>"><img src="<?= e($item['image_path']) ?>" alt="<?= e($item['name']) ?>" class="cart-item-image"></a>
                                <span><?= e($item['name']) ?></span>
                            </div>
                        </td>
                        <td data-label="Price"><?= e(money((float) $item['price'])) ?></td>
                        <td data-label="Quantity">
                            <div class="quantity-input">
                                <button type="button">-</button>
                                <input type="number" name="qty[<?= (int) $item['id'] ?>]" value="<?= (int) $item['qty'] ?>" min="1" style="width: 60px;">
                                <button type="button">+</button>
                            </div>
                        </td>
                        <td data-label="Total"><?= e(money((float) $item['line_total'])) ?></td>
                        <td data-label="Action"><a href="cart.php?remove=<?= (int) $item['id'] ?>" class="btn btn-small btn-danger">Remove</a></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php if (!empty($items)): ?>
            <div style="margin-top: 10px; display: flex; justify-content: flex-end;">
                <button type="submit" class="btn btn-small">Update Cart</button>
            </div>
            <?php endif; ?>
            </form>

            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span><?= e(money($subtotal)) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span><?= e(money($shipping)) ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span><?= e(money($total)) ?></span>
                </div>
                <a href="checkout.php" class="btn btn-pink" style="width: 100%; margin-top: 20px; text-align: center;">Proceed to Checkout</a>
            </div>
        </div>
    </section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.quantity-input').forEach(function(box) {
            const minusBtn = box.querySelector('button:first-child');
            const plusBtn = box.querySelector('button:last-child');
            const input = box.querySelector('input[type="number"]');

            minusBtn.addEventListener('click', function() {
                let current = parseInt(input.value) || 1;
                const min = parseInt(input.min) || 1;
                if (current > min) input.value = current - 1;
            });

            plusBtn.addEventListener('click', function() {
                let current = parseInt(input.value) || 1;
                input.value = current + 1;
            });
        });
    });
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
