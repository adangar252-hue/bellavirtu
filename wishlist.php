<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

if (user_is_logged_in() && !empty($_SESSION['wishlist'])) {
    $userId = (int) $_SESSION['user_id'];
    $idsToMerge = array_keys($_SESSION['wishlist']);
    $idsToMerge = array_values(array_filter(array_map('intval', $idsToMerge), fn($v) => $v > 0));
    if (!empty($idsToMerge)) {
        $ins = $conn->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)');
        foreach ($idsToMerge as $pid) {
            $ins->bind_param('ii', $userId, $pid);
            $ins->execute();
        }
    }
    $_SESSION['wishlist'] = [];
}

$addId = isset($_GET['add']) ? (int) $_GET['add'] : 0;
if ($addId > 0) {
    // Check if user is logged in
    if (!user_is_logged_in()) {
        $_SESSION['redirect_after_login'] = 'wishlist.php?add=' . $addId;
        $_SESSION['login_message'] = 'Please login to add items to wishlist';
        redirect('login.php');
        exit;
    }
    
    if (user_is_logged_in()) {
        $userId = (int) $_SESSION['user_id'];
        $ins = $conn->prepare('INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)');
        $ins->bind_param('ii', $userId, $addId);
        $ins->execute();
        redirect('wishlist.php');
    }

    $_SESSION['wishlist'][$addId] = true;
    redirect('wishlist.php');
}

$removeId = isset($_GET['remove']) ? (int) $_GET['remove'] : 0;
if ($removeId > 0) {
    if (user_is_logged_in()) {
        $userId = (int) $_SESSION['user_id'];
        $del = $conn->prepare('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?');
        $del->bind_param('ii', $userId, $removeId);
        $del->execute();
        redirect('wishlist.php');
    }

    unset($_SESSION['wishlist'][$removeId]);
    redirect('wishlist.php');
}

if (user_is_logged_in()) {
    $userId = (int) $_SESSION['user_id'];
    $wlStmt = $conn->prepare('SELECT product_id FROM wishlists WHERE user_id = ?');
    $wlStmt->bind_param('i', $userId);
    $wlStmt->execute();
    $wishlistIds = array_map('intval', array_column($wlStmt->get_result()->fetch_all(MYSQLI_ASSOC), 'product_id'));
} else {
    $wishlistIds = array_keys($_SESSION['wishlist']);
    $wishlistIds = array_values(array_filter(array_map('intval', $wishlistIds), fn($v) => $v > 0));
}

$items = [];
if (!empty($wishlistIds)) {
    $placeholders = implode(',', array_fill(0, count($wishlistIds), '?'));
    $types = str_repeat('i', count($wishlistIds));
    $stmt = $conn->prepare("SELECT id, name, price, image_path FROM products WHERE id IN ($placeholders) AND is_active = 1");
    $stmt->bind_param($types, ...$wishlistIds);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
}
$pageTitle = 'My Wishlist';
require_once __DIR__ . '/includes/header.php';
?>
    <section class="hero">
        <div class="container">
            <h1>My Wishlist</h1>
            <p>Your saved items</p>
        </div>
    </section>

    <section class="wishlist-section">
        <div class="container">
            <div class="wishlist-grid">
                <?php if (empty($items)): ?>
                <div style="padding: 20px;">Your wishlist is empty.</div>
                <?php else: ?>
                <?php foreach ($items as $item): ?>
                <article class="product-card wishlist-item">
                    <a href="wishlist.php?remove=<?= (int) $item['id'] ?>" class="wishlist-remove" title="Remove from wishlist">×</a>
                    <div class="product-image">
                        <img src="<?= e($item['image_path']) ?>" alt="<?= e($item['name']) ?>">
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?= e($item['name']) ?></h3>
                        <p class="product-price"><?= e(money((float) $item['price'])) ?></p>
                        <div class="product-actions">
                            <a href="product.php?id=<?= (int) $item['id'] ?>" class="btn btn-small">View</a>
                            <a href="cart.php?add=<?= (int) $item['id'] ?>" class="btn btn-small btn-pink">Add to Cart</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</html>