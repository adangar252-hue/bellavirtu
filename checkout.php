<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart = cart_get();
if (empty($cart)) {
    redirect('cart.php');
}

$ids = array_keys($cart);
$ids = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
$productMap = [];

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

$items = [];
$subtotal = 0.0;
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

if (empty($items)) {
    cart_clear();
    redirect('cart.php');
}

$shipping = $subtotal > 0 ? 25.0 : 0.0;
$total    = $subtotal + $shipping;

if (is_post()) {
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email    = trim((string)($_POST['email']    ?? ''));
    $phone    = trim((string)($_POST['phone']    ?? ''));
    $address  = trim((string)($_POST['address']  ?? ''));
    $city     = trim((string)($_POST['city']     ?? ''));
    $pin      = trim((string)($_POST['pin']      ?? ''));
    $country  = trim((string)($_POST['country']  ?? ''));
    $state    = trim((string)($_POST['Statename'] ?? ''));

    if ($fullname===''||$email===''||$address===''||$city===''||$pin===''||$country===''||$state==='') {
        http_response_code(400); echo 'Please fill all required fields.'; exit;
    }

    $paymentMethod = trim((string)($_POST['payment_method'] ?? 'card'));
    if (!in_array($paymentMethod, ['card','cod'], true)) $paymentMethod = 'card';

    if ($paymentMethod === 'card') {
        $cardname   = trim((string)($_POST['cardname']   ?? ''));
        $cardnumber = trim((string)($_POST['cardnumber'] ?? ''));
        $expiry     = trim((string)($_POST['expiry']     ?? ''));
        $cvv        = trim((string)($_POST['cvv']        ?? ''));
        if ($cardname===''||$cardnumber===''||$expiry===''||$cvv==='') {
            http_response_code(400); echo 'Please fill all card details.'; exit;
        }
    }

    $conn->begin_transaction();
    try {
        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $status = 'pending';
        $stmt = $conn->prepare('INSERT INTO orders (user_id,fullname,email,phone,address,city,pin,state,country,payment_method,subtotal,shipping,total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->bind_param('isssssssssddds',$userId,$fullname,$email,$phone,$address,$city,$pin,$state,$country,$paymentMethod,$subtotal,$shipping,$total,$status);
        $stmt->execute();
        $orderId = (int)$conn->insert_id;

        $itemStmt = $conn->prepare('INSERT INTO order_items (order_id,product_id,product_name,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?)');
        foreach ($items as $it) {
            $pid=$it['id']; $pname=$it['name']; $unit=$it['price']; $q=$it['qty']; $lt=$it['line_total'];
            $itemStmt->bind_param('iisdid',$orderId,$pid,$pname,$unit,$q,$lt);
            $itemStmt->execute();
        }

        $conn->commit();
        cart_clear();

        // Send order confirmation email (temporarily disabled for testing)
        // $orderForMail = [
        //     'id'             => $orderId,
        //     'fullname'       => $fullname,
        //     'email'          => $email,
        //     'phone'          => $phone,
        //     'address'        => $address,
        //     'city'           => $city,
        //     'pin'            => $pin,
        //     'state'          => $state,
        //     'country'        => $country,
        //     'payment_method' => $paymentMethod,
        //     'subtotal'       => $subtotal,
        //     'shipping'       => $shipping,
        //     'total'          => $total,
        // ];
        // sendOrderConfirmEmail($orderForMail, $items);

        redirect('order_success.php?order_id='.$orderId);
    } catch (Throwable $e) {
        $conn->rollback();
        error_log("Checkout Error: " . $e->getMessage());
        error_log("Error Trace: " . $e->getTraceAsString());
        http_response_code(500); 
        echo 'Failed to place order. Error: ' . $e->getMessage(); 
        exit;
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.co-wrap{max-width:1100px;margin:48px auto;padding:0 20px;display:grid;grid-template-columns:1fr 400px;gap:32px;align-items:start}
.co-card{background:#fff;border-radius:16px;box-shadow:0 2px 20px rgba(0,0,0,.07);padding:32px;margin-bottom:24px}
.co-card:last-child{margin-bottom:0}
.co-card-title{font-size:1.1rem;font-weight:700;color:#1a1a1a;margin:0 0 24px;padding-bottom:14px;border-bottom:2px solid #f5f5f5;display:flex;align-items:center;gap:10px}
.co-card-title .step{width:28px;height:28px;background:#e91e8c;color:#fff;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.82rem;font-weight:700;flex-shrink:0}
.co-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.co-grid .full{grid-column:1/-1}
.co-field{display:flex;flex-direction:column;gap:6px}
.co-field label{font-size:.82rem;font-weight:600;color:#555;text-transform:uppercase;letter-spacing:.4px}
.co-field input,.co-field select{padding:11px 14px;border:1.5px solid #e0e0e0;border-radius:9px;font-size:.95rem;color:#1a1a1a;background:#fafafa;transition:border-color .2s,box-shadow .2s;outline:none;width:100%;box-sizing:border-box}
.co-field input:focus,.co-field select:focus{border-color:#e91e8c;box-shadow:0 0 0 3px rgba(233,30,140,.1);background:#fff}
.pay-options{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:24px}
.pay-opt{border:2px solid #e8e8e8;border-radius:12px;padding:15px 20px;display:flex;align-items:center;gap:12px;cursor:pointer;transition:all .2s;background:#fff;font-weight:600;font-size:.95rem;color:#333}
.pay-opt:hover{border-color:#e91e8c;background:#fff9fc}
.pay-opt.active{border-color:#e91e8c;background:#fff3f9;color:#e91e8c}
.pay-opt input[type="radio"]{accent-color:#e91e8c;width:17px;height:17px;flex-shrink:0}
.pay-opt .pay-icon{font-size:1.3rem}
#card-fields{display:grid;grid-template-columns:1fr 1fr;gap:16px}
#card-fields .full{grid-column:1/-1}
.cod-notice{display:none;background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px;padding:14px 18px;color:#166534;font-size:.9rem;gap:10px;align-items:center}
.cod-notice.show{display:flex}
.co-submit{width:100%;padding:15px;background:linear-gradient(135deg,#e91e8c,#c2185b);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:700;cursor:pointer;margin-top:24px;transition:transform .15s,box-shadow .15s;box-shadow:0 4px 15px rgba(233,30,140,.3)}
.co-submit:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(233,30,140,.4)}
.summary-card{background:#fff;border-radius:16px;box-shadow:0 2px 20px rgba(0,0,0,.07);padding:28px;position:sticky;top:24px}
.summary-title{font-size:1.1rem;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:14px;border-bottom:2px solid #f5f5f5}
.summary-items{display:flex;flex-direction:column;gap:14px;margin-bottom:20px}
.s-item{display:flex;gap:12px;align-items:center}
.s-item img{width:54px;height:54px;object-fit:cover;border-radius:10px;border:1px solid #f0f0f0;flex-shrink:0}
.s-item-info{flex:1;min-width:0}
.s-item-name{font-size:.88rem;font-weight:600;color:#1a1a1a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.s-item-meta{font-size:.8rem;color:#888;margin-top:2px}
.s-item-price{font-weight:700;color:#1a1a1a;font-size:.92rem;white-space:nowrap}
.summary-divider{border:none;border-top:1.5px solid #f5f5f5;margin:16px 0}
.s-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;font-size:.92rem;color:#555}
.s-row span:last-child{font-weight:600;color:#1a1a1a}
.s-row.total{font-size:1.05rem;font-weight:700;color:#1a1a1a;margin-top:12px;padding-top:12px;border-top:2px solid #f0f0f0}
.s-row.total span:last-child{color:#e91e8c;font-size:1.15rem}
.co-breadcrumb{max-width:1100px;margin:24px auto 0;padding:0 20px;font-size:.85rem;color:#999}
.co-breadcrumb a{color:#e91e8c;text-decoration:none}
.co-breadcrumb a:hover{text-decoration:underline}
@media(max-width:820px){.co-wrap{grid-template-columns:1fr}.co-grid{grid-template-columns:1fr}#card-fields{grid-template-columns:1fr}.summary-card{position:static}}
@media(max-width:480px){.pay-options{grid-template-columns:1fr}}
</style>

<div class="co-breadcrumb">
    <a href="index.php">Home</a> &rsaquo;
    <a href="cart.php">Cart</a> &rsaquo;
    Checkout
</div>

<div class="co-wrap">
    <div>
        <form action="checkout.php" method="POST" id="checkoutForm">

            <div class="co-card">
                <h2 class="co-card-title"><span class="step">1</span> Shipping Information</h2>
                <div class="co-grid">
                    <div class="co-field full">
                        <label for="fullname">Full Name *</label>
                        <input type="text" id="fullname" name="fullname" placeholder="John Doe" required>
                    </div>
                    <div class="co-field">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" placeholder="you@email.com" required>
                    </div>
                    <div class="co-field">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" placeholder="+91 98765 43210" required>
                    </div>
                    <div class="co-field full">
                        <label for="address">Street Address *</label>
                        <input type="text" id="address" name="address" placeholder="House no, Street, Area" required>
                    </div>
                    <div class="co-field">
                        <label for="city">City *</label>
                        <input type="text" id="city" name="city" placeholder="Mumbai" required>
                    </div>
                    <div class="co-field">
                        <label for="pin">Pin Code *</label>
                        <input type="text" id="pin" name="pin" placeholder="400001" required>
                    </div>
                    <div class="co-field">
                        <label for="Statename">State *</label>
                        <input type="text" id="Statename" name="Statename" placeholder="Maharashtra" required>
                    </div>
                    <div class="co-field">
                        <label for="country">Country *</label>
                        <select id="country" name="country" required>
                            <option value="">Select Country</option>
                            <option value="IN" selected>India</option>
                            <option value="US">United States</option>
                            <option value="UK">United Kingdom</option>
                            <option value="CA">Canada</option>
                            <option value="AU">Australia</option>
                            <option value="JP">Japan</option>
                            <option value="DE">Germany</option>
                            <option value="MX">Mexico</option>
                            <option value="NZ">New Zealand</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="co-card">
                <h2 class="co-card-title"><span class="step">2</span> Payment Method</h2>

                <div class="pay-options">
                    <label class="pay-opt active" id="label-card">
                        <input type="radio" name="payment_method" value="card" id="pay_card" checked>
                        <span class="pay-icon">💳</span>
                        Pay by Card
                    </label>
                    <label class="pay-opt" id="label-cod">
                        <input type="radio" name="payment_method" value="cod" id="pay_cod">
                        <span class="pay-icon">🚚</span>
                        Cash on Delivery
                    </label>
                </div>

                <div id="card-fields">
                    <div class="co-field full">
                        <label for="cardname">Name on Card</label>
                        <input type="text" id="cardname" name="cardname" placeholder="John Doe">
                    </div>
                    <div class="co-field full">
                        <label for="cardnumber">Card Number</label>
                        <input type="text" id="cardnumber" name="cardnumber" placeholder="1234 5678 9012 3456" maxlength="19">
                    </div>
                    <div class="co-field">
                        <label for="expiry">Expiry Date</label>
                        <input type="text" id="expiry" name="expiry" placeholder="MM/YY" maxlength="5">
                    </div>
                    <div class="co-field">
                        <label for="cvv">CVV</label>
                        <input type="text" id="cvv" name="cvv" placeholder="123" maxlength="4">
                    </div>
                </div>

                <div class="cod-notice" id="cod-notice">
                    <span style="font-size:1.5rem;">🚚</span>
                    <div>
                        <strong>Cash on Delivery Selected</strong>
                        You will pay <strong><?= e(money($total)) ?></strong> when your order arrives.
                    </div>
                </div>

                <button type="submit" class="co-submit">
                    🔒 Place Order &mdash; <?= e(money($total)) ?>
                </button>
            </div>

        </form>
    </div>

    <div>
        <div class="summary-card">
            <h2 class="summary-title">Order Summary</h2>
            <div class="summary-items">
                <?php foreach ($items as $item): ?>
                <div class="s-item">
                    <img src="<?= e($item['image_path']) ?>" alt="<?= e($item['name']) ?>">
                    <div class="s-item-info">
                        <div class="s-item-name"><?= e($item['name']) ?></div>
                        <div class="s-item-meta">Qty: <?= (int)$item['qty'] ?></div>
                    </div>
                    <div class="s-item-price"><?= e(money($item['line_total'])) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <hr class="summary-divider">
            <div class="s-row"><span>Subtotal</span><span><?= e(money($subtotal)) ?></span></div>
            <div class="s-row"><span>Shipping</span><span><?= e(money($shipping)) ?></span></div>
            <div class="s-row total"><span>Total</span><span><?= e(money($total)) ?></span></div>
            <div style="margin-top:18px;background:#fdf8ff;border-radius:10px;padding:12px 14px;font-size:.82rem;color:#888;display:flex;gap:8px;align-items:flex-start;">
                <span>🔒</span>
                <span>Your payment information is encrypted and secure.</span>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
    const cardRadio=document.getElementById('pay_card');
    const codRadio=document.getElementById('pay_cod');
    const cardFields=document.getElementById('card-fields');
    const codNotice=document.getElementById('cod-notice');
    const labelCard=document.getElementById('label-card');
    const labelCod=document.getElementById('label-cod');
    const cardInputs=cardFields.querySelectorAll('input');

    function update(){
        const isCard=cardRadio.checked;
        cardFields.style.display=isCard?'':'none';
        codNotice.classList.toggle('show',!isCard);
        cardInputs.forEach(inp=>inp.required=isCard);
        labelCard.classList.toggle('active',isCard);
        labelCod.classList.toggle('active',!isCard);
    }

    cardRadio.addEventListener('change',update);
    codRadio.addEventListener('change',update);

    document.getElementById('cardnumber').addEventListener('input',function(){
        let v=this.value.replace(/\D/g,'').substring(0,16);
        this.value=v.replace(/(.{4})/g,'$1 ').trim();
    });
    document.getElementById('expiry').addEventListener('input',function(){
        let v=this.value.replace(/\D/g,'').substring(0,4);
        if(v.length>=3) v=v.substring(0,2)+'/'+v.substring(2);
        this.value=v;
    });

    update();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
