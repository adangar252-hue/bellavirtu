<?php
require_once __DIR__ . '/includes/db.php';

echo "Creating review system...\n";

try {
    // Create reviews table
    $conn->query("CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        user_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        review_text TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_review (product_id, user_id)
    )");
    echo "✓ Reviews table created\n";
    
    // Add average_rating column to products table
    $conn->query("ALTER TABLE products ADD COLUMN average_rating DECIMAL(3,2) DEFAULT 0.00 AFTER image_path");
    echo "✓ Added average_rating column\n";
    
    // Add review_count column to products table
    $conn->query("ALTER TABLE products ADD COLUMN review_count INT DEFAULT 0 AFTER average_rating");
    echo "✓ Added review_count column\n";
    
    // Update existing products
    $conn->query("UPDATE products SET average_rating = 0.00, review_count = 0 WHERE average_rating IS NULL OR review_count IS NULL");
    echo "✓ Updated existing products\n";
    
    echo "Review system created successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
