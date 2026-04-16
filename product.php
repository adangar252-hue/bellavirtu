<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Check and create review system if needed
$columnCheck = $conn->query("SHOW COLUMNS FROM products LIKE 'average_rating'");
if ($columnCheck->num_rows === 0) {
    // Add review columns if they don't exist
    $conn->query("ALTER TABLE products ADD COLUMN average_rating DECIMAL(3,2) DEFAULT 0.00 AFTER image_path");
    $conn->query("ALTER TABLE products ADD COLUMN review_count INT DEFAULT 0 AFTER average_rating");
}

// Check if reviews table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'reviews'");
if ($tableCheck->num_rows === 0) {
    // Get products table ID column type
    $productColumn = $conn->query("SHOW COLUMNS FROM products LIKE 'id'")->fetch_assoc();
    $productType = $productColumn['Type'];
    
    // Get users table ID column type  
    $userColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'id'")->fetch_assoc();
    $userType = $userColumn['Type'];
    
    // Create reviews table with matching data types
    $createSql = "CREATE TABLE reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id $productType NOT NULL,
        user_id $userType NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        review_text TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_review (product_id, user_id)
    )";
    
    $conn->query($createSql);
}

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($productId <= 0) {
    http_response_code(404);
    echo 'Product not found.';
    exit;
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $rating = (int) ($_POST['rating'] ?? 0);
    $reviewText = trim($_POST['review_text'] ?? '');
    
    if ($rating >= 1 && $rating <= 5) {
        $stmt = $conn->prepare('INSERT INTO reviews (product_id, user_id, rating, review_text) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?, review_text = ?');
        $stmt->bind_param('iiisis', $productId, $_SESSION['user_id'], $rating, $reviewText, $rating, $reviewText);
        $stmt->execute();
        
        // Update product rating
        $updateStmt = $conn->prepare('UPDATE products SET 
            average_rating = (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE product_id = ?),
            review_count = (SELECT COUNT(*) FROM reviews WHERE product_id = ?)
            WHERE id = ?');
        $updateStmt->bind_param('iii', $productId, $productId, $productId);
        $updateStmt->execute();
        
        $_SESSION['success_message'] = 'Review submitted successfully!';
    }
}

// Get product details with rating info
$stmt = $conn->prepare('SELECT id, name, subtitle, price, image_path, COALESCE(average_rating, 0) as average_rating, COALESCE(review_count, 0) as review_count FROM products WHERE id = ? AND is_active = 1');
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    http_response_code(404);
    echo 'Product not found.';
    exit;
}

// Get reviews for this product
$reviews = [];
if ($product['review_count'] > 0) {
    // Check if users table has name column
    $userColumnCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'name'");
    if ($userColumnCheck->num_rows > 0) {
        $stmt = $conn->prepare('SELECT r.rating, r.review_text, r.created_at, u.name as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC');
    } else {
        // Use fullname column instead
        $stmt = $conn->prepare('SELECT r.rating, r.review_text, r.created_at, u.fullname as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC');
    }
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Check if current user has already reviewed
$userReview = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare('SELECT rating, review_text FROM reviews WHERE product_id = ? AND user_id = ?');
    $stmt->bind_param('ii', $productId, $_SESSION['user_id']);
    $stmt->execute();
    $userReview = $stmt->get_result()->fetch_assoc();
}

