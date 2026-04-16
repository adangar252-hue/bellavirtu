<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';

$result = $conn->query("SELECT id, name, price, image_path FROM products WHERE is_active = 1 ORDER BY id DESC LIMIT 6");
$products = $result->fetch_all(MYSQLI_ASSOC);
?>

    <section class="hero">
        <div class="container">
            <h1>DOT & KEY</h1>
            <p>Premium Home & Office Design Store</p>
            <a href="shop.php" class="btn">Shop Now</a>
        </div>
    </section>

    <section class="products-section">
        <div class="container">
            <h2 class="section-title">New Collections</h2>
            <div class="product-grid">

                <?php foreach ($products as $product): ?>
                <article class="product-card">
                    <div class="product-image">
                        <img src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?= e($product['name']) ?></h3>
                        <p class="product-price"><?= e(money((float) $product['price'])) ?></p>
                        <div class="product-actions">
                            <a href="product.php?id=<?= (int) $product['id'] ?>" class="btn btn-small">View</a>
                            <a href="cart.php?add=<?= (int) $product['id'] ?>" class="btn btn-small btn-pink">Add to Cart</a>
                            <a href="wishlist.php?add=<?= (int) $product['id'] ?>" class="btn btn-small btn-secondary">Wishlist</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="featured-section">
        <div class="container">
            <h2>Discover Premium Design</h2>
            <p>Transform your space with our curated collection of modern furniture and accessories</p>
            <a href="shop.php" class="btn">Explore Collection</a>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>