$pageTitle = e($product['name']) . ' - Product';
require_once __DIR__ . '/includes/header.php';
?>

    <section class="product-detail">
        <div class="product-detail-container">
            <div class="product-detail-image">
                <img src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
            </div>
            <div class="product-detail-info">
                <h1><?= e($product['name']) ?></h1>
                <div class="product-rating">
                    <?php if ($product['review_count'] > 0): ?>
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star <?= $i <= round($product['average_rating']) ? 'filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-text"><?= number_format($product['average_rating'], 1) ?> (<?= (int) $product['review_count'] ?> reviews)</span>
                    <?php else: ?>
                        <span class="no-reviews">No reviews yet</span>
                    <?php endif; ?>
                </div>
                <p class="product-detail-price"><?= e(money((float) $product['price'])) ?></p>
                <p class="product-detail-description"><?= e($product['subtitle'] ?? '') ?></p>
                
                <div class="quantity-selector">
                    <label>Quantity:</label>
                    <div class="quantity-input">
                        <button type="button" onclick="decreaseQuantity()">-</button>
                        <input type="number" id="quantity" value="1" min="1" max="10">
                        <button type="button" onclick="increaseQuantity()">+</button>
                    </div>
                </div>

                <div class="product-actions">
                    <a href="cart.php?add=<?= (int) $product['id'] ?>" class="btn btn-pink" onclick="this.href = 'cart.php?add=<?= (int) $product['id'] ?>&qty=' + document.getElementById('quantity').value">Add to Cart</a>
                    <a href="wishlist.php?add=<?= (int) $product['id'] ?>" class="btn btn-secondary">Add to Wishlist</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Reviews Section -->
    <section class="reviews-section">
        <div class="container">
            <h2>Customer Reviews</h2>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?= e($_SESSION['success_message']) ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <!-- Review Form -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="review-form">
                    <h3><?= $userReview ? 'Update Your Review' : 'Write a Review' ?></h3>
                    <form method="POST" class="review-form-container">
                        <div class="rating-input">
                            <label>Rating:</label>
                            <div class="star-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $userReview && (int) $userReview['rating'] === $i ? 'checked' : '' ?> required>
                                    <label for="star<?= $i ?>" class="star-label">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="review-text-input">
                            <label for="review_text">Your Review:</label>
                            <textarea name="review_text" rows="4" placeholder="Share your experience with this product..."><?= e($userReview['review_text'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-pink"><?= $userReview ? 'Update Review' : 'Submit Review' ?></button>
                    </form>
                </div>
            <?php else: ?>
                <div class="login-prompt">
                    <p>Please <a href="login.php">login</a> to write a review.</p>
                </div>
            <?php endif; ?>

            <!-- Reviews List -->
            <div class="reviews-list">
                <?php if (empty($reviews)): ?>
                    <p class="no-reviews-message">No reviews yet. Be the first to review this product!</p>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <strong><?= e($review['user_name']) ?></strong>
                                    <div class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="star <?= $i <= (int) $review['rating'] ? 'filled' : '' ?>">★</span>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span class="review-date"><?= date('M j, Y', strtotime($review['created_at'])) ?></span>
                            </div>
                            <?php if (!empty($review['review_text'])): ?>
                                <p class="review-text"><?= e($review['review_text']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

<style>
/* Reviews Styling */
.reviews-section {
    padding: 60px 0;
    background: #f8f9fa;
}

.reviews-section .container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 20px;
}

.reviews-section h2 {
    text-align: center;
    margin-bottom: 40px;
    font-size: 32px;
    color: #000;
}

.product-rating {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.stars {
    display: flex;
    gap: 2px;
}

.star {
    font-size: 18px;
    color: #ddd;
}

.star.filled {
    color: #FFD700;
}

.rating-text {
    color: #666;
    font-size: 14px;
}

.no-reviews {
    color: #999;
    font-style: italic;
}

.review-form {
    background: #fff;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 40px;
}

.review-form h3 {
    margin-bottom: 20px;
    color: #000;
}

.review-form-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.rating-input {
    display: flex;
    align-items: center;
    gap: 15px;
}

.star-rating {
    display: flex;
    gap: 5px;
}

.star-rating input[type="radio"] {
    display: none;
}

.star-rating .star-label {
    font-size: 24px;
    cursor: pointer;
    color: #ddd;
    transition: color 0.2s;
}

.star-rating .star-label:hover,
.star-rating input[type="radio"]:checked ~ .star-label,
.star-rating input[type="radio"]:checked + .star-label {
    color: #FFD700;
}

.review-text-input textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-family: inherit;
    font-size: 14px;
    resize: vertical;
}

.login-prompt {
    text-align: center;
    padding: 30px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 40px;
}

.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.review-item {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.reviewer-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.review-date {
    color: #999;
    font-size: 14px;
}

.review-text {
    margin: 0;
    line-height: 1.5;
    color: #333;
}

.no-reviews-message {
    text-align: center;
    color: #999;
    font-style: italic;
    padding: 40px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
</style>

<script>
    function increaseQuantity() {
        const input = document.getElementById('quantity');
        if (parseInt(input.value) < 10) {
            input.value = parseInt(input.value) + 1;
        }
    }
    function decreaseQuantity() {
        const input = document.getElementById('quantity');
        if (parseInt(input.value) > 1) {
            input.value = parseInt(input.value) - 1;
        }
    }
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
